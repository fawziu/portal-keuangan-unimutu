<?php

namespace App\Http\Controllers;

use App\Models\KasAccount;
use App\Models\RekonsiliasiKas;
use App\Services\KeuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasController extends Controller
{
    public function __construct(private KeuanganService $keuangan)
    {
    }

    /**
     * Kas Umum bertindak sebagai kontrol & konsolidasi gabungan (Kas Host + Kas Lokal).
     */
    public function umum(Request $request): View
    {
        $filters = [
            'kas_account_id' => $request->input('kas_account_id'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'jenis' => $request->input('jenis'),
            'search' => $request->input('search'),
            'include_transfer' => $request->boolean('include_transfer', false),
        ];

        $bku = $this->keuangan->getBukuKasUmum($filters);

        $kasOverview = [];
        $totalKonsolidasi = 0.0;
        $totalSaldoAwal = 0.0;

        foreach (KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")->get() as $item) {
            $saldo = $item->saldoTerkini();
            $totalKonsolidasi += $saldo;
            $totalSaldoAwal += (float) $item->saldo_awal;

            $latestRek = RekonsiliasiKas::where('kas_account_id', $item->id)
                ->orderByDesc('tanggal_rekonsiliasi')
                ->orderByDesc('id')
                ->first();

            $kasOverview[] = [
                'kas' => $item,
                'kredit' => $item->totalKredit(),
                'debet' => $item->totalDebet(),
                'saldo' => $saldo,
                'rekonsiliasi' => $latestRek,
            ];
        }

        return view('kas.umum', compact('kasOverview', 'totalKonsolidasi', 'totalSaldoAwal', 'bku', 'filters'));
    }

    public function lokal(Request $request): View
    {
        return $this->renderKas('lokal', $request);
    }

    public function host(Request $request): View
    {
        return $this->renderKas('host', $request);
    }

    private function renderKas(string $tipe, Request $request): View
    {
        $kas = KasAccount::where('tipe', $tipe)->firstOrFail();
        $ledger = $this->keuangan->getKasLedger($kas, $request->only(['start_date', 'end_date', 'jenis', 'search']));

        return view('kas.show', [
            'kas' => $kas,
            'ledger' => $ledger,
            'filters' => $request->only(['start_date', 'end_date', 'jenis', 'search']),
        ]);
    }

    public function updateSaldoAwal(Request $request, KasAccount $kasAccount): RedirectResponse
    {
        if ($kasAccount->tipe !== 'host') {
            abort(403, 'Pengaturan saldo awal hanya tersedia pada Kas Host (Rekening Induk Bank).');
        }

        $validated = $request->validate([
            'saldo_awal' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'saldo_awal.required' => 'Saldo awal wajib diisi.',
            'saldo_awal.numeric' => 'Saldo awal harus berupa angka.',
            'saldo_awal.min' => 'Saldo awal tidak boleh negatif.',
        ]);

        $kasAccount->update([
            'saldo_awal' => $validated['saldo_awal'],
            'keterangan' => $validated['keterangan'] ?? $kasAccount->keterangan,
        ]);

        return back()->with('success', 'Saldo awal ' . $kasAccount->nama . ' berhasil diperbarui.');
    }
}
