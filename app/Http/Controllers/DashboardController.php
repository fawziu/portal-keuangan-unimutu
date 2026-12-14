<?php

namespace App\Http\Controllers;

use App\Services\KeuanganService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private KeuanganService $keuangan)
    {
    }

    public function index(): View
    {
        $summary = $this->keuangan->getDashboardSummary();

        return view('dashboard.index', compact('summary'));
    }
}
