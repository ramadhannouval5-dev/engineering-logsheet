<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Controllers\Concerns\QueriesCatalog;
use App\Http\Controllers\Concerns\QueriesWorkOrders;
use App\Support\Logsheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    use AuthorizesRoles;
    use QueriesCatalog;
    use QueriesWorkOrders;

    public function index(Request $request): View
    {
        $rows = $this->filteredWorkOrders($request)
            ->latest('j.created_at')
            ->latest('j.id')
            ->paginate(12)
            ->withQueryString();

        return view('jobs', [
            'rows' => $rows,
            'report' => false,
            'operators' => $this->operatorChoices(),
        ]);
    }

    public function show(int $id): View
    {
        $job = $this->findWorkOrder($id);
        $events = DB::table('job_events')->where('job_id', $id)->latest('id')->get();

        $next = Logsheet::NEXT[$job->status] ?? [];
        if ($this->isOperator()) {
            $next = array_values(array_intersect($next, Logsheet::OPERATOR_TRANSITIONS));
        }

        return view('job-detail', compact('job', 'events', 'next'));
    }

    public function create(): View
    {
        return $this->form();
    }

    public function edit(int $id): View
    {
        return $this->form($id);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        return $this->save($request, $id);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $job = $this->findWorkOrder($id);

        $data = $request->validate([
            'status' => ['required', Rule::in(Logsheet::NEXT[$job->status] ?? [])],
        ]);

        if (! in_array($data['status'], Logsheet::OPERATOR_TRANSITIONS, true)) {
            $this->authorizeAdmin();
        }

        $saved = DB::transaction(function () use ($id, $data, $job) {
            // Guard against concurrent changes: only update if the status is still the one we saw.
            $updated = DB::table('jobs_logsheet')
                ->where('id', $id)
                ->where('status', $job->status)
                ->update($data + ['updated_at' => now()]);

            if ($updated) {
                $this->recordWorkOrderEvent($id, $data['status']);
            }

            return $updated;
        });

        return $saved
            ? back()->with('success', 'Status work order diperbarui.')
            : back()->with('notice', 'Status sudah berubah. Periksa tindakan yang tersedia.');
    }

    private function form(?int $id = null): View
    {
        $this->authorizeAdmin();

        $job = $id ? $this->findWorkOrder($id) : null;

        return view('job-form', [
            'job' => $job,
            'areas' => $this->catalogChoices('area', $job?->area_id),
            'operators' => $this->operatorChoices($job?->operator_id),
        ]);
    }

    private function save(Request $request, ?int $id = null): RedirectResponse
    {
        $this->authorizeAdmin();

        $existing = $id ? $this->findWorkOrder($id) : null;

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'area_id' => ['required', $this->activeCatalogRule('area', $existing?->area_id)],
            'operator_id' => ['required', $this->activeOperatorRule($existing?->operator_id)],
            'due_date' => 'required|date_format:Y-m-d',
            'priority' => ['required', Rule::in(Logsheet::PRIORITIES)],
            'initial_status' => ['nullable', Rule::in(['Draf', 'Ditugaskan'])],
            'notes' => 'nullable|string|max:2000',
        ]);

        $status = $data['initial_status'] ?? 'Ditugaskan';
        unset($data['initial_status']);

        $id = DB::transaction(function () use ($id, $data, $status) {
            if ($id) {
                DB::table('jobs_logsheet')->where('id', $id)->update($data + ['updated_at' => now()]);

                return $id;
            }

            $id = DB::table('jobs_logsheet')->insertGetId($data + [
                'code' => 'WO-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->recordWorkOrderEvent($id, $status);

            return $id;
        });

        return redirect()->route('jobs.show', $id)->with('success', 'Work order disimpan.');
    }
}
