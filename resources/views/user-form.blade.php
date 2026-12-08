@extends('layout')
@section('title', $row ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('section', 'Pengguna')
@section('content')
<div class="page-heading"><div><h1>{{ $row ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1><p>{{ $row ? $row->name : 'Atur identitas, akses, dan kata sandi akun.' }}</p></div><a class="button secondary" href="{{ route('users') }}">Kembali</a></div>
<form method="post" action="{{ $row ? route('users.update', $row->id) : route('users.store') }}" class="panel form-panel">
    @csrf @if($row) @method('PUT') @endif
    <div class="form-grid">
        <x-field name="name" label="Nama lengkap"><input name="name" required maxlength="120" value="{{ old('name', $row?->name) }}"></x-field>
        <x-field name="username" label="Nama pengguna"><input name="username" required maxlength="50" value="{{ old('username', $row?->username) }}"></x-field>
        <x-field name="email" label="Email"><input type="email" name="email" required maxlength="150" value="{{ old('email', $row?->email) }}"></x-field>
        <x-field name="role" label="Peran"><select name="role"><option @selected(old('role', $row?->role) === 'Operator')>Operator</option><option @selected(old('role', $row?->role) === 'Admin')>Admin</option></select></x-field>
        <x-field name="active" label="Status"><select name="active"><option value="1" @selected((string) old('active', $row?->active ?? 1) === '1')>Aktif</option><option value="0" @selected((string) old('active', $row?->active) === '0')>Nonaktif</option></select></x-field>
        <x-field name="password" label="Kata sandi" :hint="$row ? 'Kosongkan untuk memakai kata sandi saat ini.' : 'Minimal 10 karakter.'"><input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" @required(!$row)></x-field>
    </div>
    <div class="form-footer"><button class="button primary" type="submit"><i data-lucide="save"></i> Simpan Pengguna</button></div>
</form>
@endsection
