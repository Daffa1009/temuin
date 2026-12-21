<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Arsip extends Model
{
    // Nama tabel sengaja tunggal dan tidak mengikuti bentuk jamak otomatis
    protected $table = 'arsip';

    protected $fillable = [
        'item_id', 'nama', 'jenis', 'kategori', 'lokasi', 'bulan_selesai',
        'penemu_id', 'penerima_id',
        'nama_barang', 'deskripsi_singkat', 'penemu_nama', 'penerima_nama',
        'pengklaim', 'tanggal_selesai', 'penerima_claim_id',
    ];

    protected function casts(): array
    {
        return [
            'pengklaim' => 'array',
            'tanggal_selesai' => 'datetime',
        ];
    }

    /** Laporan asal; bisa null kalau laporan sudah dibersihkan. */
    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function penemu()
    {
        return $this->belongsTo(User::class, 'penemu_id');
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'penerima_id');
    }

    public function masalah()
    {
        return $this->hasMany(LaporanMasalah::class, 'arsip_id');
    }

    /**
     * ID klaim penerima akhir.
     * Arsip baru menyimpannya di penerima_claim_id; arsip lama yang belum
     * punya kolom itu dicari dari klaim laporan asal bila laporan masih ada.
     */
    public function penerimaClaimIdEfektif(): ?int
    {
        if ($this->penerima_claim_id) {
            return (int) $this->penerima_claim_id;
        }

        if (! $this->penerima_id || ! $this->item_id) {
            return null;
        }

        $item = $this->relationLoaded('item') ? $this->item : $this->item()->first();

        if (! $item) {
            return null;
        }

        if ($item->relationLoaded('claims')) {
            $klaim = $item->claims
                ->filter(fn ($k) => (int) $k->user_id === (int) $this->penerima_id)
                ->sortByDesc(fn ($k) => ($k->status === 'disetujui' ? 1 : 0) * 1000000000 + (int) $k->id)
                ->first();

            return $klaim?->id;
        }

        $id = $item->claims()
            ->where('user_id', $this->penerima_id)
            ->orderByRaw("CASE WHEN status = 'disetujui' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->value('id');

        return $id ? (int) $id : null;
    }

    /** Nama barang untuk tampilan teks (arsip lama memakai kolom nama). */
    public function namaTampil(): string
    {
        return (string) ($this->nama_barang ?: $this->nama ?: 'Laporan');
    }

    /** Nama penemu teks; tetap terbaca walau akun sudah dihapus. */
    public function penemuNama(): string
    {
        return (string) ($this->penemu_nama ?: $this->penemu?->name ?: 'Pengguna dihapus');
    }

    /** Nama penerima teks; tetap terbaca walau akun sudah dihapus. */
    public function penerimaNama(): ?string
    {
        if ($this->penerima_nama) {
            return $this->penerima_nama;
        }

        if ($this->penerima?->name) {
            return $this->penerima->name;
        }

        return $this->penerima_id ? 'Pengguna dihapus' : null;
    }
}
