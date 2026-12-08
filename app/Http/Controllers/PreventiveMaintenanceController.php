<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Viewing and completing the checklist of a single preventive maintenance schedule.
 */
class PreventiveMaintenanceController extends Controller
{
    use AuthorizesRoles;

    public function show(int $id): View
    {
        $plan = $this->findPlan($id);
        $steps = $this->checklistSteps($plan);

        return view('pm-detail', compact('plan', 'steps'));
    }

    public function complete(Request $request, int $id): RedirectResponse
    {
        $plan = $this->findPlan($id);
        $steps = $this->checklistSteps($plan);

        $data = $request->validate([
            'checked' => ['required', 'array', 'size:'.count($steps)],
            'checked.*' => ['required', 'integer', 'distinct', Rule::in(array_keys($steps))],
            'completion_notes' => 'nullable|string|max:2000',
        ], [
            'checked.required' => 'Centang seluruh langkah pemeriksaan.',
            'checked.size' => 'Centang seluruh langkah pemeriksaan.',
        ]);

        $changed = DB::table('plans')
            ->where('id', $id)
            ->where('status', 'Terjadwal')
            ->update([
                'status' => 'Selesai',
                'checklist' => implode("\n", $steps),
                'completion_notes' => $data['completion_notes'] ?? null,
                'updated_at' => now(),
            ]);

        return $changed
            ? back()->with('success', 'Checklist disimpan dan jadwal ditandai selesai.')
            : back()->with('notice', 'Status jadwal sudah berubah.');
    }

    /** PM schedule with equipment, area, tower, operator and template names. */
    private function findPlan(int $id): object
    {
        return DB::table('plans as p')
            ->join('catalog as e', 'e.id', '=', 'p.target_id')
            ->join('catalog as a', 'a.id', '=', 'e.parent_id')
            ->join('catalog as t', 't.id', '=', 'a.parent_id')
            ->join('users as u', 'u.id', '=', 'p.operator_id')
            ->join('catalog as c', 'c.id', '=', 'p.template_id')
            ->where('p.kind', 'pm')
            ->where('p.id', $id)
            ->when($this->isOperator(), fn ($query) => $query->where('p.operator_id', Auth::id()))
            ->select(
                'p.*',
                'e.name as equipment',
                'a.name as area',
                't.name as tower',
                'u.name as operator',
                'c.name as template',
                'c.checklist as current_checklist',
            )
            ->first() ?? abort(404);
    }

    /** @return list<string> */
    private function checklistSteps(object $plan): array
    {
        return preg_split('/\R/', trim($plan->checklist ?? $plan->current_checklist), -1, PREG_SPLIT_NO_EMPTY);
    }
}
