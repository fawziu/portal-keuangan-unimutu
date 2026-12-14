<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Portal Keuangan UNIMUTU</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<div class="login-shell">
    <div class="login-card">
        <div class="login-brand-pane">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <img src="{{ asset('images/logo-unimutu.jpg') }}" alt="Logo UNIMUTU" class="brand-logo brand-logo-lg">
                    <div>
                        <div style="font-weight: 800; font-size: 16px; color: var(--ink-primary);">PORTAL KEUANGAN UNIMUTU</div>
                        <div style="font-size: 12.5px; color: var(--ink-muted);">Universitas Muhammadiyah Teluk Bintuni</div>
                    </div>
                </div>
                <h2 style="margin: 0 0 8px; font-size: 20px; font-weight: 800;">Sistem Monitoring Keuangan</h2>
                <p style="margin: 0; color: var(--ink-muted); font-size: 13px;">
                    Pengelolaan terpusat <strong>Kas Umum</strong> yang terhubung dengan <strong>Kas Lokal</strong> dan <strong>Kas Host</strong>, lengkap dengan pencatatan Debet (Uang Keluar), Kredit (Uang Masuk), Rekonsiliasi Kas, dan Laporan PDF/Excel.
                </p>
            </div>

            <div style="margin-top: 24px;">
                <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--sidebar-bg);">
                    Akses Khusus Bendahara
                </div>
                <p style="font-size: 12.5px; color: var(--ink-muted); margin: 6px 0 8px;">
                    Portal keuangan ini dikhususkan hanya untuk <strong>Bendahara</strong> agar pengendalian kas, mutasi, rekonsiliasi, dan pelaporan terpusat pada satu otoritas.
                </p>
                <table class="demo-table">
                    <thead>
                        <tr>
                            <th>Peran</th>
                            <th>Email</th>
                            <th>Kata Sandi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Bendahara</strong></td>
                            <td><code>bendahara@umtb.ac.id</code></td>
                            <td><code>password</code></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="login-form-pane">
            <h2 style="margin: 0 0 6px; font-size: 20px; font-weight: 800;">Masuk ke Portal</h2>
            <p style="margin: 0 0 20px; font-size: 13px; color: var(--ink-muted);">Silakan masuk menggunakan akun resmi UNIMUTU Anda.</p>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="email" class="form-label">Email Pengguna</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', 'bendahara@umtb.ac.id') }}" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" id="remember" name="remember" value="1">
                    <label for="remember" style="font-size: 13px; color: var(--ink-secondary); cursor: pointer;">Ingat sesi masuk saya</label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">
                    Masuk ke Sistem Keuangan
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
