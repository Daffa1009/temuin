<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Support\FilterBulan;
use App\Support\UnduhCsv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArsipController extends Controller
{
    /** Query arsip laporan selesai dengan pencarian dan rentang bulan selesai. */
    private function query(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        [$dari, $sampai] = FilterBulan::dari($request);

        $filter = [
            'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
            'bulan_dari' => $dari,
            'bulan_sampai' => $sampai,
        ];

        $query = Arsip::with(['penemu:id,name', 'penerima:id,name'])
            ->when($filter['q'], function (Builder $query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nama', 'like', "%{$kata}%")
                        ->orWhere('kategori', 'like', "%{$kata}%")
                        ->orWhere('lokasi', 'like', "%{$kata}%")
                        ->orWhereHas('penemu', fn ($u) => $u->where('name', 'like', "%{$kata}%"))
                        ->orWhereHas('penerima', fn ($u) => $u->where('name', 'like', "%{$kata}%"));
                });
            })
            ->when($dari, fn (Builder $query, $nilai) => $query->where('bulan_selesai', '>=', $nilai))
            ->when($sampai, fn (Builder $query, $nilai) => $query->where('bulan_selesai', '<=', $nilai));

        return [$query, $filter];
    }

    /** Daftar arsip laporan selesai. */
    public function index(Request $request)
    {
        [$query, $filter] = $this->query($request);

        $arsip = $query->latest('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Arsip', [
            'arsip' => $arsip,
            'filters' => $filter,
        ]);
    }

    /** Unduh arsip sebagai CSV ramah Excel (tanpa data sensitif). */
    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->query($request);

        $baris = $query->latest('id')->cursor()->map(fn (Arsip $a) => [
            $a->id,
            $a->nama,
            $a->jenis,
            $a->kategori,
            $a->lokasi,
            $a->bulan_selesai,
            $a->penemu?->name ?? 'Pengguna dihapus',
            $a->penerima_id ? ($a->penerima?->name ?? 'Pengguna dihapus') : '',
        ]);

        return UnduhCsv::stream(
            'arsip-temuin-'.now()->format('Ymd-His').'.csv',
            ['ID', 'Nama Barang', 'Jenis', 'Kategori', 'Lokasi', 'Bulan Selesai', 'Penemu', 'Penerima'],
            $baris
        );
    }
}
