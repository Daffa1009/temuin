<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda file identitas yang dihapus karena klaim ditolak,
     * ringkasan pada log akses, dan path identitas yang boleh kosong.
     * Data lama TIDAK dihapus.
     */
    public function up(): void
    {
        Schema::table('verifikasi_identitas', function (Blueprint $table) {
            $table->string('path_kartu')->nullable()->change();
            $table->string('path_selfie')->nullable()->change();
            $table->timestamp('file_dihapus_at')->nullable()->after('status');
        });

        Schema::table('log_akses', function (Blueprint $table) {
            $table->string('ringkasan', 255)->nullable()->after('objek_id');
        });
    }

    public function down(): void
    {
        Schema::table('verifikasi_identitas', function (Blueprint $table) {
            $table->dropColumn('file_dihapus_at');
        });

        Schema::table('log_akses', function (Blueprint $table) {
            $table->dropColumn('ringkasan');
        });
    }
};
