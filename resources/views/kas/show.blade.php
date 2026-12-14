@extends('layouts.app')

@section('title', $kas->nama)
@section('page_title', $kas->nama . ($kas->tipe === 'host' ? ' (Rekening Induk Bank — Tidak Bergerak)' : ' (Kas Operasional Harian)'))
@section('page_subtitle', $kas->keterangan ?? 'Catatan mutasi Debet (Uang Keluar), Kredit (Uang Masuk), dan Saldo Otomatis')

@section('content')
@php($fmt = \App\Support\Format::class)
@php($user = auth()->user())
@php($isHost = $kas->tipe === 'host')

@if($isHost)
    <div class="alert alert-info">
        <strong>Rekening Induk Bank (Tidak Bergerak):</strong> <strong>Kas Host</strong> hanya menampung dana masuk utama (Kredit) seperti SPP/UKT, hibah, dan dana yayasan. Belanja operasional harian tidak diperbolehkan langsung dari Kas Host — penyaluran dana dilakukan melalui <strong>Pemindahan Dana (Dropping) ke Kas Lokal</strong>.
    </div>
@else
    <div class="alert alert-success">
        <strong>Kas Operasional (Bergerak):</strong> <strong>Kas Lokal</strong> menerima dana <em>dropping</em> dari Kas Host serta penerimaan lokal, dan menjadi sumber pembayaran seluruh transaksi <strong>Debet (Uang Keluar)</strong> harian.
    </div>
@endif

<div class="kpi-grid-4">
    <div class="kpi-card">
        <div class="kpi-label">Saldo Awal Periode</div>
        <div class="kpi-value">{{ $fmt::rupiah($ledger['saldo_awal_periode']) }}</div>
        <div class="kpi-note">Saldo awal pembukuan: {{ $fmt::rupiah($kas->saldo_awal) }}</div>
    </div>
    <div class="kpi-card accent-kredit">
        <div class="kpi-label">Kredit (Uang Masuk)</div>
        <div class="kpi-value" style="color: var(--kredit-color);">{{ $fmt::rupiah($ledger['total_kredit']) }}</div>
        <div class="kpi-note">Sesuai filter periode</div>
    </div>
    <div class="kpi-card accent-debet">
        <div class="kpi-label">Debet ({{ $isHost ? 'Dropping Keluar' : 'Uang Keluar' }})</div>
        <div class="kpi-value" style="color: var(--debet-color);">{{ $fmt::rupiah($ledger['total_debet']) }}</div>
        <div class="kpi-note">Sesuai filter periode</div>
    </div>
    <div class="kpi-card {{ $isHost ? 'accent-host' : 'accent-lokal' }}">
        <div class="kpi-label">Saldo Terkini {{ $kas->nama }}</div>
        <div class="kpi-value" style="color: var(--accent-cyan);">{{ $fmt::rupiah($ledger['saldo_terkini']) }}</div>
        <div class="kpi-note">Saldo otomatis: Awal + Kredit - Debet</div>
    </div>
</div>

@if($isHost && $user && $user->canManageKeuangan())
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengaturan Saldo Awal Rekening Induk (Kas Host)</h2>
                <div class="card-subtitle">Dikelola khusus oleh Bendahara</div>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('kas.saldo-awal', $kas) }}" method="POST" class="filter-bar" style="margin-bottom: 0; background: transparent; border: none; padding: 0;">
                @csrf
                @method('PATCH')
                <div class="filter-item" style="max-width: 240px;">
                    <label for="saldo_awal">Saldo Awal (Rp)</label>
                    <input type="number" step="1" min="0" id="saldo_awal" name="saldo_awal" class="form-control" value="{{ old('saldo_awal', (int) $kas->saldo_awal) }}" required>
                </div>
                <div class="filter-item">
                    <label for="keterangan">Keterangan Unit Kas</label>
                    <input type="text" id="keterangan" name="keterangan" class="form-control" value="{{ old('keterangan', $kas->keterangan) }}">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Simpan Saldo Awal</button>
                </div>
            </form>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Buku Mutasi {{ $kas->nama }}</h2>
            <div class="card-subtitle">Menampilkan saldo berjalan otomatis per transaksi</div>
        </div>
        @if($user && $user->canInputTransaksi())
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('transaksi.kredit', ['kas_account_id' => $kas->id]) }}" class="btn btn-kredit btn-sm">+ Catat Kredit (Masuk)</a>
                @if($isHost)
                    <a href="{{ route('transfer.index') }}" class="btn btn-primary btn-sm">Dropping ke Kas Lokal</a>
                @else
                    <a href="{{ route('transaksi.debet', ['kas_account_id' => $kas->id]) }}" class="btn btn-debet btn-sm">- Catat Debet (Keluar)</a>
                @endif
            </div>
        @endif
    </div>
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <div class="filter-item">
                <label for="start_date">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="filter-item">
                <label for="end_date">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <div class="filter-item">
                <label for="jenis">Jenis Transaksi</label>
                <select id="jenis" name="jenis" class="form-control">
                    <option value="">Semua Jenis</option>
                    <option value="kredit" {{ ($filters['jenis'] ?? '') === 'kredit' ? 'selected' : '' }}>Kredit (Uang Masuk)</option>
                    <option value="debet" {{ ($filters['jenis'] ?? '') === 'debet' ? 'selected' : '' }}>Debet (Uang Keluar)</option>
                </select>
            </div>
            <div class="filter-item">
                <label for="search">Cari Bukti / Uraian</label>
                <input type="text" id="search" name="search" class="form-control" placeholder="Nomor bukti atau uraian..." value="{{ $filters['search'] ?? '' }}">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                <a href="{{ url()->current() }}" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Bukti</th>
                        <th>Kategori</th>
                        <th>Uraian &amp; Pihak Terkait</th>
                        <th class="num">Kredit (Masuk)</th>
                        <th class="num">Debet (Keluar)</th>
                        <th class="num">Saldo Berjalan</th>
                        @if($user && $user->canInputTransaksi())
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledger['rows'] as $row)
                        <tr>
                            <td>{{ $fmt::tanggal($row->tanggal) }}</td>
                            <td><code>{{ $row->nomor_bukti }}</code></td>
                            <td>
                                @if($row->transfer_id)
                                    <span class="badge badge-transfer">Dropping Antarkas</span>
                                @else
                                    {{ $row->kategori->nama ?? '-' }}
                                @endif
                            </td>
                            <td>
                                <div>{{ $row->uraian }}</div>
                                @if($row->pihak_terkait || $row->referensi)
                                    <div style="font-size: 11.5px; color: var(--ink-muted);">
                                        {{ $row->pihak_terkait }} @if($row->referensi) &bull; Ref: {{ $row->referensi }} @endif
                                    </div>
                                @endif
                            </td>
                            <td class="num" style="color: var(--kredit-color); font-weight: 600;">
                                {{ $row->jenis === 'kredit' ? $fmt::rupiah($row->nominal) : '-' }}
                            </td>
                            <td class="num" style="color: var(--debet-color); font-weight: 600;">
                                {{ $row->jenis === 'debet' ? $fmt::rupiah($row->nominal) : '-' }}
                            </td>
                            <td class="num" style="font-weight: 700;">
                                {{ $fmt::rupiah($row->saldo_berjalan) }}
                            </td>
                            @if($user && $user->canInputTransaksi())
                                <td style="white-space: nowrap;">
                                    @if($row->transfer_id)
                                        <a href="{{ route('transfer.index') }}" class="btn btn-outline btn-sm">Lihat Dropping</a>
                                    @elseif($user->canManageKeuangan() || $row->user_id === $user->id)
                                        <a href="{{ route('transaksi.edit', $row) }}" class="btn btn-outline btn-sm">Ubah</a>
                                        <form action="{{ route('transaksi.destroy', $row) }}" method="POST" style="display:inline;" data-confirm="Hapus transaksi {{ $row->nomor_bukti }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-debet btn-sm">Hapus</button>
                                        </form>
                                    @else
                                        <span style="color: var(--ink-muted); font-size: 12px;">-</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($user && $user->canInputTransaksi()) ? 8 : 7 }}" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                                Tidak ada transaksi pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">TOTAL MUTASI PERIODE INI</td>
                        <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($ledger['total_kredit']) }}</td>
                        <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($ledger['total_debet']) }}</td>
                        <td class="num">{{ $fmt::rupiah($ledger['saldo_akhir_periode']) }}</td>
                        @if($user && $user->canInputTransaksi())
                            <td></td>
                        @endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
