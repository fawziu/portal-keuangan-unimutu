@extends('layouts.app')

@section('title', 'Laporan Bulanan & Tahunan')
@section('page_title', 'Laporan Otomatis & Cetak PDF / Excel')
@section('page_subtitle', 'Menghasilkan 7 jenis laporan resmi Universitas Muhammadiyah Teluk Bintuni (UNIMUTU)')

@section('content')
@php($fmt = \App\Support\Format::class)
@php($activeType = $report['type'])

<div class="report-tabs">
    @foreach([
        'harian' => '1. Laporan Harian',
        'mingguan' => '2. Laporan Mingguan',
        'bulanan' => '3. Laporan Bulanan',
        'tahunan' => '4. Laporan Tahunan',
        'rekap_lokal_host' => '5. Rekap Kas Lokal & Host',
        'posisi_kas_umum' => '6. Posisi Saldo Kas Umum',
        'lpj' => '7. Laporan Pertanggungjawaban (LPJ)',
    ] as $key => $label)
        <a href="{{ route('laporan.index', ['type' => $key]) }}" class="report-tab {{ $activeType === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('laporan.index') }}" class="filter-bar" style="margin-bottom: 0;">
            <input type="hidden" name="type" value="{{ $activeType }}">

            @if($activeType === 'harian')
                <div class="filter-item">
                    <label for="tanggal">Tanggal Laporan</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ $filters['tanggal'] ?? now()->toDateString() }}">
                </div>
            @elseif(in_array($activeType, ['mingguan', 'rekap_lokal_host', 'lpj'], true))
                <div class="filter-item">
                    <label for="tanggal_mulai">Tanggal Mulai</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="{{ $filters['tanggal_mulai'] ?? $report['start_date'] }}">
                </div>
                <div class="filter-item">
                    <label for="tanggal_selesai">Tanggal Selesai</label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="{{ $filters['tanggal_selesai'] ?? $report['end_date'] }}">
                </div>
            @elseif($activeType === 'bulanan')
                <div class="filter-item">
                    <label for="bulan">Bulan</label>
                    <select id="bulan" name="bulan" class="form-control">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ (int) ($filters['bulan'] ?? now()->month) === $m ? 'selected' : '' }}>
                                {{ $fmt::bulanNama($m) }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div class="filter-item">
                    <label for="tahun">Tahun</label>
                    <input type="number" id="tahun" name="tahun" class="form-control" value="{{ $filters['tahun'] ?? now()->year }}">
                </div>
            @elseif($activeType === 'tahunan')
                <div class="filter-item">
                    <label for="tahun">Tahun Anggaran</label>
                    <input type="number" id="tahun" name="tahun" class="form-control" value="{{ $filters['tahun'] ?? now()->year }}">
                </div>
            @elseif($activeType === 'posisi_kas_umum')
                <div class="filter-item">
                    <label for="tanggal_posisi">Posisi Per Tanggal</label>
                    <input type="date" id="tanggal_posisi" name="tanggal_posisi" class="form-control" value="{{ $filters['tanggal_posisi'] ?? now()->toDateString() }}">
                </div>
            @endif

            @if(!in_array($activeType, ['rekap_lokal_host', 'posisi_kas_umum'], true))
                <div class="filter-item">
                    <label for="kas_account_id">Filter Unit Kas</label>
                    <select id="kas_account_id" name="kas_account_id" class="form-control">
                        <option value="">Semua Unit Kas</option>
                        @foreach($kasAccounts as $kas)
                            <option value="{{ $kas->id }}" {{ (string) ($filters['kas_account_id'] ?? '') === (string) $kas->id ? 'selected' : '' }}>
                                {{ $kas->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary">Tampilkan Pratinjau</button>
                <a href="{{ route('laporan.pdf', array_merge(['type' => $activeType], request()->except('type'))) }}" target="_blank" class="btn btn-debet">
                    Cetak PDF
                </a>
                <a href="{{ route('laporan.excel', array_merge(['type' => $activeType], request()->except('type'))) }}" class="btn btn-gold">
                    Unduh Excel (.xlsx)
                </a>
            </div>
        </form>
    </div>
</div>

{{-- Pratinjau Laporan --}}
<div class="card">
    <div class="card-header" style="background: #F9FBFA;">
        <div>
            <div style="font-size: 11.5px; font-weight: 700; color: var(--sidebar-bg); letter-spacing: 0.05em;">
                UNIVERSITAS MUHAMMADIYAH TELUK BINTUNI (UNIMUTU) &bull; PORTAL KEUANGAN
            </div>
            <h2 class="card-title" style="font-size: 18px; margin-top: 2px;">{{ $report['title'] }}</h2>
            <div class="card-subtitle">
                Periode: <strong>{{ $report['periode_label'] }}</strong>
                @if($report['selected_kas']) &bull; Unit Kas: <strong>{{ $report['selected_kas']->nama }}</strong> @endif
            </div>
        </div>
    </div>

    <div class="card-body">
        @if($activeType === 'tahunan')
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bulan</th>
                            <th class="num">Total Kredit (Uang Masuk)</th>
                            <th class="num">Total Debet (Uang Keluar)</th>
                            <th class="num">Selisih Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($sumK = 0) @php($sumD = 0)
                        @foreach($report['monthly_breakdown'] as $i => $row)
                            @php($sumK += $row['kredit'])
                            @php($sumD += $row['debet'])
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td><strong>{{ $row['bulan'] }}</strong></td>
                                <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($row['kredit']) }}</td>
                                <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($row['debet']) }}</td>
                                <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($row['selisih']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">TOTAL TAHUNAN</td>
                            <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($sumK) }}</td>
                            <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($sumD) }}</td>
                            <td class="num">{{ $fmt::rupiah($sumK - $sumD) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @elseif($activeType === 'posisi_kas_umum')
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Unit Kas</th>
                            <th class="num">Saldo Awal</th>
                            <th class="num">Total Kredit (Masuk)</th>
                            <th class="num">Total Debet (Keluar)</th>
                            <th class="num">Saldo Posisi</th>
                            <th>Rekonsiliasi Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($pAwal = 0) @php($pK = 0) @php($pD = 0) @php($pSaldo = 0)
                        @foreach($report['posisi_kas'] as $item)
                            @php($pAwal += $item['saldo_awal'])
                            @php($pK += $item['kredit'])
                            @php($pD += $item['debet'])
                            @php($pSaldo += $item['saldo_posisi'])
                            <tr>
                                <td><code>{{ $item['kas']->kode }}</code></td>
                                <td><strong>{{ $item['kas']->nama }}</strong></td>
                                <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                                <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($item['kredit']) }}</td>
                                <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($item['debet']) }}</td>
                                <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($item['saldo_posisi']) }}</td>
                                <td>
                                    @if($item['rekonsiliasi'])
                                        <span class="badge {{ $item['rekonsiliasi']->status === 'cocok' ? 'badge-cocok' : 'badge-selisih' }}">
                                            {{ strtoupper($item['rekonsiliasi']->status) }}
                                        </span>
                                        <span style="font-size: 12px; color: var(--ink-muted);">{{ $fmt::tanggal($item['rekonsiliasi']->tanggal_rekonsiliasi) }}</span>
                                    @else
                                        <span style="color: var(--ink-muted);">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">TOTAL KAS UMUM (KONSOLIDASI)</td>
                            <td class="num">{{ $fmt::rupiah($pAwal) }}</td>
                            <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($pK) }}</td>
                            <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($pD) }}</td>
                            <td class="num">{{ $fmt::rupiah($pSaldo) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @elseif($activeType === 'lpj')
            <h3 style="margin-top: 0; font-size: 14.5px;">A. Rekapitulasi Posisi Kas</h3>
            <div class="table-wrap" style="margin-bottom: 20px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Unit Kas</th>
                            <th class="num">Saldo Awal Periode</th>
                            <th class="num">Kredit (Masuk)</th>
                            <th class="num">Debet (Keluar)</th>
                            <th class="num">Saldo Akhir</th>
                            <th>Status Rekonsiliasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['rekap_kas'] as $item)
                            <tr>
                                <td><strong>{{ $item['kas']->nama }}</strong></td>
                                <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                                <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($item['kredit']) }}</td>
                                <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($item['debet']) }}</td>
                                <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($item['saldo_akhir']) }}</td>
                                <td>
                                    @if($item['rekonsiliasi'])
                                        <span class="badge {{ $item['rekonsiliasi']->status === 'cocok' ? 'badge-cocok' : 'badge-selisih' }}">
                                            {{ strtoupper($item['rekonsiliasi']->status) }}
                                        </span>
                                    @else
                                        <span class="badge badge-neutral">Belum Direkonsiliasi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL KAS UMUM (KONSOLIDASI)</td>
                            <td class="num">{{ $fmt::rupiah($report['grand_saldo_awal']) }}</td>
                            <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($report['grand_kredit']) }}</td>
                            <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($report['grand_debet']) }}</td>
                            <td class="num">{{ $fmt::rupiah($report['grand_saldo_akhir']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="grid-2" style="margin-bottom: 0;">
                <div>
                    <h3 style="font-size: 14.5px;">B. Rincian Penerimaan (Kredit)</h3>
                    <table class="data-table">
                        <thead>
                            <tr><th>Kategori</th><th class="num">Jml</th><th class="num">Total</th></tr>
                        </thead>
                        <tbody>
                            @forelse($report['kategori_kredit'] as $kat)
                                <tr>
                                    <td>{{ $kat->nama }}</td>
                                    <td class="num">{{ $kat->jumlah_transaksi }}</td>
                                    <td class="num" style="color: var(--kredit-color); font-weight: 700;">{{ $fmt::rupiah($kat->total_nominal) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" style="text-align:center; color:var(--ink-muted);">Tidak ada data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>
                    <h3 style="font-size: 14.5px;">C. Rincian Pengeluaran (Debet)</h3>
                    <table class="data-table">
                        <thead>
                            <tr><th>Kategori</th><th class="num">Jml</th><th class="num">Total</th></tr>
                        </thead>
                        <tbody>
                            @forelse($report['kategori_debet'] as $kat)
                                <tr>
                                    <td>{{ $kat->nama }}</td>
                                    <td class="num">{{ $kat->jumlah_transaksi }}</td>
                                    <td class="num" style="color: var(--debet-color); font-weight: 700;">{{ $fmt::rupiah($kat->total_nominal) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" style="text-align:center; color:var(--ink-muted);">Tidak ada data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            @if($activeType === 'rekap_lokal_host')
                <h3 style="margin-top: 0; font-size: 14.5px;">Ringkasan Kas Lokal &amp; Kas Host</h3>
                <div class="table-wrap" style="margin-bottom: 20px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Unit Kas</th>
                                <th class="num">Saldo Awal Periode</th>
                                <th class="num">Kredit (Masuk)</th>
                                <th class="num">Debet (Keluar)</th>
                                <th class="num">Saldo Akhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['rekap_kas'] as $item)
                                @if(in_array($item['kas']->tipe, ['lokal', 'host'], true))
                                    <tr>
                                        <td><strong>{{ $item['kas']->nama }}</strong></td>
                                        <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                                        <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($item['kredit']) }}</td>
                                        <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($item['debet']) }}</td>
                                        <td class="num" style="font-weight: 700;">{{ $fmt::rupiah($item['saldo_akhir']) }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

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
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['rows'] as $trx)
                            <tr>
                                <td>{{ $fmt::tanggal($trx->tanggal) }}</td>
                                <td><code>{{ $trx->nomor_bukti }}</code></td>
                                <td>{{ $trx->kasAccount->nama ?? '-' }}</td>
                                <td>{{ $trx->kategori->nama ?? ($trx->transfer_id ? 'Antarkas' : '-') }}</td>
                                <td>{{ $trx->uraian }}</td>
                                <td class="num" style="color: var(--kredit-color);">{{ $trx->jenis === 'kredit' ? $fmt::rupiah($trx->nominal) : '-' }}</td>
                                <td class="num" style="color: var(--debet-color);">{{ $trx->jenis === 'debet' ? $fmt::rupiah($trx->nominal) : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 24px; color: var(--ink-muted);">
                                    Tidak ada transaksi pada periode laporan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5">TOTAL PERIODE</td>
                            <td class="num" style="color: var(--kredit-color);">{{ $fmt::rupiah($report['total_kredit']) }}</td>
                            <td class="num" style="color: var(--debet-color);">{{ $fmt::rupiah($report['total_debet']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
