<?php

namespace App\Services;

use App\Models\KasAccount;
use App\Models\RekonsiliasiKas;
use App\Models\Transaksi;
use App\Models\TransferKas;
use App\Models\User;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KeuanganService
{
    public function formatRupiah(float|int|string|null $amount, bool $withDecimals = false): string
    {
        return Format::rupiah($amount, $withDecimals);
    }

    public function generateNomor(string $prefix, string $tanggal, string $table, string $column): string
    {
        $ym = Carbon::parse($tanggal)->format('Ym');
        $pattern = "{$prefix}-{$ym}-%";

        $last = DB::table($table)
            ->where($column, 'like', $pattern)
            ->orderByDesc($column)
            ->value($column);

        $nextSeq = 1;
        if ($last) {
            $parts = explode('-', (string) $last);
            $seq = (int) end($parts);
            $nextSeq = $seq + 1;
        }

        $candidate = sprintf('%s-%s-%04d', $prefix, $ym, $nextSeq);
        while (DB::table($table)->where($column, $candidate)->exists()) {
            $nextSeq++;
            $candidate = sprintf('%s-%s-%04d', $prefix, $ym, $nextSeq);
        }

        return $candidate;
    }

    public function getDashboardSummary(): array
    {
        $kasList = KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")
            ->get()
            ->keyBy('tipe');

        $kasHost = $kasList->get('host');
        $kasLokal = $kasList->get('lokal');

        $saldoHost = $kasHost ? $kasHost->saldoTerkini() : 0.0;
        $saldoLokal = $kasLokal ? $kasLokal->saldoTerkini() : 0.0;
        $saldoUmum = $saldoHost + $saldoLokal;

        // Konsolidasi hanya menghitung transaksi riil (di luar mutasi dropping internal antarkas)
        $totalDebet = (float) Transaksi::where('jenis', 'debet')->whereNull('transfer_id')->sum('nominal');
        $totalKredit = (float) Transaksi::where('jenis', 'kredit')->whereNull('transfer_id')->sum('nominal');

        // 6-month trend ending at current month
        $endMonth = Carbon::now()->startOfMonth();
        $monthlySeries = [];
        $maxMonthly = 0.0;

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $endMonth->copy()->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $kredit = (float) Transaksi::where('jenis', 'kredit')
                ->whereNull('transfer_id')
                ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('nominal');
            $debet = (float) Transaksi::where('jenis', 'debet')
                ->whereNull('transfer_id')
                ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('nominal');

            $maxMonthly = max($maxMonthly, $kredit, $debet);

            $monthlySeries[] = [
                'label' => $monthStart->locale('id')->translatedFormat('M Y'),
                'kredit' => $kredit,
                'debet' => $debet,
            ];
        }

        $recentTransaksi = Transaksi::with(['kasAccount', 'kategori', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $latestRekonsiliasi = [];
        foreach (['host', 'lokal'] as $tipe) {
            $kas = $kasList->get($tipe);
            $latestRekonsiliasi[$tipe] = $kas
                ? RekonsiliasiKas::with('user')
                    ->where('kas_account_id', $kas->id)
                    ->orderByDesc('tanggal_rekonsiliasi')
                    ->orderByDesc('id')
                    ->first()
                : null;
        }

        return [
            'kas_host' => $kasHost,
            'kas_lokal' => $kasLokal,
            'total_debet' => $totalDebet,
            'total_kredit' => $totalKredit,
            'saldo_kas_umum' => $saldoUmum,
            'saldo_kas_lokal' => $saldoLokal,
            'saldo_kas_host' => $saldoHost,
            'total_saldo_konsolidasi' => $saldoUmum,
            'monthly_series' => $monthlySeries,
            'max_monthly' => $maxMonthly > 0 ? $maxMonthly : 1.0,
            'recent_transaksi' => $recentTransaksi,
            'latest_rekonsiliasi' => $latestRekonsiliasi,
        ];
    }

    public function getKasLedger(KasAccount $kas, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;
        $jenis = $filters['jenis'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $saldoAwalPeriode = (float) $kas->saldo_awal;
        if ($startDate) {
            $kreditSebelum = (float) $kas->transaksi()
                ->where('jenis', 'kredit')
                ->whereDate('tanggal', '<', $startDate)
                ->sum('nominal');
            $debetSebelum = (float) $kas->transaksi()
                ->where('jenis', 'debet')
                ->whereDate('tanggal', '<', $startDate)
                ->sum('nominal');
            $saldoAwalPeriode += ($kreditSebelum - $debetSebelum);
        }

        $query = $kas->transaksi()
            ->with(['kategori', 'user', 'transfer.dariKas', 'transfer.keKas'])
            ->orderBy('tanggal')
            ->orderBy('id');

        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $periodRows = $query->get();

        $running = $saldoAwalPeriode;
        foreach ($periodRows as $row) {
            $nominal = (float) $row->nominal;
            if ($row->jenis === 'kredit') {
                $running += $nominal;
            } else {
                $running -= $nominal;
            }
            $row->saldo_berjalan = $running;
        }

        $saldoAkhirPeriode = $running;

        $filteredRows = $periodRows->filter(function (Transaksi $row) use ($jenis, $search) {
            if ($jenis && in_array($jenis, ['debet', 'kredit'], true) && $row->jenis !== $jenis) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(
                    $row->nomor_bukti . ' ' .
                    $row->uraian . ' ' .
                    ($row->pihak_terkait ?? '') . ' ' .
                    ($row->referensi ?? '') . ' ' .
                    ($row->kategori->nama ?? '')
                );
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        })->values();

        $totalKredit = (float) $filteredRows->where('jenis', 'kredit')->sum('nominal');
        $totalDebet = (float) $filteredRows->where('jenis', 'debet')->sum('nominal');

        return [
            'kas' => $kas,
            'rows' => $filteredRows,
            'saldo_awal_periode' => $saldoAwalPeriode,
            'total_kredit' => $totalKredit,
            'total_debet' => $totalDebet,
            'saldo_akhir_periode' => $saldoAkhirPeriode,
            'saldo_terkini' => $kas->saldoTerkini(),
        ];
    }

    public function getBukuKasUmum(array $filters = []): array
    {
        $kasAccounts = KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")->get();
        $kasId = ! empty($filters['kas_account_id']) ? (int) $filters['kas_account_id'] : null;
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;
        $jenis = $filters['jenis'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));
        $includeTransfer = array_key_exists('include_transfer', $filters)
            ? (bool) $filters['include_transfer']
            : true;

        $selectedKasQuery = KasAccount::query();
        if ($kasId) {
            $selectedKasQuery->where('id', $kasId);
        }
        $saldoAwalPeriode = (float) $selectedKasQuery->sum('saldo_awal');

        if ($startDate) {
            $beforeQuery = Transaksi::query()->whereDate('tanggal', '<', $startDate);
            if ($kasId) {
                $beforeQuery->where('kas_account_id', $kasId);
            }
            if (! $includeTransfer) {
                $beforeQuery->whereNull('transfer_id');
            }
            $kreditSebelum = (float) (clone $beforeQuery)->where('jenis', 'kredit')->sum('nominal');
            $debetSebelum = (float) (clone $beforeQuery)->where('jenis', 'debet')->sum('nominal');
            $saldoAwalPeriode += ($kreditSebelum - $debetSebelum);
        }

        $query = Transaksi::with(['kasAccount', 'kategori', 'user', 'transfer'])
            ->orderBy('tanggal')
            ->orderBy('id');

        if ($kasId) {
            $query->where('kas_account_id', $kasId);
        }
        if (! $includeTransfer) {
            $query->whereNull('transfer_id');
        }
        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $periodRows = $query->get();

        $running = $saldoAwalPeriode;
        foreach ($periodRows as $row) {
            $nominal = (float) $row->nominal;
            if ($row->jenis === 'kredit') {
                $running += $nominal;
            } else {
                $running -= $nominal;
            }
            $row->saldo_berjalan = $running;
        }

        $saldoAkhir = $running;

        $filteredRows = $periodRows->filter(function (Transaksi $row) use ($jenis, $search) {
            if ($jenis && in_array($jenis, ['debet', 'kredit'], true) && $row->jenis !== $jenis) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(
                    $row->nomor_bukti . ' ' .
                    $row->uraian . ' ' .
                    ($row->pihak_terkait ?? '') . ' ' .
                    ($row->referensi ?? '') . ' ' .
                    ($row->kasAccount->nama ?? '') . ' ' .
                    ($row->kategori->nama ?? '')
                );
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        })->values();

        $totalKredit = (float) $filteredRows->where('jenis', 'kredit')->sum('nominal');
        $totalDebet = (float) $filteredRows->where('jenis', 'debet')->sum('nominal');

        return [
            'kas_accounts' => $kasAccounts,
            'rows' => $filteredRows,
            'saldo_awal_periode' => $saldoAwalPeriode,
            'total_kredit' => $totalKredit,
            'total_debet' => $totalDebet,
            'saldo_akhir' => $saldoAkhir,
            'include_transfer' => $includeTransfer,
        ];
    }

    public function createTransfer(array $data, User $user): TransferKas
    {
        if ((int) $data['dari_kas_id'] === (int) $data['ke_kas_id']) {
            throw ValidationException::withMessages([
                'ke_kas_id' => 'Kas tujuan harus berbeda dengan kas asal.',
            ]);
        }

        $nominal = (float) $data['nominal'];
        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal pemindahan dana harus lebih dari Rp 0.',
            ]);
        }

        return DB::transaction(function () use ($data, $user, $nominal) {
            $dariKas = KasAccount::lockForUpdate()->findOrFail($data['dari_kas_id']);
            $keKas = KasAccount::lockForUpdate()->findOrFail($data['ke_kas_id']);

            $saldoAsal = $dariKas->saldoTerkini();
            if ($saldoAsal < $nominal) {
                throw ValidationException::withMessages([
                    'nominal' => 'Saldo ' . $dariKas->nama . ' tidak mencukupi (tersedia ' . Format::rupiah($saldoAsal) . ').',
                ]);
            }

            $tanggal = Carbon::parse($data['tanggal'])->toDateString();
            $nomorTransfer = $this->generateNomor('TRF', $tanggal, 'transfer_kas', 'nomor_transfer');

            $transfer = TransferKas::create([
                'nomor_transfer' => $nomorTransfer,
                'tanggal' => $tanggal,
                'dari_kas_id' => $dariKas->id,
                'ke_kas_id' => $keKas->id,
                'nominal' => $nominal,
                'keterangan' => $data['keterangan'],
                'user_id' => $user->id,
            ]);

            // 1. Debet (uang keluar) pada Kas Asal
            Transaksi::create([
                'nomor_bukti' => $this->generateNomor('DBT', $tanggal, 'transaksi', 'nomor_bukti'),
                'tanggal' => $tanggal,
                'kas_account_id' => $dariKas->id,
                'kategori_id' => null,
                'jenis' => 'debet',
                'nominal' => $nominal,
                'uraian' => 'Pemindahan Dana ke ' . $keKas->nama . ' — ' . $data['keterangan'],
                'pihak_terkait' => $keKas->nama,
                'referensi' => $nomorTransfer,
                'transfer_id' => $transfer->id,
                'user_id' => $user->id,
            ]);

            // 2. Kredit (uang masuk) pada Kas Tujuan
            Transaksi::create([
                'nomor_bukti' => $this->generateNomor('KRD', $tanggal, 'transaksi', 'nomor_bukti'),
                'tanggal' => $tanggal,
                'kas_account_id' => $keKas->id,
                'kategori_id' => null,
                'jenis' => 'kredit',
                'nominal' => $nominal,
                'uraian' => 'Penerimaan Dana dari ' . $dariKas->nama . ' — ' . $data['keterangan'],
                'pihak_terkait' => $dariKas->nama,
                'referensi' => $nomorTransfer,
                'transfer_id' => $transfer->id,
                'user_id' => $user->id,
            ]);

            return $transfer;
        });
    }

    public function getRekapitulasi(?string $startDate = null, ?string $endDate = null): array
    {
        $kasAccounts = KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")->get();
        $rekapKas = [];

        $grandSaldoAwal = 0.0;
        $grandKredit = 0.0;
        $grandDebet = 0.0;
        $grandSaldoAkhir = 0.0;

        foreach ($kasAccounts as $kas) {
            $saldoAwalPeriode = (float) $kas->saldo_awal;
            if ($startDate) {
                $kreditSebelum = (float) $kas->transaksi()
                    ->where('jenis', 'kredit')
                    ->whereDate('tanggal', '<', $startDate)
                    ->sum('nominal');
                $debetSebelum = (float) $kas->transaksi()
                    ->where('jenis', 'debet')
                    ->whereDate('tanggal', '<', $startDate)
                    ->sum('nominal');
                $saldoAwalPeriode += ($kreditSebelum - $debetSebelum);
            }

            $kreditQuery = $kas->transaksi()->where('jenis', 'kredit');
            $debetQuery = $kas->transaksi()->where('jenis', 'debet');

            if ($startDate) {
                $kreditQuery->whereDate('tanggal', '>=', $startDate);
                $debetQuery->whereDate('tanggal', '>=', $startDate);
            }
            if ($endDate) {
                $kreditQuery->whereDate('tanggal', '<=', $endDate);
                $debetQuery->whereDate('tanggal', '<=', $endDate);
            }

            $kredit = (float) $kreditQuery->sum('nominal');
            $debet = (float) $debetQuery->sum('nominal');
            $saldoAkhir = $saldoAwalPeriode + $kredit - $debet;

            $latestRek = RekonsiliasiKas::where('kas_account_id', $kas->id)
                ->orderByDesc('tanggal_rekonsiliasi')
                ->orderByDesc('id')
                ->first();

            $rekapKas[] = [
                'kas' => $kas,
                'saldo_awal' => $saldoAwalPeriode,
                'kredit' => $kredit,
                'debet' => $debet,
                'saldo_akhir' => $saldoAkhir,
                'rekonsiliasi' => $latestRek,
            ];

            $grandSaldoAwal += $saldoAwalPeriode;
            $grandKredit += $kredit;
            $grandDebet += $debet;
            $grandSaldoAkhir += $saldoAkhir;
        }

        $kategoriQuery = Transaksi::query()
            ->leftJoin('kategori_transaksi', 'transaksi.kategori_id', '=', 'kategori_transaksi.id')
            ->selectRaw("
                COALESCE(kategori_transaksi.kode, 'ANTARKAS') as kode,
                COALESCE(kategori_transaksi.nama, 'Pemindahan Dana Antarkas') as nama,
                transaksi.jenis,
                COUNT(transaksi.id) as jumlah_transaksi,
                SUM(transaksi.nominal) as total_nominal
            ")
            ->groupBy('kategori_transaksi.kode', 'kategori_transaksi.nama', 'transaksi.jenis')
            ->orderBy('transaksi.jenis')
            ->orderByDesc('total_nominal');

        if ($startDate) {
            $kategoriQuery->whereDate('transaksi.tanggal', '>=', $startDate);
        }
        if ($endDate) {
            $kategoriQuery->whereDate('transaksi.tanggal', '<=', $endDate);
        }

        $kategoriRows = $kategoriQuery->get();

        return [
            'rekap_kas' => $rekapKas,
            'grand_saldo_awal' => $grandSaldoAwal,
            'grand_kredit' => $grandKredit,
            'grand_debet' => $grandDebet,
            'grand_saldo_akhir' => $grandSaldoAkhir,
            'kategori_kredit' => $kategoriRows->where('jenis', 'kredit')->values(),
            'kategori_debet' => $kategoriRows->where('jenis', 'debet')->values(),
        ];
    }

    public function buildReportData(string $type, array $filters = []): array
    {
        $now = Carbon::now();
        $kasId = ! empty($filters['kas_account_id']) ? (int) $filters['kas_account_id'] : null;

        $title = '';
        $subtitle = '';
        $periodeLabel = '';
        $startDate = null;
        $endDate = null;

        switch ($type) {
            case 'harian':
                $tanggal = Carbon::parse($filters['tanggal'] ?? $now->toDateString());
                $startDate = $tanggal->toDateString();
                $endDate = $tanggal->toDateString();
                $title = 'LAPORAN KEUANGAN HARIAN';
                $subtitle = 'Rekapitulasi transaksi masuk (Kredit) dan keluar (Debet) harian';
                $periodeLabel = $tanggal->locale('id')->translatedFormat('d F Y');
                break;

            case 'mingguan':
                $start = Carbon::parse($filters['tanggal_mulai'] ?? $now->copy()->startOfWeek()->toDateString());
                $end = Carbon::parse($filters['tanggal_selesai'] ?? $now->copy()->endOfWeek()->toDateString());
                if ($end->lt($start)) {
                    [$start, $end] = [$end, $start];
                }
                $startDate = $start->toDateString();
                $endDate = $end->toDateString();
                $title = 'LAPORAN KEUANGAN MINGGUAN';
                $subtitle = 'Monitoring arus kas mingguan seluruh unit kas';
                $periodeLabel = $start->locale('id')->translatedFormat('d M Y') . ' s.d. ' . $end->locale('id')->translatedFormat('d M Y');
                break;

            case 'bulanan':
                $bulan = max(1, min(12, (int) ($filters['bulan'] ?? $now->month)));
                $tahun = max(2000, min(2100, (int) ($filters['tahun'] ?? $now->year)));
                $start = Carbon::create($tahun, $bulan, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $startDate = $start->toDateString();
                $endDate = $end->toDateString();
                $title = 'LAPORAN KEUANGAN BULANAN';
                $subtitle = 'Laporan transaksi dan posisi saldo kas bulanan';
                $periodeLabel = Format::bulanNama($bulan) . ' ' . $tahun;
                break;

            case 'tahunan':
                $tahun = max(2000, min(2100, (int) ($filters['tahun'] ?? $now->year)));
                $startDate = Carbon::create($tahun, 1, 1)->toDateString();
                $endDate = Carbon::create($tahun, 12, 31)->toDateString();
                $title = 'LAPORAN KEUANGAN TAHUNAN';
                $subtitle = 'Ringkasan arus kas per bulan selama satu tahun anggaran';
                $periodeLabel = 'Tahun Anggaran ' . $tahun;
                break;

            case 'rekap_lokal_host':
                $start = Carbon::parse($filters['tanggal_mulai'] ?? $now->copy()->startOfMonth()->toDateString());
                $end = Carbon::parse($filters['tanggal_selesai'] ?? $now->copy()->endOfMonth()->toDateString());
                if ($end->lt($start)) {
                    [$start, $end] = [$end, $start];
                }
                $startDate = $start->toDateString();
                $endDate = $end->toDateString();
                $title = 'REKAPITULASI KAS LOKAL DAN KAS HOST';
                $subtitle = 'Perbandingan posisi, penerimaan, dan pengeluaran Kas Lokal serta Kas Host';
                $periodeLabel = $start->locale('id')->translatedFormat('d M Y') . ' s.d. ' . $end->locale('id')->translatedFormat('d M Y');
                break;

            case 'posisi_kas_umum':
                $posisiDate = Carbon::parse($filters['tanggal_posisi'] ?? $now->toDateString())->toDateString();
                $endDate = $posisiDate;
                $title = 'LAPORAN POSISI SALDO KAS UMUM';
                $subtitle = 'Posisi saldo Kas Umum beserta keterhubungan Kas Lokal dan Kas Host';
                $periodeLabel = 'Per Tanggal ' . Carbon::parse($posisiDate)->locale('id')->translatedFormat('d F Y');
                break;

            case 'lpj':
            default:
                $type = 'lpj';
                $start = Carbon::parse($filters['tanggal_mulai'] ?? $now->copy()->startOfMonth()->toDateString());
                $end = Carbon::parse($filters['tanggal_selesai'] ?? $now->copy()->endOfMonth()->toDateString());
                if ($end->lt($start)) {
                    [$start, $end] = [$end, $start];
                }
                $startDate = $start->toDateString();
                $endDate = $end->toDateString();
                $title = 'LAPORAN PERTANGGUNGJAWABAN KEUANGAN (LPJ)';
                $subtitle = 'Pertanggungjawaban penerimaan (Kredit), pengeluaran (Debet), dan rekonsiliasi saldo kas';
                $periodeLabel = $start->locale('id')->translatedFormat('d M Y') . ' s.d. ' . $end->locale('id')->translatedFormat('d M Y');
                break;
        }

        $ledger = $this->getBukuKasUmum([
            'kas_account_id' => $type === 'rekap_lokal_host' ? null : $kasId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'include_transfer' => true,
        ]);

        if ($type === 'rekap_lokal_host') {
            $lokalHostIds = KasAccount::whereIn('tipe', ['lokal', 'host'])->pluck('id');
            $ledger['rows'] = $ledger['rows']->whereIn('kas_account_id', $lokalHostIds)->values();
            $ledger['total_kredit'] = (float) $ledger['rows']->where('jenis', 'kredit')->sum('nominal');
            $ledger['total_debet'] = (float) $ledger['rows']->where('jenis', 'debet')->sum('nominal');
        }

        $rekapitulasi = $this->getRekapitulasi($startDate, $endDate);

        // Monthly breakdown for 'tahunan'
        $monthlyBreakdown = [];
        if ($type === 'tahunan') {
            $tahun = max(2000, min(2100, (int) ($filters['tahun'] ?? $now->year)));
            for ($m = 1; $m <= 12; $m++) {
                $mStart = Carbon::create($tahun, $m, 1)->startOfMonth()->toDateString();
                $mEnd = Carbon::create($tahun, $m, 1)->endOfMonth()->toDateString();
                $q = Transaksi::whereBetween('tanggal', [$mStart, $mEnd]);
                if ($kasId) {
                    $q->where('kas_account_id', $kasId);
                }
                $kredit = (float) (clone $q)->where('jenis', 'kredit')->sum('nominal');
                $debet = (float) (clone $q)->where('jenis', 'debet')->sum('nominal');
                $monthlyBreakdown[] = [
                    'bulan' => Format::bulanNama($m),
                    'kredit' => $kredit,
                    'debet' => $debet,
                    'selisih' => $kredit - $debet,
                ];
            }
        }

        // As-of kas position for 'posisi_kas_umum'
        $posisiKas = [];
        if ($type === 'posisi_kas_umum') {
            foreach (KasAccount::orderByRaw("CASE tipe WHEN 'host' THEN 1 WHEN 'lokal' THEN 2 ELSE 3 END")->get() as $kas) {
                $kredit = $kas->totalKredit($endDate);
                $debet = $kas->totalDebet($endDate);
                $saldo = (float) $kas->saldo_awal + $kredit - $debet;
                $latestRek = RekonsiliasiKas::where('kas_account_id', $kas->id)
                    ->whereDate('tanggal_rekonsiliasi', '<=', $endDate)
                    ->orderByDesc('tanggal_rekonsiliasi')
                    ->orderByDesc('id')
                    ->first();
                $posisiKas[] = [
                    'kas' => $kas,
                    'saldo_awal' => (float) $kas->saldo_awal,
                    'kredit' => $kredit,
                    'debet' => $debet,
                    'saldo_posisi' => $saldo,
                    'rekonsiliasi' => $latestRek,
                ];
            }
        }

        $selectedKas = $kasId ? KasAccount::find($kasId) : null;

        return [
            'type' => $type,
            'title' => $title,
            'subtitle' => $subtitle,
            'periode_label' => $periodeLabel,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'selected_kas' => $selectedKas,
            'rows' => $ledger['rows'],
            'saldo_awal_periode' => $ledger['saldo_awal_periode'],
            'total_kredit' => $ledger['total_kredit'],
            'total_debet' => $ledger['total_debet'],
            'saldo_akhir' => $ledger['saldo_akhir'],
            'rekap_kas' => $rekapitulasi['rekap_kas'],
            'grand_saldo_awal' => $rekapitulasi['grand_saldo_awal'],
            'grand_kredit' => $rekapitulasi['grand_kredit'],
            'grand_debet' => $rekapitulasi['grand_debet'],
            'grand_saldo_akhir' => $rekapitulasi['grand_saldo_akhir'],
            'kategori_kredit' => $rekapitulasi['kategori_kredit'],
            'kategori_debet' => $rekapitulasi['kategori_debet'],
            'monthly_breakdown' => $monthlyBreakdown,
            'posisi_kas' => $posisiKas,
            'generated_at' => $now->locale('id')->translatedFormat('d F Y H:i') . ' WIT',
        ];
    }
}
