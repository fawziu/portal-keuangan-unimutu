<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_bukti', 45)->unique();
            $table->date('tanggal')->index();
            $table->foreignId('kas_account_id')->constrained('kas_accounts')->restrictOnDelete();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori_transaksi')->nullOnDelete();
            $table->enum('jenis', ['debet', 'kredit'])->index();
            $table->decimal('nominal', 18, 2);
            $table->string('uraian');
            $table->string('pihak_terkait')->nullable();
            $table->string('referensi')->nullable();
            $table->foreignId('transfer_id')->nullable()->constrained('transfer_kas')->cascadeOnDelete();
            $table->string('bukti_file')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['kas_account_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
