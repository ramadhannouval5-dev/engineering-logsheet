@extends('layout')
@section('title', $title)
@section('section', str_ends_with($kind, '-pm') ? 'Preventive Maintenance' : 'Data Master')
@section('content')
<div class="page-heading">
    <div><h1>{{ $title }}</h1><p>Kelola data {{ mb_strtolower($title) }} untuk operasional engineering.</p></div>
    @if(auth()->user()->role === 'Admin')<a class="button primary" href="{{ route('catalog.create', $kind) }}"><i data-lucide="plus"></i> Tambah {{ $title }}</a>@endif
</div>
<section class="panel">
    <div class="panel-heading panel-toolbar"><div><h2>Daftar {{ $title }}</h2><p>{{ $rows->total() }} data ditemukan.</p></div><x-search /></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar {{ $title }}">
    <table>
        <thead><tr><th>Kode</th><th>Nama</th>@if($parent)<th>{{ \App\Support\Logsheet::CATALOG[$parent][0] }}</th>@endif<th>{{ $noteLabel }}</th>@if($kind === 'template-pm')<th>Checklist</th>@endif<th>Status</th>@if(auth()->user()->role === 'Admin')<th>Aksi</th>@endif</tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr><td class="table-code">{{ $row->code }}</td><td class="table-title">{{ $row->name }}</td>@if($parent)<td>{{ $row->parent ?? '—' }}</td>@endif<td>{{ $row->note ?? '—' }}</td>
            @if($kind === 'template-pm')<td><details class="table-details"><summary>{{ count(preg_split('/\R/', trim($row->checklist), -1, PREG_SPLIT_NO_EMPTY)) }} item</summary><div class="multiline">{{ $row->checklist }}</div></details></td>@endif
            <td><x-badge :value="$row->active ? 'Aktif' : 'Nonaktif'" /></td>
            @if(auth()->user()->role === 'Admin')
            <td><div class="button-row"><a class="icon-button table-action" href="{{ route('catalog.edit', [$kind, $row->id]) }}" aria-label="Edit {{ $row->name }}" title="Edit"><i data-lucide="pencil"></i></a>
            <form method="post" action="{{ route('catalog.delete', [$kind, $row->id]) }}" data-confirm="Hapus data ini?">@csrf @method('DELETE')<button type="submit" class="icon-button table-action delete-action" aria-label="Hapus {{ $row->name }}" title="Hapus"><i data-lucide="trash-2"></i></button></form></div></td>
            @endif</tr>
        @empty
            <tr><td colspan="{{ 4 + (int) (bool) $parent + (int) ($kind === 'template-pm') + (int) (auth()->user()->role === 'Admin') }}" class="empty">Belum ada data yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <x-pages :rows="$rows" />
</section>
@if($kind === 'template-pm' && auth()->user()->role === 'Admin')
<section class="panel">
    <div class="panel-heading"><div><h2>Template Rujukan</h2><p>Salin rujukan ke daftar template lokal untuk menyesuaikan checklist.</p></div></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Template rujukan"><table>
        <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Aksi</th></tr></thead>
        <tbody>@foreach(\App\Support\Logsheet::PM_REFERENCES as $code => [$name, $category])
        <tr><td class="table-code">{{ $code }}</td><td class="table-title">{{ $name }}</td><td>{{ $category }}</td>
            <td><form method="post" action="{{ route('template.copy', $code) }}">@csrf<button class="button secondary small" type="submit">Salin Template</button></form></td></tr>
        @endforeach</tbody>
    </table></div>
</section>
@endif
@endsection
