<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membedakan file identitas yang dihapus karena klaim ditolak
     * dengan yang dihapus manual oleh admin, sekaligus menyimpan
     * aksi pada log akses. Data lama TIDAK dihapus.
     */
    public function up(): void
    {
        Schema::table('verifikasi_identitas', function (Blueprint $table) {
            $table->string('file_dihapus_alasan', 20)->nullable()->after('file_dihapus_at');
            $table->unsignedBigInteger('file_dihapus_oleh')->nullable()->after('file_dihapus_alasan');
        });

        Schema::table('log_akses', function (Blueprint $table) {
            $table->string('aksi', 50)->nullable()->after('objek_id');
        });
    }

    public function down(): void
    {
        Schema::table('verifikasi_identitas', function (Blueprint $table) {
            $table->dropColumn(['file_dihapus_alasan', 'file_dihapus_oleh']);
        });

        Schema::table('log_akses', function (Blueprint $table) {
            $table->dropColumn('aksi');
        });
    }
};
