<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Support\PembersihLaporan;
use Illuminate\Console\Command;

class BersihkanLaporanSelesai extends Command
{
    protected $signature = 'laporan:bersihkan-selesai {--hari=30 : Umur laporan selesai (hari)}';

    protected $description = 'Hapus laporan selesai yang lebih dari 30 hari beserta foto, klaim, dan file identitas (arsip tetap disimpan)';

    public function handle(): int
    {
        $hari = max(1, (int) $this->option('hari'));
        $batas = now()->subDays($hari);
        $jumlah = 0;

        Item::selesai()
            ->whereNotNull('tanggal_selesai')
            ->where('tanggal_selesai', '<=', $batas)
            ->with('claims.verifikasi')
            ->chunkById(50, function ($items) use (&$jumlah) {
                foreach ($items as $item) {
                    PembersihLaporan::hapus($item);
                    $jumlah++;
                }
            });

        $this->info("{$jumlah} laporan selesai dibersihkan. Arsip statistik tetap tersimpan.");

        return self::SUCCESS;
    }
}
