<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use App\Support\PembersihIdentitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ClaimController extends Controller
{
    /** Mengajukan klaim pada barang temuan. */
    public function store(Request $request, Item $item)
    {
        // Klaim tetap dibuka selama laporan belum selesai, termasuk saat "diproses"
        abort_unless(
            $item->jenis === 'temuan' && in_array($item->status, ['aktif', 'diproses'], true),
            404
        );

        if ($item->user_id === $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa mengklaim laporan sendiri.');
        }

        if ($item->claims()->where('user_id', $request->user()->id)->exists()) {
            return back()->with('error', 'Anda sudah mengajukan klaim untuk barang ini.');
        }

        // Pengguna yang identitasnya ditandai mencurigakan tidak boleh klaim baru
        $mencurigakan = $request->user()->claims()
            ->whereHas('verifikasi', fn ($q) => $q->where('status', 'mencurigakan'))
            ->exists();

        if ($mencurigakan) {
            return back()->with('error', 'Akun Anda ditandai mencurigakan oleh admin. Anda tidak dapat mengajukan klaim baru sampai tanda tersebut dihapus.');
        }

        $data = $request->validate([
            'jawaban' => ['required', 'string', 'max:255'],
        ]);

        Claim::create([
            'item_id' => $item->id,
            'user_id' => $request->user()->id,
            'jawaban' => $data['jawaban'],
        ]);

        return back()->with('success', 'Klaim terkirim. Tunggu keputusan penemu.');
    }

    /** Klaim yang masuk ke laporan milik saya. */
    public function masuk(Request $request)
    {
        $klaim = Claim::with([
            'item:id,nama,foto,pertanyaan_verifikasi,jawaban_verifikasi,status',
            'user:id,name,no_whatsapp',
            'verifikasi:id,claim_id,status',
        ])
            ->whereHas('item', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('id')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'status' => $k->status,
                'jawaban' => $k->jawaban,
                'waktu' => $k->created_at->diffForHumans(),
                'nama' => $k->user->name,
                'identitas_status' => $k->verifikasi?->status,
                'identitas_tercatat' => (bool) $k->verifikasi,
                'item' => [
                    'id' => $k->item->id,
                    'nama' => $k->item->nama,
                    'status' => $k->item->status,
                    'foto_url' => $k->item->foto_url,
                    'pertanyaan' => $k->item->pertanyaan_verifikasi,
                    'jawaban_asli' => $k->item->jawaban_verifikasi,
                ],
                // Penemu hanya melihat status identitas, bukan file KTP/selfie.
                // Begitu identitas tercatat, tombol WhatsApp langsung aktif.
                'wa_url' => $k->status === 'disetujui' && $k->verifikasi
                    ? $k->user->linkWa("Halo {$k->user->name}, saya pemilik laporan \"{$k->item->nama}\" di Temu.In. Klaim Anda sudah saya setujui.")
                    : null,
                'bisa_batalkan' => $k->status === 'disetujui' && $k->item->status !== 'selesai',
            ]);

        return Inertia::render('Claims/Incoming', ['klaim' => $klaim]);
    }

    /** Klaim yang saya ajukan ke barang temuan orang lain. */
    public function saya(Request $request)
    {
        $klaim = Claim::with([
            'item:id,user_id,nama,foto,lokasi,status',
            'item.user:id,name,no_whatsapp',
            'verifikasi:id,claim_id,status,catatan',
        ])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'status' => $k->status,
                'jawaban' => $k->jawaban,
                'waktu' => $k->created_at->diffForHumans(),
                'identitas_status' => $k->verifikasi?->status,
                'identitas_catatan' => $k->verifikasi?->catatan,
                'identitas_tercatat' => (bool) $k->verifikasi,
                'perlu_verifikasi' => $k->status === 'disetujui' && ! $k->verifikasi,
                'verifikasi_url' => $k->status === 'disetujui' && ! $k->verifikasi
                    ? route('verifikasi.create', $k->id)
                    : null,
                'item' => [
                    'id' => $k->item->id,
                    'nama' => $k->item->nama,
                    'lokasi' => $k->item->lokasi,
                    'status' => $k->item->status,
                    'foto_url' => $k->item->foto_url,
                    'penemu' => $k->item->user->name,
                ],
                // Tombol WhatsApp aktif otomatis setelah identitas tercatat
                'wa_url' => $k->status === 'disetujui' && $k->verifikasi
                    ? $k->item->user->linkWa("Halo {$k->item->user->name}, klaim saya atas barang temuan \"{$k->item->nama}\" di Temu.In sudah disetujui. Kapan kita bisa bertemu?")
                    : null,
            ]);

        return Inertia::render('Claims/Mine', ['klaim' => $klaim]);
    }

    /** Hanya pemilik laporan yang boleh memutuskan klaim. */
    private function pastikanPemilikLaporan(Request $request, Claim $claim): void
    {
        abort_unless($claim->item->user_id === $request->user()->id, 403);
    }

    public function setujui(Request $request, Claim $claim)
    {
        $this->pastikanPemilikLaporan($request, $claim);
        abort_unless($claim->status === 'menunggu', 403);
        abort_unless(in_array($claim->item->status, ['aktif', 'diproses'], true), 403);

        DB::transaction(function () use ($claim) {
            // Setujui klaim ini saja; klaim lain tetap terbuka
            $claim->update(['status' => 'disetujui']);
            $claim->item->update(['status' => 'diproses']);
        });

        return back()->with('success', 'Klaim disetujui. Tombol WhatsApp pengklaim aktif setelah identitasnya tercatat.');
    }

    public function tolak(Request $request, Claim $claim)
    {
        $this->pastikanPemilikLaporan($request, $claim);
        abort_unless(in_array($claim->status, ['menunggu', 'disetujui'], true), 403);
        abort_if($claim->item->status === 'selesai', 403);

        $sebelumnyaDisetujui = $claim->status === 'disetujui';

        DB::transaction(function () use ($claim, $sebelumnyaDisetujui) {
            $claim->update(['status' => 'ditolak']);

            // Klaim yang tadinya disetujui bisa ditolak; bila tak ada klaim
            // disetujui lain, laporan kembali berstatus aktif.
            if ($sebelumnyaDisetujui) {
                $masihDisetujui = Claim::where('item_id', $claim->item_id)
                    ->where('status', 'disetujui')
                    ->exists();

                if (! $masihDisetujui) {
                    $claim->item->update(['status' => 'aktif']);
                }
            }
        });

        // File identitas hanya dihapus saat klaim ditolak, bukan saat dibatalkan.
        // Verifikasi yang sudah ditandai mencurigakan tetap disimpan sebagai bukti.
        $verifikasi = $claim->verifikasi()->first();

        if ($verifikasi && $verifikasi->status !== 'mencurigakan') {
            PembersihIdentitas::hapus($verifikasi, $request->user(), 'klaim_ditolak');
        }

        return back()->with('success', 'Klaim ditolak.');
    }

    /** Batalkan persetujuan: klaim kembali menunggu keputusan. */
    public function batalkan(Request $request, Claim $claim)
    {
        $this->pastikanPemilikLaporan($request, $claim);
        abort_unless($claim->status === 'disetujui', 403);
        abort_if($claim->item->status === 'selesai', 403);

        DB::transaction(function () use ($claim) {
            $claim->update(['status' => 'menunggu']);

            // Kalau tidak ada klaim disetujui lagi, laporan kembali tampil biasa
            $masihDisetujui = Claim::where('item_id', $claim->item_id)
                ->where('status', 'disetujui')
                ->exists();

            if (! $masihDisetujui) {
                $claim->item->update(['status' => 'aktif']);
            }
        });

        return back()->with('success', 'Persetujuan dibatalkan. Klaim kembali berstatus menunggu.');
    }
}
