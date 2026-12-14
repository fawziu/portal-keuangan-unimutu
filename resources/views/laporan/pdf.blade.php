<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #13221C;
            line-height: 1.4;
        }
        .kop {
            border-bottom: 3px solid #0B4F3A;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .kop-inst {
            font-size: 13px;
            font-weight: bold;
            color: #0B4F3A;
        }
        .kop-sub {
            font-size: 9.5px;
            color: #4A5D54;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            margin: 10px 0 2px;
        }
        .doc-meta {
            font-size: 9.5px;
            color: #4A5D54;
            margin-bottom: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th {
            background: #0B4F3A;
            color: #FFFFFF;
            text-align: left;
            padding: 6px 7px;
            font-size: 9px;
            border: 1px solid #073828;
        }
        td {
            padding: 5px 7px;
            border: 1px solid #CFD8D3;
            font-size: 9px;
            vertical-align: top;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .total-row td {
            background: #EAF2EE;
            font-weight: bold;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            margin: 10px 0 6px;
            color: #0B4F3A;
        }
        .signatures {
            width: 100%;
            margin-top: 22px;
            border: none;
        }
        .signatures td {
            border: none;
            width: 50%;
            text-align: center;
            padding-top: 8px;
        }
        .sign-space {
            height: 48px;
        }
    </style>
</head>
<body>
@php($fmt = \App\Support\Format::class)
@php($logoPath = public_path('images/logo-unimutu.jpg'))
@php($logoSrc = file_exists($logoPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath)) : null)

<div class="kop">
    <table style="width: 100%; margin: 0; border: none;">
        <tr>
            @if($logoSrc)
                <td style="width: 50px; border: none; padding: 0 10px 0 0; vertical-align: middle;">
                    <img src="{{ $logoSrc }}" alt="Logo UNIMUTU" style="width: 44px; height: 44px;">
                </td>
            @endif
            <td style="border: none; padding: 0; vertical-align: middle;">
                <div class="kop-inst">UNIVERSITAS MUHAMMADIYAH TELUK BINTUNI</div>
                <div class="kop-sub">PORTAL KEUANGAN UNIMUTU — SISTEM MONITORING KEUANGAN</div>
            </td>
        </tr>
    </table>
</div>

<div class="doc-title">{{ $report['title'] }}</div>
<div class="doc-meta">
    Periode: <strong>{{ $report['periode_label'] }}</strong>
    @if($report['selected_kas'])
        | Unit Kas: <strong>{{ $report['selected_kas']->nama }}</strong>
    @else
        | Unit Kas: <strong>Semua Unit Kas</strong>
    @endif
    | Dicetak: {{ $report['generated_at'] }}
</div>

@if($report['type'] === 'tahunan')
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Bulan</th>
                <th class="num">Total Kredit (Masuk)</th>
                <th class="num">Total Debet (Keluar)</th>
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
                    <td>{{ $row['bulan'] }}</td>
                    <td class="num">{{ $fmt::rupiah($row['kredit']) }}</td>
                    <td class="num">{{ $fmt::rupiah($row['debet']) }}</td>
                    <td class="num">{{ $fmt::rupiah($row['selisih']) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">TOTAL TAHUNAN</td>
                <td class="num">{{ $fmt::rupiah($sumK) }}</td>
                <td class="num">{{ $fmt::rupiah($sumD) }}</td>
                <td class="num">{{ $fmt::rupiah($sumK - $sumD) }}</td>
            </tr>
        </tbody>
    </table>
@elseif($report['type'] === 'posisi_kas_umum')
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Unit Kas</th>
                <th class="num">Saldo Awal</th>
                <th class="num">Kredit (Masuk)</th>
                <th class="num">Debet (Keluar)</th>
                <th class="num">Saldo Posisi</th>
                <th>Rekonsiliasi</th>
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
                    <td>{{ $item['kas']->kode }}</td>
                    <td>{{ $item['kas']->nama }}</td>
                    <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                    <td class="num">{{ $fmt::rupiah($item['kredit']) }}</td>
                    <td class="num">{{ $fmt::rupiah($item['debet']) }}</td>
                    <td class="num">{{ $fmt::rupiah($item['saldo_posisi']) }}</td>
                    <td>
                        {{ $item['rekonsiliasi'] ? strtoupper($item['rekonsiliasi']->status) . ' (' . $fmt::tanggal($item['rekonsiliasi']->tanggal_rekonsiliasi) . ')' : 'Belum ada' }}
                    </td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">TOTAL KAS UMUM (KONSOLIDASI)</td>
                <td class="num">{{ $fmt::rupiah($pAwal) }}</td>
                <td class="num">{{ $fmt::rupiah($pK) }}</td>
                <td class="num">{{ $fmt::rupiah($pD) }}</td>
                <td class="num">{{ $fmt::rupiah($pSaldo) }}</td>
                <td>-</td>
            </tr>
        </tbody>
    </table>
@elseif($report['type'] === 'lpj')
    <div class="section-title">A. Rekapitulasi Posisi Kas</div>
    <table>
        <thead>
            <tr>
                <th>Unit Kas</th>
                <th class="num">Saldo Awal</th>
                <th class="num">Kredit (Masuk)</th>
                <th class="num">Debet (Keluar)</th>
                <th class="num">Saldo Akhir</th>
                <th>Status Rekonsiliasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['rekap_kas'] as $item)
                <tr>
                    <td>{{ $item['kas']->nama }}</td>
                    <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                    <td class="num">{{ $fmt::rupiah($item['kredit']) }}</td>
                    <td class="num">{{ $fmt::rupiah($item['debet']) }}</td>
                    <td class="num">{{ $fmt::rupiah($item['saldo_akhir']) }}</td>
                    <td>{{ $item['rekonsiliasi'] ? strtoupper($item['rekonsiliasi']->status) : 'Belum' }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>TOTAL KAS UMUM (KONSOLIDASI)</td>
                <td class="num">{{ $fmt::rupiah($report['grand_saldo_awal']) }}</td>
                <td class="num">{{ $fmt::rupiah($report['grand_kredit']) }}</td>
                <td class="num">{{ $fmt::rupiah($report['grand_debet']) }}</td>
                <td class="num">{{ $fmt::rupiah($report['grand_saldo_akhir']) }}</td>
                <td>-</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">B. Rincian Penerimaan (Kredit / Uang Masuk)</div>
    <table>
        <thead><tr><th>Kategori</th><th class="num">Jumlah</th><th class="num">Total Nominal</th></tr></thead>
        <tbody>
            @forelse($report['kategori_kredit'] as $kat)
                <tr><td>{{ $kat->nama }}</td><td class="num">{{ $kat->jumlah_transaksi }}</td><td class="num">{{ $fmt::rupiah($kat->total_nominal) }}</td></tr>
            @empty
                <tr><td colspan="3">Tidak ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">C. Rincian Pengeluaran (Debet / Uang Keluar)</div>
    <table>
        <thead><tr><th>Kategori</th><th class="num">Jumlah</th><th class="num">Total Nominal</th></tr></thead>
        <tbody>
            @forelse($report['kategori_debet'] as $kat)
                <tr><td>{{ $kat->nama }}</td><td class="num">{{ $kat->jumlah_transaksi }}</td><td class="num">{{ $fmt::rupiah($kat->total_nominal) }}</td></tr>
            @empty
                <tr><td colspan="3">Tidak ada pengeluaran.</td></tr>
            @endforelse
        </tbody>
    </table>
@else
    @if($report['type'] === 'rekap_lokal_host')
        <div class="section-title">Ringkasan Kas Lokal &amp; Kas Host</div>
        <table>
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
                            <td>{{ $item['kas']->nama }}</td>
                            <td class="num">{{ $fmt::rupiah($item['saldo_awal']) }}</td>
                            <td class="num">{{ $fmt::rupiah($item['kredit']) }}</td>
                            <td class="num">{{ $fmt::rupiah($item['debet']) }}</td>
                            <td class="num">{{ $fmt::rupiah($item['saldo_akhir']) }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">Daftar Transaksi Keuangan</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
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
            @forelse($report['rows'] as $i => $trx)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $fmt::tanggal($trx->tanggal, 'd/m/Y') }}</td>
                    <td>{{ $trx->nomor_bukti }}</td>
                    <td>{{ $trx->kasAccount->nama ?? '-' }}</td>
                    <td>{{ $trx->kategori->nama ?? ($trx->transfer_id ? 'Antarkas' : '-') }}</td>
                    <td>{{ $trx->uraian }}</td>
                    <td class="num">{{ $trx->jenis === 'kredit' ? $fmt::rupiah($trx->nominal) : '-' }}</td>
                    <td class="num">{{ $trx->jenis === 'debet' ? $fmt::rupiah($trx->nominal) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align: center;">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="6">TOTAL PERIODE</td>
                <td class="num">{{ $fmt::rupiah($report['total_kredit']) }}</td>
                <td class="num">{{ $fmt::rupiah($report['total_debet']) }}</td>
            </tr>
        </tbody>
    </table>
@endif

<table class="signatures">
    <tr>
        <td>
            Mengetahui,<br>
            <strong>Pimpinan Universitas Muhammadiyah Teluk Bintuni</strong>
            <div class="sign-space"></div>
            ( ................................................... )
        </td>
        <td>
            Teluk Bintuni, {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}<br>
            <strong>Bendahara Universitas</strong>
            <div class="sign-space"></div>
            <strong>( {{ auth()->user()->name ?? 'Asep Suryadi' }} )</strong>
        </td>
    </tr>
</table>
</body>
</html>
