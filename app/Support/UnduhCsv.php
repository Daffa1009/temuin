<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh CSV ramah Excel: pemisah titik koma, UTF-8 BOM, dikirim sebagai stream.
 */
class UnduhCsv
{
    /**
     * @param  array<int, string>  $header
     * @param  iterable<int, array<int, mixed>>  $baris
     */
    public static function stream(string $namaFile, array $header, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $baris) {
            // BOM UTF-8 agar Excel membaca huruf/aksen dengan benar
            echo "\xEF\xBB\xBF";

            $out = fopen('php://output', 'w');
            fputcsv($out, $header, ';', '"', '');

            foreach ($baris as $row) {
                fputcsv($out, $row, ';', '"', '');
            }

            fclose($out);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
