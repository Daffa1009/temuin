<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Membaca filter rentang bulan (format YYYY-MM) dari query string.
 */
class FilterBulan
{
    /** @return array{0: ?string, 1: ?string} [bulan_dari, bulan_sampai] */
    public static function dari(Request $request): array
    {
        $dari = self::rapikan($request->query('bulan_dari'));
        $sampai = self::rapikan($request->query('bulan_sampai'));

        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari, $sampai];
    }

    private static function rapikan(mixed $nilai): ?string
    {
        $nilai = is_string($nilai) ? trim($nilai) : '';

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1 ? $nilai : null;
    }
}
