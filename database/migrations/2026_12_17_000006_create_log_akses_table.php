<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan akses admin ke berkas/data privat (foto identitas, foto bukti, laporan masalah).
     */
    public function up(): void
    {
        Schema::create('log_akses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            // Jenis objek yang diakses, mis. 'verifikasi_identitas', 'foto_bukti', 'laporan_masalah'
            $table->string('objek', 50);
            $table->unsignedBigInteger('objek_id');
            $table->timestamp('waktu')->useCurrent();
            $table->index(['objek', 'objek_id']);
            $table->index('admin_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_akses');
    }
};
