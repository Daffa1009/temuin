<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\VerifikasiIdentitas;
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

        $query = Arsip::with([
            'penemu:id,name',
            'penerima:id,name',
            'item.claims.user:id,name',
        ])
            ->when($filter['q'], function (Builder $query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nama', 'like', "%{$kata}%")
                        ->orWhere('nama_barang', 'like', "%{$kata}%")
                        ->orWhere('deskripsi_singkat', 'like', "%{$kata}%")
                        ->orWhere('kategori', 'like', "%{$kata}%")
                        ->orWhere('lokasi', 'like', "%{$kata}%")
                        ->orWhere('penemu_nama', 'like', "%{$kata}%")
                        ->orWhere('penerima_nama', 'like', "%{$kata}%")
                        ->orWhereHas('penemu', fn ($u) => $u->where('name', 'like', "%{$kata}%"))
                        ->orWhereHas('penerima', fn ($u) => $u->where('name', 'like', "%{$kata}%"));
                });
            })
            ->when($dari, fn (Builder $query, $nilai) => $query->where('bulan_selesai', '>=', $nilai))
            ->when($sampai, fn (Builder $query, $nilai) => $query->where('bulan_selesai', '<=', $nilai));

        return [$query, $filter];
    }

    /** Daftar arsip laporan selesai (salinan teks, tanpa foto). */
    public function index(Request $request)
    {
        [$query, $filter] = $this->query($request);

        $arsip = $query->latest('id')->paginate(20)->withQueryString();

        $pasangan = $arsip->getCollection()->map(function (Arsip $a) {
            return [
                'arsip' => $a,
                'claim_id' => $a->penerimaClaimIdEfektif(),
            ];
        });

        $claimIds = $pasangan->pluck('claim_id')->filter()->unique()->values();
        $daftarVerifikasi = $claimIds->isEmpty()
            ? collect()
            : VerifikasiIdentitas::whereIn('claim_id', $claimIds)->get()->keyBy('claim_id');

        $arsip->setCollection($pasangan->map(function ($pair) use ($daftarVerifikasi) {
            /** @var Arsip $a */
            $a = $pair['arsip'];
            $claimId = $pair['claim_id'];
            $verifikasi = $claimId ? $daftarVerifikasi->get($claimId) : null;
            $identitasTersedia = $verifikasi && ! $verifikasi->file_dihapus_at;

            $namaBarang = $a->nama_barang ?: $a->nama;
            $penemuNama = $a->penemu_nama ?: $a->penemu?->name;
            if (! $penemuNama && $a->penemu_id) {
                $penemuNama = 'Pengguna dihapus';
            }
            $penerimaNama = $a->penerima_nama ?: $a->penerima?->name;
            $adaPenerima = $a->penerima_id !== null || $penerimaNama !== null;

            $pengklaim = $a->pengklaim;
            if (! is_array($pengklaim)) {
                $pengklaim = $a->item
                    ? $a->item->claims->map(fn ($k) => [
                        'nama' => $k->user?->name ?? 'Pengguna dihapus',
                        'status' => $k->status,
                    ])->values()->all()
                    : [];
            }

            return [
                'id' => $a->id,
                'nama' => $a->nama,
                'nama_barang' => $namaBarang,
                'deskripsi_singkat' => $a->deskripsi_singkat,
                'jenis' => $a->jenis,
                'kategori' => $a->kategori,
                'lokasi' => $a->lokasi,
                'bulan_selesai' => $a->bulan_selesai,
                'tanggal_selesai' => $a->tanggal_selesai?->toDateString() ?? $a->item?->tanggal_selesai?->toDateString(),
                'penemu_nama' => $penemuNama,
                'penerima_nama' => $penerimaNama,
                'penerima_id' => $a->penerima_id,
                'pengklaim' => $pengklaim,
                'penerima_claim_id' => $claimId,
                'cek_identitas_url' => $identitasTersedia && $claimId
                    ? route('admin.verifikasi', ['claim_id' => $claimId])
                    : null,
                'identitas_dihapus' => $adaPenerima && ! $identitasTersedia,
            ];
        }));

        return Inertia::render('Admin/Arsip', [
            'arsip' => $arsip,
            'filters' => $filter,
        ]);
    }

    /** Unduh arsip sebagai CSV ramah Excel (tanpa data sensitif/foto). */
    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->query($request);

        $baris = $query->latest('id')->cursor()->map(fn (Arsip $a) => [
            $a->id,
            $a->nama_barang ?: $a->nama,
            $a->jenis,
            $a->kategori,
            $a->lokasi,
            $a->bulan_selesai,
            $a->penemu_nama ?: ($a->penemu?->name ?? 'Pengguna dihapus'),
            $a->penerima_nama ?: ($a->penerima_id ? ($a->penerima?->name ?? 'Pengguna dihapus') : ''),
            $a->tanggal_selesai?->format('Y-m-d') ?? '',
            $a->deskripsi_singkat ?? '',
            collect($a->pengklaim ?? [])->map(fn ($p) => ($p['nama'] ?? '').' ('.($p['status'] ?? '').')')->implode(', '),
        ]);

        return UnduhCsv::stream(
            'arsip-temuin-'.now()->format('Ymd-His').'.csv',
            ['ID', 'Nama Barang', 'Jenis', 'Kategori', 'Lokasi', 'Bulan Selesai', 'Penemu', 'Penerima', 'Tanggal Selesai', 'Deskripsi Singkat', 'Pengklaim'],
            $baris
        );
    }
}
