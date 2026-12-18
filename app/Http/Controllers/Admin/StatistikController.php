<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\Claim;
use App\Models\Item;
use Inertia\Inertia;

class StatistikController extends Controller
{
    /** Statistik admin: kartu ringkasan + grafik bulanan dan per kategori. */
    public function __invoke()
    {
        // 12 bulan terakhir, dari yang paling lama ke bulan ini
        $bulan = collect(range(11, 0))
            ->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i));

        $labelBulan = $bulan->map(fn ($b) => $b->translatedFormat('M Y'));

        // Laporan masuk dibaca dari items.created_at
        $masuk = $bulan->map(fn ($b) => Item::whereYear('created_at', $b->year)
            ->whereMonth('created_at', $b->month)
            ->count());

        // Laporan selesai dibaca dari tabel arsip supaya tetap ada
        // walaupun laporan aslinya sudah dibersihkan setelah 30 hari
        $selesai = $bulan->map(fn ($b) => Arsip::where('bulan_selesai', $b->format('Y-m'))->count());

        $perKategori = Item::selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        return Inertia::render('Admin/Statistik', [
            'kartu' => [
                'hilang' => Item::where('jenis', 'hilang')->where('status', 'aktif')->count(),
                'temuan' => Item::where('jenis', 'temuan')->where('status', 'aktif')->count(),
                'diproses' => Item::where('status', 'diproses')->count(),
                'selesai' => Item::where('status', 'selesai')->count(),
                'klaim_menunggu' => Claim::where('status', 'menunggu')->count(),
            ],
            'bulanan' => [
                'label' => $labelBulan->all(),
                'datasets' => [
                    [
                        'label' => 'Laporan masuk',
                        'data' => $masuk->all(),
                        'color' => 'uin-blue',
                    ],
                    [
                        'label' => 'Laporan selesai',
                        'data' => $selesai->all(),
                        'color' => 'uin-gold',
                    ],
                ],
            ],
            // Urutan kategori mengikuti dropdown, yang kosong tetap tampil bernilai 0
            'kategori' => [
                'label' => Item::KATEGORI,
                'nilai' => collect(Item::KATEGORI)->map(fn ($k) => (int) ($perKategori[$k] ?? 0))->all(),
            ],
        ]);
    }
}
