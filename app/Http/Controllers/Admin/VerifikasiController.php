<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerifikasiIdentitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VerifikasiController extends Controller
{
    /** Daftar pengajuan verifikasi identitas. */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $status = in_array($status, ['menunggu', 'diterima', 'ditolak'], true) ? $status : null;

        $daftar = VerifikasiIdentitas::with([
            'claim:id,item_id,user_id,status',
            'claim.user:id,name,email',
            'claim.item:id,nama,jenis,status',
        ])
            ->when($status, fn ($q, $nilai) => $q->where('status', $nilai))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Verifikasi', [
            'daftar' => $daftar,
            'filter' => ['status' => $status],
            'jumlah_menunggu' => VerifikasiIdentitas::where('status', 'menunggu')->count(),
        ]);
    }

    /** Detail berkas dan data klaim. */
    public function show(VerifikasiIdentitas $verifikasi)
    {
        $verifikasi->load([
            'claim:id,item_id,user_id,jawaban,status',
            'claim.user:id,name,email,no_whatsapp',
            'claim.item:id,nama,jenis,status',
            'pemeriksa:id,name',
        ]);

        return Inertia::render('Admin/VerifikasiDetail', [
            'verifikasi' => [
                'id' => $verifikasi->id,
                'jenis_kartu' => $verifikasi->jenis_kartu,
                'status' => $verifikasi->status,
                'alasan' => $verifikasi->alasan,
                'waktu' => $verifikasi->created_at?->diffForHumans(),
                'diunggah' => $verifikasi->created_at?->translatedFormat('d M Y H:i'),
                'diperiksa' => $verifikasi->pemeriksa?->name,
                'claim' => [
                    'id' => $verifikasi->claim->id,
                    'jawaban' => $verifikasi->claim->jawaban,
                    'status' => $verifikasi->claim->status,
                    'pengklaim' => [
                        'name' => $verifikasi->claim->user->name,
                        'email' => $verifikasi->claim->user->email,
                        'no_whatsapp' => $verifikasi->claim->user->no_whatsapp,
                    ],
                    'item' => [
                        'id' => $verifikasi->claim->item->id,
                        'nama' => $verifikasi->claim->item->nama,
                        'jenis' => $verifikasi->claim->item->jenis,
                        'status' => $verifikasi->claim->item->status,
                    ],
                ],
                'berkas' => [
                    'kartu' => route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']),
                    'selfie' => route('admin.verifikasi.berkas', [$verifikasi->id, 'selfie']),
                ],
            ],
        ]);
    }

    /** Terima atau tolak verifikasi identitas. */
    public function putuskan(Request $request, VerifikasiIdentitas $verifikasi)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['diterima', 'ditolak'])],
            'alasan' => ['nullable', 'string', 'max:255', 'required_if:status,ditolak'],
        ], [
            'status.required' => 'Pilih keputusan verifikasi.',
            'status.in' => 'Keputusan verifikasi tidak valid.',
            'alasan.required_if' => 'Alasan wajib diisi saat menolak verifikasi.',
            'alasan.max' => 'Alasan maksimal 255 karakter.',
        ], [
            'status' => 'Keputusan',
            'alasan' => 'Alasan',
        ]);

        $verifikasi->update([
            'status' => $data['status'],
            'alasan' => $data['status'] === 'ditolak' ? $data['alasan'] : null,
            'diperiksa_oleh' => $request->user()->id,
        ]);

        return back()->with(
            'success',
            $data['status'] === 'diterima'
                ? 'Identitas pengklaim diterima. Tombol WhatsApp sekarang aktif untuk pengklaim.'
                : 'Verifikasi identitas ditolak. Pengklaim bisa mengunggah ulang.'
        );
    }

    /** Buka file identitas dari disk privat; hanya admin. */
    public function berkas(VerifikasiIdentitas $verifikasi, string $jenis)
    {
        abort_unless(in_array($jenis, ['kartu', 'selfie'], true), 404);

        $path = $jenis === 'kartu' ? $verifikasi->path_kartu : $verifikasi->path_selfie;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
