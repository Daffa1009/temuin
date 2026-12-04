<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            // Jika laporan dihapus (barang sudah kembali), klaimnya ikut terhapus
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            // Pengklaim
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('jawaban', 255);
            // 'menunggu', 'disetujui', atau 'ditolak'
            $table->string('status', 15)->default('menunggu');
            $table->timestamps();

            // Satu pengguna hanya boleh satu klaim untuk satu barang
            $table->unique(['item_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
