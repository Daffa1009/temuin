<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            // Pemilik laporan. Jika akun dihapus, laporannya ikut terhapus.
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // 'hilang' atau 'temuan'
            $table->string('jenis', 10);
            $table->string('nama', 100);
            $table->string('kategori', 30);
            $table->string('lokasi', 60);
            $table->date('tanggal_kejadian');
            $table->string('deskripsi', 500);
            // Lokasi file foto di storage/app/public (boleh kosong untuk barang hilang)
            $table->string('foto')->nullable();
            // Khusus barang temuan: pertanyaan untuk calon pemilik + jawaban aslinya
            $table->string('pertanyaan_verifikasi', 150)->nullable();
            $table->string('jawaban_verifikasi', 150)->nullable();
            // 'aktif' (tampil di beranda) atau 'diproses' (klaim sudah disetujui)
            $table->string('status', 15)->default('aktif');
            $table->timestamps();

            // Index: daftar beranda selalu menyaring status dan mengurutkan terbaru
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
