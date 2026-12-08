<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Controllers\Concerns\QueriesCatalog;
use App\Support\Logsheet;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master data (divisi, area, peralatan, parameter, PM templates, ...) stored in the `catalog` table.
 */
class CatalogController extends Controller
{
    use AuthorizesRoles;
    use QueriesCatalog;

    public function index(Request $request, string $kind): View
    {
        [$title, $parent, $noteLabel] = $this->catalogDefinition($kind);
        $q = $this->searchTerm($request);

        $query = DB::table('catalog as c')
            ->leftJoin('catalog as p', 'p.id', '=', 'c.parent_id')
            ->where('c.kind', $kind)
            ->select('c.*', 'p.name as parent');

        if ($q !== '') {
            $query->where(fn ($where) => $where
                ->where('c.name', 'like', "%$q%")
                ->orWhere('c.code', 'like', "%$q%")
                ->orWhere('p.name', 'like', "%$q%"));
        }

        $rows = $query->orderBy('c.code')->paginate(12)->withQueryString();

        return view('catalog', compact('kind', 'title', 'parent', 'noteLabel', 'rows'));
    }

    public function create(string $kind): View
    {
        return $this->form($kind);
    }

    public function edit(string $kind, int $id): View
    {
        return $this->form($kind, $id);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        return $this->save($request, $kind);
    }

    public function update(Request $request, string $kind, int $id): RedirectResponse
    {
        return $this->save($request, $kind, $id);
    }

    public function destroy(string $kind, int $id): RedirectResponse
    {
        $this->authorizeAdmin();
        $this->catalogDefinition($kind);
        $this->findCatalog($kind, $id);

        try {
            DB::table('catalog')->where('id', $id)->delete();
        } catch (QueryException $exception) {
            // SQLSTATE class 23 = integrity constraint violation (record still referenced).
            if (! str_starts_with((string) $exception->getCode(), '23')) {
                throw $exception;
            }

            return back()->with('notice', 'Data masih digunakan. Ubah status menjadi Nonaktif untuk mengarsipkannya.');
        }

        return back()->with('success', 'Data master dihapus.');
    }

    /** Copy one of the built-in PM reference templates into the editable catalog. */
    public function copyReference(string $code): RedirectResponse
    {
        $this->authorizeAdmin();

        [$name, $category, $checklist] = Logsheet::PM_REFERENCES[$code] ?? abort(404);

        $inserted = DB::table('catalog')->insertOrIgnore([
            'kind' => 'template-pm',
            'code' => $code,
            'name' => $name,
            'note' => $category,
            'checklist' => $checklist,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $redirect = redirect()->route('catalog', 'template-pm');

        return $inserted
            ? $redirect->with('success', 'Template disalin. Template lokal sekarang bisa diedit.')
            : $redirect->with('notice', 'Template dengan kode ini sudah tersedia.');
    }

    private function form(string $kind, ?int $id = null): View
    {
        $this->authorizeAdmin();

        [$title, $parent, $noteLabel] = $this->catalogDefinition($kind);
        $row = $id ? $this->findCatalog($kind, $id) : null;
        $choices = $parent ? $this->catalogChoices($parent, $row?->parent_id) : collect();

        return view('catalog-form', compact('kind', 'title', 'parent', 'noteLabel', 'choices', 'row'));
    }

    private function save(Request $request, string $kind, ?int $id = null): RedirectResponse
    {
        $this->authorizeAdmin();

        [, $parent] = $this->catalogDefinition($kind);
        $existing = $id ? $this->findCatalog($kind, $id) : null;

        $request->merge(['code' => Str::upper(trim($request->string('code')->toString()))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('catalog')->where('kind', $kind)->ignore($id)],
            'name' => 'required|string|max:150',
            'note' => 'nullable|string|max:255',
            'active' => 'required|boolean',
            'parent_id' => $parent ? ['required', $this->activeCatalogRule($parent, $existing?->parent_id)] : 'prohibited',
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
}
