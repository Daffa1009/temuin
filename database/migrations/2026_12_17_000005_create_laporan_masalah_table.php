<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laporan masalah dari penemu atas laporan yang sudah selesai.
     * Dihubungkan ke arsip supaya tetap bisa dibaca admin walaupun
     * laporan aslinya sudah dibersihkan setelah 30 hari.
     */
    public function up(): void
    {
        Schema::create('laporan_masalah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arsip_id')->constrained('arsip')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pesan', 500);
            // 'baru' atau 'dibaca'
            $table->string('status', 10)->default('baru')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_masalah');
    }
};
