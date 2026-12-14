<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekonsiliasiKas extends Model
{
    protected $table = 'rekonsiliasi_kas';

    protected $fillable = [
        'nomor_rekonsiliasi',
        'tanggal_rekonsiliasi',
        'kas_account_id',
        'saldo_pembukuan',
        'saldo_aktual',
        'selisih',
        'status',
        'catatan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rekonsiliasi' => 'date',
            'saldo_pembukuan' => 'decimal:2',
            'saldo_aktual' => 'decimal:2',
            'selisih' => 'decimal:2',
        ];
    }

    public function kasAccount(): BelongsTo
    {
        return $this->belongsTo(KasAccount::class, 'kas_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
