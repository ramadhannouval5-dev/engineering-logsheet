@extends('layout')
@section('title', $job ? 'Edit Work Order' : 'Buat Work Order')
@section('section', 'Work Order')
@section('content')
<div class="page-heading"><div><h1>{{ $job ? 'Edit Work Order' : 'Buat Work Order' }}</h1><p>{{ $job ? $job->code : 'Isi pekerjaan, lokasi, penanggung jawab, dan tenggat.' }}</p></div><a class="button secondary" href="{{ $job ? route('jobs.show', $job->id) : route('jobs') }}">Kembali</a></div>
<form method="post" action="{{ $job ? route('jobs.update', $job->id) : route('jobs.store') }}" class="panel form-panel">
    @csrf @if($job) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="title" label="Nama pekerjaan" wide><input name="title" required maxlength="150" value="{{ old('title', $job?->title) }}" placeholder="Contoh: Inspeksi panel distribusi Tower A"></x-field>
        <x-field name="area_id" label="Area"><select name="area_id" required><option value="">Pilih area</option>@foreach($areas as $area)<option value="{{ $area->id }}" @selected((string) old('area_id', $job?->area_id) === (string) $area->id)>{{ $area->name }}</option>@endforeach</select></x-field>
        <x-field name="operator_id" label="Operator"><select name="operator_id" required><option value="">Pilih operator</option>@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected((string) old('operator_id', $job?->operator_id) === (string) $operator->id)>{{ $operator->name }}</option>@endforeach</select></x-field>
        <x-field name="due_date" label="Tenggat"><input name="due_date" type="date" required value="{{ old('due_date', $job?->due_date ?? today()->toDateString()) }}"></x-field>
        <x-field name="priority" label="Prioritas"><select name="priority" required>@foreach(\App\Support\Logsheet::PRIORITIES as $priority)<option @selected(old('priority', $job?->priority) === $priority)>{{ $priority }}</option>@endforeach</select></x-field>
        @unless($job)<x-field name="initial_status" label="Status awal"><select name="initial_status"><option @selected(old('initial_status') === 'Ditugaskan')>Ditugaskan</option><option @selected(old('initial_status') === 'Draf')>Draf</option></select></x-field>@endunless
        <x-field name="notes" label="Catatan (opsional)" wide><textarea name="notes" maxlength="2000" rows="4">{{ old('notes', $job?->notes) }}</textarea></x-field>
    </div>
    <div class="form-footer"><button class="button primary" type="submit"><i data-lucide="save"></i> Simpan Work Order</button></div>
</form>
@endsection
