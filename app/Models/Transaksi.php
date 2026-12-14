<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'nomor_bukti',
        'tanggal',
        'kas_account_id',
        'kategori_id',
        'jenis',
        'nominal',
        'uraian',
        'pihak_terkait',
        'referensi',
        'transfer_id',
        'bukti_file',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    public function kasAccount(): BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'kas_account_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriTransaksi::class, 'kategori_id');
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(TransferKas::class, 'transfer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isDebet(): bool
    {
        return $this->jenis === 'debet';
    }

    public function isKredit(): bool
    {
        return $this->jenis === 'kredit';
    }
}
