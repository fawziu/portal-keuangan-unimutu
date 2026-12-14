@extends('layouts.app')

@section('title', 'Rekapitulasi Keuangan')
@section('page_title', 'Rekapitulasi Keuangan')
@section('page_subtitle', 'Ringkasan seluruh transaksi Kas Host (Rekening Induk), Kas Lokal (Operasional), dan konsolidasi Kas Umum')

@section('content')
@php($fmt = \App\Support\Format::class)

<div class="card">
    <div class="card-body">
        <form method="GET" class="filter-bar" style="margin-bottom: 0;">
            <div class="filter-item">
                <label for="start_date">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $startDate }}">
            </div>
            <div class="filter-item">
                <label for="end_date">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $endDate }}">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary">Hitung Rekapitulasi</button>
                <a href="{{ route('rekapitulasi.index') }}" class="btn btn-outline">Semua Periode</a>
            </div>
        </form>
    </div>
</div>

<div class="kpi-grid-4">
    <div class="kpi-card">
        <div class="kpi-label">Saldo Awal Konsolidasi</div>
        <div class="kpi-value">{{ $fmt::rupiah($rekap['grand_saldo_awal']) }}</div>
        <div class="kpi-note">Total saldo awal Kas Host + Kas Lokal</div>
    </div>
    <div class="kpi-card accent-kredit">
        <div class="kpi-label">Total Kredit (Masuk)</div>
        <div class="kpi-value" style="color: var(--kredit-color);">{{ $fmt::rupiah($rekap['grand_kredit']) }}</div>
        <div class="kpi-note">Seluruh penerimaan periode ini</div>
    </div>
    <div class="kpi-card accent-debet">
        <div class="kpi-label">Total Debet (Keluar)</div>
        <div class="kpi-value" style="color: var(--debet-color);">{{ $fmt::rupiah($rekap['grand_debet']) }}</div>
        <div class="kpi-note">Seluruh pengeluaran periode ini</div>
    </div>
    <div class="kpi-card accent-umum">
        <div class="kpi-label">Saldo Akhir Konsolidasi</div>
        <div class="kpi-value" style="color: var(--accent-cyan);">{{ $fmt::rupiah($rekap['grand_saldo_akhir']) }}</div>
        <div class="kpi-note">Posisi akhir gabungan kas</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Rekapitulasi Per Unit Kas (Kontrol Kas Umum)</h2>
            <div class="card-subtitle">Kas Host sebagai Rekening Induk Bank dan Kas Lokal sebagai Kas Operasional Harian</div>
        </div>
        <a href="{{ route('laporan.index', ['type' => 'rekap_lokal_host']) }}" class="btn btn-outline btn-sm">Cetak Rekap Lokal &amp; Host</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Unit Kas</th>
                    <th class="num">Saldo Awal Periode</th>
                    <th class="num">Kredit (Masuk)</th>
                    <th class="num">Debet (Keluar)</th>
                    <th class="num">Saldo Akhir</th>
                    <th>Rekonsiliasi Terakhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rekap['rekap_kas'] as $item)
                    <tr>
                        <td><code>{{ $item['kas']->kode }}</code></td>
                        <td><strong>{{ $item['kas']->nama }}</strong></td>
                        <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                        <td class="num" style="color: var(--kredit-color); font-weight: 600;">{{ $fmt::rupiah($item['kredit']) }}</td>
                        <td class="num" style="color: var(--debet-color); font-weight: 600;">{{ $fmt::rupiah($item['debet']) }}</td>
                        <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($item['saldo_akhir']) }}</td>
                        <td>
                            @if($item['rekonsiliasi'])
                                <span class="badge {{ $item['rekonsiliasi']->status === 'cocok' ? 'badge-cocok' : 'badge-selisih' }}">
                                    {{ strtoupper($item['rekonsiliasi']->status) }}
                                </span>
                                <span style="font-size: 12px; color: var(--ink-muted);">{{ $fmt::tanggal($item['rekonsiliasi']->tanggal_rekonsiliasi) }}</span>
                            @else
                                <span style="color: var(--ink-muted); font-size: 12px;">Belum direkonsiliasi</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">TOTAL KAS UMUM (KONSOLIDASI)</td>
                    <td class="num">{{ $fmt::rupiah($rekap['grand_saldo_awal']) }}</td>
                    <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($rekap['grand_kredit']) }}</td>
                    <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($rekap['grand_debet']) }}</td>
                    <td class="num">{{ $fmt::rupiah($rekap['grand_saldo_akhir']) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Rincian Kredit (Uang Masuk) per Kategori</h2>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kategori Penerimaan</th>
                        <th class="num">Jml</th>
                        <th class="num">Total Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rekap['kategori_kredit'] as $kat)
                        <tr>
                            <td><code>{{ $kat->kode }}</code></td>
                            <td>{{ $kat->nama }}</td>
                            <td class="num">{{ $kat->jumlah_transaksi }}</td>
                            <td class="num" style="color: var(--kredit-color); font-weight: 700;">{{ $fmt::rupiah($kat->total_nominal) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--ink-muted); padding: 20px;">Belum ada penerimaan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Rincian Debet (Uang Keluar) per Kategori</h2>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kategori Pengeluaran</th>
                        <th class="num">Jml</th>
                        <th class="num">Total Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rekap['kategori_debet'] as $kat)
                        <tr>
                            <td><code>{{ $kat->kode }}</code></td>
                            <td>{{ $kat->nama }}</td>
                            <td class="num">{{ $kat->jumlah_transaksi }}</td>
                            <td class="num" style="color: var(--debet-color); font-weight: 700;">{{ $fmt::rupiah($kat->total_nominal) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--ink-muted); padding: 20px;">Belum ada pengeluaran pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
