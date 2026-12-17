<?php

namespace App\Support;

use App\Models\LogAkses;
use App\Models\User;
use App\Models\VerifikasiIdentitas;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus file foto identitas (kartu + selfie) dari disk privat.
 * Baris verifikasi tetap disimpan sebagai catatan nama pengklaim,
 * jenis kartu, dan waktu pencatatan.
 */
class PembersihIdentitas
{
    public static function hapus(VerifikasiIdentitas $verifikasi, User $aktor, string $alasan): bool
    {
        if ($verifikasi->file_dihapus_at) {
            return false;
        }

        foreach ([$verifikasi->path_kartu, $verifikasi->path_selfie] as $path) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
        }

        $olehAdmin = $alasan === 'admin';

        $verifikasi->update([
            'path_kartu' => null,
            'path_selfie' => null,
            'file_dihapus_at' => now(),
            'file_dihapus_alasan' => $alasan,
            'file_dihapus_oleh' => $olehAdmin ? $aktor->id : null,
        ]);

        LogAkses::catat(
            $aktor,
            'verifikasi_identitas',
            $verifikasi->id,
            $olehAdmin
                ? 'Menghapus data identitas pengklaim.'
                : 'File identitas dihapus karena klaim ditolak.',
            $olehAdmin ? 'hapus_identitas' : null
        );

        return true;
    }
}
