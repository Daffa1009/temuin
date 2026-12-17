<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAkses extends Model
{
    protected $table = 'log_akses';

    // Tabel log memakai kolom waktu sendiri, tanpa created_at/updated_at
    public $timestamps = false;

    protected $fillable = ['admin_id', 'objek', 'objek_id', 'waktu'];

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

    /** Mencatat satu akses admin ke objek privat. */
    public static function catat(User $admin, string $objek, int $objekId): void
    {
        static::create([
            'admin_id' => $admin->id,
            'objek' => $objek,
            'objek_id' => $objekId,
            'waktu' => now(),
        ]);
    }
}
