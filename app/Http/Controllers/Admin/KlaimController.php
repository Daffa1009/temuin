<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use App\Support\FilterBulan;
use App\Support\UnduhCsv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KlaimController extends Controller
{
    /** Filter bersama untuk daftar dan ekspor klaim. */
    private function filter(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['menunggu', 'disetujui', 'ditolak'], true)
            ? $request->query('status')
            : null;
        $statusBarang = in_array($request->query('status_barang'), ['aktif', 'diproses', 'selesai'], true)
            ? $request->query('status_barang')
            : null;
        [$dari, $sampai] = FilterBulan::dari($request);

        return [
            'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
            'status' => $status,
            'status_barang' => $statusBarang,
            'bulan_dari' => $dari,
            'bulan_sampai' => $sampai,
        ];
    }

    /** Query klaim datar untuk CSV. */
    private function queryClaim(array $filter): Builder
    {
        $q = $filter['q'];
        $status = $filter['status'];
        $statusBarang = $filter['status_barang'];
        $dari = $filter['bulan_dari'];
        $sampai = $filter['bulan_sampai'];

        return Claim::with([
            'item:id,nama,jenis,status',
            'user:id,name,email',
            'verifikasi:id,claim_id,status',
        ])
            ->when($q, function (Builder $query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->whereHas('item', fn ($i) => $i->where('nama', 'like', "%{$kata}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$kata}%")->orWhere('email', 'like', "%{$kata}%"));
                });
            })
            ->when($status, fn (Builder $query, $nilai) => $query->where('status', $nilai))
            ->when($statusBarang, fn (Builder $query, $nilai) => $query->whereHas('item', fn ($i) => $i->where('status', $nilai)))
            ->when($dari, fn (Builder $query, $nilai) => $query->where('created_at', '>=', "{$nilai}-01 00:00:00"))
            ->when($sampai, function (Builder $query, $nilai) {
                $akhir = \Carbon\Carbon::createFromFormat('Y-m', $nilai)->endOfMonth();
                $query->where('created_at', '<=', $akhir);
            });
    }

    /** Daftar klaim dikelompokkan per barang + semua pengklaimnya. */
    public function index(Request $request)
    {
        $filter = $this->filter($request);
        $q = $filter['q'];
        $status = $filter['status'];
        $statusBarang = $filter['status_barang'];
        $dari = $filter['bulan_dari'];
        $sampai = $filter['bulan_sampai'];

        $items = Item::query()
            ->whereHas('claims')
            ->with([
                'user:id,name',
                'arsip:id,item_id,penerima_id,penerima_claim_id,penerima_nama',
                'arsip.penerima:id,name',
                'claims' => fn ($query) => $query
                    ->with(['user:id,name,email', 'verifikasi:id,claim_id,status,file_dihapus_at'])
                    ->orderBy('id'),
            ])
            ->when($q, function (Builder $query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nama', 'like', "%{$kata}%")
                        ->orWhere('kategori', 'like', "%{$kata}%")
                        ->orWhere('lokasi', 'like', "%{$kata}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$kata}%"))
                        ->orWhereHas('claims.user', fn ($u) => $u->where('name', 'like', "%{$kata}%")->orWhere('email', 'like', "%{$kata}%"));
                });
            })
            ->when($status, fn (Builder $query, $nilai) => $query->whereHas('claims', fn ($c) => $c->where('status', $nilai)))
            ->when($statusBarang, fn (Builder $query, $nilai) => $query->where('status', $nilai))
            ->when($dari, fn (Builder $query, $nilai) => $query->whereHas('claims', fn ($c) => $c->where('created_at', '>=', "{$nilai}-01 00:00:00")))
            ->when($sampai, function (Builder $query, $nilai) {
                $akhir = \Carbon\Carbon::createFromFormat('Y-m', $nilai)->endOfMonth();
                $query->whereHas('claims', fn ($c) => $c->where('created_at', '<=', $akhir));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $items->through(function (Item $item) {
            $arsip = $item->arsip;
            $penerimaClaimId = $arsip?->penerimaClaimIdEfektif();
            $penerimaUserId = $arsip?->penerima_id;
            $penerimaNama = $arsip?->penerima_nama ?: $arsip?->penerima?->name;
            if (! $penerimaNama && $arsip?->penerima_id) {
                $penerimaNama = 'Pengguna dihapus';
            }

            $barang = [
                'id' => $item->id,
                'nama' => $item->nama,
                'jenis' => $item->jenis,
                'status' => $item->status,
                'kategori' => $item->kategori,
                'lokasi' => $item->lokasi,
                'foto_url' => $item->foto_url,
                'foto_barang_url' => $item->foto_url,
                'penemu' => $item->user?->name ?? 'Pengguna dihapus',
            ];

            return [
                'id' => $item->id,
                'item' => $barang,
                'barang' => $barang,
                'penerima_id' => $arsip?->penerima_id,
                'penerima_nama' => $penerimaNama,
                'pengklaim' => $item->claims->map(function (Claim $k) use ($item, $penerimaClaimId, $penerimaUserId) {
                    $penerima = false;

                    if ($item->status === 'selesai') {
                        if ($penerimaClaimId) {
                            $penerima = (int) $k->id === (int) $penerimaClaimId;
                        } elseif ($penerimaUserId) {
                            $penerima = (int) $k->user_id === (int) $penerimaUserId;
                        }
                    }

                    return [
                        'id' => $k->id,
                        'nama' => $k->user?->name ?? 'Pengguna dihapus',
                        'email' => $k->user?->email,
                        'status' => $k->status,
                        'waktu' => $k->created_at?->toIso8601String(),
                        'identitas_status' => $k->verifikasi?->status,
                        'ada_identitas' => (bool) $k->verifikasi,
                        'identitas_dihapus' => (bool) $k->verifikasi?->file_dihapus_at,
                        'penerima' => $penerima,
                        'cek_identitas_url' => route('admin.verifikasi', ['claim_id' => $k->id]),
                    ];
                })->values(),
            ];
        });

        return Inertia::render('Admin/Klaim', [
            'klaim' => $items,
            // Alias agar halaman/klien yang memakai nama 'barang' tetap berfungsi
            'barang' => $items,
            'filters' => $filter,
        ]);
    }

    /** Unduh data klaim sebagai CSV ramah Excel (tanpa jawaban/berkas/WhatsApp). */
    public function export(Request $request): StreamedResponse
    {
        $filter = $this->filter($request);
        $query = $this->queryClaim($filter);

        $baris = $query->latest('id')->cursor()->map(fn (Claim $k) => [
            $k->id,
            $k->item?->nama,
            $k->item?->jenis,
            $k->item?->status,
            $k->user?->name,
            $k->user?->email,
            $k->status,
            $k->verifikasi?->status ?? 'belum ada',
            $k->created_at?->format('Y-m-d H:i'),
        ]);

        return UnduhCsv::stream(
            'klaim-temuin-'.now()->format('Ymd-His').'.csv',
            ['ID', 'Laporan', 'Jenis Barang', 'Status Laporan', 'Pengklaim', 'Email Pengklaim', 'Status Klaim', 'Status Identitas', 'Tanggal Klaim'],
            $baris
        );
    }
}
