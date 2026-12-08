@extends('layout')
@php($title = $kind === 'pm' ? 'Jadwal Preventive Maintenance' : 'Jadwal Work Order')
@section('title', $title)
@section('section', $kind === 'pm' ? 'Preventive Maintenance' : 'Jadwal Work Order')
@section('content')
<div class="page-heading">
    <div><h1>{{ $title }}</h1><p>{{ $kind === 'pm' ? 'Tinjau rencana pemeliharaan dan jadwal inspeksi berkala.' : 'Rencanakan inspeksi dan jadikan jadwal sebagai work order.' }}</p></div>
    @if(auth()->user()->role === 'Admin')<a class="button primary" href="{{ route('plans.create', $kind) }}"><i data-lucide="plus"></i> Buat Jadwal</a>@endif
</div>
<section class="panel">
    <div class="panel-heading panel-toolbar"><div><h2>Daftar Jadwal</h2><p>{{ $rows->total() }} jadwal ditemukan.</p></div><x-search placeholder="Cari jadwal atau lokasi…" /></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Daftar jadwal"><table>
    <thead><tr><th>Jadwal</th><th>{{ $kind === 'pm' ? 'Peralatan / Template' : 'Area' }}</th><th>Operator</th><th>Tanggal</th><th>Status</th>@if(auth()->user()->role === 'Admin')<th>Aksi</th>@endif</tr></thead>
    <tbody>@forelse($rows as $row)
        <tr><td>@if($kind === 'pm')<a class="table-title" href="{{ route('pm.show', $row->id) }}">{{ $row->title }}</a>@else<span class="table-title">{{ $row->title }}</span>@endif<small class="table-code">{{ $row->frequency }}</small></td><td>{{ $row->target }}@if($row->template)<small class="table-code">{{ $row->template }}</small>@endif</td><td>{{ $row->operator }}</td>
        <td>{{ \Carbon\Carbon::parse($row->due_date)->locale('id')->translatedFormat('d M Y') }}</td><td><x-badge :value="$row->status" /></td>
        @if(auth()->user()->role === 'Admin')
        <td>@if(in_array($row->status, ['Terjadwal', 'Dibatalkan']))
        <form class="button-row" method="post" action="{{ route('plans.status', [$kind, $row->id]) }}">
            @csrf @method('PATCH')
            @if($row->status === 'Dibatalkan')<button class="button secondary small" name="action" value="restore">Aktifkan</button>
            @else
                @if($kind === 'pm')<a class="button secondary small" href="{{ route('pm.show', $row->id) }}">Checklist</a>@else<button class="button secondary small" name="action" value="generate">Buat WO</button>@endif
                <button class="button quiet small" name="action" value="cancel">Batalkan</button>
            @endif
        </form>
        @else<span class="muted">—</span>@endif</td>
        @endif</tr>
    @empty<tr><td colspan="6" class="empty">Belum ada jadwal yang cocok.</td></tr>@endforelse</tbody>
    </table></div>
    <x-pages :rows="$rows" />
</section>
@endsection
