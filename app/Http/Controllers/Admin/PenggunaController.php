<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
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
}
