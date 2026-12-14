<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_transfer', 40)->unique();
            $table->date('tanggal')->index();
            $table->foreignId('dari_kas_id')->constrained('kas_accounts')->restrictOnDelete();
            $table->foreignId('ke_kas_id')->constrained('kas_accounts')->restrictOnDelete();
            $table->decimal('nominal', 18, 2);
            $table->string('keterangan');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_kas');
    }
};
