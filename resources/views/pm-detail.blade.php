@extends('layout')
@section('title', $plan->title)
@section('section', 'Preventive Maintenance')
@section('content')
<div class="page-heading"><div><h1>{{ $plan->title }}</h1><p>{{ $plan->equipment }} · {{ $plan->area }} · {{ $plan->tower }}</p></div><a class="button secondary" href="{{ route('plans', 'pm') }}">Daftar Jadwal PM</a></div>
<div class="detail-grid">
    <section class="panel">
        <div class="panel-heading"><div><h2>Checklist Pemeriksaan</h2><p>{{ $plan->template }}</p></div><x-badge :value="$plan->status" /></div>
        <form method="post" action="{{ route('pm.complete', $plan->id) }}">
            @csrf @method('PATCH')
            <div class="form-grid">
                <div class="wide checklist">
                @foreach($steps as $index => $step)
                    <label class="check"><input type="checkbox" name="checked[]" value="{{ $index }}" @checked($plan->status === 'Selesai' || in_array($index, (array) old('checked', []))) @disabled($plan->status !== 'Terjadwal') @required($plan->status === 'Terjadwal')> {{ $step }}</label>
                @endforeach
                </div>
                @if($plan->status === 'Terjadwal')
                    <x-field name="completion_notes" label="Catatan hasil (opsional)" wide><textarea name="completion_notes" rows="3" maxlength="2000">{{ old('completion_notes') }}</textarea></x-field>
                @elseif($plan->completion_notes)
                    <div class="wide"><h3>Catatan hasil</h3><p class="multiline">{{ $plan->completion_notes }}</p></div>
                @endif
            </div>
            @if($plan->status === 'Terjadwal')<div class="form-footer"><button class="button primary" type="submit"><i data-lucide="circle-check"></i> Simpan dan Selesaikan</button></div>@endif
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><h2>Informasi Jadwal</h2></div>
        <dl class="detail-list"><div><dt>Operator</dt><dd>{{ $plan->operator }}</dd></div><div><dt>Tanggal rencana</dt><dd>{{ \Carbon\Carbon::parse($plan->due_date)->locale('id')->translatedFormat('d F Y') }}</dd></div><div><dt>Frekuensi</dt><dd>{{ $plan->frequency }}</dd></div></dl>
    </section>
</div>
@endsection
