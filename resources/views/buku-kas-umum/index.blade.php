@extends('layouts.app')

@section('title', 'Buku Kas Umum')
@section('page_title', 'Buku Kas Umum (Konsolidasi)')
@section('page_subtitle', 'Catatan terpadu seluruh transaksi Rekening Induk (Kas Host) dan Kas Operasional (Kas Lokal)')

@section('content')
@php($fmt = \App\Support\Format::class)

<div class="kpi-grid-4">
    <div class="kpi-card">
        <div class="kpi-label">Saldo Awal Periode</div>
        <div class="kpi-value">{{ $fmt::rupiah($bku['saldo_awal_periode']) }}</div>
        <div class="kpi-note">Akumulasi sebelum tanggal mulai</div>
    </div>
    <div class="kpi-card accent-kredit">
        <div class="kpi-label">Total Kredit (Masuk)</div>
        <div class="kpi-value" style="color: var(--kredit-color);">{{ $fmt::rupiah($bku['total_kredit']) }}</div>
        <div class="kpi-note">Sesuai filter aktif</div>
    </div>
    <div class="kpi-card accent-debet">
        <div class="kpi-label">Total Debet (Keluar)</div>
        <div class="kpi-value" style="color: var(--debet-color);">{{ $fmt::rupiah($bku['total_debet']) }}</div>
        <div class="kpi-note">Sesuai filter aktif</div>
    </div>
    <div class="kpi-card accent-umum">
        <div class="kpi-label">Saldo Akhir Periode</div>
        <div class="kpi-value" style="color: var(--accent-cyan);">{{ $fmt::rupiah($bku['saldo_akhir']) }}</div>
        <div class="kpi-note">Saldo berjalan akhir</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Buku Kas Umum</h2>
            <div class="card-subtitle">Kredit = uang masuk (+), Debet = uang keluar (-)</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('laporan.pdf', ['type' => 'bulanan', 'kas_account_id' => $filters['kas_account_id'] ?? '']) }}" target="_blank" class="btn btn-outline btn-sm">Cetak PDF</a>
            <a href="{{ route('laporan.excel', ['type' => 'bulanan', 'kas_account_id' => $filters['kas_account_id'] ?? '']) }}" class="btn btn-gold btn-sm">Unduh Excel</a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <div class="filter-item">
                <label for="kas_account_id">Unit Kas</label>
                <select id="kas_account_id" name="kas_account_id" class="form-control">
                    <option value="">Semua Kas (Konsolidasi)</option>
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
                <label for="jenis">Jenis</label>
                <select id="jenis" name="jenis" class="form-control">
                    <option value="">Semua</option>
                    <option value="kredit" {{ ($filters['jenis'] ?? '') === 'kredit' ? 'selected' : '' }}>Kredit (Masuk)</option>
                    <option value="debet" {{ ($filters['jenis'] ?? '') === 'debet' ? 'selected' : '' }}>Debet (Keluar)</option>
                </select>
            </div>
            <div class="filter-item">
                <label for="include_transfer">Transfer Antarkas</label>
                <select id="include_transfer" name="include_transfer" class="form-control">
                    <option value="1" {{ ($bku['include_transfer'] ?? true) ? 'selected' : '' }}>Tampilkan Antarkas</option>
                    <option value="0" {{ !($bku['include_transfer'] ?? true) ? 'selected' : '' }}>Sembunyikan Antarkas</option>
                </select>
            </div>
            <div class="filter-item">
                <label for="search">Pencarian</label>
                <input type="text" id="search" name="search" class="form-control" placeholder="No. bukti / uraian..." value="{{ $filters['search'] ?? '' }}">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                <a href="{{ route('buku-kas-umum.index') }}" class="btn btn-outline">Reset</a>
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
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bku['rows'] as $row)
                        <tr>
                            <td>{{ $fmt::tanggal($row->tanggal) }}</td>
                            <td><code>{{ $row->nomor_bukti }}</code></td>
                            <td><span class="badge badge-neutral">{{ $row->kasAccount->nama ?? '-' }}</span></td>
                            <td>
                                @if($row->transfer_id)
                                    <span class="badge badge-transfer">Antarkas</span>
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
                            <td style="white-space: nowrap;">
                                <a href="{{ route('transaksi.kwitansi', $row) }}" class="btn btn-gold btn-sm">Kwitansi PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                                Tidak ada data transaksi pada Buku Kas Umum.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">TOTAL BUKU KAS UMUM</td>
                        <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($bku['total_kredit']) }}</td>
                        <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($bku['total_debet']) }}</td>
                        <td class="num">{{ $fmt::rupiah($bku['saldo_akhir']) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
