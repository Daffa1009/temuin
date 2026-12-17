<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAkses;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LogAksesController extends Controller
{
    /** Riwayat akses admin ke berkas/data privat. */
    public function index(Request $request)
    {
        $objek = in_array($request->query('objek'), ['verifikasi_identitas', 'foto_bukti', 'laporan_masalah', 'pengguna'], true)
            ? $request->query('objek')
            : null;

        $logs = LogAkses::with('admin:id,name')
            ->when($objek, fn ($q, $nilai) => $q->where('objek', $nilai))
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Admin/LogAkses', [
            'logs' => $logs,
            'filter' => ['objek' => $objek],
        ]);
    }
}
