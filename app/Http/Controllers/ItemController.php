<?php

namespace App\Http\Controllers;

use App\Models\Arsip;
use App\Models\Item;
use App\Models\LaporanMasalah;
use App\Models\User;
use App\Support\PembersihLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ItemController extends Controller
{
    private const PER_HALAMAN = 12;

    // Kolom yang cukup untuk kartu di beranda (tanpa deskripsi, supaya ringan)
    private const KOLOM_KARTU = [
        'id', 'jenis', 'nama', 'kategori', 'lokasi', 'foto', 'status',
        'tanggal_kejadian', 'created_at',
    ];

    /** Membersihkan filter dari query string agar tidak ada nilai tidak sesuai. */
    private function filter(Request $request): array
    {
        $jenis = $request->query('jenis');
        $kategori = $request->query('kategori');
        $lokasi = $request->query('lokasi');
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        return [
            'jenis' => in_array($jenis, ['hilang', 'temuan'], true) ? $jenis : null,
            'kategori' => in_array($kategori, Item::KATEGORI, true) ? $kategori : null,
            'lokasi' => in_array($lokasi, Item::LOKASI, true) ? $lokasi : null,
            // 'tampil' = aktif + diproses, 'selesai' = tab Selesai
            'status' => $status === 'selesai' ? 'selesai' : 'tampil',
            'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
        ];
    }

    /** Query daftar laporan: terbaru di atas, dipisahkan tab aktif/selesai. */
    private function daftar(array $filter)
    {
        $query = Item::select(self::KOLOM_KARTU);

        if ($filter['status'] === 'selesai') {
            $query->selesai();
        } else {
            $query->tampil();
        }

        return $query
            ->filter($filter)
            ->latest('id')
            ->simplePaginate(self::PER_HALAMAN)
            ->withQueryString();
    }

    private function bentuk($paginator): array
    {
        return [
            'data' => $paginator->items(),
            'ada_lagi' => $paginator->hasMorePages(),
            'halaman' => $paginator->currentPage(),
        ];
    }

    /** Beranda (publik). */
    public function index(Request $request)
    {
        $filter = $this->filter($request);

        return Inertia::render('Home', [
            'items' => $this->bentuk($this->daftar($filter)),
            'jumlah' => [
                'hilang' => Item::tampil()->where('jenis', 'hilang')->count(),
                'temuan' => Item::tampil()->where('jenis', 'temuan')->count(),
                'selesai' => Item::selesai()->count(),
            ],
            'kategori' => Item::KATEGORI,
            'lokasi' => Item::LOKASI,
            'filters' => $filter,
        ]);
    }

    /** Pencarian dan "muat lebih banyak" lewat Axios: balasan JSON. */
    public function cari(Request $request)
    {
        return response()->json($this->bentuk($this->daftar($this->filter($request))));
    }

    /** Detail laporan (publik, tapi WhatsApp dan jawaban dilindungi). */
    public function show(Request $request, Item $item)
    {
        $user = $request->user();
        $pemilik = $user && $user->id === $item->user_id;

        // Klaim milik pengunjung ini pada laporan ini (kalau ada)
        $klaimSaya = $user
            ? $item->claims()
                ->with('verifikasi:id,claim_id,status,catatan')
                ->where('user_id', $user->id)
                ->first(['id', 'jawaban', 'status'])
            : null;

        $identitasSaya = $klaimSaya?->verifikasi?->status;
        $identitasTercatat = (bool) $klaimSaya?->verifikasi;

        // Diambil terpisah (bukan relasi di $item) supaya nomor WA tidak ikut terkirim ke browser
        $penemu = $item->user()->first(['id', 'name', 'no_whatsapp']);

        $waUrl = null;
        if ($user && ! $pemilik && $item->status !== 'selesai') {
            if ($item->jenis === 'hilang') {
                // Barang hilang: siapa pun yang login boleh menghubungi pemilik
                $waUrl = $penemu->linkWa(
                    "Halo {$penemu->name}, saya menemukan barang yang Anda laporkan hilang di TemUIN: {$item->nama}."
                );
            } elseif ($klaimSaya?->status === 'disetujui' && $klaimSaya->verifikasi) {
                // Barang temuan: aktif setelah klaim disetujui dan identitas tercatat (tanpa antrean admin)
                $waUrl = $penemu->linkWa(
                    "Halo {$penemu->name}, klaim saya atas barang temuan \"{$item->nama}\" di TemUIN sudah disetujui. Kapan kita bisa bertemu?"
                );
            }
        }

        $arsip = $item->arsip()->first();

        $masalahSaya = $user && $arsip
            ? LaporanMasalah::where('arsip_id', $arsip->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->first()
            : null;

        $bisaLaporMasalah = $user
            && $item->status === 'selesai'
            && $arsip
            && $item->tanggal_selesai
            && $item->tanggal_selesai->gte(now()->subDays(30));

        // Tombol WhatsApp penemu setelah admin menghubungkan: hanya untuk pelapor masalah itu
        $waPenemuUrl = null;
        if (
            $user
            && $item->status === 'selesai'
            && $masalahSaya
            && $masalahSaya->hubungkan
            && ! in_array($masalahSaya->status, ['selesai', 'tidak_valid'], true)
            && $penemu
            && filled($penemu->no_whatsapp)
        ) {
            $waPenemuUrl = $penemu->linkWa(
                "Halo {$penemu->name}, saya pelapor masalah pada laporan selesai \"{$item->nama}\" di TemUIN. Admin sudah menghubungkan saya dengan Anda."
            );
        }

        $data = [
            'item' => $item->makeHidden(['jawaban_verifikasi', 'user_id']),
            'pembuat' => $penemu->only(['id', 'name']),
            'is_owner' => $pemilik,
            'klaim_saya' => $klaimSaya ? [
                'id' => $klaimSaya->id,
                'jawaban' => $klaimSaya->jawaban,
                'status' => $klaimSaya->status,
                'identitas_status' => $identitasSaya,
                'identitas_catatan' => $klaimSaya->verifikasi?->catatan,
                'identitas_tercatat' => $identitasTercatat,
                'verifikasi_url' => route('verifikasi.create', $klaimSaya->id),
            ] : null,
            // Pada laporan selesai, WhatsApp penemu hanya untuk pelapor masalah yang disetujui admin
            'wa_url' => $item->status === 'selesai' ? $waPenemuUrl : $waUrl,
            // Foto bukti privat: hanya pemilik laporan dan admin yang mendapat tautan
            'foto_bukti_url' => ($pemilik || ($user && $user->isAdmin())) && $item->foto_bukti
                ? route('items.foto-bukti', $item->id)
                : null,
            // Laporan masalah bisa dibuat semua pengguna login pada laporan selesai (30 hari)
            'bisa_lapor_masalah' => (bool) $bisaLaporMasalah,
            'sudah_lapor_masalah' => (bool) $masalahSaya,
            'masalah_saya' => $masalahSaya?->pesan,
            'masalah_status' => $masalahSaya?->status,
            'masalah_catatan' => $masalahSaya?->catatan,
            'wa_penemu_url' => $waPenemuUrl,
        ];

        if ($pemilik) {
            // Pemilik melihat jawaban aslinya supaya bisa dibandingkan dengan jawaban pengklaim
            $data['jawaban_asli'] = $item->jawaban_verifikasi;
            $data['klaim'] = $item->claims()
                ->with([
                    'user:id,name,no_whatsapp',
                    'verifikasi:id,claim_id,status',
                ])
                ->latest('id')
                ->get(['id', 'item_id', 'user_id', 'jawaban', 'status', 'created_at'])
                ->map(fn ($k) => [
                    'id' => $k->id,
                    'jawaban' => $k->jawaban,
                    'status' => $k->status,
                    'nama' => $k->user->name,
                    'identitas_status' => $k->verifikasi?->status,
                    'identitas_tercatat' => (bool) $k->verifikasi,
                    // Penemu hanya melihat status identitas, bukan file KTP/selfie
                    'wa_url' => $k->status === 'disetujui' && $k->verifikasi
                        ? $k->user->linkWa("Halo {$k->user->name}, saya pemilik laporan \"{$item->nama}\" di TemUIN. Klaim Anda sudah saya setujui.")
                        : null,
                    'waktu' => $k->created_at->diffForHumans(),
                ]);

            // Daftar pengklaim yang disetujui, untuk memilih penerima akhir
            $data['penerima_pilihan'] = $item->claims()
                ->with('user:id,name')
                ->where('status', 'disetujui')
                ->get(['id', 'item_id', 'user_id'])
                ->map(fn ($k) => [
                    'user_id' => $k->user_id,
                    'nama' => $k->user->name,
                ]);
        }

        return Inertia::render('Items/Show', $data);
    }

    public function create(Request $request)
    {
        return Inertia::render('Items/Create', [
            // Tombol di beranda bisa langsung memilih jenis lewat ?jenis=hilang / temuan
            'jenis_awal' => in_array($request->query('jenis'), ['hilang', 'temuan'], true) ? $request->query('jenis') : 'hilang',
            'kategori' => Item::KATEGORI,
            'lokasi' => Item::LOKASI,
        ]);
    }

    private function aturan(string $jenis, bool $fotoWajib): array
    {
        $temuan = $jenis === 'temuan';

        return [
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(Item::KATEGORI)],
            'lokasi' => ['required', Rule::in(Item::LOKASI)],
            // Koordinat opsional dari "Bagikan lokasi saat ini"
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'tanggal_kejadian' => ['required', 'date', 'before_or_equal:today'],
            'deskripsi' => ['required', 'string', 'max:500'],
            // Foto wajib untuk barang temuan; untuk barang hilang boleh kosong.
            // Maksimal 3 foto, masing-masing maksimal 1 MB.
            'foto' => [$temuan && $fotoWajib ? 'required' : 'nullable', 'array', 'max:3'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png', 'max:1024'],
            // Index foto lama yang dihapus saat mengedit (0, 1, atau 2)
            'hapus_foto' => ['sometimes', 'array'],
            'hapus_foto.*' => ['integer', 'min:0'],
            // Pertanyaan dan jawaban verifikasi hanya untuk barang temuan
            'pertanyaan_verifikasi' => [$temuan ? 'required' : 'nullable', 'string', 'max:150'],
            'jawaban_verifikasi' => [$temuan ? 'required' : 'nullable', 'string', 'max:150'],
        ];
    }

    public function store(Request $request)
    {
        $request->validate(['jenis' => ['required', Rule::in(['hilang', 'temuan'])]]);

        $data = $request->validate($this->aturan($request->jenis, true));
        unset($data['hapus_foto']);

        $foto = collect($request->file('foto') ?? [])
            ->map(fn ($file) => $file->store('items', 'public'))
            ->all();

        $data['foto'] = $foto ? json_encode($foto) : null;

        if ($request->jenis === 'hilang') {
            $data['pertanyaan_verifikasi'] = null;
            $data['jawaban_verifikasi'] = null;
            // Koordinat hanya untuk barang temuan
            $data['latitude'] = null;
            $data['longitude'] = null;
        }

        $item = $request->user()->items()->create($data + ['jenis' => $request->jenis]);

        return redirect()->route('items.show', $item)->with('success', 'Laporan berhasil dibuat.');
    }

    public function mine(Request $request)
    {
        $items = $request->user()->items()
            ->select([
                'id', 'jenis', 'nama', 'kategori', 'lokasi', 'foto', 'foto_bukti', 'status',
                'tanggal_selesai', 'created_at',
            ])
            ->withCount(['claims as klaim_menunggu' => fn ($q) => $q->where('status', 'menunggu')])
            ->with(['claims' => fn ($q) => $q
                ->where('status', 'disetujui')
                ->with('user:id,name')
                ->select('id', 'item_id', 'user_id', 'status'),
            ])
            ->with('arsip:id,item_id')
            ->latest('id')
            ->get()
            ->map(function ($item) use ($request) {
                $masalah = $item->arsip
                    ? LaporanMasalah::where('arsip_id', $item->arsip->id)
                        ->where('user_id', $request->user()->id)
                        ->latest('id')
                        ->first()
                    : null;

                return [
                    'id' => $item->id,
                    'jenis' => $item->jenis,
                    'nama' => $item->nama,
                    'kategori' => $item->kategori,
                    'lokasi' => $item->lokasi,
                    'status' => $item->status,
                    'foto_url' => $item->foto_url,
                    'foto_bukti_url' => $item->foto_bukti ? route('items.foto-bukti', $item->id) : null,
                    'waktu' => $item->waktu,
                    'tanggal_selesai' => $item->tanggal_selesai?->toDateString(),
                    'klaim_menunggu' => $item->klaim_menunggu,
                    'klaim_disetujui' => $item->claims->map(fn ($k) => [
                        'user_id' => $k->user_id,
                        'nama' => $k->user->name,
                    ])->values(),
                    'masalah_status' => $masalah?->status,
                    'masalah_catatan' => $masalah?->catatan,
                ];
            });

        return Inertia::render('Items/Mine', ['items' => $items]);
    }

    /** Pastikan hanya pemilik yang boleh mengubah/menghapus. */
    private function pastikanPemilik(Request $request, Item $item): void
    {
        abort_unless($request->user()->id === $item->user_id, 403);
    }

    public function edit(Request $request, Item $item)
    {
        $this->pastikanPemilik($request, $item);
        abort_unless($item->status === 'aktif', 403);

        return Inertia::render('Items/Edit', [
            'item' => $item->makeVisible('jawaban_verifikasi'),
            'kategori' => Item::KATEGORI,
            'lokasi' => Item::LOKASI,
        ]);
    }

    public function update(Request $request, Item $item)
    {
        $this->pastikanPemilik($request, $item);
        abort_unless($item->status === 'aktif', 403);

        // Jenis tidak bisa diubah; foto tidak wajib diganti
        $data = $request->validate($this->aturan($item->jenis, false));

        $hapus = array_unique($data['hapus_foto'] ?? []);
        unset($data['hapus_foto']);

        // Path foto lama yang masih dipertahankan (index sesuai kiriman form)
        $lama = $item->fotoPaths();
        $tersisa = $lama;
        foreach ($hapus as $index) {
            unset($tersisa[$index]);
        }
        $tersisa = array_values($tersisa);

        $fileBaru = $request->file('foto') ?? [];
        $total = count($tersisa) + count($fileBaru);

        if ($total > 3) {
            throw ValidationException::withMessages([
                'foto' => 'Maksimal 3 foto per laporan.',
            ]);
        }

        if ($item->jenis === 'temuan' && $total === 0) {
            throw ValidationException::withMessages([
                'foto' => 'Barang temuan wajib memiliki minimal satu foto.',
            ]);
        }

        // Validasi lolos: hapus file lama yang dibuang, lalu simpan file baru
        foreach ($hapus as $index) {
            if (isset($lama[$index])) {
                Storage::disk('public')->delete($lama[$index]);
            }
        }

        $fotoBaru = collect($fileBaru)
            ->map(fn ($file) => $file->store('items', 'public'))
            ->all();

        $semua = array_merge($tersisa, $fotoBaru);
        $data['foto'] = $semua ? json_encode($semua) : null;

        if ($item->jenis === 'hilang') {
            $data['latitude'] = null;
            $data['longitude'] = null;
        }

        $item->update($data);

        return redirect()->route('items.show', $item)->with('success', 'Laporan berhasil diperbarui.');
    }

    public function destroy(Request $request, Item $item)
    {
        $this->pastikanPemilik($request, $item);
        PembersihLaporan::hapus($item);

        return redirect()->route('laporan.saya')->with('success', 'Laporan dihapus.');
    }

    /**
     * "Barang sudah kembali": laporan TIDAK dihapus.
     * Status menjadi selesai, tanggal dicatat, dan satu baris arsip dibuat.
     */
    public function selesai(Request $request, Item $item)
    {
        $this->pastikanPemilik($request, $item);
        abort_if($item->status === 'selesai', 403, 'Laporan ini sudah selesai.');

        $data = $request->validate([
            'penerima_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            // Foto bukti serah terima wajib diambil langsung lewat kamera
            'foto_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ], [
            'penerima_id.exists' => 'Penerima yang dipilih tidak valid.',
            'foto_bukti.required' => 'Foto bukti serah terima wajib diambil lewat kamera.',
            'foto_bukti.image' => 'Foto bukti harus berupa gambar.',
            'foto_bukti.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'foto_bukti.max' => 'Foto bukti maksimal 1 MB.',
        ], [
            'penerima_id' => 'Penerima',
            'foto_bukti' => 'Foto bukti serah terima',
        ]);

        $disetujui = $item->claims()->where('status', 'disetujui')->pluck('user_id');
        $penerimaId = $request->filled('penerima_id') ? (int) $data['penerima_id'] : null;

        // Barang temuan dengan klaim disetujui wajib memilih penerima akhir
        if ($item->jenis === 'temuan' && $disetujui->isNotEmpty()) {
            if (! $penerimaId) {
                throw ValidationException::withMessages([
                    'penerima_id' => 'Pilih penerima akhir dari daftar pengklaim yang disetujui.',
                ]);
            }

            if (! $disetujui->contains($penerimaId)) {
                throw ValidationException::withMessages([
                    'penerima_id' => 'Penerima harus salah satu pengklaim yang disetujui.',
                ]);
            }
        }

        if ($item->jenis === 'hilang') {
            $penerimaId = null;
        }

        $pathBukti = $request->file('foto_bukti')->store('foto-bukti', 'local');

        if (! $pathBukti) {
            throw ValidationException::withMessages([
                'foto_bukti' => 'Foto bukti gagal disimpan. Silakan ambil ulang foto.',
            ]);
        }

        DB::transaction(function () use ($item, $penerimaId, $pathBukti) {
            $selesaiPada = now();
            $namaPenemu = $item->user?->name ?? User::whereKey($item->user_id)->value('name');
            $namaPenerima = $penerimaId ? User::whereKey($penerimaId)->value('name') : null;

            $penerimaClaimId = null;
            if ($penerimaId) {
                $penerimaClaimId = $item->claims()
                    ->where('user_id', $penerimaId)
                    ->orderByRaw("CASE WHEN status = 'disetujui' THEN 0 ELSE 1 END")
                    ->orderByDesc('id')
                    ->value('id');
            }

            $pengklaim = $item->claims()
                ->with('user:id,name')
                ->orderBy('id')
                ->get()
                ->map(fn ($k) => [
                    'nama' => $k->user?->name ?? 'Pengguna dihapus',
                    'status' => $k->status,
                ])
                ->values()
                ->all();

            $item->update([
                'status' => 'selesai',
                'tanggal_selesai' => $selesaiPada,
                'foto_bukti' => $pathBukti,
            ]);

            Arsip::create([
                'item_id' => $item->id,
                'nama' => $item->nama,
                'jenis' => $item->jenis,
                'kategori' => $item->kategori,
                'lokasi' => $item->lokasi,
                'bulan_selesai' => $selesaiPada->format('Y-m'),
                'penemu_id' => $item->user_id,
                'penerima_id' => $penerimaId,
                // Salinan teks agar arsip tetap terbaca walau data asli/akun dihapus
                'nama_barang' => $item->nama,
                'deskripsi_singkat' => Str::limit((string) $item->deskripsi, 500, ''),
                'penemu_nama' => $namaPenemu,
                'penerima_nama' => $namaPenerima,
                'pengklaim' => $pengklaim,
                'tanggal_selesai' => $selesaiPada->toDateString(),
                'penerima_claim_id' => $penerimaClaimId,
            ]);
        });

        return redirect()->route('laporan.saya')->with('success', 'Laporan ditutup. Terima kasih sudah mengembalikan barang!');
    }

    /**
     * Foto bukti serah terima (disk privat).
     * Hanya admin dan pemilik laporan yang boleh membuka; pengguna lain 403.
     */
    public function fotoBukti(Request $request, Item $item)
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->isAdmin() || $item->user_id === $user->id),
            403,
            'Anda tidak berhak membuka foto bukti ini.'
        );

        abort_unless(
            $item->foto_bukti && Storage::disk('local')->exists($item->foto_bukti),
            404
        );

        if ($user->isAdmin()) {
            \App\Models\LogAkses::catat($user, 'foto_bukti', $item->id);
        }

        return Storage::disk('local')->response($item->foto_bukti, null, [
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Menentukan peran pelapor masalah dari data laporan asal. */
    private function tentukanPeranPelapor(Item $item, Arsip $arsip, int $userId): string
    {
        if ((int) $item->user_id === $userId) {
            return 'penemu';
        }

        if ($arsip->penerima_id && (int) $arsip->penerima_id === $userId) {
            return 'penerima';
        }

        if ($item->claims()->where('user_id', $userId)->exists()) {
            return 'pengklaim';
        }

        return 'pihak_lain';
    }

    /** Semua pengguna login dapat melaporkan masalah atas laporan selesai (maksimal 30 hari). */
    public function laporkanMasalah(Request $request, Item $item)
    {
        abort_unless($item->status === 'selesai', 403, 'Laporan masalah hanya untuk laporan yang sudah selesai.');

        abort_unless(
            $item->tanggal_selesai && $item->tanggal_selesai->gte(now()->subDays(30)),
            403,
            'Batas waktu melaporkan masalah sudah lewat.'
        );

        $arsip = $item->arsip()->first();

        abort_unless($arsip, 404);

        if (LaporanMasalah::where('arsip_id', $arsip->id)->where('user_id', $request->user()->id)->exists()) {
            return back()->with('error', 'Anda sudah mengirim laporan masalah untuk laporan ini.');
        }

        $masalahTerbuka = LaporanMasalah::where('user_id', $request->user()->id)
            ->whereIn('status', ['baru', 'diproses'])
            ->count();

        if ($masalahTerbuka >= 3) {
            return back()->with('error', 'Anda masih memiliki 3 laporan masalah yang terbuka. Tunggu admin meninjaunya sebelum mengirim laporan baru.');
        }

        // Kompatibilitas klien lama: terima field 'pesan' sebagai uraian
        if (! $request->filled('uraian') && $request->filled('pesan')) {
            $request->merge(['uraian' => $request->input('pesan')]);
        }

        if (is_string($request->input('uraian'))) {
            $request->merge(['uraian' => trim((string) $request->input('uraian'))]);
        }

        $data = $request->validate([
            'uraian' => ['required', 'string', 'min:20', 'max:500'],
            'bukti' => ['required', 'array', 'min:1', 'max:3'],
            'bukti.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'setuju' => ['accepted'],
        ], [
            'uraian.required' => 'Uraian masalah wajib diisi.',
            'uraian.string' => 'Uraian masalah harus berupa teks.',
            'uraian.min' => 'Uraian masalah minimal 20 karakter.',
            'uraian.max' => 'Uraian masalah maksimal 500 karakter.',
            'bukti.required' => 'Lampirkan 1 sampai 3 foto bukti.',
            'bukti.array' => 'Foto bukti tidak valid.',
            'bukti.min' => 'Lampirkan minimal 1 foto bukti.',
            'bukti.max' => 'Maksimal 3 foto bukti.',
            'bukti.*.required' => 'Foto bukti tidak valid.',
            'bukti.*.image' => 'Foto bukti harus berupa gambar.',
            'bukti.*.mimes' => 'Foto bukti harus berformat JPG atau PNG.',
            'bukti.*.max' => 'Ukuran setiap foto bukti maksimal 1 MB.',
            'setuju.required' => 'Centang persetujuan pemakaian data terlebih dahulu.',
            'setuju.accepted' => 'Anda harus menyetujui pemakaian data terlebih dahulu.',
        ], [
            'uraian' => 'Uraian masalah',
            'bukti' => 'Foto bukti',
            'setuju' => 'Persetujuan pemakaian data',
        ]);

        $paths = [];

        foreach ($request->file('bukti', []) as $file) {
            $path = $file->store('masalah/'.$arsip->id, 'local');

            if ($path) {
                $paths[] = $path;
            }
        }

        if (count($paths) === 0) {
            throw ValidationException::withMessages([
                'bukti' => 'Foto bukti gagal disimpan. Silakan coba lagi.',
            ]);
        }

        try {
            LaporanMasalah::create([
                'arsip_id' => $arsip->id,
                'user_id' => $request->user()->id,
                'pesan' => $data['uraian'],
                'bukti' => $paths,
                'peran_pelapor' => $this->tentukanPeranPelapor($item, $arsip, $request->user()->id),
                'hubungkan' => false,
            ]);
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        return back()->with('success', 'Laporan masalah terkirim. Admin akan meninjaunya.');
    }
}
