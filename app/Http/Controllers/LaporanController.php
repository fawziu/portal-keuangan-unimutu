<?php

namespace App\Http\Controllers;

use App\Models\KasAccount;
use App\Services\KeuanganService;
use App\Services\LaporanExcelService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    private const ALLOWED_TYPES = [
        'harian',
        'mingguan',
        'bulanan',
        'tahunan',
        'rekap_lokal_host',
        'posisi_kas_umum',
        'lpj',
    ];

    public function __construct(
        private KeuanganService $keuangan,
        private LaporanExcelService $excel
    ) {
    }

    public function index(Request $request): View
    {
        $type = $this->resolveType($request->input('type', 'bulanan'));
        $report = $this->keuangan->buildReportData($type, $request->all());
        $kasAccounts = KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")->get();

        return view('laporan.index', [
            'report' => $report,
            'kasAccounts' => $kasAccounts,
            'filters' => $request->all(),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $type = $this->resolveType($request->input('type', 'bulanan'));
        $report = $this->keuangan->buildReportData($type, $request->all());

        $orientation = in_array($type, ['harian', 'mingguan', 'bulanan', 'rekap_lokal_host'], true)
            ? 'landscape'
            : 'portrait';

        $pdf = Pdf::loadView('laporan.pdf', compact('report'))
            ->setPaper('a4', $orientation);

        $filename = 'laporan-' . $type . '-' . date('Ymd-His') . '.pdf';

        return $pdf->stream($filename);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $type = $this->resolveType($request->input('type', 'bulanan'));
        $report = $this->keuangan->buildReportData($type, $request->all());

        return $this->excel->download($report);
    }

    private function resolveType(?string $type): string
    {
        return in_array($type, self::ALLOWED_TYPES, true) ? $type : 'bulanan';
    }
}
