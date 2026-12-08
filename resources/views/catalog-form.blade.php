@extends('layout')
@section('title', ($row ? 'Edit ' : 'Tambah ').$title)
@section('section', str_ends_with($kind, '-pm') ? 'Preventive Maintenance' : 'Data Master')
@section('content')
<div class="page-heading"><div><h1>{{ $row ? 'Edit' : 'Tambah' }} {{ $title }}</h1><p>{{ $row ? $row->code : 'Lengkapi informasi data master.' }}</p></div><a class="button secondary" href="{{ route('catalog', $kind) }}">Kembali</a></div>
<form method="post" action="{{ $row ? route('catalog.update', [$kind, $row->id]) : route('catalog.store', $kind) }}" class="panel form-panel">
    @csrf @if($row) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="code" label="Kode"><input name="code" required maxlength="32" value="{{ old('code', $row?->code) }}"></x-field>
        <x-field name="name" :label="'Nama '.$title"><input name="name" required maxlength="150" value="{{ old('name', $row?->name) }}"></x-field>
        @if($parent)
            <x-field name="parent_id" :label="\App\Support\Logsheet::CATALOG[$parent][0]"><select name="parent_id" required><option value="">Pilih {{ \App\Support\Logsheet::CATALOG[$parent][0] }}</option>@foreach($choices as $choice)<option value="{{ $choice->id }}" @selected((string) old('parent_id', $row?->parent_id) === (string) $choice->id)>{{ $choice->name }} · {{ $choice->code }}</option>@endforeach</select></x-field>
        @endif
        <x-field name="note" :label="$noteLabel.' (opsional)'"><input name="note" maxlength="255" value="{{ old('note', $row?->note) }}"></x-field>
        <x-field name="active" label="Status"><select name="active"><option value="1" @selected((string) old('active', $row?->active ?? 1) === '1')>Aktif</option><option value="0" @selected((string) old('active', $row?->active) === '0')>Nonaktif</option></select></x-field>
        @if($kind === 'template-pm')<x-field name="checklist" label="Checklist" hint="Tulis satu langkah pemeriksaan per baris." wide><textarea name="checklist" required maxlength="4000" rows="6">{{ old('checklist', $row?->checklist) }}</textarea></x-field>@endif
    </div>
    <div class="form-footer"><button class="button primary" type="submit"><i data-lucide="save"></i> Simpan {{ $title }}</button></div>
</form>
@endsection
