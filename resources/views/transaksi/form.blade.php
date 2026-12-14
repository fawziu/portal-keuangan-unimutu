@extends('layouts.app')

@php($isKredit = $jenis === 'kredit')
@php($fmt = \App\Support\Format::class)

@section('title', ($mode === 'edit' ? 'Ubah Transaksi ' : 'Input Transaksi ') . ($isKredit ? 'Kredit' : 'Debet'))
@section('page_title', ($mode === 'edit' ? 'Ubah Transaksi ' : 'Input Transaksi ') . ($isKredit ? 'Kredit (Uang Masuk)' : 'Debet (Uang Keluar)'))
@section('page_subtitle', $isKredit ? 'Kredit menambah saldo kas yang dipilih' : 'Debet mengurangi saldo kas yang dipilih')

@section('content')
<div class="alert {{ $isKredit ? 'alert-success' : 'alert-danger' }}" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
    <div>
        @if($isKredit)
            <strong>KREDIT (Uang Masuk):</strong> Setiap pencatatan Kredit akan <strong>menambah</strong> saldo kas tujuan.
        @else
            <strong>DEBET (Uang Keluar):</strong> Setiap pencatatan Debet akan <strong>mengurangi</strong> saldo kas asal.
        @endif
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('transaksi.kredit') }}" class="btn btn-sm {{ $isKredit ? 'btn-kredit' : 'btn-outline' }}">Mode Kredit (Masuk)</a>
        <a href="{{ route('transaksi.debet') }}" class="btn btn-sm {{ !$isKredit ? 'btn-debet' : 'btn-outline' }}">Mode Debet (Keluar)</a>
    </div>
</div>

<div class="grid-sidebar-form">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">
                    {{ $mode === 'edit' ? 'Perbarui ' . $transaksi->nomor_bukti : 'Formulir ' . ($isKredit ? 'Kredit (Uang Masuk)' : 'Debet (Uang Keluar)') }}
                </h2>
                <div class="card-subtitle">Lengkapi bukti dan nominal dengan benar</div>
            </div>
        </div>
        <div class="card-body">
            <form
                action="{{ $mode === 'edit' ? route('transaksi.update', $transaksi) : route('transaksi.store') }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf
                @if($mode === 'edit')
                    @method('PUT')
                @else
                    <input type="hidden" name="jenis" value="{{ $jenis }}">
                @endif

                <div class="form-group">
                    <label for="tanggal" class="form-label">Tanggal Transaksi</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control"
                           value="{{ old('tanggal', $transaksi?->tanggal?->format('Y-m-d') ?? now()->toDateString()) }}" required>
                </div>

                <div class="form-group">
                    <label for="kas_account_id" class="form-label">Unit Kas</label>
                    <select id="kas_account_id" name="kas_account_id" class="form-control" required>
                        @if($kasAccounts->count() > 1)
                            <option value="">-- Pilih Unit Kas --</option>
                        @endif
                        @foreach($kasAccounts as $kas)
                            <option value="{{ $kas->id }}"
                                {{ (string) old('kas_account_id', $transaksi?->kas_account_id ?? request('kas_account_id') ?? ($kasAccounts->count() === 1 ? $kas->id : '')) === (string) $kas->id ? 'selected' : '' }}>
                                {{ $kas->nama }} ({{ $kas->tipe === 'host' ? 'Rekening Induk Bank' : 'Kas Operasional' }} &bull; Saldo: {{ $fmt::rupiah($kas->saldoTerkini()) }})
                            </option>
                        @endforeach
                    </select>
                    @if(!$isKredit)
                        <div class="form-help">
                            Kas Host dikunci sebagai Rekening Induk Bank (tidak bergerak). Pengeluaran harian dicatat pada Kas Lokal; untuk menyalurkan dana dari Kas Host, gunakan menu <a href="{{ route('transfer.index') }}">Pemindahan Dana Antarkas</a>.
                        </div>
                    @endif
                </div>

                <div class="form-group">
                    <label for="kategori_id" class="form-label">Kategori Transaksi</label>
                    <select id="kategori_id" name="kategori_id" class="form-control">
                        <option value="">-- Pilih Kategori (Opsional) --</option>
                        @foreach($kategoriList as $kat)
                            <option value="{{ $kat->id }}"
                                {{ (string) old('kategori_id', $transaksi?->kategori_id) === (string) $kat->id ? 'selected' : '' }}>
                                {{ $kat->kode }} — {{ $kat->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="nominal" class="form-label">Nominal (Rp)</label>
                    <input type="number" step="1" min="1" id="nominal" name="nominal" class="form-control"
                           data-rupiah-preview="nominalPreview"
                           value="{{ old('nominal', $transaksi ? (int) $transaksi->nominal : '') }}" required>
                    <div class="form-help">Pratinjau: <strong id="nominalPreview">Rp 0</strong></div>
                </div>

                <div class="form-group">
                    <label for="uraian" class="form-label">Uraian Transaksi</label>
                    <input type="text" id="uraian" name="uraian" class="form-control"
                           placeholder="{{ $isKredit ? 'Contoh: Penerimaan SPP Semester Ganjil' : 'Contoh: Pembayaran ATK dan Operasional' }}"
                           value="{{ old('uraian', $transaksi?->uraian) }}" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="pihak_terkait" class="form-label">{{ $isKredit ? 'Penyetor / Sumber' : 'Penerima / Vendor' }}</label>
                        <input type="text" id="pihak_terkait" name="pihak_terkait" class="form-control"
                               value="{{ old('pihak_terkait', $transaksi?->pihak_terkait) }}">
                    </div>
                    <div class="form-group">
                        <label for="referensi" class="form-label">No. Referensi / Kwitansi</label>
                        <input type="text" id="referensi" name="referensi" class="form-control"
                               value="{{ old('referensi', $transaksi?->referensi) }}">
                    </div>
                </div>

                <div class="form-group">
                    <label for="bukti_file" class="form-label">Lampiran Bukti (PDF / JPG / PNG, maks 2 MB)</label>
                    <input type="file" id="bukti_file" name="bukti_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    @if($transaksi?->bukti_file)
                        <div class="form-help">
                            Lampiran saat ini: <a href="{{ asset('storage/' . $transaksi->bukti_file) }}" target="_blank">Lihat berkas</a>
                        </div>
                    @endif
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn {{ $isKredit ? 'btn-kredit' : 'btn-debet' }}" style="flex: 1;">
                        {{ $mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Transaksi ' . ($isKredit ? 'Kredit' : 'Debet') }}
                    </button>
                    @if($mode === 'edit')
                        <a href="{{ route('buku-kas-umum.index') }}" class="btn btn-outline">Batal</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Riwayat {{ $isKredit ? 'Kredit (Uang Masuk)' : 'Debet (Uang Keluar)' }} Terakhir</h2>
                <div class="card-subtitle">10 pencatatan non-transfer terbaru</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Bukti</th>
                        <th>Unit Kas</th>
                        <th>Uraian</th>
                        <th class="num">Nominal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent as $item)
                        <tr>
                            <td>{{ $fmt::tanggal($item->tanggal) }}</td>
                            <td><code>{{ $item->nomor_bukti }}</code></td>
                            <td>{{ $item->kasAccount->nama ?? '-' }}</td>
                            <td>
                                <div>{{ $item->uraian }}</div>
                                @if($item->kategori)
                                    <div style="font-size: 11.5px; color: var(--ink-muted);">{{ $item->kategori->nama }}</div>
                                @endif
                            </td>
                            <td class="num" style="font-weight: 700; color: {{ $isKredit ? 'var(--kredit-color)' : 'var(--debet-color)' }};">
                                {{ $fmt::rupiah($item->nominal) }}
                            </td>
                            <td style="white-space: nowrap;">
                                @if(auth()->user()->canManageKeuangan() || $item->user_id === auth()->id())
                                    <a href="{{ route('transaksi.edit', $item) }}" class="btn btn-outline btn-sm">Ubah</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--ink-muted);">
                                {{ $mode === 'edit' ? 'Sedang menyunting transaksi.' : 'Belum ada transaksi tercatat.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
