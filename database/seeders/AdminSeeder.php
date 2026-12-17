<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat satu akun admin dari variabel di .env:
 * ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD.
 * Jalankan: php artisan db:seed --class=AdminSeeder
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@temu.in');
        $password = env('ADMIN_PASSWORD', 'password');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Admin Temu.In'),
                'password' => Hash::make($password),
                'role' => 'admin',
                'aktif' => true,
            ],
        );
    }
}
