<?php

namespace App\Http\Controllers;

use App\Models\KasAccount;
use App\Models\KategoriTransaksi;
use App\Models\Transaksi;
use App\Services\KeuanganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function __construct(private KeuanganService $keuangan)
    {
    }

    public function createDebet(): View
    {
        return $this->renderForm('debet');
    }

    public function createKredit(): View
    {
        return $this->renderForm('kredit');
    }

    private function renderForm(string $jenis): View
    {
        $kasQuery = KasAccount::where('is_active', true)
            ->orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END");

        // Kas Host adalah Rekening Induk Bank (tidak bergerak untuk belanja harian)
        if ($jenis === 'debet') {
            $kasQuery->where('tipe', '!=', 'host');
        }

        $kasAccounts = $kasQuery->get();
        $kategoriList = KategoriTransaksi::whereIn('jenis', [$jenis, 'semua'])
            ->orderBy('kode')
            ->get();

        $recent = Transaksi::with(['kasAccount', 'kategori', 'user'])
            ->where('jenis', $jenis)
            ->whereNull('transfer_id')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('transaksi.form', [
            'mode' => 'create',
            'jenis' => $jenis,
            'transaksi' => null,
            'kasAccounts' => $kasAccounts,
            'kategoriList' => $kategoriList,
            'recent' => $recent,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'kas_account_id' => ['required', 'exists:kas_accounts,id'],
            'kategori_id' => ['nullable', 'exists:kategori_transaksi,id'],
            'jenis' => ['required', 'in:debet,kredit'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'uraian' => ['required', 'string', 'max:255'],
            'pihak_terkait' => ['nullable', 'string', 'max:150'],
            'referensi' => ['nullable', 'string', 'max:100'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'kas_account_id.required' => 'Unit kas wajib dipilih.',
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'nominal.min' => 'Nominal transaksi minimal Rp 1.',
            'uraian.required' => 'Uraian transaksi wajib diisi.',
        ]);

        $kasAccount = KasAccount::findOrFail($validated['kas_account_id']);
        $this->ensureDebetAllowedOnKas($validated['jenis'], $kasAccount);

        $buktiPath = null;
        if ($request->hasFile('bukti_file')) {
            $buktiPath = $request->file('bukti_file')->store('bukti-transaksi', 'public');
        }

        $prefix = $validated['jenis'] === 'kredit' ? 'KRD' : 'DBT';
        $nomorBukti = $this->keuangan->generateNomor($prefix, $validated['tanggal'], 'transaksi', 'nomor_bukti');

        $transaksi = Transaksi::create([
            'nomor_bukti' => $nomorBukti,
            'tanggal' => $validated['tanggal'],
            'kas_account_id' => $kasAccount->id,
            'kategori_id' => $validated['kategori_id'] ?? null,
            'jenis' => $validated['jenis'],
            'nominal' => $validated['nominal'],
            'uraian' => $validated['uraian'],
            'pihak_terkait' => $validated['pihak_terkait'] ?? null,
            'referensi' => $validated['referensi'] ?? null,
            'bukti_file' => $buktiPath,
            'user_id' => $request->user()->id,
        ]);

        $routeName = $transaksi->jenis === 'kredit' ? 'transaksi.kredit' : 'transaksi.debet';
        $label = $transaksi->jenis === 'kredit' ? 'Kredit (Uang Masuk)' : 'Debet (Uang Keluar)';

        return redirect()
            ->route($routeName)
            ->with('success', "Transaksi {$label} berhasil dicatat dengan nomor {$transaksi->nomor_bukti}.");
    }

    public function edit(Request $request, Transaksi $transaksi): View|RedirectResponse
    {
        if ($transaksi->transfer_id !== null) {
            return redirect()->route('transfer.index')
                ->withErrors(['transfer' => 'Transaksi pemindahan dana antarkas hanya dapat dikelola melalui menu Pemindahan Dana Antarkas.']);
        }

        $this->authorizeTransaksiEdit($request, $transaksi);

        $kasQuery = KasAccount::where('is_active', true)
            ->orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END");

        if ($transaksi->jenis === 'debet') {
            $kasQuery->where('tipe', '!=', 'host');
        }

        $kasAccounts = $kasQuery->get();
        $kategoriList = KategoriTransaksi::whereIn('jenis', [$transaksi->jenis, 'semua'])
            ->orderBy('kode')
            ->get();

        return view('transaksi.form', [
            'mode' => 'edit',
            'jenis' => $transaksi->jenis,
            'transaksi' => $transaksi,
            'kasAccounts' => $kasAccounts,
            'kategoriList' => $kategoriList,
            'recent' => collect(),
        ]);
    }

    public function update(Request $request, Transaksi $transaksi): RedirectResponse
    {
        if ($transaksi->transfer_id !== null) {
            return redirect()->route('transfer.index')
                ->withErrors(['transfer' => 'Transaksi pemindahan dana antarkas tidak dapat diubah di sini.']);
        }

        $this->authorizeTransaksiEdit($request, $transaksi);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'kas_account_id' => ['required', 'exists:kas_accounts,id'],
            'kategori_id' => ['nullable', 'exists:kategori_transaksi,id'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'uraian' => ['required', 'string', 'max:255'],
            'pihak_terkait' => ['nullable', 'string', 'max:150'],
            'referensi' => ['nullable', 'string', 'max:100'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $kasAccount = KasAccount::findOrFail($validated['kas_account_id']);
        $this->ensureDebetAllowedOnKas($transaksi->jenis, $kasAccount);

        $buktiPath = $transaksi->bukti_file;
        if ($request->hasFile('bukti_file')) {
            if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
                Storage::disk('public')->delete($buktiPath);
            }
            $buktiPath = $request->file('bukti_file')->store('bukti-transaksi', 'public');
        }

        $transaksi->update([
            'tanggal' => $validated['tanggal'],
            'kas_account_id' => $kasAccount->id,
            'kategori_id' => $validated['kategori_id'] ?? null,
            'nominal' => $validated['nominal'],
            'uraian' => $validated['uraian'],
            'pihak_terkait' => $validated['pihak_terkait'] ?? null,
            'referensi' => $validated['referensi'] ?? null,
            'bukti_file' => $buktiPath,
        ]);

        $kasRoute = match ($kasAccount->tipe) {
            'lokal' => 'kas.lokal',
            'host' => 'kas.host',
            default => 'kas.umum',
        };

        return redirect()
            ->route($kasRoute)
            ->with('success', "Transaksi {$transaksi->nomor_bukti} berhasil diperbarui.");
    }

    public function destroy(Request $request, Transaksi $transaksi): RedirectResponse
    {
        if ($transaksi->transfer_id !== null) {
            return back()->withErrors(['transfer' => 'Transaksi antarkas harus dihapus dari menu Pemindahan Dana Antarkas.']);
        }

        $this->authorizeTransaksiEdit($request, $transaksi);

        if ($transaksi->bukti_file && Storage::disk('public')->exists($transaksi->bukti_file)) {
            Storage::disk('public')->delete($transaksi->bukti_file);
        }

        $nomor = $transaksi->nomor_bukti;
        $transaksi->delete();

        return back()->with('success', "Transaksi {$nomor} berhasil dihapus.");
    }

    public function kwitansi(Transaksi $transaksi): Response
    {
        $transaksi->load(['kasAccount', 'kategori', 'user']);

        $pdf = Pdf::loadView('transaksi.kwitansi-pdf', compact('transaksi'))
            ->setPaper('a4', 'portrait');

        $safeNomor = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($transaksi->nomor_bukti));

        return $pdf->download("kwitansi-{$safeNomor}.pdf");
    }

    private function ensureDebetAllowedOnKas(string $jenis, KasAccount $kasAccount): void
    {
        if ($jenis === 'debet' && $kasAccount->tipe === 'host') {
            throw ValidationException::withMessages([
                'kas_account_id' => 'Kas Host adalah Rekening Induk Bank (tidak bergerak untuk belanja harian). Gunakan menu Pemindahan Dana (Dropping) ke Kas Lokal untuk menyalurkan dana.',
            ]);
        }
    }

    private function authorizeTransaksiEdit(Request $request, Transaksi $transaksi): void
    {
        $user = $request->user();
        if ($user->canManageKeuangan()) {
            return;
        }
        if ($user->isOperator() && $transaksi->user_id === $user->id) {
            return;
        }

        abort(403, 'Anda hanya diperbolehkan mengubah transaksi yang Anda input sendiri.');
    }
}
