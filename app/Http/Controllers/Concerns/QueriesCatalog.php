<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Logsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

trait QueriesCatalog
{
    /** @return array{0: string, 1: ?string, 2: string} [title, parent kind, note label] */
    protected function catalogDefinition(string $kind): array
    {
        return Logsheet::CATALOG[$kind] ?? abort(404);
    }

    protected function findCatalog(string $kind, int $id): object
    {
        return DB::table('catalog')->where('kind', $kind)->where('id', $id)->first() ?? abort(404);
    }

    /** Active catalog entries of a kind, plus the currently selected one even if inactive. */
    protected function catalogChoices(string $kind, ?int $include = null): Collection
    {
        return DB::table('catalog')
            ->where('kind', $kind)
            ->where(fn ($query) => $query->where('active', true)->orWhere('id', $include))
            ->orderBy('name')
            ->get();
    }

    /** Active users, plus the currently selected one even if inactive. */
    protected function operatorChoices(?int $include = null): Collection
    {
        return DB::table('users')
            ->where(fn ($query) => $query->where('active', true)->orWhere('id', $include))
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    protected function activeCatalogRule(string $kind, ?int $include = null): Exists
    {
        return Rule::exists('catalog', 'id')->where(fn ($query) => $query
            ->where('kind', $kind)
            ->where(fn ($active) => $active->where('active', true)->orWhere('id', $include)));
    }

    protected function activeOperatorRule(?int $include = null): Exists
    {
        return Rule::exists('users', 'id')
            ->where(fn ($query) => $query->where('active', true)->orWhere('id', $include));
    }

    /** Validated, trimmed `q` search term (empty string when absent). */
    protected function searchTerm(Request $request): string
    {
        return trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
    }
}
