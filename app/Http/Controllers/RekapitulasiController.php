<?php

namespace App\Http\Controllers;

use App\Services\KeuanganService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapitulasiController extends Controller
{
    public function __construct(private KeuanganService $keuangan)
    {
    }

    public function index(Request $request): View
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $rekap = $this->keuangan->getRekapitulasi($startDate, $endDate);

        return view('rekapitulasi.index', [
            'rekap' => $rekap,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }
}
