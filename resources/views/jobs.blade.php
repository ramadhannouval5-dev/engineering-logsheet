@extends('layout')
@section('title', $report ? 'Laporan Work Order' : 'Work Order')
@section('section', $report ? 'Laporan' : 'Work Order')
@section('content')
<div class="page-heading">
    <div><h1>{{ $report ? 'Laporan Work Order' : 'Work Order' }}</h1><p>{{ $report ? 'Tinjau penyelesaian pekerjaan dan unduh hasil sesuai filter.' : 'Temukan pekerjaan, periksa tenggat, dan tindak lanjuti statusnya.' }}</p></div>
    @if($report)
        <a class="button primary" href="{{ route('report.export', request()->only(['q', 'status', 'from', 'to', 'operator', 'late'])) }}"><i data-lucide="download"></i> Unduh CSV</a>
    @elseif(auth()->user()->role === 'Admin')
        <a class="button primary" href="{{ route('jobs.create') }}"><i data-lucide="plus"></i> Buat Work Order</a>
    @endif
</div>
<section class="panel">
    <div class="panel-heading"><div><h2>Filter Work Order</h2></div></div>
    <form method="get" class="filter-form">
        <x-field name="q" label="Cari pekerjaan"><input name="q" value="{{ request('q') }}" maxlength="100" placeholder="Nomor, pekerjaan, atau area"></x-field>
        <x-field name="status" label="Status"><select name="status"><option value="">Semua status</option>@foreach(\App\Support\Logsheet::STATUSES as $status)<option @selected(request('status') === $status)>{{ $status }}</option>@endforeach</select></x-field>
        <x-field name="from" label="Tenggat mulai"><input type="date" name="from" value="{{ request('from') }}"></x-field>
        <x-field name="to" label="Tenggat akhir"><input type="date" name="to" value="{{ request('to') }}"></x-field>
        @if(auth()->user()->role === 'Admin')
        <x-field name="operator" label="Operator"><select name="operator"><option value="">Semua operator</option>@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected((string) $operator->id === request('operator'))>{{ $operator->name }}</option>@endforeach</select></x-field>
        @endif
        <div class="filter-actions"><label class="check"><input type="checkbox" name="late" value="1" @checked(request('late'))> Terlambat saja</label><button class="button primary" type="submit"><i data-lucide="filter"></i> Terapkan</button><a class="button quiet" href="{{ url()->current() }}">Reset</a></div>
    </form>
</section>
@if($report)
<section class="panel">
    <div class="panel-heading"><div><h2>Ringkasan per Operator</h2><p>Pekerjaan selesai dan disetujui dari hasil filter.</p></div></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Ringkasan per operator"><table><thead><tr><th>Operator</th><th>Total Work Order</th><th>Selesai / Disetujui</th><th>Persentase</th></tr></thead>
    <tbody>@forelse($ranking as $rank)<tr><td class="table-title">{{ $rank->operator }}</td><td>{{ $rank->total }}</td><td>{{ $rank->done }}</td><td>{{ (int) round(100 * $rank->done / $rank->total) }}%</td></tr>@empty<tr><td colspan="4" class="empty">Belum ada data sesuai filter.</td></tr>@endforelse</tbody></table></div>
</section>
@endif
<section class="panel">
    <div class="panel-heading"><div><h2>Daftar Work Order</h2><p>{{ $rows->total() }} pekerjaan ditemukan.</p></div></div>
    <x-job-table :rows="$rows" />
    <x-pages :rows="$rows" />
</section>
@endsection
