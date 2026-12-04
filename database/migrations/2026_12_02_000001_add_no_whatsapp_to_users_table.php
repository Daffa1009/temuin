<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah kolom nomor WhatsApp pada tabel users.
     * Schema::table dipakai karena tabel users SUDAH ada (Pertemuan 12).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Disimpan dalam format 62812xxxx supaya langsung bisa dipakai di wa.me
            $table->string('no_whatsapp', 20)->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['no_whatsapp']);
            $table->dropColumn('no_whatsapp');
        });
    }
};
