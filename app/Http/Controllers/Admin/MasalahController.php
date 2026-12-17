<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanMasalah;
use App\Models\VerifikasiIdentitas;
use Inertia\Inertia;

class MasalahController extends Controller
{
    /** Detail laporan masalah + data identitas penerima pertama. */
    public function show(LaporanMasalah $masalah)
    {
        $masalah->load([
            'user:id,name,email,no_whatsapp',
            'arsip:id,item_id,nama,jenis,kategori,lokasi,bulan_selesai,penemu_id,penerima_id',
            'arsip.penemu:id,name',
            'arsip.penerima:id,name,email,no_whatsapp',
        ]);

        if ($masalah->status === 'baru') {
            $masalah->update(['status' => 'dibaca']);
        }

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

        return Inertia::render('Admin/Masalah', [
            'masalah' => [
                'id' => $masalah->id,
                'pesan' => $masalah->pesan,
                'status' => $masalah->status,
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
            ] : null,
            'verifikasi' => $verifikasi ? [
                'id' => $verifikasi->id,
                'jenis_kartu' => $verifikasi->jenis_kartu,
                'status' => $verifikasi->status,
                'waktu' => $verifikasi->created_at?->translatedFormat('d M Y H:i'),
                'berkas' => [
                    'kartu' => route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']),
                    'selfie' => route('admin.verifikasi.berkas', [$verifikasi->id, 'selfie']),
                ],
            ] : null,
        ]);
    }
}
