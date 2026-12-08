<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\QueriesWorkOrders;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use QueriesWorkOrders;

    public function __invoke(): View
    {
        $jobs = $this->workOrderQuery();

        $counts = (clone $jobs)->reorder()
            ->select('j.status', DB::raw('count(*) as total'))
            ->groupBy('j.status')
            ->pluck('total', 'status');

        $late = $this->onlyLate(clone $jobs)->orderBy('j.due_date')->limit(3)->get();
        $lateCount = $this->onlyLate(clone $jobs)->count();
        $recent = (clone $jobs)->latest('j.created_at')->latest('j.id')->limit(5)->get();

        $months = collect(range(5, 0))->map(function (int $offset) use ($jobs) {
            $month = now()->startOfMonth()->subMonthsNoOverflow($offset);
            $query = (clone $jobs)->whereBetween('j.created_at', [$month, $month->copy()->endOfMonth()]);

            return [
                'label' => $month->locale('id')->translatedFormat('M'),
                'total' => (clone $query)->count(),
                'closed' => $query->whereIn('j.status', ['Selesai', 'Disetujui'])->count(),
            ];
        });

        return view('dashboard', compact('counts', 'late', 'lateCount', 'recent', 'months'));
    }
}
