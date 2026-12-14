<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekonsiliasi_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_rekonsiliasi', 45)->unique();
            $table->date('tanggal_rekonsiliasi')->index();
            $table->foreignId('kas_account_id')->constrained('kas_accounts')->restrictOnDelete();
            $table->decimal('saldo_pembukuan', 18, 2);
            $table->decimal('saldo_aktual', 18, 2);
            $table->decimal('selisih', 18, 2);
            $table->enum('status', ['cocok', 'selisih']);
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekonsiliasi_kas');
    }
};
