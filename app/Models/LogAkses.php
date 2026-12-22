<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAkses extends Model
{
    protected $table = 'log_akses';

    // Tabel log memakai kolom waktu tersendiri, tanpa created_at/updated_at
    public $timestamps = false;

    protected $fillable = ['admin_id', 'objek', 'objek_id', 'aksi', 'ringkasan', 'waktu'];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** Mencatat satu aksi/akses pengguna ke objek privat. */
    public static function catat(User $admin, string $objek, int $objekId, ?string $ringkasan = null, ?string $aksi = null): void
    {
        static::create([
            'admin_id' => $admin->id,
            'objek' => $objek,
            'objek_id' => $objekId,
            'aksi' => $aksi,
            'ringkasan' => $ringkasan,
            'waktu' => now(),
        ]);
    }
}
