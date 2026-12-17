<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arsip laporan yang sudah selesai.
     * Sengaja TIDAK memakai foreign key cascade ke items: baris arsip harus
     * tetap ada walaupun laporan aslinya sudah dibersihkan setelah 30 hari.
     */
    public function up(): void
    {
        Schema::create('arsip', function (Blueprint $table) {
            $table->id();
            // Penunjuk laporan asal (boleh kosong jika laporan sudah dibersihkan)
            $table->unsignedBigInteger('item_id')->nullable()->index();
            $table->string('nama', 100)->nullable();
            $table->string('jenis', 10);
            $table->string('kategori', 30);
            $table->string('lokasi', 60);
            // Format YYYY-MM, dipakai untuk grafik statistik bulanan
            $table->string('bulan_selesai', 7)->index();
            // Penemu dan penerima akhir (penerima hanya untuk barang temuan)
            $table->foreignId('penemu_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('penerima_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip');
    }
};
