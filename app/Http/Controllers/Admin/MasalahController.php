<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanMasalah;
use App\Models\LogAkses;
use App\Models\VerifikasiIdentitas;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MasalahController extends Controller
{
    /** Kotak masuk laporan masalah dari penemu. */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['baru', 'diproses', 'selesai', 'tidak_valid'], true)
            ? $request->query('status')
            : null;

        $daftar = LaporanMasalah::with([
            'user:id,name',
            'arsip:id,nama,jenis,penerima_id',
            'arsip.penerima:id,name',
        ])
            ->when($status, fn ($query, $nilai) => $query->where('status', $nilai))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('pesan', 'like', "%{$q}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('arsip', fn ($a) => $a->where('nama', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/MasalahIndex', [
            'daftar' => $daftar,
            'filter' => [
                'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
                'status' => $status,
            ],
            'jumlah_baru' => LaporanMasalah::where('status', 'baru')->count(),
        ]);
    }

    /** Detail laporan masalah + data identitas penerima + foto bukti. */
    public function show(Request $request, LaporanMasalah $masalah)
    {
        // Setiap akses admin ke detail laporan masalah dicatat
        LogAkses::catat($request->user(), 'laporan_masalah', $masalah->id);

        $masalah->load([
            'user:id,name,email,no_whatsapp',
            'arsip:id,item_id,nama,jenis,kategori,lokasi,bulan_selesai,penemu_id,penerima_id',
            'arsip.penemu:id,name',
            'arsip.penerima:id,name,email,no_whatsapp',
            'arsip.item:id,foto_bukti',
        ]);

        $arsip = $masalah->arsip;
        $verifikasi = null;

        // Cari verifikasi identitas milik penerima akhir pada laporan asal
        if ($arsip?->item_id && $arsip->penerima_id) {
            $verifikasi = VerifikasiIdentitas::with('claim:id,item_id,user_id')
                ->whereHas('claim', function ($q) use ($arsip) {
                    $q->where('item_id', $arsip->item_id)
                        ->where('user_id', $arsip->penerima_id);
                })
                ->latest('id')
                ->first();
        }

        $item = $arsip?->item;

        return Inertia::render('Admin/Masalah', [
            'masalah' => [
                'id' => $masalah->id,
                'pesan' => $masalah->pesan,
                'status' => $masalah->status,
                'catatan' => $masalah->catatan,
                'waktu' => $masalah->created_at?->translatedFormat('d M Y H:i'),
                'pelapor' => $masalah->user?->only(['name', 'email', 'no_whatsapp']),
            ],
            'arsip' => $arsip ? [
                'nama' => $arsip->nama,
                'jenis' => $arsip->jenis,
                'kategori' => $arsip->kategori,
                'lokasi' => $arsip->lokasi,
                'bulan_selesai' => $arsip->bulan_selesai,
                'penemu' => $arsip->penemu?->name,
                'penerima' => $arsip->penerima?->only(['name', 'email', 'no_whatsapp']),
                'penerima_dihapus' => $arsip->penerima_id !== null && ! $arsip->penerima,
            ] : null,
            'foto_bukti_url' => $item && $item->foto_bukti
                ? route('items.foto-bukti', $item->id)
                : null,
            'verifikasi' => $verifikasi ? [
                'id' => $verifikasi->id,
                'jenis_kartu' => $verifikasi->jenis_kartu,
                'status' => $verifikasi->status,
                'catatan' => $verifikasi->catatan,
                'waktu' => $verifikasi->created_at?->translatedFormat('d M Y H:i'),
                'file_dihapus' => (bool) $verifikasi->file_dihapus_at,
                'file_dihapus_alasan' => $verifikasi->file_dihapus_alasan,
                'berkas' => $verifikasi->file_dihapus_at ? null : [
                    'kartu' => route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']),
                    'selfie' => route('admin.verifikasi.berkas', [$verifikasi->id, 'selfie']),
                ],
            ] : null,
        ]);
    }

    /** Ubah status dan catatan laporan masalah. */
    public function update(Request $request, LaporanMasalah $masalah)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['baru', 'diproses', 'selesai', 'tidak_valid'])],
            'catatan' => [
                Rule::requiredIf(fn () => $request->input('status') === 'tidak_valid'),
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'status.required' => 'Pilih status laporan masalah.',
            'status.in' => 'Status laporan masalah tidak valid.',
            'catatan.required' => 'Catatan alasan wajib diisi saat menandai laporan tidak valid.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ], [
            'status' => 'Status',
            'catatan' => 'Catatan',
        ]);

        $masalah->update([
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back()->with('success', 'Status laporan masalah diperbarui.');
    }

    /** Hapus laporan masalah saja; laporan barang, klaim, foto, dan identitas tidak ikut terhapus. */
    public function destroy(Request $request, LaporanMasalah $masalah)
    {
        $id = $masalah->id;
        $ringkasan = 'Menghapus laporan masalah: '.Str::limit($masalah->pesan, 150);

        LogAkses::catat($request->user(), 'laporan_masalah', $id, $ringkasan);

        $masalah->delete();

        return redirect()->route('admin.masalah')->with('success', 'Laporan masalah dihapus permanen.');
    }
}
