<?php

namespace App\Http\Controllers;

use App\Models\KasAccount;
use App\Models\RekonsiliasiKas;
use App\Services\KeuanganService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekonsiliasiController extends Controller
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

        $riwayat = RekonsiliasiKas::with(['kasAccount', 'user'])
            ->orderByDesc('tanggal_rekonsiliasi')
            ->orderByDesc('id')
            ->paginate(15);

        return view('rekonsiliasi.index', compact('kasAccounts', 'riwayat'));
    }

    public function saldoPembukuan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kas_account_id' => ['required', 'exists:kas_accounts,id'],
            'tanggal' => ['nullable', 'date'],
        ]);

        $kas = KasAccount::findOrFail($validated['kas_account_id']);
        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $saldo = $kas->saldoTerkini($tanggal);

        return response()->json([
            'saldo_pembukuan' => $saldo,
            'formatted' => Format::rupiah($saldo),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_rekonsiliasi' => ['required', 'date'],
            'kas_account_id' => ['required', 'exists:kas_accounts,id'],
            'saldo_aktual' => ['required', 'numeric'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal_rekonsiliasi.required' => 'Tanggal rekonsiliasi wajib diisi.',
            'kas_account_id.required' => 'Unit kas wajib dipilih.',
            'saldo_aktual.required' => 'Saldo aktual wajib diisi.',
        ]);

        $kas = KasAccount::findOrFail($validated['kas_account_id']);
        $tanggal = $validated['tanggal_rekonsiliasi'];
        $saldoPembukuan = $kas->saldoTerkini($tanggal);
        $saldoAktual = (float) $validated['saldo_aktual'];
        $selisih = $saldoAktual - $saldoPembukuan;
        $status = abs($selisih) < 0.01 ? 'cocok' : 'selisih';

        $nomor = $this->keuangan->generateNomor('REK', $tanggal, 'rekonsiliasi_kas', 'nomor_rekonsiliasi');

        $rekonsiliasi = RekonsiliasiKas::create([
            'nomor_rekonsiliasi' => $nomor,
            'tanggal_rekonsiliasi' => $tanggal,
            'kas_account_id' => $kas->id,
            'saldo_pembukuan' => $saldoPembukuan,
            'saldo_aktual' => $saldoAktual,
            'selisih' => $selisih,
            'status' => $status,
            'catatan' => $validated['catatan'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        $statusLabel = $status === 'cocok' ? 'COCOK' : 'SELISIH (' . Format::rupiah($selisih) . ')';

        return redirect()
            ->route('rekonsiliasi.index')
            ->with('success', "Rekonsiliasi {$rekonsiliasi->nomor_rekonsiliasi} untuk {$kas->nama} disimpan dengan status {$statusLabel}.");
    }

    public function destroy(RekonsiliasiKas $rekonsiliasi): RedirectResponse
    {
        $nomor = $rekonsiliasi->nomor_rekonsiliasi;
        $rekonsiliasi->delete();

        return redirect()
            ->route('rekonsiliasi.index')
            ->with('success', "Data rekonsiliasi {$nomor} berhasil dihapus.");
    }
}
