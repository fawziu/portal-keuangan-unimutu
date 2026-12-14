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

    public static function terbilang(float|int|string|null $amount): string
    {
        $value = (int) round(abs((float) ($amount ?? 0)));
        if ($value === 0) {
            return 'NOL RUPIAH';
        }

        $prefix = (float) ($amount ?? 0) < 0 ? 'MINUS ' : '';

        return $prefix . trim(self::terbilangInt($value)) . ' RUPIAH';
    }

    private static function terbilangInt(int $n): string
    {
        $units = ['', 'SATU', 'DUA', 'TIGA', 'EMPAT', 'LIMA', 'ENAM', 'TUJUH', 'DELAPAN', 'SEMBILAN', 'SEPULUH', 'SEBELAS'];

        if ($n < 12) {
            return $units[$n];
        }
        if ($n < 20) {
            return self::terbilangInt($n - 10) . ' BELAS';
        }
        if ($n < 100) {
            $rem = $n % 10;
            return self::terbilangInt(intdiv($n, 10)) . ' PULUH' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 200) {
            $rem = $n - 100;
            return 'SERATUS' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 1000) {
            $rem = $n % 100;
            return self::terbilangInt(intdiv($n, 100)) . ' RATUS' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 2000) {
            $rem = $n - 1000;
            return 'SERIBU' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 1000000) {
            $rem = $n % 1000;
            return self::terbilangInt(intdiv($n, 1000)) . ' RIBU' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 1000000000) {
            $rem = $n % 1000000;
            return self::terbilangInt(intdiv($n, 1000000)) . ' JUTA' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 1000000000000) {
            $rem = $n % 1000000000;
            return self::terbilangInt(intdiv($n, 1000000000)) . ' MILIAR' . ($rem ? ' ' . self::terbilangInt($rem) : '');
        }

        $rem = $n % 1000000000000;
        return self::terbilangInt(intdiv($n, 1000000000000)) . ' TRILIUN' . ($rem ? ' ' . self::terbilangInt($rem) : '');
    }
}
