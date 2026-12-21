<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\Claim;
use App\Models\LaporanMasalah;
use App\Models\LogAkses;
use App\Models\User;
use App\Support\PembersihLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PenggunaController extends Controller
{
    /** Daftar pengguna dengan pencarian, filter peran/status, dan pagination. */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = in_array($request->query('role'), ['user', 'admin'], true) ? $request->query('role') : null;
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : null;

        $users = User::query()
            ->withCount(['items', 'claims'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('no_whatsapp', 'like', "%{$q}%");
                });
            })
            ->when($role, fn ($query, $nilai) => $query->where('role', $nilai))
            ->when($status, fn ($query, $nilai) => $query->where('aktif', $nilai === 'aktif'))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Pengguna', [
            'users' => $users,
            'filters' => [
                'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
                'role' => $role,
                'status' => $status,
            ],
        ]);
    }

    /** Nonaktifkan atau aktifkan akun pengguna biasa. */
    public function toggle(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin tidak bisa dinonaktifkan dari halaman ini.');
        }

        $user->update(['aktif' => ! $user->aktif]);

        return back()->with(
            'success',
            $user->aktif
                ? "Akun {$user->name} diaktifkan."
                : "Akun {$user->name} dinonaktifkan dan tidak bisa login."
        );
    }

    /** Hapus pengguna beserta semua laporannya, klaim, dan berkas terkait. */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin tidak bisa dihapus.');
        }

        $batas = now()->subDays(30);

        $penerimaBaru = Arsip::where('penerima_id', $user->id)
            ->where(function ($q) use ($batas) {
                $q->where('created_at', '>=', $batas)
                    ->orWhereHas('item', fn ($i) => $i->where('tanggal_selesai', '>=', $batas));
            })
            ->exists();

        if ($penerimaBaru) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena menjadi penerima pada laporan selesai dalam 30 hari terakhir. Gunakan Nonaktifkan untuk menonaktifkan akunnya.');
        }

        $masalahBelumSelesai = LaporanMasalah::where('user_id', $user->id)
            ->whereNotIn('status', ['selesai', 'tidak_valid'])
            ->exists();

        if ($masalahBelumSelesai) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki Laporan Masalah yang belum selesai. Gunakan Nonaktifkan untuk menonaktifkan akunnya.');
        }

        $nama = $user->name;
        $email = $user->email;
        $id = $user->id;

        // Hapus file foto laporan (publik), bukti serah terima (privat), dan identitas
        // dari laporan milik pengguna sebelum barisnya ikut terhapus.
        $items = $user->items()->with('claims.verifikasi')->get();

        foreach ($items as $item) {
            PembersihLaporan::hapus($item);
        }

        // Klaim pengguna pada laporan milik orang lain beserta file identitasnya.
        $claims = Claim::where('user_id', $user->id)->with('verifikasi')->get();

        foreach ($claims as $claim) {
            $verifikasi = $claim->verifikasi;

            if (! $verifikasi) {
                continue;
            }

            foreach ([$verifikasi->path_kartu, $verifikasi->path_selfie] as $path) {
                if ($path) {
                    Storage::disk('local')->delete($path);
                }
            }
        }

        // Simpan nama pada arsip lama sebelum relasi pengguna ikut dikosongkan
        Arsip::where('penemu_id', $user->id)->whereNull('penemu_nama')->update(['penemu_nama' => $nama]);
        Arsip::where('penerima_id', $user->id)->whereNull('penerima_nama')->update(['penerima_nama' => $nama]);

        $user->delete();

        LogAkses::catat(
            $request->user(),
            'pengguna',
            $id,
            "Menghapus pengguna {$nama} ({$email})."
        );

        return back()->with('success', "Pengguna {$nama} beserta seluruh laporan, klaim, dan fotonya telah dihapus permanen.");
    }
}
