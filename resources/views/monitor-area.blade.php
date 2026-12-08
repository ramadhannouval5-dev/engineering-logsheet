@extends('layout')
@section('title', $area->name)
@section('section', 'Monitoring')
@section('content')
<div class="page-heading"><div><h1>{{ $area->name }}</h1><p>{{ $area->code }} · {{ $area->note ?? 'Area monitoring' }}</p></div><a class="button secondary" href="{{ route('monitor') }}">Semua Area</a></div>
<section class="panel">
    <div class="panel-heading panel-toolbar"><div><h2>Peralatan</h2><p>{{ $equipment->count() }} peralatan ditemukan.</p></div><x-search placeholder="Cari peralatan…" /></div>
    <div class="monitor-grid">
    @forelse($equipment as $item)
        <article class="monitor-card"><span class="stat-icon tone-blue"><i data-lucide="cpu"></i></span><small class="table-code">{{ $item->code }}</small><h3>{{ $item->name }}</h3><p>{{ $item->note ?? 'Peralatan monitoring' }}</p><a class="button secondary small" href="{{ route('monitor.detail', $item->id) }}">Lihat Riwayat</a></article>
    @empty<div class="empty">Belum ada peralatan yang cocok di area ini.</div>@endforelse
    </div>
</section>
@endsection
