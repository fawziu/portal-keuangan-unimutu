@extends('layouts.app')

@section('title', 'Dashboard Keuangan')
@section('page_title', 'Dashboard Keuangan')
@section('page_subtitle', 'Portal Keuangan UNIMUTU — Universitas Muhammadiyah Teluk Bintuni')

@section('content')
@php($fmt = \App\Support\Format::class)

<section class="inst-banner">
    <div>
        <div class="inst-banner-kicker">PORTAL KEUANGAN UNIMUTU</div>
        <h2 class="inst-banner-title">UNIVERSITAS MUHAMMADIYAH TELUK BINTUNI</h2>
        <p class="inst-banner-sub">(Sistem Monitoring Keuangan) — Kas Host sebagai Rekening Induk Bank (tidak bergerak) menyalurkan dana ke Kas Lokal di bawah kontrol Kas Umum.</p>
    </div>
    <div style="text-align: right;">
        <div class="kpi-label">Total Saldo Kas Umum (Konsolidasi)</div>
        <div class="kpi-value" style="color: var(--accent-cyan); font-size: 24px;">
            {{ $fmt::rupiah($summary['saldo_kas_umum']) }}
        </div>
        <div class="kpi-note">Gabungan Saldo Kas Host + Saldo Kas Lokal</div>
    </div>
</section>

{{-- 4 KPI Utama --}}
<section class="kpi-grid-4">
    <div class="kpi-card accent-debet">
        <div class="kpi-top">
            <div class="kpi-label">TOTAL DEBET</div>
            <div class="kpi-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M19 12l-7 7-7-7"/></svg>
            </div>
        </div>
        <div class="kpi-value" style="color: var(--debet-color);">{{ $fmt::rupiah($summary['total_debet']) }}</div>
        <div class="kpi-note">Total pengeluaran operasional (uang keluar)</div>
    </div>

    <div class="kpi-card accent-kredit">
        <div class="kpi-top">
            <div class="kpi-label">TOTAL KREDIT</div>
            <div class="kpi-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg>
            </div>
        </div>
        <div class="kpi-value" style="color: var(--kredit-color);">{{ $fmt::rupiah($summary['total_kredit']) }}</div>
        <div class="kpi-note">Total penerimaan dana (uang masuk)</div>
    </div>

    <div class="kpi-card accent-lokal">
        <div class="kpi-top">
            <div class="kpi-label">SALDO KAS LOKAL</div>
            <div class="kpi-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
            </div>
        </div>
        <div class="kpi-value">{{ $fmt::rupiah($summary['saldo_kas_lokal']) }}</div>
        <div class="kpi-note">Kas operasional harian (bergerak)</div>
    </div>

    <div class="kpi-card accent-host">
        <div class="kpi-top">
            <div class="kpi-label">SALDO KAS HOST</div>
            <div class="kpi-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </div>
        </div>
        <div class="kpi-value">{{ $fmt::rupiah($summary['saldo_kas_host']) }}</div>
        <div class="kpi-note">Rekening induk bank (tidak bergerak)</div>
    </div>
</section>

{{-- Alur Sistem Keuangan Sesuai Bank --}}
<section class="flow-strip" aria-label="Alur Sistem Keuangan">
    <div class="flow-node" style="border-top: 3px solid var(--transfer-color);">
        <div class="flow-node-title">1. KAS HOST (Rekening Induk Bank)</div>
        <div class="flow-node-val num">{{ $fmt::rupiah($summary['saldo_kas_host']) }}</div>
        <div class="flow-node-desc">Tidak bergerak untuk belanja harian. Menampung dana masuk &amp; dropping ke Kas Lokal.</div>
        <div style="margin-top: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
            <a href="{{ route('kas.host') }}" class="btn btn-outline btn-sm">Lihat Kas Host</a>
            <a href="{{ route('transfer.index') }}" class="btn btn-primary btn-sm">Dropping Dana</a>
        </div>
    </div>

    <div class="flow-arrow">&rarr;</div>

    <div class="flow-node" style="border-top: 3px solid var(--accent-gold);">
        <div class="flow-node-title">2. KAS LOKAL (Kas Operasional)</div>
        <div class="flow-node-val num">{{ $fmt::rupiah($summary['saldo_kas_lokal']) }}</div>
        <div class="flow-node-desc">Kas bergerak untuk pembayaran belanja operasional harian &amp; penerimaan lokal.</div>
        <div style="margin-top: 10px;">
            <a href="{{ route('kas.lokal') }}" class="btn btn-outline btn-sm">Lihat Kas Lokal</a>
        </div>
    </div>

    <div class="flow-arrow">&rarr;</div>

    <div class="flow-node" style="border-top: 3px solid var(--accent-teal);">
        <div class="flow-node-title">3. KAS UMUM (Kontrol Konsolidasi)</div>
        <div class="flow-node-val num">{{ $fmt::rupiah($summary['saldo_kas_umum']) }}</div>
        <div class="flow-node-desc">Mengontrol gabungan Kas Host + Kas Lokal serta posisi keuangan menyeluruh.</div>
        <div style="margin-top: 10px;">
            <a href="{{ route('kas.umum') }}" class="btn btn-outline btn-sm">Buka Kontrol Kas Umum</a>
        </div>
    </div>
</section>

<div class="grid-2">
    {{-- Tren Bulanan Kredit vs Debet --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Arus Kas 6 Bulan Terakhir</h2>
                <div class="card-subtitle">Penerimaan (Kredit) vs Pengeluaran Operasional (Debet)</div>
            </div>
            <a href="{{ route('rekapitulasi.index') }}" class="btn btn-outline btn-sm">Rekapitulasi</a>
        </div>
        <div class="card-body">
            <div class="chart-bars">
                @foreach($summary['monthly_series'] as $bar)
                    @php($kH = round(($bar['kredit'] / $summary['max_monthly']) * 155))
                    @php($dH = round(($bar['debet'] / $summary['max_monthly']) * 155))
                    <div class="chart-col" title="{{ $bar['label'] }}: Kredit {{ $fmt::rupiah($bar['kredit']) }} | Debet {{ $fmt::rupiah($bar['debet']) }}">
                        <div class="chart-pair">
                            <div class="bar bar-kredit" style="height: {{ max(4, $kH) }}px;"></div>
                            <div class="bar bar-debet" style="height: {{ max(4, $dH) }}px;"></div>
                        </div>
                        <div class="chart-label">{{ $bar['label'] }}</div>
                    </div>
                @endforeach
            </div>
            <div class="chart-legend">
                <span><span class="legend-dot" style="background: var(--kredit-color);"></span>Kredit (Uang Masuk)</span>
                <span><span class="legend-dot" style="background: var(--debet-color);"></span>Debet (Uang Keluar)</span>
            </div>
        </div>
    </div>

    {{-- Status Rekonsiliasi Terkini --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Status Rekonsiliasi Kas Terkini</h2>
                <div class="card-subtitle">Mencocokkan pembukuan dengan Rekening Koran Bank &amp; Opname Fisik</div>
            </div>
            <a href="{{ route('rekonsiliasi.index') }}" class="btn btn-outline btn-sm">Kelola Rekonsiliasi</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Unit Kas</th>
                        <th>Tanggal</th>
                        <th class="num">Saldo Pembukuan</th>
                        <th class="num">Selisih</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(['host' => 'Kas Host (Rekening Koran Bank)', 'lokal' => 'Kas Lokal (Opname Fisik / Operasional)'] as $tipe => $label)
                        @php($rek = $summary['latest_rekonsiliasi'][$tipe] ?? null)
                        <tr>
                            <td><strong>{{ $label }}</strong></td>
                            @if($rek)
                                <td>{{ $fmt::tanggal($rek->tanggal_rekonsiliasi) }}</td>
                                <td class="num">{{ $fmt::rupiah($rek->saldo_pembukuan) }}</td>
                                <td class="num">{{ $fmt::rupiah($rek->selisih) }}</td>
                                <td>
                                    <span class="badge {{ $rek->status === 'cocok' ? 'badge-cocok' : 'badge-selisih' }}">
                                        {{ strtoupper($rek->status) }}
                                    </span>
                                </td>
                            @else
                                <td colspan="4" style="color: var(--ink-muted);">Belum ada catatan rekonsiliasi.</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Transaksi Terbaru --}}
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Transaksi Keuangan Terbaru</h2>
            <div class="card-subtitle">10 pencatatan terakhir pada Kas Host dan Kas Lokal</div>
        </div>
        <a href="{{ route('buku-kas-umum.index') }}" class="btn btn-outline btn-sm">Lihat Buku Kas Umum</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Bukti</th>
                    <th>Unit Kas</th>
                    <th>Kategori</th>
                    <th>Uraian</th>
                    <th>Jenis</th>
                    <th class="num">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summary['recent_transaksi'] as $trx)
                    <tr>
                        <td>{{ $fmt::tanggal($trx->tanggal) }}</td>
                        <td><code>{{ $trx->nomor_bukti }}</code></td>
                        <td>{{ $trx->kasAccount->nama ?? '-' }}</td>
                        <td>
                            @if($trx->transfer_id)
                                <span class="badge badge-transfer">Dropping Antarkas</span>
                            @else
                                {{ $trx->kategori->nama ?? '-' }}
                            @endif
                        </td>
                        <td>{{ $trx->uraian }}</td>
                        <td>
                            @if($trx->jenis === 'kredit')
                                <span class="badge badge-kredit">Kredit (Masuk)</span>
                            @else
                                <span class="badge badge-debet">Debet (Keluar)</span>
                            @endif
                        </td>
                        <td class="num" style="font-weight: 700; color: {{ $trx->jenis === 'kredit' ? 'var(--kredit-color)' : 'var(--debet-color)' }};">
                            {{ $trx->jenis === 'kredit' ? '+' : '-' }}{{ $fmt::rupiah($trx->nominal) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                            Belum ada transaksi tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
