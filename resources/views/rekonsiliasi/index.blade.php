@extends('layouts.app')

@section('title', 'Rekonsiliasi Kas')
@section('page_title', 'Rekonsiliasi Kas')
@section('page_subtitle', 'Mencocokkan saldo pembukuan sistem dengan saldo aktual (fisik / rekening bank)')

@section('content')
@php($fmt = \App\Support\Format::class)
@php($user = auth()->user())

<div class="grid-2">
    @foreach($kasAccounts as $kas)
        <div class="kpi-card {{ $kas->tipe === 'host' ? 'accent-host' : 'accent-lokal' }}">
            <div class="kpi-label">
                Saldo Pembukuan {{ $kas->nama }} ({{ $kas->tipe === 'host' ? 'Rekening Koran Bank' : 'Kas Fisik / Operasional' }})
            </div>
            <div class="kpi-value">{{ $fmt::rupiah($kas->saldo_terkini) }}</div>
            <div class="kpi-note">{{ $kas->kode }} &bull; Terhitung otomatis per hari ini</div>
        </div>
    @endforeach
</div>

<div class="{{ ($user && $user->canManageKeuangan()) ? 'grid-sidebar-form' : '' }}">
    @if($user && $user->canManageKeuangan())
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Catat Rekonsiliasi Baru</h2>
                    <div class="card-subtitle">Saldo pembukuan ditarik otomatis dari buku kas</div>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('rekonsiliasi.store') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="rek_tanggal" class="form-label">Tanggal Rekonsiliasi</label>
                        <input type="date" id="rek_tanggal" name="tanggal_rekonsiliasi" class="form-control"
                               value="{{ old('tanggal_rekonsiliasi', now()->toDateString()) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="rek_kas_account_id" class="form-label">Unit Kas</label>
                        <select id="rek_kas_account_id" name="kas_account_id" class="form-control"
                                data-endpoint="{{ route('rekonsiliasi.saldo-pembukuan') }}" required>
                            @foreach($kasAccounts as $kas)
                                <option value="{{ $kas->id }}" {{ (string) old('kas_account_id') === (string) $kas->id ? 'selected' : '' }}>
                                    {{ $kas->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="rek_saldo_pembukuan_display" class="form-label">Saldo Pembukuan (Otomatis)</label>
                        <input type="text" id="rek_saldo_pembukuan_display" class="form-control" readonly
                               style="background: var(--bg-subtle); font-weight: 700;"
                               value="{{ $fmt::rupiah($kasAccounts->first()?->saldo_terkini ?? 0) }}">
                    </div>

                    <div class="form-group">
                        <label for="rek_saldo_aktual" class="form-label">Saldo Aktual (Rekening Koran Bank / Cash Opname) (Rp)</label>
                        <input type="number" step="1" id="rek_saldo_aktual" name="saldo_aktual" class="form-control"
                               value="{{ old('saldo_aktual', (int) ($kasAccounts->first()?->saldo_terkini ?? 0)) }}" required>
                    </div>

                    <div class="alert alert-info" style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-size: 11.5px; font-weight: 700;">PERHITUNGAN SELISIH</div>
                            <strong id="rek_selisih_display" class="num" style="font-size: 16px;">Rp 0</strong>
                        </div>
                        <span id="rek_status_badge" class="badge badge-cocok">COCOK</span>
                    </div>

                    <div class="form-group">
                        <label for="catatan" class="form-label">Catatan Pemeriksaan</label>
                        <textarea id="catatan" name="catatan" rows="3" class="form-control"
                                  placeholder="Contoh: Saldo fisik brankas dan rekening koran sudah sesuai.">{{ old('catatan') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        Simpan Hasil Rekonsiliasi
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Riwayat Rekonsiliasi Kas</h2>
                <div class="card-subtitle">Audit kecocokan saldo pembukuan vs saldo aktual</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Rekonsiliasi</th>
                        <th>Unit Kas</th>
                        <th class="num">Saldo Pembukuan</th>
                        <th class="num">Saldo Aktual</th>
                        <th class="num">Selisih</th>
                        <th>Status</th>
                        <th>Catatan &amp; Petugas</th>
                        @if($user && $user->canManageKeuangan())
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $rek)
                        <tr>
                            <td>{{ $fmt::tanggal($rek->tanggal_rekonsiliasi) }}</td>
                            <td><code>{{ $rek->nomor_rekonsiliasi }}</code></td>
                            <td><strong>{{ $rek->kasAccount->nama ?? '-' }}</strong></td>
                            <td class="num">{{ $fmt::rupiah($rek->saldo_pembukuan) }}</td>
                            <td class="num">{{ $fmt::rupiah($rek->saldo_aktual) }}</td>
                            <td class="num" style="font-weight: 700; color: {{ abs((float) $rek->selisih) < 0.01 ? 'var(--kredit-color)' : 'var(--debet-color)' }};">
                                {{ $fmt::rupiah($rek->selisih) }}
                            </td>
                            <td>
                                <span class="badge {{ $rek->status === 'cocok' ? 'badge-cocok' : 'badge-selisih' }}">
                                    {{ strtoupper($rek->status) }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $rek->catatan ?: '-' }}</div>
                                <div style="font-size: 11.5px; color: var(--ink-muted);">Oleh: {{ $rek->user->name ?? '-' }}</div>
                            </td>
                            @if($user && $user->canManageKeuangan())
                                <td>
                                    <form action="{{ route('rekonsiliasi.destroy', $rek) }}" method="POST" data-confirm="Hapus data rekonsiliasi {{ $rek->nomor_rekonsiliasi }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-debet btn-sm">Hapus</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($user && $user->canManageKeuangan()) ? 9 : 8 }}" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                                Belum ada riwayat rekonsiliasi kas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body pagination-wrap">
            {{ $riwayat->links() }}
        </div>
    </div>
</div>
@endsection
