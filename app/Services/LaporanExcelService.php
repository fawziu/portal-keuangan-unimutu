<?php

namespace App\Services;

use App\Support\Format;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanExcelService
{
    public function download(array $report): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Keuangan');

        // Institutional Header
        $sheet->setCellValue('A1', 'UNIVERSITAS MUHAMMADIYAH TELUK BINTUNI');
        $sheet->setCellValue('A2', 'PORTAL KEUANGAN UNIMUTU — SISTEM MONITORING KEUANGAN');
        $sheet->setCellValue('A3', $report['title']);
        $sheet->setCellValue('A4', 'Periode: ' . $report['periode_label'] . ($report['selected_kas'] ? ' | Unit Kas: ' . $report['selected_kas']->nama : ' | Semua Unit Kas'));

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF0B4F3A');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10)->getColor()->setARGB('FF4A5D54');
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A4')->getFont()->setSize(10)->setItalic(true);

        $row = 6;

        if ($report['type'] === 'tahunan') {
            $row = $this->writeTahunanTable($sheet, $report, $row);
        } elseif ($report['type'] === 'posisi_kas_umum') {
            $row = $this->writePosisiKasTable($sheet, $report, $row);
        } elseif ($report['type'] === 'rekap_lokal_host') {
            $rekapLokalHost = collect($report['rekap_kas'])
                ->filter(fn ($item) => in_array($item['kas']->tipe, ['lokal', 'host'], true))
                ->values()
                ->all();
            $row = $this->writeRekapKasTable($sheet, $rekapLokalHost, $row, 'RINGKASAN KAS LOKAL DAN KAS HOST');
            $row += 2;
            $row = $this->writeTransaksiTable($sheet, $report, $row, 'RINCIAN TRANSAKSI KAS LOKAL & KAS HOST');
        } elseif ($report['type'] === 'lpj') {
            $row = $this->writeRekapKasTable($sheet, $report['rekap_kas'], $row, '1. REKAPITULASI POSISI KAS');
            $row += 2;
            $row = $this->writeKategoriTable($sheet, $report['kategori_kredit'], $row, '2. RINCIAN PENERIMAAN (KREDIT / UANG MASUK)');
            $row += 2;
            $row = $this->writeKategoriTable($sheet, $report['kategori_debet'], $row, '3. RINCIAN PENGELUARAN (DEBET / UANG KELUAR)');
        } else {
            $row = $this->writeTransaksiTable($sheet, $report, $row, 'DAFTAR TRANSAKSI KEUANGAN');
        }

        // Auto-size columns A..H
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'laporan-' . $report['type'] . '-' . date('Ymd-His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function styleHeaderRow($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0B4F3A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF073828']]],
        ]);
    }

    private function styleDataBorders($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFDCE3DF']]],
        ]);
    }

    private function formatCurrencyRange($sheet, string $range): void
    {
        $sheet->getStyle($range)->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private function writeTransaksiTable($sheet, array $report, int $row, string $heading): int
    {
        $sheet->setCellValue("A{$row}", $heading);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;

        $headers = ['No', 'Tanggal', 'Nomor Bukti', 'Unit Kas', 'Kategori', 'Uraian', 'Kredit (Masuk)', 'Debet (Keluar)'];
        $sheet->fromArray($headers, null, "A{$row}");
        $this->styleHeaderRow($sheet, "A{$row}:H{$row}");
        $row++;

        $startDataRow = $row;
        $no = 1;
        foreach ($report['rows'] as $trx) {
            $kredit = $trx->jenis === 'kredit' ? (float) $trx->nominal : 0;
            $debet = $trx->jenis === 'debet' ? (float) $trx->nominal : 0;

            $sheet->fromArray([
                $no++,
                Format::tanggal($trx->tanggal, 'd/m/Y'),
                $trx->nomor_bukti,
                $trx->kasAccount->nama ?? '-',
                $trx->kategori->nama ?? ($trx->transfer_id ? 'Antarkas' : '-'),
                $trx->uraian,
                $kredit,
                $debet,
            ], null, "A{$row}");
            $row++;
        }

        if ($no === 1) {
            $sheet->setCellValue("A{$row}", 'Tidak ada transaksi pada periode ini.');
            $row++;
        } else {
            $this->styleDataBorders($sheet, "A{$startDataRow}:H" . ($row - 1));
            $this->formatCurrencyRange($sheet, "G{$startDataRow}:H" . ($row - 1));
        }

        // Total Row
        $sheet->setCellValue("A{$row}", 'TOTAL PERIODE');
        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->setCellValue("G{$row}", (float) $report['total_kredit']);
        $sheet->setCellValue("H{$row}", (float) $report['total_debet']);
        $sheet->getStyle("A{$row}:H{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:H{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECF3EF');
        $this->styleDataBorders($sheet, "A{$row}:H{$row}");
        $this->formatCurrencyRange($sheet, "G{$row}:H{$row}");

        return $row + 1;
    }

    private function writeTahunanTable($sheet, array $report, int $row): int
    {
        $sheet->setCellValue("A{$row}", 'RINGKASAN ARUS KAS BULANAN');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;

        $sheet->fromArray(['No', 'Bulan', 'Total Kredit (Masuk)', 'Total Debet (Keluar)', 'Selisih Bersih'], null, "A{$row}");
        $this->styleHeaderRow($sheet, "A{$row}:E{$row}");
        $row++;

        $startDataRow = $row;
        $no = 1;
        $sumKredit = 0.0;
        $sumDebet = 0.0;

        foreach ($report['monthly_breakdown'] as $item) {
            $sheet->fromArray([
                $no++,
                $item['bulan'],
                $item['kredit'],
                $item['debet'],
                $item['selisih'],
            ], null, "A{$row}");
            $sumKredit += $item['kredit'];
            $sumDebet += $item['debet'];
            $row++;
        }

        $this->styleDataBorders($sheet, "A{$startDataRow}:E" . ($row - 1));
        $this->formatCurrencyRange($sheet, "C{$startDataRow}:E" . ($row - 1));

        $sheet->setCellValue("A{$row}", 'TOTAL TAHUNAN');
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("C{$row}", $sumKredit);
        $sheet->setCellValue("D{$row}", $sumDebet);
        $sheet->setCellValue("E{$row}", $sumKredit - $sumDebet);
        $sheet->getStyle("A{$row}:E{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:E{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECF3EF');
        $this->styleDataBorders($sheet, "A{$row}:E{$row}");
        $this->formatCurrencyRange($sheet, "C{$row}:E{$row}");

        return $row + 1;
    }

    private function writePosisiKasTable($sheet, array $report, int $row): int
    {
        $sheet->setCellValue("A{$row}", 'POSISI SALDO KAS UMUM, KAS LOKAL, DAN KAS HOST');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;

        $sheet->fromArray(['Kode', 'Nama Unit Kas', 'Saldo Awal', 'Total Kredit (Masuk)', 'Total Debet (Keluar)', 'Saldo Posisi', 'Status Rekonsiliasi'], null, "A{$row}");
        $this->styleHeaderRow($sheet, "A{$row}:G{$row}");
        $row++;

        $startDataRow = $row;
        $totalSaldo = 0.0;
        $totalKredit = 0.0;
        $totalDebet = 0.0;
        $totalAwal = 0.0;

        foreach ($report['posisi_kas'] as $item) {
            $status = $item['rekonsiliasi']
                ? strtoupper($item['rekonsiliasi']->status) . ' (' . Format::tanggal($item['rekonsiliasi']->tanggal_rekonsiliasi) . ')'
                : 'Belum Direkonsiliasi';

            $sheet->fromArray([
                $item['kas']->kode,
                $item['kas']->nama,
                $item['saldo_awal'],
                $item['kredit'],
                $item['debet'],
                $item['saldo_posisi'],
                $status,
            ], null, "A{$row}");

            $totalAwal += $item['saldo_awal'];
            $totalKredit += $item['kredit'];
            $totalDebet += $item['debet'];
            $totalSaldo += $item['saldo_posisi'];
            $row++;
        }

        $this->styleDataBorders($sheet, "A{$startDataRow}:G" . ($row - 1));
        $this->formatCurrencyRange($sheet, "C{$startDataRow}:F" . ($row - 1));

        $sheet->setCellValue("A{$row}", 'TOTAL KAS UMUM (KONSOLIDASI)');
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("C{$row}", $totalAwal);
        $sheet->setCellValue("D{$row}", $totalKredit);
        $sheet->setCellValue("E{$row}", $totalDebet);
        $sheet->setCellValue("F{$row}", $totalSaldo);
        $sheet->setCellValue("G{$row}", '-');
        $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECF3EF');
        $this->styleDataBorders($sheet, "A{$row}:G{$row}");
        $this->formatCurrencyRange($sheet, "C{$row}:F{$row}");

        return $row + 1;
    }

    private function writeRekapKasTable($sheet, array $rekapKas, int $row, string $heading): int
    {
        $sheet->setCellValue("A{$row}", $heading);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;

        $sheet->fromArray(['Kode', 'Unit Kas', 'Saldo Awal Periode', 'Kredit (Masuk)', 'Debet (Keluar)', 'Saldo Akhir'], null, "A{$row}");
        $this->styleHeaderRow($sheet, "A{$row}:F{$row}");
        $row++;

        $startDataRow = $row;
        $sumAwal = 0.0;
        $sumKredit = 0.0;
        $sumDebet = 0.0;
        $sumAkhir = 0.0;

        foreach ($rekapKas as $item) {
            $sheet->fromArray([
                $item['kas']->kode,
                $item['kas']->nama,
                $item['saldo_awal'],
                $item['kredit'],
                $item['debet'],
                $item['saldo_akhir'],
            ], null, "A{$row}");

            $sumAwal += $item['saldo_awal'];
            $sumKredit += $item['kredit'];
            $sumDebet += $item['debet'];
            $sumAkhir += $item['saldo_akhir'];
            $row++;
        }

        $this->styleDataBorders($sheet, "A{$startDataRow}:F" . ($row - 1));
        $this->formatCurrencyRange($sheet, "C{$startDataRow}:F" . ($row - 1));

        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->setCellValue("C{$row}", $sumAwal);
        $sheet->setCellValue("D{$row}", $sumKredit);
        $sheet->setCellValue("E{$row}", $sumDebet);
        $sheet->setCellValue("F{$row}", $sumAkhir);
        $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:F{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECF3EF');
        $this->styleDataBorders($sheet, "A{$row}:F{$row}");
        $this->formatCurrencyRange($sheet, "C{$row}:F{$row}");

        return $row + 1;
    }

    private function writeKategoriTable($sheet, $items, int $row, string $heading): int
    {
        $sheet->setCellValue("A{$row}", $heading);
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;

        $sheet->fromArray(['Kode', 'Kategori', 'Jumlah Transaksi', 'Total Nominal'], null, "A{$row}");
        $this->styleHeaderRow($sheet, "A{$row}:D{$row}");
        $row++;

        $startDataRow = $row;
        $total = 0.0;
        foreach ($items as $item) {
            $nominal = (float) $item->total_nominal;
            $sheet->fromArray([
                $item->kode,
                $item->nama,
                (int) $item->jumlah_transaksi,
                $nominal,
            ], null, "A{$row}");
            $total += $nominal;
            $row++;
        }

        if ($items->isEmpty()) {
            $sheet->setCellValue("A{$row}", 'Tidak ada data pada periode ini.');
            $row++;
        } else {
            $this->styleDataBorders($sheet, "A{$startDataRow}:D" . ($row - 1));
            $this->formatCurrencyRange($sheet, "D{$startDataRow}:D" . ($row - 1));
        }

        $sheet->setCellValue("A{$row}", 'SUBTOTAL');
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("D{$row}", $total);
        $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECF3EF');
        $this->styleDataBorders($sheet, "A{$row}:D{$row}");
        $this->formatCurrencyRange($sheet, "D{$row}:D{$row}");

        return $row + 1;
    }
}
