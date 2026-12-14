<?php

namespace App\Http\Controllers;

use App\Models\KasAccount;
use App\Models\TransferKas;
use App\Services\KeuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransferKasController extends Controller
{
    public function __construct(private KeuanganService $keuangan)
    {
    }

    public function index(): View
    {
        $kasAccounts = KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")
            ->get()
            ->map(function (KasAccount $kas) {
                $kas->saldo_terkini = $kas->saldoTerkini();
                return $kas;
            });

        $totalKonsolidasi = (float) $kasAccounts->sum('saldo_terkini');

        $transfers = TransferKas::with(['dariKas', 'keKas', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15);

        return view('transfer.index', compact('kasAccounts', 'totalKonsolidasi', 'transfers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'dari_kas_id' => ['required', 'exists:kas_accounts,id'],
            'ke_kas_id' => ['required', 'exists:kas_accounts,id', 'different:dari_kas_id'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'tanggal.required' => 'Tanggal pemindahan wajib diisi.',
            'dari_kas_id.required' => 'Kas asal wajib dipilih.',
            'ke_kas_id.required' => 'Kas tujuan wajib dipilih.',
            'ke_kas_id.different' => 'Kas tujuan harus berbeda dengan kas asal.',
            'nominal.required' => 'Nominal pemindahan wajib diisi.',
            'nominal.min' => 'Nominal pemindahan minimal Rp 1.',
            'keterangan.required' => 'Keterangan pemindahan wajib diisi.',
        ]);

        $transfer = $this->keuangan->createTransfer($validated, $request->user());

        return redirect()
            ->route('transfer.index')
            ->with('success', "Pemindahan dana {$transfer->nomor_transfer} berhasil dicatat (Debet pada kas asal & Kredit pada kas tujuan).");
    }

    public function destroy(TransferKas $transfer): RedirectResponse
    {
        $nomor = $transfer->nomor_transfer;

        DB::transaction(function () use ($transfer) {
            $transfer->transaksi()->delete();
            $transfer->delete();
        });

        return redirect()
            ->route('transfer.index')
            ->with('success', "Pemindahan dana {$nomor} beserta jurnal Debet/Kredit terkait berhasil dibatalkan.");
    }
}
