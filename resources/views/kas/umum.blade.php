@extends('layouts.app')

@section('title', 'Kas Umum (Kontrol Konsolidasi)')
@section('page_title', 'Kas Umum — Kontrol Seluruh Sumber Dana')
@section('page_subtitle', 'Gabungan terpusat Rekening Induk (Kas Host) dan Kas Operasional (Kas Lokal)')

@section('content')
@php($fmt = \App\Support\Format::class)

<div class="alert alert-info">
    <strong>Arsitektur Perbankan UNIMUTU:</strong> <strong>Kas Umum</strong> mengontrol seluruh sumber dana gabungan
    (<code>Saldo Kas Umum = Saldo Kas Host + Saldo Kas Lokal</code>). Dana masuk utama ditampung di
    <strong>Kas Host</strong> (Rekening Induk Bank — tidak bergerak), lalu disalurkan ke <strong>Kas Lokal</strong> untuk belanja operasional harian.
</div>

<div class="kpi-grid-3">
    @foreach($kasOverview as $item)
        <div class="kpi-card {{ $item['kas']->tipe === 'host' ? 'accent-host' : 'accent-lokal' }}">
            <div class="kpi-label">
                {{ $item['kas']->nama }} ({{ $item['kas']->tipe === 'host' ? 'Rekening Induk Bank' : 'Kas Operasional' }})
            </div>
            <div class="kpi-value">{{ $fmt::rupiah($item['saldo']) }}</div>
            <div class="kpi-note">
                Kredit: {{ $fmt::rupiah($item['kredit']) }} &bull; Debet: {{ $fmt::rupiah($item['debet']) }}
            </div>
            <div style="margin-top: 10px; display: flex; gap: 8px;">
                <a href="{{ $item['kas']->tipe === 'host' ? route('kas.host') : route('kas.lokal') }}" class="btn btn-outline btn-sm">
                    Buka {{ $item['kas']->nama }}
                </a>
                @if($item['kas']->tipe === 'host')
                    <a href="{{ route('transfer.index') }}" class="btn btn-primary btn-sm">Dropping Dana</a>
                @endif
            </div>
        </div>
    @endforeach

    <div class="kpi-card accent-umum">
        <div class="kpi-label">Total Saldo Kas Umum (Konsolidasi)</div>
        <div class="kpi-value" style="color: var(--accent-cyan);">{{ $fmt::rupiah($totalKonsolidasi) }}</div>
        <div class="kpi-note">
            Gabungan Saldo Kas Host + Saldo Kas Lokal (Saldo awal: {{ $fmt::rupiah($totalSaldoAwal) }})
        </div>
        <div style="margin-top: 10px;">
            <a href="{{ route('laporan.index', ['type' => 'posisi_kas_umum']) }}" class="btn btn-outline btn-sm">Cetak Posisi Kas Umum</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Buku Kontrol Arus Dana Gabungan (Kas Umum)</h2>
            <div class="card-subtitle">Secara bawaan menyembunyikan mutasi dropping internal agar pendapatan &amp; belanja universitas tidak terhitung ganda</div>
        </div>
        <a href="{{ route('buku-kas-umum.index') }}" class="btn btn-outline btn-sm">Buka Buku Kas Umum Lengkap</a>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('kas.umum') }}" class="filter-bar">
            <div class="filter-item">
                <label for="kas_account_id">Sumber Kas</label>
                <select id="kas_account_id" name="kas_account_id" class="form-control">
                    <option value="">Gabungan (Kas Host + Kas Lokal)</option>
                    @foreach($bku['kas_accounts'] as $kas)
                        <option value="{{ $kas->id }}" {{ (string) ($filters['kas_account_id'] ?? '') === (string) $kas->id ? 'selected' : '' }}>
                            {{ $kas->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="filter-item">
                <label for="start_date">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="filter-item">
                <label for="end_date">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <div class="filter-item">
                <label for="include_transfer">Mutasi Dropping Antarkas</label>
                <select id="include_transfer" name="include_transfer" class="form-control">
                    <option value="0" {{ !($bku['include_transfer'] ?? false) ? 'selected' : '' }}>Sembunyikan (Transaksi Riil)</option>
                    <option value="1" {{ ($bku['include_transfer'] ?? false) ? 'selected' : '' }}>Tampilkan Semua Mutasi</option>
                </select>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <a href="{{ route('kas.umum') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Bukti</th>
                        <th>Unit Kas</th>
                        <th>Kategori</th>
                        <th>Uraian</th>
                        <th class="num">Kredit (Masuk)</th>
                        <th class="num">Debet (Keluar)</th>
                        <th class="num">Saldo Berjalan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bku['rows'] as $row)
                        <tr>
                            <td>{{ $fmt::tanggal($row->tanggal) }}</td>
                            <td><code>{{ $row->nomor_bukti }}</code></td>
                            <td>
                                <span class="badge {{ $row->kasAccount?->tipe === 'host' ? 'badge-transfer' : 'badge-gold' }}">
                                    {{ $row->kasAccount->nama ?? '-' }}
                                </span>
                            </td>
                            <td>
                                @if($row->transfer_id)
                                    <span class="badge badge-transfer">Dropping Antarkas</span>
                                @else
                                    {{ $row->kategori->nama ?? '-' }}
                                @endif
                            </td>
                            <td>{{ $row->uraian }}</td>
                            <td class="num" style="color: var(--kredit-color); font-weight: 600;">
                                {{ $row->jenis === 'kredit' ? $fmt::rupiah($row->nominal) : '-' }}
                            </td>
                            <td class="num" style="color: var(--debet-color); font-weight: 600;">
                                {{ $row->jenis === 'debet' ? $fmt::rupiah($row->nominal) : '-' }}
                            </td>
                            <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($row->saldo_berjalan) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                                Belum ada transaksi tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">TOTAL KONTROL KAS UMUM</td>
                        <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($bku['total_kredit']) }}</td>
                        <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($bku['total_debet']) }}</td>
                        <td class="num">{{ $fmt::rupiah($bku['saldo_akhir']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
