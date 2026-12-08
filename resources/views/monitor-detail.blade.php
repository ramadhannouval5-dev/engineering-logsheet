@extends('layout')
@section('title', $equipment->name)
@section('section', 'Monitoring')
@section('content')
<div class="page-heading"><div><span class="eyebrow">{{ $equipment->code }}</span><h1>{{ $equipment->name }}</h1><p>{{ $area->name }} @if($equipment->note) · {{ $equipment->note }} @endif</p></div><a class="button secondary" href="{{ route('monitor.area', $area->id) }}">Kembali ke Area</a></div>
@if($parameter)
<section class="panel">
    <div class="panel-heading panel-toolbar"><div><h2>Tren {{ $parameter->name }}</h2><p>Maksimal 24 pembacaan terakhir.</p></div>
    <form class="search-form" method="get"><label class="sr-only" for="parameter-filter">Parameter</label><select class="select" name="parameter" id="parameter-filter">@foreach($parameters as $choice)<option value="{{ $choice->id }}" @selected($choice->id === $parameter->id)>{{ $choice->name }}</option>@endforeach</select><button class="button secondary" type="submit">Tampilkan</button></form></div>
    @if($readings->isNotEmpty())
    <div class="reading-summary">
        <div><small>Nilai terakhir</small><strong>{{ $readings->first()->value }} {{ $parameter->note }}</strong></div>
        <div><small>Minimum</small><strong>{{ $readings->min('value') }} {{ $parameter->note }}</strong></div>
        <div><small>Maksimum</small><strong>{{ $readings->max('value') }} {{ $parameter->note }}</strong></div>
        <div><small>Rata-rata</small><strong>{{ round($readings->avg('value'), 2) }} {{ $parameter->note }}</strong></div>
    </div>
    <div class="reading-chart"><canvas id="reading-trend" role="img" aria-label="Grafik tren {{ $parameter->name }}. Nilai lengkap tersedia di tabel riwayat." data-values="{{ $readings->reverse()->pluck('value')->values()->toJson() }}" data-labels="{{ $readings->reverse()->pluck('recorded_at')->map(fn($date) => \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('d M'))->values()->toJson() }}"></canvas></div>
    @else<div class="empty">Belum ada pembacaan untuk parameter ini.</div>@endif
</section>
@if($equipment->active)
<form method="post" action="{{ route('monitor.reading', $equipment->id) }}" class="panel form-panel">
    @csrf
    <div class="panel-heading"><h2>Catat Pembacaan</h2></div>
    <div class="form-grid three">
        <x-field name="parameter_id" label="Parameter"><select name="parameter_id" required>@foreach($parameters as $choice)<option value="{{ $choice->id }}" @selected((string) old('parameter_id', $parameter->id) === (string) $choice->id)>{{ $choice->name }}{{ $choice->note ? ' · '.$choice->note : '' }}</option>@endforeach</select></x-field>
        <x-field name="value" label="Nilai"><input name="value" type="number" step="0.01" required value="{{ old('value') }}"></x-field>
        <x-field name="recorded_at" label="Waktu pembacaan (WIB)"><input name="recorded_at" type="datetime-local" required value="{{ old('recorded_at', now()->format('Y-m-d\TH:i')) }}"></x-field>
    </div>
    <div class="form-footer"><button type="submit" class="button primary"><i data-lucide="save"></i> Simpan Pembacaan</button></div>
</form>
@endif
<section class="panel"><div class="panel-heading"><h2>Riwayat Pembacaan</h2></div>
<div class="table-scroll" tabindex="0" role="region" aria-label="Riwayat pembacaan"><table><thead><tr><th>Waktu (WIB)</th><th>Nilai</th></tr></thead><tbody>
@forelse($readings as $reading)<tr><td>{{ \Carbon\Carbon::parse($reading->recorded_at)->locale('id')->translatedFormat('d M Y, H:i') }}</td><td class="table-title">{{ $reading->value }} {{ $parameter->note }}</td></tr>
@empty<tr><td colspan="2" class="empty">Belum ada pembacaan.</td></tr>@endforelse
</tbody></table></div></section>
@else
    <section class="panel"><div class="empty">Belum ada parameter aktif untuk peralatan ini.</div></section>
@endif
@endsection
