<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ItemController extends Controller
{
    private const PER_HALAMAN = 12;

    // Kolom yang cukup untuk kartu di beranda (tanpa deskripsi, supaya ringan)
    private const KOLOM_KARTU = [
        'id', 'jenis', 'nama', 'kategori', 'lokasi', 'foto', 'tanggal_kejadian', 'created_at',
    ];

    /** Membersihkan filter dari query string agar tidak ada nilai aneh. */
    private function filter(Request $request): array
    {
        $jenis = $request->query('jenis');
        $kategori = $request->query('kategori');
        $lokasi = $request->query('lokasi');
        $q = trim((string) $request->query('q', ''));

        return [
            'jenis' => in_array($jenis, ['hilang', 'temuan'], true) ? $jenis : null,
            'kategori' => in_array($kategori, Item::KATEGORI, true) ? $kategori : null,
            'lokasi' => in_array($lokasi, Item::LOKASI, true) ? $lokasi : null,
            'q' => $q !== '' ? mb_substr($q, 0, 60) : null,
        ];
    }

    /** Query daftar laporan: terbaru di atas, hanya yang aktif. */
    private function daftar(array $filter)
    {
        return Item::select(self::KOLOM_KARTU)
            ->aktif()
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
                'hilang' => Item::aktif()->where('jenis', 'hilang')->count(),
                'temuan' => Item::aktif()->where('jenis', 'temuan')->count(),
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
            ? $item->claims()->where('user_id', $user->id)->first(['id', 'jawaban', 'status'])
            : null;

        // Laporan yang sedang diproses hanya terlihat oleh pemilik dan pengklaim yang disetujui
        if ($item->status === 'diproses' && ! $pemilik && $klaimSaya?->status !== 'disetujui') {
            abort(404);
        }

        // Diambil terpisah (bukan relasi di $item) supaya nomor WA tidak ikut terkirim ke browser
        $penemu = $item->user()->first(['id', 'name', 'no_whatsapp']);

        $waUrl = null;
        if ($user && ! $pemilik) {
            if ($item->jenis === 'hilang') {
                // Barang hilang: siapa pun yang login boleh menghubungi pemilik
                $waUrl = $penemu->linkWa(
                    "Halo {$penemu->name}, saya menemukan barang yang Anda laporkan hilang di Temu.In: {$item->nama}."
                );
            } elseif ($klaimSaya?->status === 'disetujui') {
                // Barang temuan: hanya setelah klaim disetujui penemu
                $waUrl = $penemu->linkWa(
                    "Halo {$penemu->name}, klaim saya atas barang temuan \"{$item->nama}\" di Temu.In sudah disetujui. Kapan kita bisa bertemu?"
                );
            }
        }

        $data = [
            'item' => $item->makeHidden(['jawaban_verifikasi', 'user_id']),
            'pembuat' => $penemu->only(['id', 'name']),
            'is_owner' => $pemilik,
            'klaim_saya' => $klaimSaya,
            'wa_url' => $waUrl,
        ];

        if ($pemilik) {
            // Pemilik melihat jawaban aslinya supaya bisa dibandingkan dengan jawaban pengklaim
            $data['jawaban_asli'] = $item->jawaban_verifikasi;
            $data['klaim'] = $item->claims()
                ->with('user:id,name,no_whatsapp')
                ->latest('id')
                ->get(['id', 'item_id', 'user_id', 'jawaban', 'status', 'created_at'])
                ->map(fn ($k) => [
                    'id' => $k->id,
                    'jawaban' => $k->jawaban,
                    'status' => $k->status,
                    'nama' => $k->user->name,
                    'wa_url' => $k->status === 'disetujui'
                        ? $k->user->linkWa("Halo {$k->user->name}, saya pemilik laporan \"{$item->nama}\" di Temu.In. Klaim Anda sudah saya setujui.")
                        : null,
                    'waktu' => $k->created_at->diffForHumans(),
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
        }

        $item = $request->user()->items()->create($data + ['jenis' => $request->jenis]);

        return redirect()->route('items.show', $item)->with('success', 'Laporan berhasil dibuat.');
    }

    public function mine(Request $request)
    {
        $items = $request->user()->items()
            ->select(['id', 'jenis', 'nama', 'kategori', 'lokasi', 'foto', 'status', 'created_at'])
            ->withCount(['claims as klaim_menunggu' => fn ($q) => $q->where('status', 'menunggu')])
            ->latest('id')
            ->get();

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

        $item->update($data);

        return redirect()->route('items.show', $item)->with('success', 'Laporan berhasil diperbarui.');
    }

    /** Hapus laporan beserta fotonya (klaim ikut terhapus lewat onDelete cascade). */
    private function hapus(Item $item): void
    {
        foreach ($item->fotoPaths() as $foto) {
            Storage::disk('public')->delete($foto);
        }
        $item->delete();
    }

    public function destroy(Request $request, Item $item)
    {
        $this->pastikanPemilik($request, $item);
        $this->hapus($item);

        return redirect()->route('laporan.saya')->with('success', 'Laporan dihapus.');
    }

    public function selesai(Request $request, Item $item)
    {
        $this->pastikanPemilik($request, $item);
        $this->hapus($item);

        return redirect()->route('laporan.saya')->with('success', 'Senang barangnya sudah kembali! Laporan dihapus dari Temu.In.');
    }
}
