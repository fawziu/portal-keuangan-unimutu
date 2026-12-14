<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuKasUmumController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\RekapitulasiController;
use App\Http\Controllers\RekonsiliasiController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\TransferKasController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Langsung arahkan /login ke Dashboard tanpa perlu halaman login
Route::get('/login', fn () => redirect()->route('dashboard'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auto.bendahara', 'role:bendahara'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));

    // Dashboard Keuangan
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kas Umum, Kas Lokal, Kas Host
    Route::get('/kas-umum', [KasController::class, 'umum'])->name('kas.umum');
    Route::get('/kas-lokal', [KasController::class, 'lokal'])->name('kas.lokal');
    Route::get('/kas-host', [KasController::class, 'host'])->name('kas.host');
    Route::patch('/kas/{kasAccount}/saldo-awal', [KasController::class, 'updateSaldoAwal'])->name('kas.saldo-awal');

    // Input & Manajemen Transaksi Debet (Uang Keluar) dan Kredit (Uang Masuk)
    Route::get('/transaksi/debet', [TransaksiController::class, 'createDebet'])->name('transaksi.debet');
    Route::get('/transaksi/kredit', [TransaksiController::class, 'createKredit'])->name('transaksi.kredit');
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::get('/transaksi/{transaksi}/edit', [TransaksiController::class, 'edit'])->name('transaksi.edit');
    Route::get('/transaksi/{transaksi}/kwitansi', [TransaksiController::class, 'kwitansi'])->name('transaksi.kwitansi');
    Route::put('/transaksi/{transaksi}', [TransaksiController::class, 'update'])->name('transaksi.update');
    Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');

    // Pemindahan Dana Antarkas
    Route::get('/transfer', [TransferKasController::class, 'index'])->name('transfer.index');
    Route::post('/transfer', [TransferKasController::class, 'store'])->name('transfer.store');
    Route::delete('/transfer/{transfer}', [TransferKasController::class, 'destroy'])->name('transfer.destroy');

    // Buku Kas Umum
    Route::get('/buku-kas-umum', [BukuKasUmumController::class, 'index'])->name('buku-kas-umum.index');

    // Rekonsiliasi Kas
    Route::get('/rekonsiliasi', [RekonsiliasiController::class, 'index'])->name('rekonsiliasi.index');
    Route::get('/rekonsiliasi/saldo-pembukuan', [RekonsiliasiController::class, 'saldoPembukuan'])->name('rekonsiliasi.saldo-pembukuan');
    Route::post('/rekonsiliasi', [RekonsiliasiController::class, 'store'])->name('rekonsiliasi.store');
    Route::delete('/rekonsiliasi/{rekonsiliasi}', [RekonsiliasiController::class, 'destroy'])->name('rekonsiliasi.destroy');

    // Rekapitulasi Keuangan
    Route::get('/rekapitulasi', [RekapitulasiController::class, 'index'])->name('rekapitulasi.index');

    // Laporan Otomatis + Cetak PDF & Excel
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');

    // Manajemen Akun Bendahara
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});
