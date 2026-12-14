<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KasAccount extends Model
{
    protected $table = 'kas_accounts';

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'saldo_awal',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'saldo_awal' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'kas_account_id');
    }

    public function rekonsiliasi(): HasMany
    {
        return $this->hasMany(RekonsiliasiKas::class, 'kas_account_id');
    }

    public function transferKeluar(): HasMany
    {
        return $this->hasMany(TransferKas::class, 'dari_kas_id');
    }

    public function transferMasuk(): HasMany
    {
        return $this->hasMany(TransferKas::class, 'ke_kas_id');
    }

    /**
     * Kredit = uang masuk (+) sesuai PRD.
     */
    public function totalKredit(?string $untilDate = null): float
    {
        $query = $this->transaksi()->where('jenis', 'kredit');
        if ($untilDate !== null) {
            $query->whereDate('tanggal', '<=', $untilDate);
        }

        return (float) $query->sum('nominal');
    }

    /**
     * Debet = uang keluar (-) sesuai PRD.
     */
    public function totalDebet(?string $untilDate = null): float
    {
        $query = $this->transaksi()->where('jenis', 'debet');
        if ($untilDate !== null) {
            $query->whereDate('tanggal', '<=', $untilDate);
        }

        return (float) $query->sum('nominal');
    }

    /**
     * Saldo = saldo_awal + total_kredit (masuk) - total_debet (keluar).
     */
    public function saldoTerkini(?string $untilDate = null): float
    {
        return (float) $this->saldo_awal + $this->totalKredit($untilDate) - $this->totalDebet($untilDate);
    }
}
