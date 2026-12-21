<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LaporanMasalah extends Model
{
    protected $table = 'laporan_masalah';

    protected $fillable = [
        'arsip_id', 'user_id', 'pesan', 'status', 'catatan',
        'bukti', 'peran_pelapor', 'hubungkan',
    ];

    protected $attributes = [
        'status' => 'baru',
        'peran_pelapor' => 'pihak_lain',
        'hubungkan' => false,
    ];

    protected $hidden = ['bukti'];

    protected function casts(): array
    {
        return [
            'bukti' => 'array',
            'hubungkan' => 'boolean',
        ];
    }

    public function arsip()
    {
        return $this->belongsTo(Arsip::class, 'arsip_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Daftar path foto bukti (aman jika data lama null/bukan array). */
    public function buktiPaths(): array
    {
        $nilai = $this->bukti;

        if (is_string($nilai)) {
            $nilai = json_decode($nilai, true);
        }

        return is_array($nilai) ? array_values(array_filter($nilai)) : [];
    }

    /** Hapus file foto bukti dari disk privat lalu kosongkan kolomnya. */
    public function hapusBukti(): void
    {
        foreach ($this->buktiPaths() as $path) {
            Storage::disk('local')->delete($path);
        }

        if ($this->bukti !== null) {
            $this->update(['bukti' => null]);
        }
    }

    /**
     * Hitung peran pelapor dari data laporan:
     * penemu = pembuat laporan, penerima = penerima akhir yang dipilih saat
     * barang kembali, pengklaim = pernah mengajukan klaim, selain itu pihak_lain.
     */
    public static function peranPelapor(int $userId, Item $item, ?Arsip $arsip = null): string
    {
        if ((int) $item->user_id === $userId) {
            return 'penemu';
        }

        if ($arsip && $arsip->penerima_id && (int) $arsip->penerima_id === $userId) {
            return 'penerima';
        }

        if ($item->claims()->where('user_id', $userId)->exists()) {
            return 'pengklaim';
        }

        return 'pihak_lain';
    }
}
