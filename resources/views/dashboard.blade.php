@extends('layout')

@section('content')
<div class="page-heading dashboard-heading">
    <div><h1>Dashboard Engineering</h1><p>Pantau pekerjaan, persetujuan, dan kondisi operasional gedung.</p></div>
    @if(auth()->user()->role === 'Admin')<a class="button primary" href="{{ route('jobs.create') }}"><i data-lucide="plus"></i> Buat Work Order</a>@endif
</div>

@php
    $stats = [
        ['clipboard-list', 'violet', 'Total Work Order', $counts->sum(), 'Semua pekerjaan tercatat', route('jobs')],
        ['loader-circle', 'blue', 'Dalam Proses', $counts->get('Dalam Proses', 0), 'Sedang dikerjakan oleh tim', route('jobs', ['status' => 'Dalam Proses'])],
        ['hourglass', 'amber', 'Menunggu Persetujuan', $counts->get('Menunggu Persetujuan', 0), 'Perlu ditinjau', route('jobs', ['status' => 'Menunggu Persetujuan'])],
        ['circle-alert', 'red', 'Terlambat', $lateCount, 'Melewati tenggat', route('jobs', ['late' => 1])],
    ];
@endphp
<div class="stat-grid">
    @foreach($stats as [$icon, $tone, $label, $value, $caption, $href])
    <a class="stat-card" href="{{ $href }}">
        <span class="stat-icon tone-{{ $tone }}"><i data-lucide="{{ $icon }}"></i></span>
        <span class="stat-label">{{ $label }}</span>
        <strong>{{ $value }}</strong>
        <small>{{ $caption }}</small>
    </a>
    @endforeach
</div>

<div class="dashboard-panels">
    <section class="panel trend-panel">
        <div class="panel-heading"><div><h2>Tren Work Order</h2><p>Pekerjaan yang dicatat dalam 6 bulan terakhir.</p></div><span class="period"><i data-lucide="calendar-days"></i> 6 bulan</span></div>
        @php
            $step = max(1, (int) ceil($months->max('total') / 4));
            $max = $step * 4;
        @endphp
        <div class="bar-chart" role="img" aria-label="@foreach($months as $month){{ $month['label'] }}: {{ $month['total'] }} tercatat, {{ $month['closed'] }} selesai atau disetujui. @endforeach">
            <div class="chart-ticks" aria-hidden="true">@foreach(range(4, 0) as $tick)<span>{{ $step * $tick }}</span>@endforeach</div>
            <div class="chart-inner" aria-hidden="true">
                <div class="grid-lines">@for($i = 0; $i < 5; $i++)<span></span>@endfor</div>
                <div class="bars">
                    @foreach($months as $month)
                    <div class="bar-group"><span title="{{ $month['total'] }} tercatat" style="--bar-size:{{ 100 * $month['total'] / $max }}%"></span><span title="{{ $month['closed'] }} selesai / disetujui" style="--bar-size:{{ 100 * $month['closed'] / $max }}%"></span></div>
                    @endforeach
                </div>
                <div class="chart-months">@foreach($months as $month)<span>{{ ucfirst($month['label']) }}</span>@endforeach</div>
            </div>
        </div>
        <div class="chart-legend"><span><b></b> Work order tercatat</span><span><b></b> Selesai / disetujui</span></div>
    </section>
    <section class="panel attention-panel">
        <div class="panel-heading"><div><h2>Perlu Perhatian</h2><p>Work order yang sudah melewati tenggat.</p></div><span class="stat-icon tone-red"><i data-lucide="bell-ring"></i></span></div>
        <div class="attention-list">
            @forelse($late as $job)
            <a href="{{ route('jobs.show', $job->id) }}">
                <div><small>{{ $job->code }}</small><strong>{{ $job->title }}</strong><span>{{ $job->area }}</span></div>
                <span class="late-label">{{ (int) \Carbon\Carbon::parse($job->due_date)->diffInDays(today()) }} hari</span>
            </a>
            @empty
            <div class="empty">Tidak ada work order terlambat.</div>
            @endforelse
        </div>
        <div class="attention-footer"><a class="text-link" href="{{ route('jobs', ['late' => 1]) }}">Lihat work order terlambat</a></div>
    </section>
</div>

<section class="panel recent-panel">
    <div class="panel-heading"><div><h2>Work Order Terbaru</h2><p>Pekerjaan yang terakhir dicatat oleh tim.</p></div><a class="button secondary small" href="{{ route('jobs') }}">Lihat Semua</a></div>
    <x-job-table :rows="$recent" />
</section>
@endsection
