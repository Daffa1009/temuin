<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanMasalah;
use App\Models\LogAkses;
use App\Models\User;
use App\Models\VerifikasiIdentitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MasalahController extends Controller
{
    private const LABEL_PERAN = [
        'penemu' => 'Penemu',
        'penerima' => 'Penerima',
        'pengklaim' => 'Pengklaim',
        'pihak_lain' => 'Pihak lain',
    ];

    /** Kotak masuk laporan masalah dari pengguna. */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['baru', 'diproses', 'selesai', 'tidak_valid'], true)
            ? $request->query('status')
            : null;

        $daftar = LaporanMasalah::with([
            'user:id,name',
            'arsip:id,nama,nama_barang,jenis,penerima_id',
            'arsip.penerima:id,name',
        ])
            ->when($status, fn ($query, $nilai) => $query->where('status', $nilai))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('pesan', 'like', "%{$q}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('arsip', fn ($a) => $a->where('nama', 'like', "%{$q}%")
                            ->orWhere('nama_barang', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/MasalahIndex', [
            'daftar' => $daftar,
            'filter' => [
                'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
                'status' => $status,
            ],
            'jumlah_baru' => LaporanMasalah::where('status', 'baru')->count(),
        ]);
    }

    /** Detail laporan masalah + ringkasan laporan asal + foto bukti privat. */
    public function show(Request $request, LaporanMasalah $masalah)
    {
        // Setiap akses admin ke detail laporan masalah dicatat
        LogAkses::catat($request->user(), 'laporan_masalah', $masalah->id);

        $masalah->load([
            'user:id,name,email,no_whatsapp',
            'arsip:id,item_id,nama,nama_barang,deskripsi_singkat,jenis,kategori,lokasi,bulan_selesai,penemu_id,penerima_id,penemu_nama,penerima_nama,tanggal_selesai',
            'arsip.penemu:id,name,email,no_whatsapp',
            'arsip.penerima:id,name,email,no_whatsapp',
            'arsip.item:id,nama,deskripsi,foto,foto_bukti',
        ]);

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

        $item = $arsip?->item;
        $pelapor = $masalah->user;
        $namaBarang = $arsip?->nama_barang ?: $arsip?->nama;
        $namaPenemu = $arsip?->penemu_nama ?: $arsip?->penemu?->name;
        $namaPenerima = $arsip?->penerima_nama ?: $arsip?->penerima?->name;
        $peran = $masalah->peran_pelapor ?: 'pihak_lain';

        $buktiUrls = [];
        foreach ($masalah->buktiPaths() as $index => $path) {
            $buktiUrls[] = route('admin.masalah.bukti', [$masalah->id, $index]);
        }

        $penemuData = $namaPenemu ? [
            'name' => $namaPenemu,
            'email' => $arsip->penemu?->email,
            'no_whatsapp' => $arsip->penemu?->no_whatsapp,
            'wa_url' => $arsip->penemu
                ? $this->waUrl($arsip->penemu, "Halo {$namaPenemu}, saya admin TemUIN. Ada laporan masalah terkait \"{$namaBarang}\" yang perlu dikonfirmasi.")
                : null,
            'akun_dihapus' => ! $arsip->penemu,
        ] : null;

        $penerimaData = $namaPenerima ? [
            'name' => $namaPenerima,
            'email' => $arsip->penerima?->email,
            'no_whatsapp' => $arsip->penerima?->no_whatsapp,
            'wa_url' => $arsip->penerima
                ? $this->waUrl($arsip->penerima, "Halo {$namaPenerima}, saya admin TemUIN. Ada laporan masalah terkait \"{$namaBarang}\" yang perlu dikonfirmasi.")
                : null,
            'akun_dihapus' => ! $arsip->penerima,
        ] : null;

        return Inertia::render('Admin/Masalah', [
            'masalah' => [
                'id' => $masalah->id,
                'pesan' => $masalah->pesan,
                'uraian' => $masalah->pesan,
                'status' => $masalah->status,
                'catatan' => $masalah->catatan,
                'hubungkan' => (bool) $masalah->hubungkan,
                'peran_pelapor' => $peran,
                'peran_label' => self::LABEL_PERAN[$peran] ?? 'Pihak lain',
                'bukti' => $buktiUrls,
                'bukti_urls' => $buktiUrls,
                'waktu' => $masalah->created_at?->translatedFormat('d M Y H:i'),
                'pelapor' => $pelapor ? [
                    'name' => $pelapor->name,
                    'email' => $pelapor->email,
                    'no_whatsapp' => $pelapor->no_whatsapp,
                    'wa_url' => $this->waUrl($pelapor, "Halo {$pelapor->name}, saya admin TemUIN. Saya menindaklanjuti laporan masalah Anda terkait \"{$namaBarang}\"."),
                ] : null,
            ],
            'arsip' => $arsip ? [
                'nama' => $arsip->nama_barang ?: $arsip->nama,
                'nama_barang' => $arsip->nama_barang ?: $arsip->nama,
                'deskripsi_singkat' => $arsip->deskripsi_singkat ?: $item?->deskripsi,
                'jenis' => $arsip->jenis,
                'kategori' => $arsip->kategori,
                'lokasi' => $arsip->lokasi,
                'bulan_selesai' => $arsip->bulan_selesai,
                'tanggal_selesai' => $arsip->tanggal_selesai?->toDateString(),
                'penemu' => $namaPenemu ?? ($arsip->penemu_id ? 'Pengguna dihapus' : null),
                'penemu_nama' => $namaPenemu ?? ($arsip->penemu_id ? 'Pengguna dihapus' : null),
                'penemu_data' => $penemuData,
                'penerima_nama' => $namaPenerima ?? ($arsip->penerima_id ? 'Pengguna dihapus' : null),
                'penerima_id' => $arsip->penerima_id,
                'penerima' => $penerimaData,
                'penerima_dihapus' => $arsip->penerima_id !== null && ! $arsip->penerima,
                'foto_barang_url' => $item?->foto_url,
            ] : null,
            'foto_bukti_url' => $item && $item->foto_bukti
                ? route('items.foto-bukti', $item->id)
                : null,
            // Alias datar nomor/tautan WhatsApp ringkasan laporan asal
            'wa_pelapor_url' => $masalah->user ? $this->waUrl($masalah->user, '') : null,
            'wa_penemu_url' => $penemuData['wa_url'] ?? null,
            'wa_penerima_url' => $penerimaData['wa_url'] ?? null,
            // Metadata identitas tanpa URL foto: foto identitas hanya tampil di menu Verifikasi Identitas
            'verifikasi' => $verifikasi ? [
                'id' => $verifikasi->id,
                'jenis_kartu' => $verifikasi->jenis_kartu,
                'status' => $verifikasi->status,
                'catatan' => $verifikasi->catatan,
                'waktu' => $verifikasi->created_at?->translatedFormat('d M Y H:i'),
                'file_dihapus' => (bool) $verifikasi->file_dihapus_at,
                'file_dihapus_alasan' => $verifikasi->file_dihapus_alasan,
                'cek_identitas_url' => route('admin.verifikasi', ['claim_id' => $verifikasi->claim_id]),
            ] : null,
        ]);
    }

    private function waUrl(?User $user, string $pesan): ?string
    {
        if (! $user || blank($user->no_whatsapp)) {
            return null;
        }

        return $user->linkWa($pesan);
    }

    /** Ubah status dan catatan laporan masalah. */
    public function update(Request $request, LaporanMasalah $masalah)
    {
        // Dukung juga aksi hubungkan/cabut lewat route update (kompatibilitas)
        if ($request->has('hubungkan') && ! $request->filled('status')) {
            return $this->aturHubungan($masalah, $request->boolean('hubungkan'));
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['baru', 'diproses', 'selesai', 'tidak_valid'])],
            'catatan' => [
                Rule::requiredIf(fn () => $request->input('status') === 'tidak_valid'),
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'status.required' => 'Pilih status laporan masalah.',
            'status.in' => 'Status laporan masalah tidak valid.',
            'catatan.required' => 'Catatan alasan wajib diisi saat menandai laporan tidak valid.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ], [
            'status' => 'Status',
            'catatan' => 'Catatan',
        ]);

        $status = $data['status'];
        $ditutup = in_array($status, ['selesai', 'tidak_valid'], true);
        $payload = [
            'status' => $status,
            'catatan' => $data['catatan'] ?? null,
        ];

        if ($request->has('hubungkan')) {
            $payload['hubungkan'] = $request->boolean('hubungkan');
        }

        if ($ditutup) {
            $payload['hubungkan'] = false;
        }

        $masalah->update($payload);

        if ($ditutup) {
            $masalah->hapusBukti();
        }

        return back()->with('success', 'Status laporan masalah diperbarui.');
    }

    /** Setujui laporan masalah dan hubungkan pelapor dengan penemu. */
    public function hubungkan(Request $request, LaporanMasalah $masalah)
    {
        return $this->aturHubungan($masalah, true);
    }

    /** Cabut hubungan pelapor dengan penemu. */
    public function cabut(Request $request, LaporanMasalah $masalah)
    {
        return $this->aturHubungan($masalah, false);
    }

    private function aturHubungan(LaporanMasalah $masalah, bool $hubungkan)
    {
        if ($hubungkan) {
            if (in_array($masalah->status, ['selesai', 'tidak_valid'], true)) {
                return back()->with('error', 'Laporan masalah sudah ditutup dan tidak dapat dihubungkan lagi.');
            }

            $masalah->update([
                'hubungkan' => true,
                'status' => 'diproses',
            ]);

            return back()->with('success', 'Laporan masalah disetujui dan dihubungkan dengan penemu.');
        }

        $masalah->update(['hubungkan' => false]);

        return back()->with('success', 'Hubungan dengan penemu dicabut.');
    }

    /** Buka foto bukti laporan masalah dari disk privat; hanya admin dan dicatat. */
    public function bukti(Request $request, LaporanMasalah $masalah, int $index)
    {
        $paths = $masalah->buktiPaths();
        $path = $paths[$index] ?? null;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        LogAkses::catat(
            $request->user(),
            'laporan_masalah',
            $masalah->id,
            'Membuka foto bukti laporan masalah.',
            'buka_bukti'
        );

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Hapus laporan masalah saja; laporan barang, klaim, foto, dan identitas tidak ikut terhapus. */
    public function destroy(Request $request, LaporanMasalah $masalah)
    {
        $id = $masalah->id;
        $ringkasan = 'Menghapus laporan masalah: '.Str::limit($masalah->pesan, 150);

        LogAkses::catat($request->user(), 'laporan_masalah', $id, $ringkasan);

        $masalah->hapusBukti();
        $masalah->delete();

        return redirect()->route('admin.masalah')->with('success', 'Laporan masalah dihapus permanen.');
    }
}
