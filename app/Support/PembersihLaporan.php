<?php

namespace App\Support;

use App\Models\Item;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus satu laporan beserta semua berkasnya.
 * Dipakai saat pemilik/admin menghapus laporan dan oleh perintah
 * pembersihan laporan selesai setelah 30 hari.
 *
 * Baris tabel arsip TIDAK ikut dihapus.
 */
class PembersihLaporan
{
    public static function hapus(Item $item): void
    {
        // Foto barang ada di disk publik
        foreach ($item->fotoPaths() as $foto) {
            Storage::disk('public')->delete($foto);
        }

        // Foto bukti serah terima ada di disk privat
        if ($item->foto_bukti) {
            Storage::disk('local')->delete($item->foto_bukti);
        }

        // File identitas ada di disk privat; hapus sebelum klaim ikut terhapus
        $item->loadMissing('claims.verifikasi');

        foreach ($item->claims as $claim) {
            $verifikasi = $claim->verifikasi;

            if (! $verifikasi) {
                continue;
            }

            foreach ([$verifikasi->path_kartu, $verifikasi->path_selfie] as $path) {
                if ($path) {
                    Storage::disk('local')->delete($path);
                }
            }
        }

        // Klaim dan verifikasi terhapus lewat foreign key cascade
        $item->delete();
    }
}
