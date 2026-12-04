<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'no_whatsapp', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * Mengubah nomor WhatsApp apa pun (0812..., +62812..., 62 812...)
     * menjadi format 62812... yang dipakai oleh tautan wa.me.
     */
    public static function normalisasiWa(?string $nomor): string
    {
        // Buang semua yang bukan angka (spasi, tanda +, tanda -)
        $angka = preg_replace('/\D+/', '', (string) $nomor);

        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        if (str_starts_with($angka, '8')) {
            return '62'.$angka;
        }

        return $angka;
    }

    /**
     * Tautan WhatsApp ke pengguna ini dengan pesan yang sudah terisi.
     */
    public function linkWa(string $pesan): string
    {
        return 'https://wa.me/'.$this->no_whatsapp.'?text='.rawurlencode($pesan);
    }
}
