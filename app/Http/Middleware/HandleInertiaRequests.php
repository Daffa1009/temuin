<?php

namespace App\Http\Middleware;

use App\Models\Claim;
use App\Models\LaporanMasalah;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Data yang dikirim ke SEMUA halaman Vue.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                // Hanya kolom yang perlu, jangan kirim seluruh model
                'user' => $user ? $user->only(['id', 'name', 'email', 'no_whatsapp', 'role']) : null,
            ],
            // Pesan sekali tampil (hijau/merah) dari ->with('success', ...) / ->with('error', ...)
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            // Jumlah klaim yang menunggu keputusan pemilik (badge di menu)
            'klaim_masuk' => fn () => $user
                ? Claim::where('status', 'menunggu')
                    ->whereHas('item', fn ($q) => $q->where('user_id', $user->id))
                    ->count()
                : 0,
            // Badge angka di menu admin untuk Laporan Masalah berstatus baru
            'masalah_baru' => fn () => $user && $user->isAdmin()
                ? LaporanMasalah::where('status', 'baru')->count()
                : 0,
        ];
    }
}
