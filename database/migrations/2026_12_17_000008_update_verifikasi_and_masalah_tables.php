<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan verifikasi identitas tanpa antrean admin dan laporan masalah.
     * Data lama TIDAK dihapus: status verifikasi lama dianggap sudah tercatat,
     * dan status laporan masalah 'dibaca' dipetakan ke 'diproses'.
     */
    public function up(): void
    {
        Schema::table('verifikasi_identitas', function (Blueprint $table) {
            // Catatan admin saat menandai mencurigakan
            $table->string('catatan', 255)->nullable()->after('alasan');
        });

        Schema::table('laporan_masalah', function (Blueprint $table) {
            // Catatan admin saat mengubah status
            $table->string('catatan', 500)->nullable()->after('status');
        });

        // Pemetaan status lama ke alur baru (tanpa menghapus baris apa pun)
        DB::table('verifikasi_identitas')
            ->whereIn('status', ['menunggu', 'diterima', 'ditolak'])
            ->update(['status' => 'tercatat']);

        DB::table('laporan_masalah')
            ->where('status', 'dibaca')
            ->update(['status' => 'diproses']);
    }

    public function down(): void
    {
        Schema::table('verifikasi_identitas', function (Blueprint $table) {
            $table->dropColumn('catatan');
        });

        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->dropColumn('catatan');
        });
    }
};
