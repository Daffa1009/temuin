<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifikasiIdentitas extends Model
{
    protected $table = 'verifikasi_identitas';

    protected $fillable = [
        'claim_id', 'jenis_kartu', 'path_kartu', 'path_selfie',
        'status', 'alasan', 'catatan', 'diperiksa_oleh',
    ];

    // Alur baru: identitas langsung tercatat setelah foto dikirim
    protected $attributes = [
        'status' => 'tercatat',
    ];

    /** Path file disimpan di disk privat; jangan pernah dikirim ke browser. */
    protected $hidden = ['path_kartu', 'path_selfie'];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function pemeriksa()
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }
}
