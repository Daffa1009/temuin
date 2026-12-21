<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAkses;
use App\Models\VerifikasiIdentitas;
use App\Support\PembersihIdentitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VerifikasiController extends Controller
{
    /** Arsip verifikasi identitas pengklaim (tanpa antrean persetujuan). */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $status = in_array($status, ['tercatat', 'mencurigakan'], true) ? $status : null;
        $q = trim((string) $request->query('q', ''));
        $claimId = $request->query('claim_id', $request->query('claim', $request->query('klaim')));
        $claimId = is_numeric($claimId) && (int) $claimId > 0 ? (int) $claimId : null;

        $daftar = VerifikasiIdentitas::with([
            'claim:id,item_id,user_id,status',
            'claim.user:id,name,email',
            'claim.item:id,nama,jenis,status',
        ])
            ->when($claimId, fn ($query, $nilai) => $query->where('claim_id', $nilai))
            ->when($status, fn ($query, $nilai) => $query->where('status', $nilai))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->whereHas('claim.user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                        ->orWhereHas('claim.item', fn ($i) => $i->where('nama', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Verifikasi', [
            'daftar' => $daftar,
            'filter' => [
                'status' => $status,
                'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
                'claim_id' => $claimId,
            ],
            'jumlah_mencurigakan' => VerifikasiIdentitas::where('status', 'mencurigakan')->count(),
            'jumlah_tercatat' => VerifikasiIdentitas::where('status', 'tercatat')->count(),
        ]);
    }

    /** Detail berkas dan data klaim. Setiap akses admin dicatat di log_akses. */
    public function show(Request $request, VerifikasiIdentitas $verifikasi)
    {
        LogAkses::catat($request->user(), 'verifikasi_identitas', $verifikasi->id);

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
                'catatan' => $verifikasi->catatan,
                'alasan' => $verifikasi->alasan,
                'waktu' => $verifikasi->created_at?->diffForHumans(),
                'diunggah' => $verifikasi->created_at?->translatedFormat('d M Y H:i'),
                'diperiksa' => $verifikasi->pemeriksa?->name,
                'file_dihapus' => (bool) $verifikasi->file_dihapus_at,
                'file_dihapus_at' => $verifikasi->file_dihapus_at?->translatedFormat('d M Y H:i'),
                'file_dihapus_alasan' => $verifikasi->file_dihapus_alasan,
                'file_dihapus_oleh' => $verifikasi->file_dihapus_oleh,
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
                'berkas' => $verifikasi->file_dihapus_at ? null : [
                    'kartu' => route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']),
                    'selfie' => route('admin.verifikasi.berkas', [$verifikasi->id, 'selfie']),
                ],
            ],
        ]);
    }

    /** Tandai identitas mencurigakan dengan catatan. */
    public function tandai(Request $request, VerifikasiIdentitas $verifikasi)
    {
        if ($verifikasi->file_dihapus_at) {
            return back()->with('error', 'Foto identitas sudah dihapus.');
        }

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Catatan wajib diisi saat menandai mencurigakan.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ], [
            'catatan' => 'Catatan',
        ]);

        $verifikasi->update([
            'status' => 'mencurigakan',
            'catatan' => $data['catatan'],
            'diperiksa_oleh' => $request->user()->id,
        ]);

        return back()->with('success', 'Identitas pengklaim ditandai mencurigakan. Pengklaim tidak bisa mengajukan klaim baru sampai tanda dihapus.');
    }

    /** Hapus tanda mencurigakan sehingga pengklaim kembali normal. */
    public function hapusTanda(Request $request, VerifikasiIdentitas $verifikasi)
    {
        $verifikasi->update([
            'status' => 'tercatat',
            'catatan' => null,
            'diperiksa_oleh' => $request->user()->id,
        ]);

        return back()->with('success', 'Tanda mencurigakan dihapus. Pengklaim kembali dapat mengajukan klaim.');
    }

    /**
     * Kompatibilitas route lama PATCH admin/verifikasi/{verifikasi}.
     * Mendukung aksi 'tandai'/'hapus' atau status 'mencurigakan'/'tercatat'.
     */
    public function putuskan(Request $request, VerifikasiIdentitas $verifikasi)
    {
        $aksi = $request->input('aksi');

        if (! $aksi) {
            $status = $request->input('status');
            $aksi = in_array($status, ['mencurigakan'], true) ? 'tandai' : 'hapus';
        }

        if ($aksi === 'hapus' || $aksi === 'pulihkan') {
            return $this->hapusTanda($request, $verifikasi);
        }

        if ($aksi === 'tandai') {
            $catatan = $request->input('catatan', $request->input('alasan'));
            $request->merge(['catatan' => $catatan]);

            return $this->tandai($request, $verifikasi);
        }

        return back()->with('error', 'Aksi tidak dikenal. Gunakan tandai atau hapus tanda.');
    }

    /** Hapus file identitas satu verifikasi secara manual oleh admin. */
    public function hapusIdentitas(Request $request, VerifikasiIdentitas $verifikasi)
    {
        $dihapus = PembersihIdentitas::hapus($verifikasi, $request->user(), 'admin');

        return back()->with(
            $dihapus ? 'success' : 'error',
            $dihapus
                ? 'Foto kartu dan selfie pengklaim berhasil dihapus permanen. Catatan identitas tetap tersimpan.'
                : 'Foto identitas sudah dihapus sebelumnya.'
        );
    }

    /** Hapus file identitas beberapa verifikasi sekaligus. */
    public function hapusIdentitasMassal(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('verifikasi_identitas', 'id')],
        ], [
            'ids.required' => 'Pilih minimal satu data identitas yang akan dihapus.',
            'ids.array' => 'Pilihan data identitas tidak valid.',
            'ids.min' => 'Pilih minimal satu data identitas yang akan dihapus.',
            'ids.*.integer' => 'Pilihan data identitas tidak valid.',
            'ids.*.exists' => 'Ada data identitas yang tidak ditemukan.',
        ], [
            'ids' => 'Data identitas',
        ]);

        $daftar = VerifikasiIdentitas::whereIn('id', $data['ids'])->get();
        $jumlah = 0;

        foreach ($daftar as $verifikasi) {
            if (PembersihIdentitas::hapus($verifikasi, $request->user(), 'admin')) {
                $jumlah++;
            }
        }

        if ($jumlah === 0) {
            return back()->with('error', 'Tidak ada foto identitas yang bisa dihapus.');
        }

        return back()->with('success', "{$jumlah} data identitas berhasil dihapus permanen. Catatan identitas tetap tersimpan.");
    }

    /** Buka file identitas dari disk privat; hanya admin dan dicatat ke log_akses. */
    public function berkas(Request $request, VerifikasiIdentitas $verifikasi, string $jenis)
    {
        abort_unless(in_array($jenis, ['kartu', 'selfie'], true), 404);

        $path = $jenis === 'kartu' ? $verifikasi->path_kartu : $verifikasi->path_selfie;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        LogAkses::catat($request->user(), 'verifikasi_identitas', $verifikasi->id);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
