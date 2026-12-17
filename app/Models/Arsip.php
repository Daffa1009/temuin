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
    ];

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
}
