<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bersihkan laporan selesai yang sudah lebih dari 30 hari setiap hari.
// Baris tabel arsip tidak ikut terhapus.
Schedule::command('laporan:bersihkan-selesai')->daily();
