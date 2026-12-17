<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\LaporanMasalah;
use App\Support\PembersihLaporan;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LaporanController extends Controller
{
    /** Daftar semua laporan + laporan masalah dari penemu. */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $items = Item::with('user:id,name')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $masalah = LaporanMasalah::with([
            'user:id,name',
            'arsip:id,nama,jenis,penerima_id',
        ])
            ->latest('id')
            ->take(20)
            ->get();

        return Inertia::render('Admin/Laporan', [
            'items' => $items,
            'masalah' => $masalah,
            'filters' => ['q' => $q !== '' ? mb_substr($q, 0, 60) : null],
        ]);
    }

    /** Hapus laporan beserta fotonya; baris arsip tetap disimpan. */
    public function destroy(Item $item)
    {
        PembersihLaporan::hapus($item);

        return back()->with('success', 'Laporan dihapus. Data arsip statistik tetap tersimpan.');
    }
}
