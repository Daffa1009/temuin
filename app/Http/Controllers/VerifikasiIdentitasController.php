<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class VerifikasiIdentitasController extends Controller
{
    /** Pastikan klaim milik pengguna ini dan sudah disetujui penemu. */
    private function pastikanBoleh(Request $request, Claim $claim): void
    {
        abort_unless($claim->user_id === $request->user()->id, 403);
        abort_unless($claim->status === 'disetujui', 403, 'Klaim belum disetujui penemu.');
        abort_if($claim->item->status === 'selesai', 403, 'Laporan sudah selesai.');
    }

    /** Halaman unggah KTP/KTM + selfie (hanya lewat kamera). */
    public function create(Request $request, Claim $claim)
    {
        $this->pastikanBoleh($request, $claim);

        $verifikasi = $claim->verifikasi;

        return Inertia::render('Verifikasi/Form', [
            'claim' => [
                'id' => $claim->id,
                'item' => [
                    'id' => $claim->item->id,
                    'nama' => $claim->item->nama,
                ],
            ],
            'verifikasi' => $verifikasi ? [
                'status' => $verifikasi->status,
                'alasan' => $verifikasi->alasan,
                'jenis_kartu' => $verifikasi->jenis_kartu,
                'diunggah' => $verifikasi->created_at?->diffForHumans(),
            ] : null,
        ]);
    }

    /** Simpan foto kartu dan selfie ke disk privat. */
    public function store(Request $request, Claim $claim)
    {
        $this->pastikanBoleh($request, $claim);

        $verifikasi = $claim->verifikasi;

        if ($verifikasi?->status === 'menunggu') {
            return back()->with('error', 'Verifikasi identitas Anda sedang diperiksa admin.');
        }

        if ($verifikasi?->status === 'diterima') {
            return back()->with('success', 'Identitas Anda sudah terverifikasi.');
        }

        $data = $request->validate([
            'jenis_kartu' => ['required', Rule::in(['ktp', 'ktm'])],
            'kartu' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'setuju' => ['accepted'],
        ], [
            'jenis_kartu.required' => 'Pilih KTP atau KTM.',
            'jenis_kartu.in' => 'Jenis kartu tidak valid.',
            'kartu.required' => 'Foto kartu wajib diambil lewat kamera.',
            'kartu.image' => 'Foto kartu harus berupa gambar.',
            'kartu.mimes' => 'Foto kartu harus berformat JPG atau PNG.',
            'kartu.max' => 'Foto kartu maksimal 1 MB.',
            'selfie.required' => 'Foto selfie wajib diambil lewat kamera.',
            'selfie.image' => 'Foto selfie harus berupa gambar.',
            'selfie.mimes' => 'Foto selfie harus berformat JPG atau PNG.',
            'selfie.max' => 'Foto selfie maksimal 1 MB.',
            'setuju.accepted' => 'Anda harus menyetujui pemakaian data untuk melanjutkan.',
        ], [
            'jenis_kartu' => 'Jenis kartu',
            'kartu' => 'Foto kartu',
            'selfie' => 'Foto selfie',
            'setuju' => 'Persetujuan pemakaian data',
        ]);

        $pathKartu = $request->file('kartu')->store("verifikasi/{$claim->id}", 'local');
        $pathSelfie = $request->file('selfie')->store("verifikasi/{$claim->id}", 'local');

        // Ganti berkas lama kalau ini pengiriman ulang setelah ditolak
        if ($verifikasi) {
            foreach ([$verifikasi->path_kartu, $verifikasi->path_selfie] as $lama) {
                if ($lama) {
                    Storage::disk('local')->delete($lama);
                }
            }

            $verifikasi->update([
                'jenis_kartu' => $data['jenis_kartu'],
                'path_kartu' => $pathKartu,
                'path_selfie' => $pathSelfie,
                'status' => 'menunggu',
                'alasan' => null,
                'diperiksa_oleh' => null,
            ]);
        } else {
            $claim->verifikasi()->create([
                'jenis_kartu' => $data['jenis_kartu'],
                'path_kartu' => $pathKartu,
                'path_selfie' => $pathSelfie,
                'status' => 'menunggu',
            ]);
        }

        return redirect()
            ->route('items.show', $claim->item_id)
            ->with('success', 'Verifikasi identitas terkirim. Tunggu pemeriksaan admin.');
    }
}
