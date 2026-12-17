<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanMasalah extends Model
{
    protected $table = 'laporan_masalah';

    protected $fillable = ['arsip_id', 'user_id', 'pesan', 'status', 'catatan'];

    public function arsip()
    {
        return $this->belongsTo(Arsip::class, 'arsip_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
