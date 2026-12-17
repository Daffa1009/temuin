<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Support\FilterBulan;
use App\Support\UnduhCsv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KlaimController extends Controller
{
    /** Query klaim dengan pencarian, filter status, dan rentang bulan. */
    private function query(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['menunggu', 'disetujui', 'ditolak'], true)
            ? $request->query('status')
            : null;
        [$dari, $sampai] = FilterBulan::dari($request);

        $filter = [
            'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
            'status' => $status,
            'bulan_dari' => $dari,
            'bulan_sampai' => $sampai,
        ];

        $query = Claim::with([
            'item:id,nama,jenis,status',
            'user:id,name,email',
            'verifikasi:id,claim_id,status',
        ])
            ->when($filter['q'], function (Builder $query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->whereHas('item', fn ($i) => $i->where('nama', 'like', "%{$kata}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$kata}%")->orWhere('email', 'like', "%{$kata}%"));
                });
            })
            ->when($status, fn (Builder $query, $nilai) => $query->where('status', $nilai))
            ->when($dari, fn (Builder $query, $nilai) => $query->where('created_at', '>=', "{$nilai}-01 00:00:00"))
            ->when($sampai, function (Builder $query, $nilai) {
                $akhir = \Carbon\Carbon::createFromFormat('Y-m', $nilai)->endOfMonth();
                $query->where('created_at', '<=', $akhir);
            });

        return [$query, $filter];
    }

    /** Daftar semua klaim dengan pencarian, filter status, dan pagination. */
    public function index(Request $request)
    {
        [$query, $filter] = $this->query($request);

        $klaim = $query->latest('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Klaim', [
            'klaim' => $klaim,
            'filters' => $filter,
        ]);
    }

    /** Unduh data klaim sebagai CSV ramah Excel (tanpa jawaban/berkas/WhatsApp). */
    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->query($request);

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
