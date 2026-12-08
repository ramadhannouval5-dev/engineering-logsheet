<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Controllers\Concerns\QueriesCatalog;
use App\Http\Controllers\Concerns\QueriesWorkOrders;
use App\Support\Logsheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Schedules for manual work orders (`work-order`) and recurring preventive maintenance (`pm`).
 */
class PlanController extends Controller
{
    use AuthorizesRoles;
    use QueriesCatalog;
    use QueriesWorkOrders;

    public function index(Request $request, string $kind): View
    {
        $this->targetKind($kind);
        $q = $this->searchTerm($request);

        $rows = DB::table('plans as p')
            ->join('catalog as c', 'c.id', '=', 'p.target_id')
            ->leftJoin('catalog as t', 't.id', '=', 'p.template_id')
            ->join('users as u', 'u.id', '=', 'p.operator_id')
            ->where('p.kind', $kind)
            ->select('p.*', 'c.name as target', 't.name as template', 'u.name as operator')
            ->when($this->isOperator(), fn ($query) => $query->where('p.operator_id', Auth::id()))
            ->when($q !== '', fn ($query) => $query->where(fn ($where) => $where
                ->where('p.title', 'like', "%$q%")
                ->orWhere('c.name', 'like', "%$q%")
                ->orWhere('u.name', 'like', "%$q%")))
            ->orderBy('p.due_date')
            ->orderBy('p.id')
            ->paginate(12)
            ->withQueryString();

        return view('plans', compact('kind', 'rows'));
    }

    public function create(string $kind): View
    {
        $this->authorizeAdmin();

        return view('plan-form', [
            'kind' => $kind,
            'targets' => $this->catalogChoices($this->targetKind($kind)),
            'templates' => $this->catalogChoices('template-pm'),
            'operators' => $this->operatorChoices(),
        ]);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $this->authorizeAdmin();

        $isPm = $kind === 'pm';

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'target_id' => ['required', $this->activeCatalogRule($this->targetKind($kind))],
            'template_id' => $isPm ? ['required', $this->activeCatalogRule('template-pm')] : 'prohibited',
            'operator_id' => ['required', $this->activeOperatorRule()],
            'due_date' => 'required|date_format:Y-m-d',
            'frequency' => ['required', Rule::in($isPm ? array_slice(Logsheet::FREQUENCIES, 1) : ['Sekali'])],
        ]);

        if ($isPm) {
            // Snapshot the checklist so later template edits don't change existing schedules.
            $data['checklist'] = $this->findCatalog('template-pm', (int) $data['template_id'])->checklist;
        }

        $dates = $isPm
            ? $this->occurrencesWithinYear(CarbonImmutable::parse($data['due_date']), $data['frequency'])
            : [CarbonImmutable::parse($data['due_date'])->toDateString()];

        $count = DB::transaction(function () use ($data, $dates, $kind, $isPm) {
            $count = 0;

            foreach ($dates as $date) {
                $row = ['due_date' => $date, 'kind' => $kind] + $data + ['created_at' => now(), 'updated_at' => now()];
                $count += $isPm
                    ? DB::table('plans')->insertOrIgnore($row)
                    : (int) DB::table('plans')->insert($row);
            }

            return $count;
        });

        $redirect = redirect()->route('plans', $kind);

        return $count
            ? $redirect->with('success', "{$count} jadwal disimpan.")
            : $redirect->with('notice', 'Jadwal untuk tanggal tersebut sudah tersedia.');
    }

    public function updateStatus(Request $request, string $kind, int $id): RedirectResponse
    {
        $this->authorizeAdmin();
        $this->targetKind($kind);

        $action = $request->validate([
            'action' => ['required', Rule::in(['cancel', 'restore', 'generate'])],
        ])['action'];

        $plan = DB::table('plans')->where('kind', $kind)->where('id', $id)->first() ?? abort(404);

        if ($action === 'generate') {
            abort_unless($kind === 'work-order', 422);

            return $this->generateWorkOrder($plan);
        }

        [$from, $to] = $action === 'restore'
            ? ['Dibatalkan', 'Terjadwal']
            : ['Terjadwal', 'Dibatalkan'];

        $changed = DB::table('plans')
            ->where('id', $id)
            ->where('status', $from)
            ->update(['status' => $to, 'updated_at' => now()]);

        return $changed
            ? back()->with('success', 'Jadwal diperbarui.')
            : back()->with('notice', 'Jadwal ini sudah berubah.');
    }

    /** Catalog kind a schedule of the given kind points to. */
    private function targetKind(string $kind): string
    {
        return match ($kind) {
            'work-order' => 'area',
            'pm' => 'equipment-pm',
            default => abort(404),
        };
    }

    /**
     * Dates from $start repeating at $frequency, up to (but excluding) one year later.
     *
     * @return list<string>
     */
    private function occurrencesWithinYear(CarbonImmutable $start, string $frequency): array
    {
        $months = match ($frequency) {
            'Bulanan' => 1,
            'Triwulanan' => 3,
            'Tahunan' => 12,
            default => 0, // Mingguan
        };

        $end = $start->addYearNoOverflow();
        $dates = [$start->toDateString()];

        for ($index = 1; ; $index++) {
            $date = $months ? $start->addMonthsNoOverflow($index * $months) : $start->addWeeks($index);

            if ($date >= $end) {
                break;
            }

            $dates[] = $date->toDateString();
        }

        return $dates;
    }

    private function generateWorkOrder(object $plan): RedirectResponse
    {
        $jobId = DB::transaction(function () use ($plan) {
            $changed = DB::table('plans')
                ->where('id', $plan->id)
                ->where('status', 'Terjadwal')
                ->update(['status' => 'Dibuat', 'updated_at' => now()]);

            if (! $changed) {
                return null;
            }

            $jobId = DB::table('jobs_logsheet')->insertGetId([
                'code' => 'WO-JDW-'.$plan->id,
                'title' => $plan->title,
                'area_id' => $plan->target_id,
                'operator_id' => $plan->operator_id,
                'due_date' => $plan->due_date,
                'priority' => 'Normal',
                'status' => 'Ditugaskan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->recordWorkOrderEvent($jobId, 'Ditugaskan');

            return $jobId;
        });

        return $jobId
            ? redirect()->route('jobs.show', $jobId)->with('success', 'Work order dibuat dari jadwal.')
            : back()->with('notice', 'Jadwal ini sudah berubah.');
    }
}
