<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\QueriesCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Equipment parameter monitoring: area -> equipment -> reading history.
 */
class MonitoringController extends Controller
{
    use QueriesCatalog;

    public function index(Request $request): View
    {
        $q = $this->searchTerm($request);

        $areas = DB::table('catalog as a')
            ->where('a.kind', 'area')
            ->where('a.active', true)
            ->leftJoin('catalog as e', fn ($join) => $join
                ->on('e.parent_id', '=', 'a.id')
                ->where('e.kind', 'equipment')
                ->where('e.active', true))
            ->when($q !== '', fn ($query) => $query->where(fn ($where) => $where
                ->where('a.name', 'like', "%$q%")
                ->orWhere('a.code', 'like', "%$q%")))
            ->select('a.id', 'a.name', 'a.code', 'a.note')
            ->selectRaw('count(e.id) as total')
            ->groupBy('a.id', 'a.name', 'a.code', 'a.note')
            ->orderBy('a.name')
            ->get();

        $total = DB::table('catalog')->where('kind', 'equipment')->where('active', true)->count();

        $withData = DB::table('readings as r')
            ->join('catalog as e', 'e.id', '=', 'r.equipment_id')
            ->where('e.active', true)
            ->distinct()
            ->count('r.equipment_id');

        return view('monitor', compact('areas', 'total', 'withData'));
    }

    public function area(Request $request, int $id): View
    {
        $area = $this->findCatalog('area', $id);
        $q = $this->searchTerm($request);

        $equipment = DB::table('catalog')
            ->where('kind', 'equipment')
            ->where('parent_id', $id)
            ->where('active', true)
            ->when($q !== '', fn ($query) => $query->where(fn ($where) => $where
                ->where('name', 'like', "%$q%")
                ->orWhere('code', 'like', "%$q%")))
            ->orderBy('name')
            ->get();

        return view('monitor-area', compact('area', 'equipment'));
    }

    public function equipment(Request $request, int $id): View
    {
        $equipment = $this->findCatalog('equipment', $id);
        $area = $this->findCatalog('area', $equipment->parent_id);

        $parameters = DB::table('catalog')
            ->where('kind', 'parameter')
            ->where('parent_id', $id)
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $parameter = $parameters->firstWhere('id', $request->integer('parameter')) ?? $parameters->first();

        $readings = DB::table('readings')
            ->where('equipment_id', $id)
            ->where('parameter_id', $parameter?->id)
            ->latest('recorded_at')
            ->limit(24)
            ->get();

        return view('monitor-detail', compact('equipment', 'area', 'parameters', 'parameter', 'readings'));
    }

    public function storeReading(Request $request, int $id): RedirectResponse
    {
        $equipment = $this->findCatalog('equipment', $id);
        abort_unless($equipment->active, 422);

        $data = $request->validate([
            'parameter_id' => ['required', $this->activeCatalogRule('parameter')->where('parent_id', $id)],
            'value' => 'required|numeric|between:-9999999999,9999999999',
            'recorded_at' => 'required|date_format:Y-m-d\TH:i|before_or_equal:now',
        ]);

        $data['recorded_at'] = CarbonImmutable::parse($data['recorded_at'])->format('Y-m-d H:i:s');

        $inserted = DB::table('readings')->insertOrIgnore($data + ['equipment_id' => $id]);

        if (! $inserted) {
            return back()
                ->withErrors(['recorded_at' => 'Pembacaan untuk parameter dan waktu ini sudah tercatat.'])
                ->withInput();
        }

        return redirect()
            ->route('monitor.detail', ['id' => $id, 'parameter' => $data['parameter_id']])
            ->with('success', 'Pembacaan disimpan.');
    }
}
