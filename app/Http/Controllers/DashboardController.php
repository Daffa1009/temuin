<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        // Jumlah laporan aktif per kategori untuk grafik Chart.js
        $perKategori = Item::aktif()
            ->selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        return Inertia::render('Dashboard', [
            'kartu' => [
                'hilang' => Item::aktif()->where('jenis', 'hilang')->count(),
                'temuan' => Item::aktif()->where('jenis', 'temuan')->count(),
                'diproses' => Item::where('status', 'diproses')->count(),
                'klaim_menunggu' => Claim::where('status', 'menunggu')->count(),
            ],
            // Urutan kategori mengikuti dropdown, yang kosong tetap tampil bernilai 0
            'grafik' => [
                'label' => Item::KATEGORI,
                'nilai' => collect(Item::KATEGORI)->map(fn ($k) => (int) ($perKategori[$k] ?? 0))->all(),
            ],
        ]);
    }
}
