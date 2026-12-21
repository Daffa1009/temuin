<?php

namespace App\Support;

use App\Models\Item;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $item->loadMissing(['claims.user:id,name', 'claims.verifikasi']);

        // Foto bukti laporan masalah juga di disk privat: hapus file dan kosongkan kolomnya.
        // Sekaligus lengkapi salinan teks arsip untuk baris lama sebelum laporan dihapus.
        foreach ($item->arsip()->with(['masalah', 'penemu:id,name', 'penerima:id,name'])->get() as $arsip) {
            foreach ($arsip->masalah as $masalah) {
                $masalah->hapusBukti();
            }

            $ubah = [];

            if (! $arsip->nama_barang) {
                $ubah['nama_barang'] = $item->nama;
            }
            if (! $arsip->deskripsi_singkat) {
                $ubah['deskripsi_singkat'] = Str::limit((string) $item->deskripsi, 500, '');
            }
            if (! $arsip->penemu_nama) {
                $namaPenemu = $item->user?->name ?? $arsip->penemu?->name;
                if ($namaPenemu) {
                    $ubah['penemu_nama'] = $namaPenemu;
                }
            }
            if (! $arsip->penerima_nama && $arsip->penerima?->name) {
                $ubah['penerima_nama'] = $arsip->penerima->name;
            }
            if (! is_array($arsip->pengklaim)) {
                $ubah['pengklaim'] = $item->claims->map(fn ($k) => [
                    'nama' => $k->user?->name ?? 'Pengguna dihapus',
                    'status' => $k->status,
                ])->values()->all();
            }
            if (! $arsip->tanggal_selesai && $item->tanggal_selesai) {
                $ubah['tanggal_selesai'] = $item->tanggal_selesai->toDateString();
            }
            if (! $arsip->penerima_claim_id && $arsip->penerima_id) {
                $klaimPenerima = $item->claims
                    ->filter(fn ($k) => (int) $k->user_id === (int) $arsip->penerima_id)
                    ->sortByDesc(fn ($k) => ($k->status === 'disetujui' ? 1 : 0) * 1000000000 + (int) $k->id)
                    ->first();
                if ($klaimPenerima) {
                    $ubah['penerima_claim_id'] = $klaimPenerima->id;
                }
            }

            if ($ubah !== []) {
                $arsip->update($ubah);
            }
        }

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
