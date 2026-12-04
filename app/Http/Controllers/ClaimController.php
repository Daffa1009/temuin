<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ClaimController extends Controller
{
    /** Mengajukan klaim pada barang temuan. */
    public function store(Request $request, Item $item)
    {
        abort_unless($item->jenis === 'temuan' && $item->status === 'aktif', 404);

        if ($item->user_id === $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa mengklaim laporan sendiri.');
        }

        if ($item->claims()->where('user_id', $request->user()->id)->exists()) {
            return back()->with('error', 'Anda sudah mengajukan klaim untuk barang ini.');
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
        $klaim = Claim::with(['item:id,nama,foto,pertanyaan_verifikasi,jawaban_verifikasi', 'user:id,name,no_whatsapp'])
            ->whereHas('item', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('id')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'status' => $k->status,
                'jawaban' => $k->jawaban,
                'waktu' => $k->created_at->diffForHumans(),
                'nama' => $k->user->name,
                'item' => [
                    'id' => $k->item->id,
                    'nama' => $k->item->nama,
                    'foto_url' => $k->item->foto_url,
                    'pertanyaan' => $k->item->pertanyaan_verifikasi,
                    'jawaban_asli' => $k->item->jawaban_verifikasi,
                ],
                'wa_url' => $k->status === 'disetujui'
                    ? $k->user->linkWa("Halo {$k->user->name}, saya pemilik laporan \"{$k->item->nama}\" di Temu.In. Klaim Anda sudah saya setujui.")
                    : null,
            ]);

        return Inertia::render('Claims/Incoming', ['klaim' => $klaim]);
    }

    /** Klaim yang saya ajukan ke barang temuan orang lain. */
    public function saya(Request $request)
    {
        $klaim = Claim::with('item:id,user_id,nama,foto,lokasi', 'item.user:id,name,no_whatsapp')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'status' => $k->status,
                'jawaban' => $k->jawaban,
                'waktu' => $k->created_at->diffForHumans(),
                'item' => [
                    'id' => $k->item->id,
                    'nama' => $k->item->nama,
                    'lokasi' => $k->item->lokasi,
                    'foto_url' => $k->item->foto_url,
                    'penemu' => $k->item->user->name,
                ],
                'wa_url' => $k->status === 'disetujui'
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
        abort_unless($claim->status === 'menunggu' && $claim->item->status === 'aktif', 403);

        // Tiga perubahan harus berhasil bersamaan, jadi dibungkus transaction
        DB::transaction(function () use ($claim) {
            $claim->update(['status' => 'disetujui']);

            Claim::where('item_id', $claim->item_id)
                ->where('id', '!=', $claim->id)
                ->where('status', 'menunggu')
                ->update(['status' => 'ditolak']);

            $claim->item->update(['status' => 'diproses']);
        });

        return back()->with('success', 'Klaim disetujui. Sekarang hubungi pengklaim lewat WhatsApp.');
    }

    public function tolak(Request $request, Claim $claim)
    {
        $this->pastikanPemilikLaporan($request, $claim);
        abort_unless($claim->status === 'menunggu', 403);

        $claim->update(['status' => 'ditolak']);

        return back()->with('success', 'Klaim ditolak.');
    }
}
