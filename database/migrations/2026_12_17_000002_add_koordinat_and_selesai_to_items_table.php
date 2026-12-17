<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Koordinat lokasi penemuan (opsional) dan tanggal laporan ditutup.
     * Laporan selesai tidak langsung dihapus, jadi tanggalnya perlu dicatat.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('lokasi');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->timestamp('tanggal_selesai')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'tanggal_selesai']);
        });
    }
};
