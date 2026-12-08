<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · Engineering Logsheet</title>
<link rel="stylesheet" href="{{ asset('assets/app.css') }}">
<script defer src="{{ asset('assets/lucide.min.js') }}"></script><script defer src="{{ asset('assets/app.js') }}"></script></head>
<body class="login-page">
    <div class="login-identity">
        <div class="brand login-brand"><span class="brand-mark"><i data-lucide="layers-3"></i></span><span><strong>Logsheet</strong><small>Engineering Operations</small></span></div>
        <div class="login-intro"><h1>Engineering Logsheet</h1><p>Kelola work order, pantau kondisi peralatan, dan rencanakan pemeliharaan gedung dalam satu ruang kerja.</p></div>
        <div class="login-decor" aria-hidden="true"></div>
    </div>
    <main class="login-main">
        <form class="login-form" method="post" action="{{ route('login') }}">
            @csrf
            <h2>Masuk ke Logsheet</h2><p>Gunakan akun tim engineering Anda.</p>
            <x-field name="username" label="Nama pengguna"><input name="username" value="{{ old('username') }}" required autocomplete="username" maxlength="100" autofocus></x-field>
            <x-field name="password" label="Kata sandi"><span class="password-field"><input type="password" id="password" name="password" required autocomplete="current-password"><button type="button" class="icon-button" data-password aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false"><i data-lucide="eye"></i></button></span></x-field>
            <button class="button primary login-button" type="submit"><i data-lucide="log-in"></i> Masuk</button>
            @if(app()->environment('local'))
                <div class="login-demo"><strong>Akun demo</strong><br>Nama pengguna <code>admin</code> atau <code>operator</code><br>Kata sandi <code>DemoLogsheet2026!</code></div>
            @endif
        </form>
    </main>
</body></html>
