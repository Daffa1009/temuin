<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah peran dan status aktif pada tabel users.
     * Default: pengguna biasa ('user') dan aktif, jadi data lama tidak berubah.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 'user' atau 'admin'
            $table->string('role', 10)->default('user')->after('password');
            // Akun nonaktif tidak bisa login
            $table->boolean('aktif')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'aktif']);
        });
    }
};
