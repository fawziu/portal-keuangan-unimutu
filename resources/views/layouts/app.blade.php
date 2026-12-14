<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Keuangan UNIMUTU') — Universitas Muhammadiyah Teluk Bintuni</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v=2">
</head>
<body>
@php($user = auth()->user())
<div class="app-shell">
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <img src="{{ asset('images/logo-unimutu.jpg') }}" alt="Logo UNIMUTU" class="brand-logo">
            <div>
                <div class="brand-title">Portal Keuangan UNIMUTU</div>
                <div class="brand-subtitle">Univ. Muhammadiyah Teluk Bintuni</div>
            </div>
        </div>

        <nav class="sidebar-nav" aria-label="Menu utama">
            <div class="nav-group-label">Menu Utama</div>

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                <span>Dashboard Keuangan</span>
            </a>
            <a href="{{ route('kas.umum') }}" class="nav-link {{ request()->routeIs('kas.umum') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M3 10h18"/><path d="M5 6l7-3 7 3"/><path d="M4 10v11"/><path d="M20 10v11"/><path d="M8 14v3"/><path d="M12 14v3"/><path d="M16 14v3"/></svg>
                <span>Kas Umum</span>
            </a>
            <a href="{{ route('kas.lokal') }}" class="nav-link {{ request()->routeIs('kas.lokal') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
                <span>Kas Lokal</span>
            </a>
            <a href="{{ route('kas.host') }}" class="nav-link {{ request()->routeIs('kas.host') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                <span>Kas Host</span>
            </a>

            @if($user && $user->canInputTransaksi())
                <div class="nav-group-label">Transaksi &amp; Mutasi</div>
                <a href="{{ route('transaksi.debet') }}" class="nav-link {{ request()->routeIs('transaksi.debet') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12l4 4 4-4"/></svg>
                    <span>Input Transaksi Debet</span>
                </a>
                <a href="{{ route('transaksi.kredit') }}" class="nav-link {{ request()->routeIs('transaksi.kredit') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16V8"/><path d="M8 12l4-4 4 4"/></svg>
                    <span>Input Transaksi Kredit</span>
                </a>
            @endif

            <a href="{{ route('transfer.index') }}" class="nav-link {{ request()->routeIs('transfer.*') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3l4 4-4 4"/><path d="M3 7h18"/><path d="M7 21l-4-4 4-4"/><path d="M21 17H3"/></svg>
                <span>Pemindahan Dana Antarkas</span>
            </a>

            <div class="nav-group-label">Pembukuan &amp; Pelaporan</div>
            <a href="{{ route('buku-kas-umum.index') }}" class="nav-link {{ request()->routeIs('buku-kas-umum.*') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                <span>Buku Kas Umum</span>
            </a>
            <a href="{{ route('rekonsiliasi.index') }}" class="nav-link {{ request()->routeIs('rekonsiliasi.*') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <span>Rekonsiliasi Kas</span>
            </a>
            <a href="{{ route('rekapitulasi.index') }}" class="nav-link {{ request()->routeIs('rekapitulasi.*') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                <span>Rekapitulasi Keuangan</span>
            </a>
            <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Laporan Bulanan &amp; Tahunan</span>
            </a>

            @if($user && $user->isBendahara())
                <div class="nav-group-label">Pengaturan Akun</div>
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Manajemen Akun Bendahara</span>
                </a>
            @endif
        </nav>

        @if($user)
            <div class="sidebar-footer">
                <div class="user-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                <div style="min-width: 0;">
                    <div class="user-badge-name">{{ $user->name }}</div>
                    <div class="user-badge-role">{{ $user->roleLabel() }} @if($user->jabatan) · {{ $user->jabatan }} @endif</div>
                </div>
            </div>
        @endif
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="sidebarToggle" aria-label="Buka menu navigasi">Menu</button>
                <div style="min-width: 0;">
                    <h1 class="topbar-heading">@yield('page_title', 'Dashboard Keuangan')</h1>
                    <div class="topbar-sub">@yield('page_subtitle', 'Sistem Monitoring Keuangan Universitas Muhammadiyah Teluk Bintuni')</div>
                </div>
            </div>

            <form action="{{ route('buku-kas-umum.index') }}" method="GET" class="topbar-search">
                <svg class="topbar-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" class="topbar-search-input" placeholder="Cari transaksi, bukti, uraian..." value="{{ request('search') }}">
            </form>

            <div class="topbar-actions">
                @if($user && $user->canInputTransaksi())
                    <a href="{{ route('transaksi.kredit') }}" class="btn btn-kredit btn-sm">+ Kredit</a>
                    <a href="{{ route('transaksi.debet') }}" class="btn btn-debet btn-sm">- Debet</a>
                @endif
                @if($user)
                    <div class="topbar-profile">
                        <div class="user-avatar" style="width: 28px; height: 28px; font-size: 11px;">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                        <div>
                            <div class="topbar-profile-name">{{ $user->name }}</div>
                            <div class="topbar-profile-role">{{ $user->roleLabel() }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </header>

        <main class="page-content">
            @if(session('success'))
                <div class="alert alert-success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Periksa kembali input Anda:</strong>
                    <ul style="margin: 6px 0 0 18px; padding: 0;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/portal.js') }}"></script>
@stack('scripts')
</body>
</html>
