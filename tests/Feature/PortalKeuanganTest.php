<?php

namespace Tests\Feature;

use App\Models\KasAccount;
use App\Models\KategoriTransaksi;
use App\Models\RekonsiliasiKas;
use App\Models\Transaksi;
use App\Models\TransferKas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private KasAccount $kasHost;
    private KasAccount $kasLokal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->bendahara = User::where('email', 'bendahara@umtb.ac.id')->firstOrFail();
        $this->kasHost = KasAccount::where('tipe', 'host')->firstOrFail();
        $this->kasLokal = KasAccount::where('tipe', 'lokal')->firstOrFail();
    }

    public function test_portal_opens_directly_as_bendahara_without_login_screen(): void
    {
        $this->get('/login')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Keuangan');
        $this->assertAuthenticatedAs($this->bendahara);

        $protectedRoutes = [
            '/dashboard',
            '/kas-umum',
            '/kas-host',
            '/kas-lokal',
            '/transaksi/debet',
            '/transfer',
            '/rekonsiliasi',
            '/laporan',
            '/users',
        ];

        foreach ($protectedRoutes as $uri) {
            $this->get($uri)->assertOk();
        }

        // Non-bendahara roles are still rejected with 403 if explicitly set
        foreach (['admin', 'pimpinan', 'operator'] as $role) {
            $nonUser = User::create([
                'name' => 'Non Bendahara ' . $role,
                'email' => $role . '@test.umtb.ac.id',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($nonUser)->get('/dashboard')->assertForbidden();
        }
    }

    public function test_initial_seeded_balances_start_at_zero_rupiah_with_host_and_lokal(): void
    {
        $this->assertEquals(2, KasAccount::count());
        $this->assertEquals(0.0, $this->kasHost->saldoTerkini());
        $this->assertEquals(0.0, $this->kasLokal->saldoTerkini());
        $this->assertEquals(0, Transaksi::count());
        $this->assertEquals(0, TransferKas::count());
        $this->assertEquals(0, RekonsiliasiKas::count());

        $this->actingAs($this->bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp 0');
    }

    public function test_seeder_is_idempotent_for_cloud_deploys(): void
    {
        $this->seed();

        $this->assertEquals(1, User::count());
        $this->assertEquals(2, KasAccount::count());
        $this->assertEquals(10, KategoriTransaksi::count());
    }

    public function test_kas_host_blocks_direct_debet_as_inactive_master_bank_account(): void
    {
        $katKredit = KategoriTransaksi::where('jenis', 'kredit')->firstOrFail();
        $katDebet = KategoriTransaksi::where('jenis', 'debet')->firstOrFail();

        // Kredit ke Kas Host (Rekening Induk Bank) diperbolehkan
        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasHost->id,
            'kategori_id' => $katKredit->id,
            'jenis' => 'kredit',
            'nominal' => 25000000,
            'uraian' => 'Penerimaan SPP Masuk Rekening Host',
        ])->assertRedirect('/transaksi/kredit');

        $this->assertEquals(25000000.0, $this->kasHost->saldoTerkini());

        // Debet langsung pada Kas Host wajib ditolak
        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasHost->id,
            'kategori_id' => $katDebet->id,
            'jenis' => 'debet',
            'nominal' => 1000000,
            'uraian' => 'Belanja langsung dari Kas Host (harus ditolak)',
        ])->assertSessionHasErrors('kas_account_id');

        $this->assertEquals(25000000.0, $this->kasHost->saldoTerkini());
    }

    public function test_saldo_awal_setting_is_only_available_on_kas_host_not_kas_lokal(): void
    {
        $this->actingAs($this->bendahara)
            ->get('/kas-lokal')
            ->assertOk()
            ->assertDontSee('Pengaturan Saldo Awal');

        $this->actingAs($this->bendahara)
            ->get('/kas-host')
            ->assertOk()
            ->assertSee('Pengaturan Saldo Awal Rekening Induk (Kas Host)');

        $this->actingAs($this->bendahara)
            ->patch("/kas/{$this->kasLokal->id}/saldo-awal", [
                'saldo_awal' => 50000000,
            ])
            ->assertForbidden();
    }

    public function test_kredit_increases_and_debet_decreases_kas_lokal_saldo(): void
    {
        $awalSaldoLokal = $this->kasLokal->saldoTerkini();
        $katKredit = KategoriTransaksi::where('jenis', 'kredit')->firstOrFail();
        $katDebet = KategoriTransaksi::where('jenis', 'debet')->firstOrFail();

        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasLokal->id,
            'kategori_id' => $katKredit->id,
            'jenis' => 'kredit',
            'nominal' => 5000000,
            'uraian' => 'Uji Penerimaan Kredit Lokal',
        ])->assertRedirect('/transaksi/kredit');

        $this->assertEquals($awalSaldoLokal + 5000000, $this->kasLokal->saldoTerkini());

        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasLokal->id,
            'kategori_id' => $katDebet->id,
            'jenis' => 'debet',
            'nominal' => 1500000,
            'uraian' => 'Uji Pengeluaran Debet Lokal',
        ])->assertRedirect('/transaksi/debet');

        $this->assertEquals($awalSaldoLokal + 5000000 - 1500000, $this->kasLokal->saldoTerkini());
    }

    public function test_pemindahan_dana_dropping_host_to_lokal_atomic_and_validated(): void
    {
        // Isi saldo Kas Host via Kredit Rp 20.000.000
        $katKredit = KategoriTransaksi::where('jenis', 'kredit')->firstOrFail();
        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasHost->id,
            'kategori_id' => $katKredit->id,
            'jenis' => 'kredit',
            'nominal' => 20000000,
            'uraian' => 'Setoran Dana Masuk Rekening Host',
        ])->assertRedirect('/transaksi/kredit');

        $saldoHostSebelum = $this->kasHost->saldoTerkini();
        $saldoLokalSebelum = $this->kasLokal->saldoTerkini();
        $konsolidasiSebelum = $saldoHostSebelum + $saldoLokalSebelum;

        // Transfer ke kas sama ditolak
        $this->actingAs($this->bendahara)->post('/transfer', [
            'tanggal' => now()->toDateString(),
            'dari_kas_id' => $this->kasHost->id,
            'ke_kas_id' => $this->kasHost->id,
            'nominal' => 1000000,
            'keterangan' => 'Tidak valid',
        ])->assertSessionHasErrors('ke_kas_id');

        // Transfer melebihi saldo ditolak
        $this->actingAs($this->bendahara)->post('/transfer', [
            'tanggal' => now()->toDateString(),
            'dari_kas_id' => $this->kasLokal->id,
            'ke_kas_id' => $this->kasHost->id,
            'nominal' => $saldoLokalSebelum + 999999999,
            'keterangan' => 'Saldo tidak cukup',
        ])->assertSessionHasErrors('nominal');

        // Dropping valid Kas Host -> Kas Lokal Rp 10.000.000
        $this->actingAs($this->bendahara)->post('/transfer', [
            'tanggal' => now()->toDateString(),
            'dari_kas_id' => $this->kasHost->id,
            'ke_kas_id' => $this->kasLokal->id,
            'nominal' => 10000000,
            'keterangan' => 'Dropping Dana Operasional ke Kas Lokal',
        ])->assertRedirect('/transfer');

        $transfer = TransferKas::where('keterangan', 'Dropping Dana Operasional ke Kas Lokal')->firstOrFail();
        $this->assertEquals(2, Transaksi::where('transfer_id', $transfer->id)->count());

        $this->assertEquals($saldoHostSebelum - 10000000, $this->kasHost->saldoTerkini());
        $this->assertEquals($saldoLokalSebelum + 10000000, $this->kasLokal->saldoTerkini());
        $this->assertEquals($konsolidasiSebelum, $this->kasHost->saldoTerkini() + $this->kasLokal->saldoTerkini());

        // Pembatalan transfer memulihkan saldo dan menghapus kedua jurnal
        $this->actingAs($this->bendahara)->delete("/transfer/{$transfer->id}")->assertRedirect('/transfer');
        $this->assertDatabaseMissing('transfer_kas', ['id' => $transfer->id]);
        $this->assertEquals(0, Transaksi::where('transfer_id', $transfer->id)->count());
        $this->assertEquals($saldoHostSebelum, $this->kasHost->saldoTerkini());
        $this->assertEquals($saldoLokalSebelum, $this->kasLokal->saldoTerkini());
    }

    public function test_rekonsiliasi_calculates_cocok_and_selisih(): void
    {
        $tanggal = now()->toDateString();
        $saldoPembukuanHost = $this->kasHost->saldoTerkini($tanggal);

        $this->actingAs($this->bendahara)->post('/rekonsiliasi', [
            'tanggal_rekonsiliasi' => $tanggal,
            'kas_account_id' => $this->kasHost->id,
            'saldo_aktual' => $saldoPembukuanHost,
            'catatan' => 'Sesuai rekening koran bank',
        ])->assertRedirect('/rekonsiliasi');

        $cocok = RekonsiliasiKas::where('catatan', 'Sesuai rekening koran bank')->firstOrFail();
        $this->assertEquals('cocok', $cocok->status);
        $this->assertEquals(0.0, (float) $cocok->selisih);

        $this->actingAs($this->bendahara)->post('/rekonsiliasi', [
            'tanggal_rekonsiliasi' => $tanggal,
            'kas_account_id' => $this->kasLokal->id,
            'saldo_aktual' => $this->kasLokal->saldoTerkini($tanggal) - 25000,
            'catatan' => 'Selisih opname kas lokal',
        ])->assertRedirect('/rekonsiliasi');

        $selisih = RekonsiliasiKas::where('catatan', 'Selisih opname kas lokal')->firstOrFail();
        $this->assertEquals('selisih', $selisih->status);
        $this->assertEquals(-25000.0, (float) $selisih->selisih);
    }

    public function test_all_main_pages_render_without_errors(): void
    {
        $routes = [
            '/dashboard',
            '/kas-umum',
            '/kas-lokal',
            '/kas-host',
            '/transaksi/debet',
            '/transaksi/kredit',
            '/transfer',
            '/buku-kas-umum',
            '/rekonsiliasi',
            '/rekapitulasi',
            '/laporan',
            '/users',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($this->bendahara)->get($uri)->assertOk();
        }
    }

    public function test_all_seven_reports_render_preview_pdf_and_excel(): void
    {
        $types = [
            'harian',
            'mingguan',
            'bulanan',
            'tahunan',
            'rekap_lokal_host',
            'posisi_kas_umum',
            'lpj',
        ];

        foreach ($types as $type) {
            $this->actingAs($this->bendahara)
                ->get("/laporan?type={$type}")
                ->assertOk();

            $pdfRes = $this->actingAs($this->bendahara)
                ->get("/laporan/pdf?type={$type}");
            $pdfRes->assertOk();
            $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

            $xlsxRes = $this->actingAs($this->bendahara)
                ->get("/laporan/excel?type={$type}");
            $xlsxRes->assertOk();
            $xlsxContent = $xlsxRes->streamedContent();
            $this->assertStringStartsWith('PK', $xlsxContent);
        }
    }

    public function test_terbilang_and_kwitansi_pdf_download_for_kredit_and_debet(): void
    {
        $this->assertSame('NOL RUPIAH', \App\Support\Format::terbilang(0));
        $this->assertSame('SEBELAS RUPIAH', \App\Support\Format::terbilang(11));
        $this->assertSame('SERIBU RUPIAH', \App\Support\Format::terbilang(1000));
        $this->assertSame('TIGA JUTA DUA RATUS LIMA PULUH RIBU RUPIAH', \App\Support\Format::terbilang(3250000));
        $this->assertSame('SATU MILIAR RUPIAH', \App\Support\Format::terbilang(1000000000));

        $katKredit = KategoriTransaksi::where('jenis', 'kredit')->firstOrFail();
        $katDebet = KategoriTransaksi::where('jenis', 'debet')->firstOrFail();

        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasLokal->id,
            'kategori_id' => $katKredit->id,
            'jenis' => 'kredit',
            'nominal' => 3250000,
            'uraian' => 'Biaya SPP Semester III',
            'pihak_terkait' => 'Ayu Ulan Sari Kokop',
        ])->assertRedirect('/transaksi/kredit');

        $this->actingAs($this->bendahara)->post('/transaksi', [
            'tanggal' => now()->toDateString(),
            'kas_account_id' => $this->kasLokal->id,
            'kategori_id' => $katDebet->id,
            'jenis' => 'debet',
            'nominal' => 750000,
            'uraian' => 'Pembelian ATK Kantor',
            'pihak_terkait' => 'CV Bintang Bintuni',
        ])->assertRedirect('/transaksi/debet');

        $kreditTrx = Transaksi::where('uraian', 'Biaya SPP Semester III')->firstOrFail();
        $debetTrx = Transaksi::where('uraian', 'Pembelian ATK Kantor')->firstOrFail();

        // Kas Lokal lists Kwitansi PDF buttons for both mutations
        $this->actingAs($this->bendahara)
            ->get('/kas-lokal')
            ->assertOk()
            ->assertSee('Kwitansi PDF')
            ->assertSee(route('transaksi.kwitansi', $kreditTrx))
            ->assertSee(route('transaksi.kwitansi', $debetTrx));

        foreach ([$kreditTrx, $debetTrx] as $trx) {
            $res = $this->actingAs($this->bendahara)->get(route('transaksi.kwitansi', $trx));
            $res->assertOk();
            $this->assertStringContainsString('attachment', (string) $res->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }
}
