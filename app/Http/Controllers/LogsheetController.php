<?php

namespace App\Http\Controllers;

use App\Logsheet;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LogsheetController extends Controller
{
    public function loginForm()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => 'required|string|max:100', 'password' => 'required|string']);
        if (!Auth::attempt($data + ['active' => true])) {
            return back()->withErrors(['username' => 'Nama pengguna atau kata sandi tidak sesuai.'])->onlyInput('username');
        }
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    private function admin(): void
    {
        abort_unless(Auth::user()->role === 'Admin', 403);
    }

    private function jobQuery()
    {
        $query = DB::table('jobs_logsheet as j')
            ->join('catalog as a', 'a.id', '=', 'j.area_id')
            ->join('users as u', 'u.id', '=', 'j.operator_id')
            ->select('j.*', 'a.name as area', 'u.name as operator');

        if (Auth::user()->role === 'Operator') {
            $query->where('j.operator_id', Auth::id());
        }
        return $query;
    }

    private function filteredJobs(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'status' => ['nullable', Rule::in(Logsheet::STATUSES)],
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'late' => 'nullable|in:1', 'operator' => 'nullable|integer',
        ]);
        $query = $this->jobQuery();
        $q = trim($filters['q'] ?? '');
        if ($q !== '') {
            $query->where(fn ($where) => $where->where('j.code', 'like', "%$q%")
                ->orWhere('j.title', 'like', "%$q%")->orWhere('a.name', 'like', "%$q%")
                ->orWhere('u.name', 'like', "%$q%"));
        }
        foreach (['status' => 'status', 'operator' => 'operator_id'] as $filter => $column) {
            if (!empty($filters[$filter])) {
                $query->where("j.$column", $filters[$filter]);
            }
        }
        if (!empty($filters['from'])) {
            $query->where('j.due_date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->where('j.due_date', '<=', $filters['to']);
        }
        if (!empty($filters['late'])) {
            $this->late($query);
        }
        return $query;
    }

    private function late($query)
    {
        return $query->where('j.due_date', '<', today()->toDateString())
            ->whereNotIn('j.status', Logsheet::CLOSED);
    }

    public function dashboard()
    {
        $jobs = $this->jobQuery();
        $counts = (clone $jobs)->reorder()->select('j.status', DB::raw('count(*) as total'))
            ->groupBy('j.status')->pluck('total', 'status');
        $late = $this->late(clone $jobs)->orderBy('j.due_date')->limit(3)->get();
        $lateCount = $this->late(clone $jobs)->count();
        $recent = (clone $jobs)->latest('j.created_at')->latest('j.id')->limit(5)->get();

        $months = collect(range(5, 0))->map(function ($offset) use ($jobs) {
            $month = now()->startOfMonth()->subMonthsNoOverflow($offset);
            $query = (clone $jobs)->whereBetween('j.created_at', [$month, $month->copy()->endOfMonth()]);
            return ['label' => $month->locale('id')->translatedFormat('M'), 'total' => (clone $query)->count(),
                'closed' => $query->whereIn('j.status', ['Selesai', 'Disetujui'])->count()];
        });

        return view('dashboard', compact('counts', 'late', 'lateCount', 'recent', 'months'));
    }

    public function jobs(Request $request)
    {
        $rows = $this->filteredJobs($request)->latest('j.created_at')->latest('j.id')->paginate(12)->withQueryString();
        return view('jobs', ['rows' => $rows, 'report' => false, 'operators' => $this->operators()]);
    }

    public function report(Request $request)
    {
        $query = $this->filteredJobs($request);
        $ranking = (clone $query)->select('u.name as operator', DB::raw('count(*) as total'))
            ->selectRaw("sum(case when j.status in ('Disetujui', 'Selesai') then 1 else 0 end) as done")
            ->groupBy('u.id', 'u.name')->orderByDesc('done')->orderBy('u.name')->limit(8)->get();
        return view('jobs', [
            'rows' => $query->latest('j.created_at')->latest('j.id')->paginate(12)->withQueryString(),
            'report' => true, 'ranking' => $ranking, 'operators' => $this->operators(),
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->filteredJobs($request)->orderBy('j.id');
        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Nomor WO', 'Pekerjaan', 'Area', 'Operator', 'Tenggat', 'Prioritas', 'Status'], ',', '"', '');
            foreach ($query->cursor() as $row) {
                $cells = [$row->code, $row->title, $row->area, $row->operator, $row->due_date, $row->priority, $row->status];
                $cells = array_map(fn ($value) => preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u', $value) ? "'".$value : $value, $cells);
                fputcsv($stream, $cells, ',', '"', '');
            }
            fclose($stream);
        }, 'laporan-work-order.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function jobShow(int $id)
    {
        $job = $this->jobQuery()->where('j.id', $id)->first() ?? abort(404);
        $events = DB::table('job_events')->where('job_id', $id)->latest('id')->get();
        $next = Logsheet::NEXT[$job->status] ?? [];
        if (Auth::user()->role === 'Operator') {
            $next = array_values(array_intersect($next, ['Dalam Proses', 'Menunggu Persetujuan']));
        }
        return view('job-detail', compact('job', 'events', 'next'));
    }

    public function jobForm(?int $id = null)
    {
        $this->admin();
        $job = $id ? ($this->jobQuery()->where('j.id', $id)->first() ?? abort(404)) : null;
        return view('job-form', ['job' => $job,
            'areas' => $this->choices('area', $job?->area_id), 'operators' => $this->operators($job?->operator_id)]);
    }

    public function jobSave(Request $request, ?int $id = null)
    {
        $this->admin();
        $existing = $id ? ($this->jobQuery()->where('j.id', $id)->first() ?? abort(404)) : null;
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'area_id' => ['required', $this->catalogRule('area', $existing?->area_id)],
            'operator_id' => ['required', $this->operatorRule($existing?->operator_id)],
            'due_date' => 'required|date_format:Y-m-d', 'priority' => ['required', Rule::in(Logsheet::PRIORITIES)],
            'initial_status' => ['nullable', Rule::in(['Draf', 'Ditugaskan'])], 'notes' => 'nullable|string|max:2000',
        ]);
        unset($data['initial_status']);
        $id = DB::transaction(function () use ($id, $data, $request) {
            if ($id) {
                DB::table('jobs_logsheet')->where('id', $id)->update($data + ['updated_at' => now()]);
                return $id;
            }
            $status = $request->input('initial_status') ?? 'Ditugaskan';
            $id = DB::table('jobs_logsheet')->insertGetId($data + [
                'code' => 'WO-'.now()->format('ymd').'-'.Str::upper(Str::random(6)), 'status' => $status,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->event($id, $status);
            return $id;
        });
        return redirect()->route('jobs.show', $id)->with('success', 'Work order disimpan.');
    }

    public function jobStatus(Request $request, int $id)
    {
        $job = $this->jobQuery()->where('j.id', $id)->first() ?? abort(404);
        $data = $request->validate(['status' => ['required', Rule::in(Logsheet::NEXT[$job->status] ?? [])]]);
        if (!in_array($data['status'], ['Dalam Proses', 'Menunggu Persetujuan'], true)) {
            $this->admin();
        }
        $saved = DB::transaction(function () use ($id, $data, $job) {
            $updated = DB::table('jobs_logsheet')->where('id', $id)->where('status', $job->status)
                ->update($data + ['updated_at' => now()]);
            if ($updated) {
                $this->event($id, $data['status']);
            }
            return $updated;
        });
        return back()->with($saved ? 'success' : 'notice', $saved ? 'Status work order diperbarui.' : 'Status sudah berubah. Periksa tindakan yang tersedia.');
    }

    private function event(int $id, string $status): void
    {
        DB::table('job_events')->insert(['job_id' => $id, 'status' => $status,
            'actor' => Auth::user()->name, 'created_at' => now()]);
    }

    private function definition(string $kind): array
    {
        return Logsheet::CATALOG[$kind] ?? abort(404);
    }

    private function record(string $kind, int $id)
    {
        return DB::table('catalog')->where('kind', $kind)->where('id', $id)->first() ?? abort(404);
    }

    private function choices(string $kind, ?int $include = null)
    {
        return DB::table('catalog')->where('kind', $kind)
            ->where(fn ($query) => $query->where('active', true)->orWhere('id', $include))
            ->orderBy('name')->get();
    }

    private function operators(?int $include = null)
    {
        return DB::table('users')->where(fn ($query) => $query->where('active', true)->orWhere('id', $include))
            ->select('id', 'name')->orderBy('name')->get();
    }

    private function catalogRule(string $kind, ?int $include = null)
    {
        return Rule::exists('catalog', 'id')->where(fn ($query) => $query->where('kind', $kind)
            ->where(fn ($active) => $active->where('active', true)->orWhere('id', $include)));
    }

    private function operatorRule(?int $include = null)
    {
        return Rule::exists('users', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $include));
    }

    private function search(Request $request): string
    {
        return trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
    }

    public function catalog(Request $request, string $kind)
    {
        [$title, $parent, $noteLabel] = $this->definition($kind);
        $q = $this->search($request);
        $query = DB::table('catalog as c')->leftJoin('catalog as p', 'p.id', '=', 'c.parent_id')
            ->where('c.kind', $kind)->select('c.*', 'p.name as parent');
        if ($q !== '') {
            $query->where(fn ($where) => $where->where('c.name', 'like', "%$q%")->orWhere('c.code', 'like', "%$q%")
                ->orWhere('p.name', 'like', "%$q%"));
        }
        $rows = $query->orderBy('c.code')->paginate(12)->withQueryString();
        return view('catalog', compact('kind', 'title', 'parent', 'noteLabel', 'rows'));
    }

    public function copyTemplate(string $code)
    {
        $this->admin();
        [$name, $category, $checklist] = Logsheet::PM_REFERENCES[$code] ?? abort(404);
        $inserted = DB::table('catalog')->insertOrIgnore([
            'kind' => 'template-pm', 'code' => $code, 'name' => $name, 'note' => $category,
            'checklist' => $checklist, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('catalog', 'template-pm')->with($inserted ? 'success' : 'notice',
            $inserted ? 'Template disalin. Template lokal sekarang bisa diedit.' : 'Template dengan kode ini sudah tersedia.');
    }

    public function catalogForm(string $kind, ?int $id = null)
    {
        $this->admin();
        [$title, $parent, $noteLabel] = $this->definition($kind);
        $row = $id ? $this->record($kind, $id) : null;
        $choices = $parent ? $this->choices($parent, $row?->parent_id) : collect();
        return view('catalog-form', compact('kind', 'title', 'parent', 'noteLabel', 'choices', 'row'));
    }

    public function catalogSave(Request $request, string $kind, ?int $id = null)
    {
        $this->admin();
        [, $parent] = $this->definition($kind);
        $existing = $id ? $this->record($kind, $id) : null;
        $request->merge(['code' => Str::upper(trim($request->string('code')->toString()))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('catalog')->where('kind', $kind)->ignore($id)],
            'name' => 'required|string|max:150', 'note' => 'nullable|string|max:255', 'active' => 'required|boolean',
            'parent_id' => $parent ? ['required', $this->catalogRule($parent, $existing?->parent_id)] : 'prohibited',
            'checklist' => $kind === 'template-pm' ? 'required|string|max:4000' : 'prohibited',
        ]);
        $data['updated_at'] = now();
        if ($id) {
            DB::table('catalog')->where('id', $id)->update($data);
        } else {
            DB::table('catalog')->insert($data + ['kind' => $kind, 'created_at' => now()]);
        }
        return redirect()->route('catalog', $kind)->with('success', 'Data master disimpan.');
    }

    public function catalogDelete(string $kind, int $id)
    {
        $this->admin();
        $this->definition($kind);
        $this->record($kind, $id);
        try {
            DB::table('catalog')->where('id', $id)->delete();
        } catch (QueryException $exception) {
            if (!str_starts_with((string) $exception->getCode(), '23')) {
                throw $exception;
            }
            return back()->with('notice', 'Data masih digunakan. Ubah status menjadi Nonaktif untuk mengarsipkannya.');
        }
        return back()->with('success', 'Data master dihapus.');
    }

    public function users(Request $request)
    {
        $this->admin();
        $q = $this->search($request);
        $rows = DB::table('users')->when($q !== '', fn ($query) => $query->where(fn ($where) => $where
            ->where('name', 'like', "%$q%")->orWhere('username', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')->paginate(12)->withQueryString();
        return view('users', compact('rows'));
    }

    public function userForm(?int $id = null)
    {
        $this->admin();
        $row = $id ? (DB::table('users')->find($id) ?? abort(404)) : null;
        return view('user-form', compact('row'));
    }

    public function userSave(Request $request, ?int $id = null)
    {
        $this->admin();
        if ($id) {
            abort_unless(DB::table('users')->where('id', $id)->exists(), 404);
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => ['required', 'alpha_dash:ascii', 'max:50', Rule::unique('users')->ignore($id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::in(['Admin', 'Operator'])], 'active' => 'required|boolean',
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:10', 'max:72'],
        ]);
        if ($id === Auth::id() && (!$data['active'] || $data['role'] !== 'Admin')) {
            return back()->withErrors(['role' => 'Akun admin yang sedang digunakan harus tetap aktif.'])->withInput();
        }
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        if ($id) {
            DB::table('users')->where('id', $id)->update($data + ['updated_at' => now()]);
        } else {
            DB::table('users')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        }
        return redirect()->route('users')->with('success', 'Data pengguna disimpan.');
    }

    private function planTarget(string $kind): string
    {
        return match ($kind) {
            'work-order' => 'area',
            'pm' => 'equipment-pm',
            default => abort(404),
        };
    }

    public function plans(Request $request, string $kind)
    {
        $this->planTarget($kind);
        $q = $this->search($request);
        $rows = DB::table('plans as p')->join('catalog as c', 'c.id', '=', 'p.target_id')
            ->leftJoin('catalog as t', 't.id', '=', 'p.template_id')->join('users as u', 'u.id', '=', 'p.operator_id')
            ->where('p.kind', $kind)->select('p.*', 'c.name as target', 't.name as template', 'u.name as operator')
            ->when(Auth::user()->role === 'Operator', fn ($query) => $query->where('p.operator_id', Auth::id()))
            ->when($q !== '', fn ($query) => $query->where(fn ($where) => $where->where('p.title', 'like', "%$q%")
                ->orWhere('c.name', 'like', "%$q%")->orWhere('u.name', 'like', "%$q%")))
            ->orderBy('p.due_date')->orderBy('p.id')->paginate(12)->withQueryString();
        return view('plans', compact('kind', 'rows'));
    }

    public function planForm(string $kind)
    {
        $this->admin();
        return view('plan-form', ['kind' => $kind, 'targets' => $this->choices($this->planTarget($kind)),
            'templates' => $this->choices('template-pm'), 'operators' => $this->operators()]);
    }

    public function planSave(Request $request, string $kind)
    {
        $this->admin();
        $target = $this->planTarget($kind);
        $data = $request->validate([
            'title' => 'required|string|max:150', 'target_id' => ['required', $this->catalogRule($target)],
            'template_id' => $kind === 'pm' ? ['required', $this->catalogRule('template-pm')] : 'prohibited',
            'operator_id' => ['required', $this->operatorRule()], 'due_date' => 'required|date_format:Y-m-d',
            'frequency' => ['required', Rule::in($kind === 'pm' ? array_slice(Logsheet::FREQUENCIES, 1) : ['Sekali'])],
        ]);
        if ($kind === 'pm') {
            $data['checklist'] = $this->record('template-pm', (int) $data['template_id'])->checklist;
        }
        $start = CarbonImmutable::parse($data['due_date']);
        $dates = [$start->toDateString()];
        if ($kind === 'pm') {
            $step = match ($data['frequency']) {'Bulanan' => 1, 'Triwulanan' => 3, 'Tahunan' => 12, default => 0};
            for ($index = 1; ; $index++) {
                $date = $step ? $start->addMonthsNoOverflow($index * $step) : $start->addWeeks($index);
                if ($date >= $start->addYearNoOverflow()) {
                    break;
                }
                $dates[] = $date->toDateString();
            }
        }

        $count = DB::transaction(function () use ($data, $dates, $kind) {
            $count = 0;
            foreach ($dates as $date) {
                $row = ['due_date' => $date, 'kind' => $kind] + $data + ['created_at' => now(), 'updated_at' => now()];
                $count += $kind === 'pm' ? DB::table('plans')->insertOrIgnore($row) : (int) DB::table('plans')->insert($row);
            }
            return $count;
        });
        return redirect()->route('plans', $kind)->with($count ? 'success' : 'notice',
            $count ? "{$count} jadwal disimpan." : 'Jadwal untuk tanggal tersebut sudah tersedia.');
    }

    public function planStatus(Request $request, string $kind, int $id)
    {
        $this->admin();
        $this->planTarget($kind);
        $data = $request->validate(['action' => ['required', Rule::in(['cancel', 'restore', 'generate'])]]);
        $plan = DB::table('plans')->where('kind', $kind)->where('id', $id)->first() ?? abort(404);
        $action = $data['action'];
        if ($action === 'generate') {
            abort_unless($kind === 'work-order', 422);
            $job = DB::transaction(function () use ($plan) {
                $changed = DB::table('plans')->where('id', $plan->id)->where('status', 'Terjadwal')
                    ->update(['status' => 'Dibuat', 'updated_at' => now()]);
                if (!$changed) {
                    return null;
                }
                $job = DB::table('jobs_logsheet')->insertGetId(['code' => 'WO-JDW-'.$plan->id,
                    'title' => $plan->title, 'area_id' => $plan->target_id, 'operator_id' => $plan->operator_id,
                    'due_date' => $plan->due_date, 'priority' => 'Normal', 'status' => 'Ditugaskan',
                    'created_at' => now(), 'updated_at' => now()]);
                $this->event($job, 'Ditugaskan');
                return $job;
            });
            return $job ? redirect()->route('jobs.show', $job)->with('success', 'Work order dibuat dari jadwal.')
                : back()->with('notice', 'Jadwal ini sudah berubah.');
        }
        [$from, $to] = match ($action) {
            'restore' => ['Dibatalkan', 'Terjadwal'],
            default => ['Terjadwal', 'Dibatalkan'],
        };
        $changed = DB::table('plans')->where('id', $id)->where('status', $from)->update(['status' => $to, 'updated_at' => now()]);
        return back()->with($changed ? 'success' : 'notice', $changed ? 'Jadwal diperbarui.' : 'Jadwal ini sudah berubah.');
    }

    private function pmPlan(int $id)
    {
        return DB::table('plans as p')->join('catalog as e', 'e.id', '=', 'p.target_id')
            ->join('catalog as a', 'a.id', '=', 'e.parent_id')->join('catalog as t', 't.id', '=', 'a.parent_id')
            ->join('users as u', 'u.id', '=', 'p.operator_id')
            ->join('catalog as c', 'c.id', '=', 'p.template_id')
            ->where('p.kind', 'pm')->where('p.id', $id)
            ->when(Auth::user()->role === 'Operator', fn ($query) => $query->where('p.operator_id', Auth::id()))
            ->select('p.*', 'e.name as equipment', 'a.name as area', 't.name as tower', 'u.name as operator',
                'c.name as template', 'c.checklist as current_checklist')
            ->first() ?? abort(404);
    }

    private function checklist($plan): array
    {
        return preg_split('/\R/', trim($plan->checklist ?? $plan->current_checklist), -1, PREG_SPLIT_NO_EMPTY);
    }

    public function pmShow(int $id)
    {
        $plan = $this->pmPlan($id);
        $steps = $this->checklist($plan);
        return view('pm-detail', compact('plan', 'steps'));
    }

    public function pmComplete(Request $request, int $id)
    {
        $plan = $this->pmPlan($id);
        $steps = $this->checklist($plan);
        $data = $request->validate([
            'checked' => ['required', 'array', 'size:'.count($steps)],
            'checked.*' => ['required', 'integer', 'distinct', Rule::in(array_keys($steps))],
            'completion_notes' => 'nullable|string|max:2000',
        ], ['checked.required' => 'Centang seluruh langkah pemeriksaan.', 'checked.size' => 'Centang seluruh langkah pemeriksaan.']);

        $changed = DB::table('plans')->where('id', $id)->where('status', 'Terjadwal')->update([
            'status' => 'Selesai', 'checklist' => implode("\n", $steps),
            'completion_notes' => $data['completion_notes'] ?? null, 'updated_at' => now(),
        ]);

        return back()->with($changed ? 'success' : 'notice',
            $changed ? 'Checklist disimpan dan jadwal ditandai selesai.' : 'Status jadwal sudah berubah.');
    }

    public function monitor(Request $request)
    {
        $q = $this->search($request);
        $areas = DB::table('catalog as a')->where('a.kind', 'area')->where('a.active', true)
            ->leftJoin('catalog as e', fn ($join) => $join->on('e.parent_id', '=', 'a.id')->where('e.kind', 'equipment')->where('e.active', true))
            ->when($q !== '', fn ($query) => $query->where(fn ($where) => $where->where('a.name', 'like', "%$q%")->orWhere('a.code', 'like', "%$q%")))
            ->select('a.id', 'a.name', 'a.code', 'a.note')->selectRaw('count(e.id) as total')
            ->groupBy('a.id', 'a.name', 'a.code', 'a.note')->orderBy('a.name')->get();
        $total = DB::table('catalog')->where('kind', 'equipment')->where('active', true)->count();
        $withData = DB::table('readings as r')->join('catalog as e', 'e.id', '=', 'r.equipment_id')
            ->where('e.active', true)->distinct()->count('r.equipment_id');
        return view('monitor', compact('areas', 'total', 'withData'));
    }

    public function monitorArea(Request $request, int $id)
    {
        $area = $this->record('area', $id);
        $q = $this->search($request);
        $equipment = DB::table('catalog')->where('kind', 'equipment')->where('parent_id', $id)
            ->where('active', true)->when($q !== '', fn ($query) => $query->where(fn ($where) => $where
                ->where('name', 'like', "%$q%")->orWhere('code', 'like', "%$q%")))->orderBy('name')->get();
        return view('monitor-area', compact('area', 'equipment'));
    }

    public function monitorDetail(Request $request, int $id)
    {
        $equipment = $this->record('equipment', $id);
        $area = $this->record('area', $equipment->parent_id);
        $parameters = DB::table('catalog')->where('kind', 'parameter')->where('parent_id', $id)->where('active', true)->orderBy('name')->get();
        $parameter = $parameters->firstWhere('id', $request->integer('parameter')) ?? $parameters->first();
        $readings = DB::table('readings')->where('equipment_id', $id)->where('parameter_id', $parameter?->id)
            ->latest('recorded_at')->limit(24)->get();
        return view('monitor-detail', compact('equipment', 'area', 'parameters', 'parameter', 'readings'));
    }

    public function readingSave(Request $request, int $id)
    {
        $equipment = $this->record('equipment', $id);
        abort_unless($equipment->active, 422);
        $data = $request->validate([
            'parameter_id' => ['required', $this->catalogRule('parameter')->where('parent_id', $id)],
            'value' => 'required|numeric|between:-9999999999,9999999999', 'recorded_at' => 'required|date_format:Y-m-d\TH:i|before_or_equal:now',
        ]);
        $data['recorded_at'] = CarbonImmutable::parse($data['recorded_at'])->format('Y-m-d H:i:s');
        $count = DB::table('readings')->insertOrIgnore($data + ['equipment_id' => $id]);
        if (!$count) {
            return back()->withErrors(['recorded_at' => 'Pembacaan untuk parameter dan waktu ini sudah tercatat.'])->withInput();
        }
        return redirect()->route('monitor.detail', ['id' => $id, 'parameter' => $data['parameter_id']])
            ->with('success', 'Pembacaan disimpan.');
    }
}
