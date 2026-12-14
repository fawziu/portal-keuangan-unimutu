<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransferKas extends Model
{
    protected $table = 'transfer_kas';

    protected $fillable = [
        'nomor_transfer',
        'tanggal',
        'dari_kas_id',
        'ke_kas_id',
        'nominal',
        'keterangan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    public function dariKas(): BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'dari_kas_id');
    }

    public function keKas(): BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'ke_kas_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'transfer_id');
    }
}
