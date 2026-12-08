@extends('layout')
@section('title', 'Monitoring Gedung')
@section('section', 'Monitoring')
@section('content')
<div class="page-heading"><div><h1>Monitoring Gedung</h1><p>Temukan peralatan berdasarkan area dan lihat riwayat pembacaan parameter.</p></div></div>
<div class="stat-grid three">
    @foreach([['cpu', 'violet', 'Peralatan aktif', $total], ['activity', 'green', 'Sudah memiliki pembacaan', $withData], ['circle-alert', 'amber', 'Belum memiliki pembacaan', $total - $withData]] as [$icon, $tone, $label, $value])
    <div class="stat-card"><span class="stat-icon tone-{{ $tone }}"><i data-lucide="{{ $icon }}"></i></span><span class="stat-label">{{ $label }}</span><strong>{{ $value }}</strong></div>
    @endforeach
</div>
<section class="panel">
    <div class="panel-heading panel-toolbar"><div><h2>Area Monitoring</h2><p>{{ $areas->count() }} area ditemukan.</p></div><x-search placeholder="Cari area…" /></div>
    <div class="monitor-grid">
    @forelse($areas as $area)
        <article class="monitor-card"><span class="stat-icon tone-violet"><i data-lucide="map-pin"></i></span><small class="table-code">{{ $area->code }}</small><h3>{{ $area->name }}</h3><p>{{ $area->note ?? '—' }} · {{ $area->total }} peralatan</p><a class="button secondary small" href="{{ route('monitor.area', $area->id) }}">Buka Area</a></article>
    @empty<div class="empty">Tidak ada area yang cocok.</div>@endforelse
    </div>
</section>
@endsection
