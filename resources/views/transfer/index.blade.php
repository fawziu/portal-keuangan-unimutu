@extends('layouts.app')

@section('title', 'Pemindahan Dana Antarkas')
@section('page_title', 'Pemindahan Dana Antarkas (Dropping Bank)')
@section('page_subtitle', 'Menyalurkan dana dari Rekening Induk (Kas Host) ke Kas Operasional (Kas Lokal) atau setoran balik ke bank')

@section('content')
@php($fmt = \App\Support\Format::class)
@php($user = auth()->user())
@php($defaultDari = $kasAccounts->firstWhere('tipe', 'host')?->id ?? $kasAccounts->first()?->id)
@php($defaultKe = $kasAccounts->firstWhere('tipe', 'lokal')?->id ?? $kasAccounts->last()?->id)

<div class="kpi-grid-3">
    @foreach($kasAccounts as $kas)
        <div class="kpi-card {{ $kas->tipe === 'host' ? 'accent-host' : 'accent-lokal' }}">
            <div class="kpi-label">{{ $kas->nama }} ({{ $kas->tipe === 'host' ? 'Rekening Induk Bank' : 'Kas Operasional' }})</div>
            <div class="kpi-value">{{ $fmt::rupiah($kas->saldo_terkini) }}</div>
            <div class="kpi-note">{{ $kas->kode }} &bull; {{ $kas->tipe === 'host' ? 'Sumber utama dropping dana' : 'Penerima dropping operasional' }}</div>
        </div>
    @endforeach

    <div class="kpi-card accent-umum">
        <div class="kpi-label">Total Kas Umum (Konsolidasi)</div>
        <div class="kpi-value" style="color: var(--accent-cyan);">{{ $fmt::rupiah($totalKonsolidasi) }}</div>
        <div class="kpi-note">Dropping internal tidak mengubah total gabungan kas</div>
    </div>
</div>

<div class="{{ ($user && $user->canManageKeuangan()) ? 'grid-sidebar-form' : '' }}">
    @if($user && $user->canManageKeuangan())
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Catat Dropping / Pemindahan Dana</h2>
                    <div class="card-subtitle">Otomatis mencatat Debet pada kas asal &amp; Kredit pada kas tujuan</div>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('transfer.store') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="tanggal" class="form-label">Tanggal Pemindahan</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ old('tanggal', now()->toDateString()) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="dari_kas_id" class="form-label">Dari Kas (Sumber / Debet)</label>
                        <select id="dari_kas_id" name="dari_kas_id" class="form-control" required>
                            @foreach($kasAccounts as $kas)
                                <option value="{{ $kas->id }}" data-saldo="{{ $kas->saldo_terkini }}"
                                    {{ (string) old('dari_kas_id', $defaultDari) === (string) $kas->id ? 'selected' : '' }}>
                                    {{ $kas->nama }} ({{ $fmt::rupiah($kas->saldo_terkini) }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-help" id="transferBalanceHint"></div>
                    </div>

                    <div class="form-group">
                        <label for="ke_kas_id" class="form-label">Ke Kas (Tujuan / Kredit)</label>
                        <select id="ke_kas_id" name="ke_kas_id" class="form-control" required>
                            @foreach($kasAccounts as $kas)
                                <option value="{{ $kas->id }}"
                                    {{ (string) old('ke_kas_id', $defaultKe) === (string) $kas->id ? 'selected' : '' }}>
                                    {{ $kas->nama }} ({{ $fmt::rupiah($kas->saldo_terkini) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nominal" class="form-label">Nominal Pemindahan (Rp)</label>
                        <input type="number" step="1" min="1" id="nominal" name="nominal" class="form-control"
                               data-rupiah-preview="transferNominalPreview"
                               value="{{ old('nominal') }}" required>
                        <div class="form-help">Pratinjau: <strong id="transferNominalPreview">Rp 0</strong></div>
                    </div>

                    <div class="form-group">
                        <label for="keterangan" class="form-label">Keterangan Pemindahan</label>
                        <input type="text" id="keterangan" name="keterangan" class="form-control"
                               placeholder="Contoh: Dropping dana operasional dari Kas Host ke Kas Lokal"
                               value="{{ old('keterangan') }}" required>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        Proses Pemindahan Dana
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Riwayat Pemindahan Dana Antarkas</h2>
                <div class="card-subtitle">Dropping dana Kas Host &rarr; Kas Lokal maupun setoran balik Kas Lokal &rarr; Kas Host</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Transfer</th>
                        <th>Dari Kas (Debet)</th>
                        <th>Ke Kas (Kredit)</th>
                        <th>Keterangan</th>
                        <th class="num">Nominal</th>
                        <th>Petugas</th>
                        @if($user && $user->canManageKeuangan())
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $trf)
                        <tr>
                            <td>{{ $fmt::tanggal($trf->tanggal) }}</td>
                            <td><code>{{ $trf->nomor_transfer }}</code></td>
                            <td><span class="badge badge-debet">{{ $trf->dariKas->nama ?? '-' }}</span></td>
                            <td><span class="badge badge-kredit">{{ $trf->keKas->nama ?? '-' }}</span></td>
                            <td>{{ $trf->keterangan }}</td>
                            <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($trf->nominal) }}</td>
                            <td>{{ $trf->user->name ?? '-' }}</td>
                            @if($user && $user->canManageKeuangan())
                                <td>
                                    <form action="{{ route('transfer.destroy', $trf) }}" method="POST" data-confirm="Batalkan transfer {{ $trf->nomor_transfer }}? Jurnal Debet dan Kredit terkait juga akan dihapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-debet btn-sm">Batalkan</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($user && $user->canManageKeuangan()) ? 8 : 7 }}" style="text-align: center; padding: 28px; color: var(--ink-muted);">
                                Belum ada riwayat pemindahan dana antarkas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body pagination-wrap">
            {{ $transfers->links() }}
        </div>
    </div>
</div>
@endsection
