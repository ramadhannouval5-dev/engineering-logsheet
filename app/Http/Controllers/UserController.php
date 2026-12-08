<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Controllers\Concerns\QueriesCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    use AuthorizesRoles;
    use QueriesCatalog;

    public function index(Request $request): View
    {
        $this->authorizeAdmin();

        $q = $this->searchTerm($request);

        $rows = DB::table('users')
            ->when($q !== '', fn ($query) => $query->where(fn ($where) => $where
                ->where('name', 'like', "%$q%")
                ->orWhere('username', 'like', "%$q%")
                ->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('users', compact('rows'));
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

    private function form(?int $id = null): View
    {
        $this->authorizeAdmin();

        $row = $id ? (DB::table('users')->find($id) ?? abort(404)) : null;

        return view('user-form', compact('row'));
    }

    private function save(Request $request, ?int $id = null): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($id) {
            abort_unless(DB::table('users')->where('id', $id)->exists(), 404);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => ['required', 'alpha_dash:ascii', 'max:50', Rule::unique('users')->ignore($id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::in(['Admin', 'Operator'])],
            'active' => 'required|boolean',
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:10', 'max:72'],
        ]);

        // An admin must not lock themselves out.
        if ($id === Auth::id() && (! $data['active'] || $data['role'] !== 'Admin')) {
            return back()
                ->withErrors(['role' => 'Akun admin yang sedang digunakan harus tetap aktif.'])
                ->withInput();
        }

        if (! empty($data['password'])) {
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
}
