<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom baru laporan masalah (semua pengguna, bukti foto, peran, status hubungkan)
     * dan salinan teks arsip supaya data tetap terbaca walau akun/laporan dihapus.
     * Aman untuk database yang sudah berisi data: kolom baru nullable/berdefault
     * dan nama penemu/penerima arsip lama diisi dari tabel users bila masih ada.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('laporan_masalah', 'bukti')) {
            Schema::table('laporan_masalah', function (Blueprint $table) {
                $table->json('bukti')->nullable();
            });
        }

        if (! Schema::hasColumn('laporan_masalah', 'peran_pelapor')) {
            Schema::table('laporan_masalah', function (Blueprint $table) {
                $table->string('peran_pelapor', 20)->nullable()->default('pihak_lain');
            });
        }

        if (! Schema::hasColumn('laporan_masalah', 'hubungkan')) {
            Schema::table('laporan_masalah', function (Blueprint $table) {
                $table->boolean('hubungkan')->default(false);
            });
        }

        if (! Schema::hasColumn('arsip', 'nama_barang')) {
            Schema::table('arsip', function (Blueprint $table) {
                $table->string('nama_barang', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('arsip', 'deskripsi_singkat')) {
            Schema::table('arsip', function (Blueprint $table) {
                $table->string('deskripsi_singkat', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('arsip', 'penemu_nama')) {
            Schema::table('arsip', function (Blueprint $table) {
                $table->string('penemu_nama', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('arsip', 'penerima_nama')) {
            Schema::table('arsip', function (Blueprint $table) {
                $table->string('penerima_nama', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('arsip', 'pengklaim')) {
            Schema::table('arsip', function (Blueprint $table) {
                $table->json('pengklaim')->nullable();
            });
        }

        if (! Schema::hasColumn('arsip', 'tanggal_selesai')) {
            Schema::table('arsip', function (Blueprint $table) {
                $table->date('tanggal_selesai')->nullable();
            });
        }

        if (! Schema::hasColumn('arsip', 'penerima_claim_id')) {
            Schema::table('arsip', function (Blueprint $table) {
                // Sengaja tanpa foreign key keras: baris arsip harus tetap ada
                // walaupun klaim/laporan aslinya sudah dibersihkan.
                $table->unsignedBigInteger('penerima_claim_id')->nullable();
            });
        }

        // Backfill nama penemu/penerima arsip lama dari tabel users bila masih ada.
        DB::table('arsip')
            ->where(function ($q) {
                $q->whereNull('penemu_nama')->orWhereNull('penerima_nama');
            })
            ->where(function ($q) {
                $q->whereNotNull('penemu_id')->orWhereNotNull('penerima_id');
            })
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $update = [];

                    if ($row->penemu_nama === null && $row->penemu_id) {
                        $nama = DB::table('users')->where('id', $row->penemu_id)->value('name');
                        if ($nama !== null) {
                            $update['penemu_nama'] = $nama;
                        }
                    }

                    if ($row->penerima_nama === null && $row->penerima_id) {
                        $nama = DB::table('users')->where('id', $row->penerima_id)->value('name');
                        if ($nama !== null) {
                            $update['penerima_nama'] = $nama;
                        }
                    }

                    if ($update) {
                        DB::table('arsip')->where('id', $row->id)->update($update);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('laporan_masalah', function (Blueprint $table) {
            $table->dropColumn(['bukti', 'peran_pelapor', 'hubungkan']);
        });

        Schema::table('arsip', function (Blueprint $table) {
            $table->dropColumn([
                'nama_barang', 'deskripsi_singkat', 'penemu_nama', 'penerima_nama',
                'pengklaim', 'tanggal_selesai', 'penerima_claim_id',
            ]);
        });
    }
};
