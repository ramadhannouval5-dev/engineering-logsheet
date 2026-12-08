@extends('layout')
@section('title', $job->code)
@section('section', 'Work Order')
@section('content')
<div class="page-heading">
    <div><span class="eyebrow">{{ $job->code }}</span><h1>{{ $job->title }}</h1><p>{{ $job->area }} · {{ $job->operator }}</p></div>
    <div class="button-row"><a class="button secondary" href="{{ route('jobs') }}">Daftar Work Order</a>@if(auth()->user()->role === 'Admin')<a class="button primary" href="{{ route('jobs.edit', $job->id) }}"><i data-lucide="pencil"></i> Edit</a>@endif</div>
</div>
<div class="detail-grid">
<section class="panel">
    <div class="panel-heading"><h2>Informasi Work Order</h2><x-badge :value="$job->status" /></div>
    <dl class="detail-list"><div><dt>Area</dt><dd>{{ $job->area }}</dd></div><div><dt>Operator</dt><dd>{{ $job->operator }}</dd></div><div><dt>Tenggat</dt><dd>{{ \Carbon\Carbon::parse($job->due_date)->locale('id')->translatedFormat('d F Y') }}</dd></div><div><dt>Prioritas</dt><dd><x-badge :value="$job->priority" /></dd></div><div class="wide"><dt>Catatan</dt><dd class="multiline">{{ $job->notes ?: 'Belum ada catatan.' }}</dd></div></dl>
    @if(count($next))
    @php($labels = ['Ditugaskan' => 'Tugaskan', 'Dalam Proses' => 'Mulai Pekerjaan', 'Menunggu Persetujuan' => 'Ajukan Persetujuan', 'Disetujui' => 'Setujui', 'Ditolak' => 'Tolak', 'Selesai' => 'Tandai Selesai'])
    <form class="form-footer button-row" method="post" action="{{ route('jobs.status', $job->id) }}">
        @csrf @method('PATCH')
        @foreach($next as $status)<button class="button {{ $status === 'Ditolak' ? 'danger' : 'primary' }}" type="submit" name="status" value="{{ $status }}">{{ $labels[$status] }}</button>@endforeach
    </form>
    @endif
</section>
<section class="panel"><div class="panel-heading"><h2>Riwayat Status</h2></div>
    <ol class="timeline">@forelse($events as $event)<li><strong>{{ $event->status }}</strong><span>{{ $event->actor }} · {{ \Carbon\Carbon::parse($event->created_at)->locale('id')->translatedFormat('d M Y, H:i') }}</span></li>@empty<li>Belum ada riwayat.</li>@endforelse</ol>
</section>
</div>
@endsection
