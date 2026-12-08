<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Logsheet;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

trait QueriesWorkOrders
{
    /** Work orders visible to the current user, joined with area and operator names. */
    protected function workOrderQuery(): Builder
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

    protected function findWorkOrder(int $id): object
    {
        return $this->workOrderQuery()->where('j.id', $id)->first() ?? abort(404);
    }

    /** Work order query narrowed by the list/report filter form. */
    protected function filteredWorkOrders(Request $request): Builder
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(Logsheet::STATUSES)],
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'late' => 'nullable|in:1',
            'operator' => 'nullable|integer',
        ]);

        $query = $this->workOrderQuery();

        $q = trim($filters['q'] ?? '');
        if ($q !== '') {
            $query->where(fn ($where) => $where
                ->where('j.code', 'like', "%$q%")
                ->orWhere('j.title', 'like', "%$q%")
                ->orWhere('a.name', 'like', "%$q%")
                ->orWhere('u.name', 'like', "%$q%"));
        }

        foreach (['status' => 'status', 'operator' => 'operator_id'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->where("j.$column", $filters[$filter]);
            }
        }

        if (! empty($filters['from'])) {
            $query->where('j.due_date', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->where('j.due_date', '<=', $filters['to']);
        }

        if (! empty($filters['late'])) {
            $this->onlyLate($query);
        }

        return $query;
    }

    /** Restrict to open work orders whose due date has passed. */
    protected function onlyLate(Builder $query): Builder
    {
        return $query
            ->where('j.due_date', '<', today()->toDateString())
            ->whereNotIn('j.status', Logsheet::CLOSED);
    }

    /** Append an entry to the work order status history. */
    protected function recordWorkOrderEvent(int $id, string $status): void
    {
        DB::table('job_events')->insert([
            'job_id' => $id,
            'status' => $status,
            'actor' => Auth::user()->name,
            'created_at' => now(),
        ]);
    }
}
