<?php

namespace App\Http\Controllers;

use App\Services\KeuanganService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BukuKasUmumController extends Controller
{
    public function __construct(private KeuanganService $keuangan)
    {
    }

    public function index(Request $request): View
    {
        $filters = [
            'kas_account_id' => $request->input('kas_account_id'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'jenis' => $request->input('jenis'),
            'search' => $request->input('search'),
            'include_transfer' => $request->boolean('include_transfer', true),
        ];

        $bku = $this->keuangan->getBukuKasUmum($filters);

        return view('buku-kas-umum.index', compact('bku', 'filters'));
    }
}
