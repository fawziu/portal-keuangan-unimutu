<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public static function rupiah(float|int|string|null $amount, bool $withDecimals = false): string
    {
        $value = (float) ($amount ?? 0);
        $prefix = $value < 0 ? '-Rp ' : 'Rp ';
        $abs = abs($value);
        $decimals = $withDecimals ? 2 : 0;

        return $prefix . number_format($abs, $decimals, ',', '.');
    }

    public static function tanggal(string|\DateTimeInterface|null $date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::parse($date)->locale('id')->translatedFormat($format);
    }

    public static function bulanNama(int $bulan): string
    {
        $names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $names[$bulan] ?? (string) $bulan;
    }
}
