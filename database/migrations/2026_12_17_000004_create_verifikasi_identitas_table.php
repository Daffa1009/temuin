<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Verifikasi identitas pengklaim: foto KTP/KTM dan selfie.
     * Satu klaim punya satu alur verifikasi (diperbarui bila ditolak lalu diunggah ulang).
     */
    public function up(): void
    {
        Schema::create('verifikasi_identitas', function (Blueprint $table) {
            $table->id();
            // Klaim yang diverifikasi; ikut terhapus bersama klaimnya
            $table->foreignId('claim_id')->unique()->constrained('claims')->cascadeOnDelete();
            // 'ktp' atau 'ktm'
            $table->string('jenis_kartu', 5);
            // Path di disk privat (storage/app/private), bukan public
            $table->string('path_kartu');
            $table->string('path_selfie');
            // 'tercatat' (otomatis setelah foto dikirim) atau 'mencurigakan' (ditandai admin)
            $table->string('status', 10)->default('tercatat')->index();
            // Alasan penolakan dari admin
            $table->string('alasan', 255)->nullable();
            // Admin yang memeriksa
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_identitas');
    }
};
