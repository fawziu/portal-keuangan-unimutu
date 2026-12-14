<?php

namespace Database\Seeders;

use App\Models\KasAccount;
use App\Models\KategoriTransaksi;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengguna (Khusus Bendahara) — idempotent agar aman dijalankan ulang saat deploy
        User::firstOrCreate(
            ['email' => 'bendahara@umtb.ac.id'],
            [
                'name' => 'Hj. Siti Rahmawati, S.E.',
                'password' => 'password',
                'role' => 'bendahara',
                'jabatan' => 'Bendahara Universitas',
                'is_active' => true,
            ]
        );

        // 2. Unit Kas sesuai alur perbankan UNIMUTU (Opsi A: dimulai dari Rp 0)
        KasAccount::firstOrCreate(
            ['kode' => 'KAS-HOST'],
            [
                'nama' => 'Kas Host',
                'tipe' => 'host',
                'saldo_awal' => 0,
                'keterangan' => 'Rekening induk di bank (tidak bergerak untuk belanja harian). Menampung penerimaan utama SPP/UKT, hibah, dan dana yayasan serta menyalurkan dropping ke Kas Lokal.',
                'is_active' => true,
            ]
        );

        KasAccount::firstOrCreate(
            ['kode' => 'KAS-LOKAL'],
            [
                'nama' => 'Kas Lokal',
                'tipe' => 'lokal',
                'saldo_awal' => 0,
                'keterangan' => 'Kas operasional harian kampus yang menerima dropping dari Kas Host serta mencatat pengeluaran operasional harian.',
                'is_active' => true,
            ]
        );

        // 3. Kategori Transaksi (Kredit = Uang Masuk, Debet = Uang Keluar)
        $categories = [
            ['kode' => 'KRD-01', 'nama' => 'Pembayaran SPP & UKT Mahasiswa', 'jenis' => 'kredit', 'keterangan' => 'Penerimaan biaya kuliah reguler dan konversi.'],
            ['kode' => 'KRD-02', 'nama' => 'Biaya Pendaftaran & Herregistrasi', 'jenis' => 'kredit', 'keterangan' => 'Penerimaan mahasiswa baru dan daftar ulang.'],
            ['kode' => 'KRD-03', 'nama' => 'Dana Hibah & Bantuan Yayasan', 'jenis' => 'kredit', 'keterangan' => 'Bantuan operasional Persyarikatan dan hibah eksternal.'],
            ['kode' => 'KRD-04', 'nama' => 'Retribusi Praktikum & Layanan Akademik', 'jenis' => 'kredit', 'keterangan' => 'Biaya laboratorium, legalisir, dan wisuda.'],
            ['kode' => 'KRD-05', 'nama' => 'Penerimaan Lain-lain', 'jenis' => 'kredit', 'keterangan' => 'Penerimaan sah di luar pos utama.'],
            ['kode' => 'DBT-01', 'nama' => 'Gaji Dosen & Tenaga Kependidikan', 'jenis' => 'debet', 'keterangan' => 'Pembayaran gaji bulanan dan honorarium mengajar.'],
            ['kode' => 'DBT-02', 'nama' => 'Operasional Kantor & ATK', 'jenis' => 'debet', 'keterangan' => 'Pembelian ATK, cetak dokumen, dan konsumsi rapat.'],
            ['kode' => 'DBT-03', 'nama' => 'Listrik, Air, Internet & Pemeliharaan', 'jenis' => 'debet', 'keterangan' => 'Tagihan utilitas kampus dan perawatan gedung.'],
            ['kode' => 'DBT-04', 'nama' => 'Kegiatan Kemahasiswaan & Tridharma', 'jenis' => 'debet', 'keterangan' => 'Penelitian, pengabdian masyarakat, dan KKN.'],
            ['kode' => 'DBT-05', 'nama' => 'Pengadaan Sarana & Prasarana', 'jenis' => 'debet', 'keterangan' => 'Belanja perangkat TI, mebelair, dan fasilitas lab.'],
        ];

        foreach ($categories as $category) {
            KategoriTransaksi::firstOrCreate(
                ['kode' => $category['kode']],
                [
                    'nama' => $category['nama'],
                    'jenis' => $category['jenis'],
                    'keterangan' => $category['keterangan'],
                ]
            );
        }
    }
}
