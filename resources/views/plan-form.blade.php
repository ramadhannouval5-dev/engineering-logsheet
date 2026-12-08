@extends('layout')
@section('title', 'Buat Jadwal')
@section('section', $kind === 'pm' ? 'Preventive Maintenance' : 'Jadwal Work Order')
@section('content')
<div class="page-heading"><div><h1>{{ $kind === 'pm' ? 'Buat Jadwal PM' : 'Buat Jadwal Work Order' }}</h1><p>{{ $kind === 'pm' ? 'Jadwal berulang otomatis dibuat untuk satu tahun.' : 'Jadwal yang tersimpan bisa dijadikan work order.' }}</p></div><a class="button secondary" href="{{ route('plans', $kind) }}">Kembali</a></div>
<form method="post" action="{{ route('plans.store', $kind) }}" class="panel form-panel">
    @csrf
    <div class="form-grid">
        <x-field name="title" label="Nama jadwal" wide><input required maxlength="150" name="title" value="{{ old('title') }}"></x-field>
        <x-field name="target_id" :label="$kind === 'pm' ? 'Peralatan PM' : 'Area'"><select name="target_id" required><option value="">Pilih {{ $kind === 'pm' ? 'peralatan' : 'area' }}</option>@foreach($targets as $target)<option value="{{ $target->id }}" @selected((string) old('target_id') === (string) $target->id)>{{ $target->name }} · {{ $target->code }}</option>@endforeach</select></x-field>
        @if($kind === 'pm')
        <x-field name="template_id" label="Template PM"><select name="template_id" required><option value="">Pilih template</option>@foreach($templates as $template)<option value="{{ $template->id }}" @selected((string) old('template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach</select></x-field>
        @endif
        <x-field name="operator_id" label="Operator"><select name="operator_id" required><option value="">Pilih operator</option>@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected((string) old('operator_id') === (string) $operator->id)>{{ $operator->name }}</option>@endforeach</select></x-field>
        <x-field name="due_date" :label="$kind === 'pm' ? 'Tanggal mulai' : 'Tanggal jadwal'"><input name="due_date" type="date" required value="{{ old('due_date', today()->toDateString()) }}"></x-field>
        @if($kind === 'pm')
        <x-field name="frequency" label="Frekuensi"><select name="frequency" required>@foreach(array_slice(\App\Support\Logsheet::FREQUENCIES, 1) as $frequency)<option @selected(old('frequency', 'Bulanan') === $frequency)>{{ $frequency }}</option>@endforeach</select></x-field>
        @else
        <input type="hidden" name="frequency" value="Sekali">
        @endif
    </div>
    <div class="form-footer"><button type="submit" class="button primary"><i data-lucide="calendar-plus"></i> {{ $kind === 'pm' ? 'Buat Jadwal Satu Tahun' : 'Simpan Jadwal' }}</button></div>
</form>
@endsection
