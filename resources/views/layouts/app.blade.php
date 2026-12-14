<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Keuangan UNIMUTU') — Universitas Muhammadiyah Teluk Bintuni</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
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
                <span>Dashboard Keuangan</span>
            </a>
            <a href="{{ route('kas.umum') }}" class="nav-link {{ request()->routeIs('kas.umum') ? 'active' : '' }}">
                <span>Kas Umum</span>
            </a>
            <a href="{{ route('kas.lokal') }}" class="nav-link {{ request()->routeIs('kas.lokal') ? 'active' : '' }}">
                <span>Kas Lokal</span>
            </a>
            <a href="{{ route('kas.host') }}" class="nav-link {{ request()->routeIs('kas.host') ? 'active' : '' }}">
                <span>Kas Host</span>
            </a>

            @if($user && $user->canInputTransaksi())
                <div class="nav-group-label">Transaksi &amp; Mutasi</div>
                <a href="{{ route('transaksi.debet') }}" class="nav-link {{ request()->routeIs('transaksi.debet') ? 'active' : '' }}">
                    <span>Input Transaksi Debet</span>
                </a>
                <a href="{{ route('transaksi.kredit') }}" class="nav-link {{ request()->routeIs('transaksi.kredit') ? 'active' : '' }}">
                    <span>Input Transaksi Kredit</span>
                </a>
            @endif

            <a href="{{ route('transfer.index') }}" class="nav-link {{ request()->routeIs('transfer.*') ? 'active' : '' }}">
                <span>Pemindahan Dana Antarkas</span>
            </a>

            <div class="nav-group-label">Pembukuan &amp; Pelaporan</div>
            <a href="{{ route('buku-kas-umum.index') }}" class="nav-link {{ request()->routeIs('buku-kas-umum.*') ? 'active' : '' }}">
                <span>Buku Kas Umum</span>
            </a>
            <a href="{{ route('rekonsiliasi.index') }}" class="nav-link {{ request()->routeIs('rekonsiliasi.*') ? 'active' : '' }}">
                <span>Rekonsiliasi Kas</span>
            </a>
            <a href="{{ route('rekapitulasi.index') }}" class="nav-link {{ request()->routeIs('rekapitulasi.*') ? 'active' : '' }}">
                <span>Rekapitulasi Keuangan</span>
            </a>
            <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <span>Laporan Bulanan &amp; Tahunan</span>
            </a>

            @if($user && $user->isBendahara())
                <div class="nav-group-label">Pengaturan Akun</div>
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <span>Manajemen Akun Bendahara</span>
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            @if($user)
                <div class="user-badge-name">{{ $user->name }}</div>
                <div class="user-badge-role">{{ $user->roleLabel() }} @if($user->jabatan) · {{ $user->jabatan }} @endif</div>
                <form action="{{ route('logout') }}" method="POST" style="margin-top: 10px;">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" style="width: 100%; background: rgba(255,255,255,0.12); color: #fff; border-color: rgba(255,255,255,0.22);">
                        Keluar dari Portal
                    </button>
                </form>
            @endif
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="sidebarToggle" aria-label="Buka menu navigasi">Menu</button>
                <div>
                    <h1 class="topbar-heading">@yield('page_title', 'Dashboard Keuangan')</h1>
                    <div class="topbar-sub">@yield('page_subtitle', 'Sistem Monitoring Keuangan Universitas Muhammadiyah Teluk Bintuni')</div>
                </div>
            </div>
            <div class="topbar-actions">
                @if($user && $user->canInputTransaksi())
                    <a href="{{ route('transaksi.kredit') }}" class="btn btn-kredit btn-sm">+ Kredit (Masuk)</a>
                    <a href="{{ route('transaksi.debet') }}" class="btn btn-debet btn-sm">- Debet (Keluar)</a>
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
