<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\FilterBulan;
use App\Support\PembersihLaporan;
use App\Support\UnduhCsv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /** Query laporan dengan filter pencarian, jenis, status, dan rentang bulan. */
    private function query(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = in_array($request->query('jenis'), ['hilang', 'temuan'], true) ? $request->query('jenis') : null;
        $status = in_array($request->query('status'), ['aktif', 'diproses', 'selesai'], true) ? $request->query('status') : null;
        [$dari, $sampai] = FilterBulan::dari($request);

        $filter = [
            'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
            'jenis' => $jenis,
            'status' => $status,
            'bulan_dari' => $dari,
            'bulan_sampai' => $sampai,
        ];

        $query = Item::with(['user:id,name', 'arsip.penerima:id,name'])
            ->when($filter['q'], function (Builder $query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nama', 'like', "%{$kata}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$kata}%"));
                });
            })
            ->when($jenis, fn (Builder $query, $nilai) => $query->where('jenis', $nilai))
            ->when($status, fn (Builder $query, $nilai) => $query->where('status', $nilai))
            ->when($dari, fn (Builder $query, $nilai) => $query->where('created_at', '>=', "{$nilai}-01 00:00:00"))
            ->when($sampai, function (Builder $query, $nilai) {
                $akhir = \Carbon\Carbon::createFromFormat('Y-m', $nilai)->endOfMonth();
                $query->where('created_at', '<=', $akhir);
            });

        return [$query, $filter];
    }

    /** Daftar semua laporan dengan pencarian, filter, dan pagination. */
    public function index(Request $request)
    {
        [$query, $filter] = $this->query($request);

        $items = $query->latest('id')->paginate(20)->withQueryString();

        $items->through(function (Item $item) {
            $arsip = $item->arsip;
            $claimId = $arsip?->penerimaClaimIdEfektif();
            $penerimaNama = $arsip?->penerima_nama ?: $arsip?->penerima?->name;
            if (! $penerimaNama && $arsip?->penerima_id) {
                $penerimaNama = 'Pengguna dihapus';
            }
            $cekIdentitasUrl = $claimId
                ? route('admin.verifikasi', ['claim_id' => $claimId])
                : null;

            return array_merge($item->toArray(), [
                'foto_bukti_url' => $item->foto_bukti
                    ? route('items.foto-bukti', $item->id)
                    : null,
                'penerima_nama' => $penerimaNama,
                'penerima_claim_id' => $claimId,
                'cek_identitas_url' => $cekIdentitasUrl,
                'arsip' => $arsip ? [
                    'id' => $arsip->id,
                    'nama_barang' => $arsip->nama_barang ?: $arsip->nama,
                    'penerima_id' => $arsip->penerima_id,
                    'penerima_nama' => $penerimaNama,
                    'penerima_claim_id' => $claimId,
                    'cek_identitas_url' => $cekIdentitasUrl,
                ] : null,
            ]);
        });

        return Inertia::render('Admin/Laporan', [
            'items' => $items,
            'filters' => $filter,
        ]);
    }

    /** Unduh data laporan sebagai CSV ramah Excel (tanpa data sensitif). */
    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->query($request);

        $baris = $query->latest('id')->cursor()->map(fn (Item $item) => [
            $item->id,
            $item->nama,
            $item->jenis,
            $item->kategori,
            $item->lokasi,
            $item->status,
            $item->tanggal_kejadian?->format('Y-m-d'),
            $item->created_at?->format('Y-m-d H:i'),
            $item->tanggal_selesai?->format('Y-m-d H:i'),
            $item->user?->name,
        ]);

        return UnduhCsv::stream(
            'laporan-temuin-'.now()->format('Ymd-His').'.csv',
            ['ID', 'Nama Barang', 'Jenis', 'Kategori', 'Lokasi', 'Status', 'Tanggal Kejadian', 'Dibuat', 'Tanggal Selesai', 'Pelapor'],
            $baris
        );
    }

    /** Hapus laporan beserta fotonya; baris arsip tetap disimpan. */
    public function destroy(Item $item)
    {
        PembersihLaporan::hapus($item);

        return back()->with('success', 'Laporan dihapus. Data arsip statistik tetap tersimpan.');
    }
}
