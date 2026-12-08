@extends('layout')
@section('title', 'Pengguna')
@section('section', 'Pengguna')
@section('content')
<div class="page-heading"><div><h1>Pengguna</h1><p>Kelola akun dan peran tim engineering.</p></div><a class="button primary" href="{{ route('users.create') }}"><i data-lucide="plus"></i> Tambah Pengguna</a></div>
<section class="panel">
    <div class="panel-heading panel-toolbar"><div><h2>Daftar Pengguna</h2><p>{{ $rows->total() }} akun ditemukan.</p></div><x-search placeholder="Cari nama, akun, atau email…" /></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pengguna"><table>
        <thead><tr><th>Nama</th><th>Nama pengguna</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>@forelse($rows as $row)
        <tr><td class="table-title"><span class="mini-avatar">{{ mb_substr($row->name, 0, 1) }}</span>{{ $row->name }}</td><td>{{ $row->username }}</td><td>{{ $row->email }}</td><td>{{ $row->role }}</td><td><x-badge :value="$row->active ? 'Aktif' : 'Nonaktif'" /></td><td><a class="icon-button table-action" href="{{ route('users.edit', $row->id) }}" aria-label="Edit {{ $row->name }}" title="Edit"><i data-lucide="pencil"></i></a></td></tr>
        @empty<tr><td colspan="6" class="empty">Belum ada pengguna yang cocok.</td></tr>@endforelse</tbody>
    </table></div>
    <x-pages :rows="$rows" />
</section>
@endsection
