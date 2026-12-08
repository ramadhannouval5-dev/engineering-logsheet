<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1a1832">
    <title>@yield('title', 'Dashboard') · Engineering Logsheet</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <script defer src="{{ asset('assets/lucide.min.js') }}"></script>
    <script defer src="{{ asset('assets/app.js') }}"></script>
</head>
<body>
@php
    $routeName = request()->route()->getName();
    $kind = request()->route('kind');
    $user = auth()->user();
    $isAdmin = $user->role === 'Admin';
    $catalogLink = fn ($key) => $routeName === 'catalog' || str_starts_with($routeName, 'catalog.')
        ? $kind === $key : false;
    $masterKinds = ['divisi' => 'network', 'area' => 'map-pin', 'equipment' => 'cpu', 'parameter' => 'sliders-horizontal',
        'opsi' => 'list-filter'];
    $pmKinds = ['tower-pm' => 'building-2', 'area-pm' => 'map-pin', 'equipment-pm' => 'wrench', 'template-pm' => 'clipboard-list'];
@endphp
<a class="skip-link" href="#main">Langsung ke konten</a>
<div class="mobile-backdrop" data-close-menu hidden></div>
<aside class="sidebar" id="navigation" aria-label="Menu utama">
    <a class="brand" href="{{ route('dashboard') }}">
        <span class="brand-mark"><i data-lucide="layers-3"></i></span>
        <span><strong>Logsheet</strong><small>Engineering Operations</small></span>
    </a>
    <nav class="nav">
        <div class="nav-label">Operasional</div>
        <a @class(['nav-link', 'active' => $routeName === 'dashboard']) href="{{ route('dashboard') }}" @if($routeName === 'dashboard') aria-current="page" @endif><i data-lucide="layout-dashboard"></i> Dashboard</a>
        <a @class(['nav-link', 'active' => str_starts_with($routeName, 'jobs')]) href="{{ route('jobs') }}" @if(str_starts_with($routeName, 'jobs')) aria-current="page" @endif><i data-lucide="clipboard-list"></i> Work Order</a>
        <a @class(['nav-link', 'active' => $kind === 'work-order']) href="{{ route('plans', 'work-order') }}" @if($kind === 'work-order') aria-current="page" @endif><i data-lucide="calendar-days"></i> Jadwal Work Order</a>
        <a @class(['nav-link', 'active' => str_starts_with($routeName, 'report')]) href="{{ route('report') }}" @if(str_starts_with($routeName, 'report')) aria-current="page" @endif><i data-lucide="chart-column-increasing"></i> Laporan</a>
        <div class="nav-label">Pemeliharaan</div>
        <a @class(['nav-link', 'active' => str_starts_with($routeName, 'monitor')]) href="{{ route('monitor') }}" @if(str_starts_with($routeName, 'monitor')) aria-current="page" @endif><i data-lucide="activity"></i> Monitoring</a>
        <details class="nav-group" @if($kind === 'pm' || str_starts_with($routeName, 'pm.') || isset($pmKinds[$kind])) open @endif>
            <summary class="nav-link"><i data-lucide="shield-check"></i> Preventive Maintenance <i class="nav-chevron" data-lucide="chevron-down"></i></summary>
            <div class="nav-children">
                <a @class(['nav-link', 'active' => $kind === 'pm' || str_starts_with($routeName, 'pm.')]) href="{{ route('plans', 'pm') }}" @if($kind === 'pm' || str_starts_with($routeName, 'pm.')) aria-current="page" @endif><i data-lucide="calendar-check"></i> Jadwal PM</a>
                @foreach($pmKinds as $key => $icon)
                <a @class(['nav-link', 'active' => $catalogLink($key)]) href="{{ route('catalog', $key) }}" @if($catalogLink($key)) aria-current="page" @endif><i data-lucide="{{ $icon }}"></i> {{ \App\Support\Logsheet::CATALOG[$key][0] }}</a>
                @endforeach
            </div>
        </details>
        <div class="nav-label">Pengaturan</div>
        <details class="nav-group" @if(isset($masterKinds[$kind])) open @endif>
            <summary class="nav-link"><i data-lucide="database"></i> Data Master <i class="nav-chevron" data-lucide="chevron-down"></i></summary>
            <div class="nav-children">
                @foreach($masterKinds as $key => $icon)
                <a @class(['nav-link', 'active' => $catalogLink($key)]) href="{{ route('catalog', $key) }}" @if($catalogLink($key)) aria-current="page" @endif><i data-lucide="{{ $icon }}"></i> {{ \App\Support\Logsheet::CATALOG[$key][0] }}</a>
                @endforeach
            </div>
        </details>
        @if($isAdmin)
        <a @class(['nav-link', 'active' => str_starts_with($routeName, 'users')]) href="{{ route('users') }}" @if(str_starts_with($routeName, 'users')) aria-current="page" @endif><i data-lucide="users-round"></i> Pengguna</a>
        @endif
    </nav>
    @if(app()->environment('local'))
    <div class="sidebar-footer"><i data-lucide="flask-conical"></i> Lingkungan demo</div>
    @endif
</aside>
<div class="shell">
    <header class="topbar">
        <div class="breadcrumbs">
            <button class="icon-button menu-toggle" type="button" aria-label="Buka menu" aria-controls="navigation" aria-expanded="false" data-menu><i data-lucide="menu"></i></button>
            <span class="breadcrumb-root">Ruang Kerja</span><i class="breadcrumb-divider" data-lucide="chevron-right"></i><span>@yield('section', 'Dashboard')</span>
        </div>
        <div class="top-actions">
            <span class="top-date"><i data-lucide="calendar-days"></i> {{ now()->locale('id')->translatedFormat('d F Y') }}</span>
            <details class="profile">
                <summary aria-label="Menu akun"><span class="avatar">{{ mb_substr($user->name, 0, 1) }}</span><span class="profile-text"><strong>{{ $user->name }}</strong><small>{{ $user->role }}</small></span><i data-lucide="chevron-down"></i></summary>
                <form action="{{ route('logout') }}" method="post" class="profile-menu">@csrf<button type="submit"><i data-lucide="log-out"></i> Keluar</button></form>
            </details>
        </div>
    </header>
    <main id="main" class="main" tabindex="-1">
        @if(session('success'))<div class="flash success" role="status"><i data-lucide="circle-check"></i>{{ session('success') }}</div>@endif
        @if(session('notice'))<div class="flash notice" role="status"><i data-lucide="info"></i>{{ session('notice') }}</div>@endif
        @if($errors->any())<div class="flash error" role="alert"><i data-lucide="circle-alert"></i><div>@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div></div>@endif
        @yield('content')
    </main>
</div>
</body>
</html>
