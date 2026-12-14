<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $transaksi->nomor_bukti }}</title>
    <style>
        @page {
            margin: 18mm 16mm 18mm 16mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1A1F24;
            line-height: 1.45;
            margin: 0;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #8A959E;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .kop-table td {
            vertical-align: top;
            border: none;
            padding: 0 0 10px 0;
        }
        .brand-wrap {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-wrap td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .unimutu-title {
            font-size: 23px;
            font-weight: bold;
            color: #2B5B7E;
            letter-spacing: 0.5px;
            line-height: 1.05;
        }
        .unimutu-sub {
            font-size: 8.5px;
            font-weight: bold;
            color: #465764;
            margin-top: 2px;
        }
        .unimutu-motto {
            font-size: 9px;
            font-style: italic;
            color: #2B5B7E;
            margin-top: 1px;
        }
        .kop-address {
            text-align: right;
            font-size: 8.5px;
            color: #3E4A54;
            line-height: 1.38;
        }
        .kop-address-title {
            font-size: 10px;
            font-weight: bold;
            color: #1E2830;
            margin-bottom: 2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9.5px;
        }
        .meta-table td {
            border: none;
            padding: 2px 4px;
            vertical-align: top;
        }
        .meta-label {
            width: 125px;
            font-weight: bold;
            color: #232B32;
        }
        .meta-val {
            color: #1A1F24;
        }
        .doc-heading {
            text-align: center;
            font-size: 10.5px;
            font-weight: bold;
            color: #1E2830;
            margin: 6px 0 3px;
        }
        .section-bar {
            background: #2B4356;
            color: #FFFFFF;
            text-align: center;
            font-weight: bold;
            font-size: 9.5px;
            letter-spacing: 0.4px;
            padding: 4px 8px;
            border: 1px solid #2B4356;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .items-table th {
            background: #DCE2E6;
            color: #1E2830;
            font-weight: bold;
            font-size: 9.5px;
            padding: 6px 8px;
            border: 1px solid #6E7A83;
            text-align: center;
        }
        .items-table td {
            padding: 6px 8px;
            border: 1px solid #6E7A83;
            font-size: 9.5px;
            vertical-align: middle;
        }
        .col-no {
            width: 42px;
            text-align: center;
        }
        .col-uraian {
            text-align: left;
        }
        .col-nominal {
            width: 195px;
            text-align: right;
            background: #EDE6D3;
            white-space: nowrap;
        }
        .total-row td {
            background: #ECEFF1;
            font-weight: bold;
            font-size: 10px;
            color: #11161A;
        }
        .total-row td.col-nominal {
            background: #E5DEC8;
        }
        .terbilang-label {
            font-weight: bold;
            font-size: 9.5px;
            margin-bottom: 2px;
        }
        .terbilang-value {
            font-weight: bold;
            font-style: italic;
            font-size: 10px;
            color: #11161A;
            margin-bottom: 5px;
        }
        .note-text {
            font-size: 8.5px;
            font-style: italic;
            color: #46525C;
            margin-bottom: 22px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .sign-table td {
            width: 50%;
            border: none;
            text-align: center;
            vertical-align: top;
            font-size: 9.5px;
        }
        .sign-space {
            height: 54px;
        }
        .sign-name {
            font-weight: bold;
            color: #11161A;
        }
        .sign-role {
            font-size: 9px;
            color: #2E3840;
        }
    </style>
</head>
<body>
@php($fmt = \App\Support\Format::class)
@php($isKredit = $transaksi->jenis === 'kredit')
@php($logoPath = public_path('images/logo-unimutu.jpg'))
@php($logoSrc = file_exists($logoPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath)) : null)
@php($bendaharaName = auth()->user()->name ?? ($transaksi->user->name ?? 'Asep Suryadi'))
@php($bendaharaJabatan = auth()->user()->jabatan ?? 'Administrasi Umum dan Keuangan')
@php($pihak = $transaksi->pihak_terkait ?: '..............................')

<table class="kop-table">
    <tr>
        <td style="width: 56%;">
            <table class="brand-wrap">
                <tr>
                    @if($logoSrc)
                        <td style="width: 62px;">
                            <img src="{{ $logoSrc }}" alt="Logo UNIMUTU" style="width: 56px; height: 56px;">
                        </td>
                    @endif
                    <td style="padding-left: 8px;">
                        <div class="unimutu-title">UNIMUTU</div>
                        <div class="unimutu-sub">UNIVERSITAS MUHAMMADIYAH TELUK BINTUNI</div>
                        <div class="unimutu-motto">Watak Tajdid Cerdas Berkemajuan</div>
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 44%;" class="kop-address">
            <div class="kop-address-title">UNIVERSITAS MUHAMMADIYAH TELUK BINTUNI</div>
            Jln. K.H. Ahmad Dahlan, Tisay, Bintuni Timur, Bintuni<br>
            Teluk Bintuni, Papua Barat - 98141<br>
            Telepon : 082364145886<br>
            Website : www.unimutu.ac.id | E-mail : admin@unimutu.ac.id
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td class="meta-label">{{ $isKredit ? 'Penyetor / Pembayar' : 'Penerima / Vendor' }}</td>
        <td class="meta-val" style="width: 36%;">{{ strtoupper($pihak) }}</td>
        <td class="meta-label" style="width: 105px;">Tanggal</td>
        <td class="meta-val">{{ \Carbon\Carbon::parse($transaksi->tanggal)->format('d-M-y') }}</td>
    </tr>
    <tr>
        <td class="meta-label">Nomor Bukti</td>
        <td class="meta-val">{{ $transaksi->nomor_bukti }}</td>
        <td class="meta-label">Jenis Mutasi</td>
        <td class="meta-val">{{ $isKredit ? 'KREDIT (Uang Masuk)' : 'DEBET (Uang Keluar)' }}</td>
    </tr>
    <tr>
        <td class="meta-label">Unit Kas</td>
        <td class="meta-val">{{ $transaksi->kasAccount->nama ?? 'Kas Lokal' }}</td>
        <td class="meta-label">No. Referensi</td>
        <td class="meta-val">{{ $transaksi->referensi ?: '-' }}</td>
    </tr>
</table>

<div class="doc-heading">{{ $isKredit ? 'Kwitansi Pembayaran' : 'Kwitansi Pengeluaran Kas' }}</div>
<div class="section-bar">{{ $isKredit ? 'RINCIAN PEMBAYARAN' : 'RINCIAN PENGELUARAN' }}</div>

<table class="items-table">
    <thead>
        <tr>
            <th class="col-no">No.</th>
            <th>{{ $isKredit ? 'Uraian Pembayaran' : 'Uraian Pengeluaran' }}</th>
            <th style="width: 195px;">Jumlah (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="col-no">1</td>
            <td class="col-uraian">
                @if($transaksi->kategori)
                    <strong>{{ $transaksi->kategori->nama }}</strong><br>
                @elseif($transaksi->transfer_id)
                    <strong>Pemindahan Dana Antarkas</strong><br>
                @endif
                {{ $transaksi->uraian }}
            </td>
            <td class="col-nominal">{{ $fmt::rupiah($transaksi->nominal) }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="2">{{ $isKredit ? 'TOTAL PEMBAYARAN' : 'TOTAL PENGELUARAN' }}</td>
            <td class="col-nominal">{{ $fmt::rupiah($transaksi->nominal) }}</td>
        </tr>
    </tbody>
</table>

<div class="terbilang-label">Terbilang:</div>
<div class="terbilang-value">{{ $fmt::terbilang($transaksi->nominal) }}</div>
<div class="note-text">
    Catatan: {{ $isKredit ? 'Pembayaran dinyatakan sah setelah diterima dan dibubuhi tanda tangan petugas.' : 'Pengeluaran dinyatakan sah setelah disetujui dan dibubuhi tanda tangan petugas.' }}
</div>

<table class="sign-table">
    <tr>
        <td>
            {{ $isKredit ? 'Pembayar' : 'Penerima Dana' }}
            <div class="sign-space"></div>
            <div class="sign-name">{{ strtoupper($pihak) }}</div>
        </td>
        <td>
            {{ $isKredit ? 'Penerima' : 'Bendahara' }}
            <div class="sign-space"></div>
            <div class="sign-name">{{ $bendaharaName }}</div>
            <div class="sign-role">{{ $bendaharaJabatan === 'Bendahara Universitas' ? 'Administrasi Umum dan Keuangan' : $bendaharaJabatan }}</div>
        </td>
    </tr>
</table>
</body>
</html>
