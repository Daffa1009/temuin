<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\Claim;
use App\Models\Item;
use App\Models\LaporanMasalah;
use App\Models\LogAkses;
use App\Models\User;
use App\Models\VerifikasiIdentitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FiturLaporanMasalahTest extends TestCase
{
    use RefreshDatabase;

    private function buatItem(User $pemilik, array $attributes = []): Item
    {
        return Item::create($attributes + [
            'user_id' => $pemilik->id,
            'jenis' => 'temuan',
            'nama' => 'Dompet hitam',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'tanggal_kejadian' => now()->toDateString(),
            'deskripsi' => 'Dompet kulit hitam berstiker kucing',
            'foto' => null,
            'pertanyaan_verifikasi' => 'Ada stiker apa?',
            'jawaban_verifikasi' => 'Kucing',
            'status' => 'aktif',
        ]);
    }

    private function buatSelesai(User $penemu, ?User $penerima = null, array $itemAttributes = []): array
    {
        $item = $this->buatItem($penemu, $itemAttributes + [
            'status' => 'selesai',
            'tanggal_selesai' => now(),
        ]);

        $arsip = Arsip::create([
            'item_id' => $item->id,
            'nama' => $item->nama,
            'jenis' => $item->jenis,
            'kategori' => $item->kategori,
            'lokasi' => $item->lokasi,
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
            'penerima_id' => $penerima?->id,
            'nama_barang' => $item->nama,
            'deskripsi_singkat' => $item->deskripsi,
            'penemu_nama' => $penemu->name,
            'penerima_nama' => $penerima?->name,
            'tanggal_selesai' => now()->toDateString(),
        ]);

        return [$item, $arsip];
    }

    private function lapor(User $user, Item $item, array $override = [], int $jumlahFoto = 1)
    {
        $payload = array_merge([
            'uraian' => 'Barang yang saya terima bukan milik saya, mohon dibantu menghubungi penemu.',
            'bukti' => collect(range(1, $jumlahFoto))
                ->map(fn ($i) => UploadedFile::fake()->image("bukti-{$i}.jpg"))
                ->all(),
            'setuju' => true,
        ], $override);

        return $this->actingAs($user)->post(route('items.masalah', $item), $payload);
    }

    /** Fixture laporan selesai lengkap: temuan, klaim, identitas, arsip snapshot, foto. */
    private function fixtureLengkap(): array
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create(['name' => 'Penemu Satu', 'no_whatsapp' => '081200000001']);
        $penerima = User::factory()->create(['name' => 'Penerima Satu', 'no_whatsapp' => '081200000002']);
        $pengklaimLain = User::factory()->create(['name' => 'Pengklaim Ditolak', 'no_whatsapp' => '081200000003']);
        $pelapor = User::factory()->create(['name' => 'Pelapor Luar', 'no_whatsapp' => '081200000004']);
        $admin = User::factory()->create(['role' => 'admin']);

        $item = $this->buatItem($penemu, [
            'foto' => json_encode(['items/dompet.jpg']),
            'foto_bukti' => 'foto-bukti/serah.jpg',
            'status' => 'selesai',
            'tanggal_selesai' => now(),
        ]);
        Storage::disk('public')->put('items/dompet.jpg', 'gambar barang');
        Storage::disk('local')->put('foto-bukti/serah.jpg', 'bukti serah');

        $claimPenerima = Claim::create([
            'item_id' => $item->id,
            'user_id' => $penerima->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        $claimDitolak = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaimLain->id,
            'jawaban' => 'Anjing',
            'status' => 'ditolak',
        ]);

        $verifikasi = VerifikasiIdentitas::create([
            'claim_id' => $claimPenerima->id,
            'jenis_kartu' => 'ktm',
            'path_kartu' => 'verifikasi/kartu.jpg',
            'path_selfie' => 'verifikasi/selfie.jpg',
            'status' => 'tercatat',
        ]);
        Storage::disk('local')->put('verifikasi/kartu.jpg', 'kartu');
        Storage::disk('local')->put('verifikasi/selfie.jpg', 'selfie');

        $arsip = Arsip::create([
            'item_id' => $item->id,
            'nama' => $item->nama,
            'jenis' => $item->jenis,
            'kategori' => $item->kategori,
            'lokasi' => $item->lokasi,
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
            'penerima_id' => $penerima->id,
            'nama_barang' => $item->nama,
            'deskripsi_singkat' => $item->deskripsi,
            'penemu_nama' => $penemu->name,
            'penerima_nama' => $penerima->name,
            'pengklaim' => [
                ['nama' => $penerima->name, 'status' => 'disetujui'],
                ['nama' => $pengklaimLain->name, 'status' => 'ditolak'],
            ],
            'tanggal_selesai' => now()->toDateString(),
            'penerima_claim_id' => $claimPenerima->id,
        ]);

        return compact(
            'penemu',
            'penerima',
            'pengklaimLain',
            'pelapor',
            'admin',
            'item',
            'claimPenerima',
            'claimDitolak',
            'verifikasi',
            'arsip'
        );
    }

    public function test_pelaporan_masalah_memvalidasi_uraian_bukti_dan_persetujuan_dengan_pesan_indonesia(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pelapor = User::factory()->create();
        [$item] = $this->buatSelesai($penemu);

        $this->actingAs($pelapor)->post(route('items.masalah', $item), [])
            ->assertSessionHasErrors(['uraian', 'bukti', 'setuju']);

        $errors = session('errors');
        $this->assertSame('Uraian masalah wajib diisi.', $errors->first('uraian'));
        $this->assertSame('Lampirkan 1 sampai 3 foto bukti.', $errors->first('bukti'));
        $this->assertStringContainsString('menyetujui', (string) $errors->first('setuju'));

        $this->lapor($pelapor, $item, ['uraian' => 'Terlalu pendek'])
            ->assertSessionHasErrors('uraian');
        $this->assertSame('Uraian masalah minimal 20 karakter.', session('errors')->first('uraian'));

        $this->lapor($pelapor, $item, [], 4)->assertSessionHasErrors('bukti');
        $this->assertSame('Maksimal 3 foto bukti.', session('errors')->first('bukti'));

        $this->lapor($pelapor, $item, [
            'bukti' => [UploadedFile::fake()->image('besar.jpg')->size(2048)],
        ])->assertSessionHasErrors('bukti.0');
        $this->assertSame('Ukuran setiap foto bukti maksimal 1 MB.', session('errors')->first('bukti.0'));

        $this->lapor($pelapor, $item, [
            'bukti' => [UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf')],
        ])->assertSessionHasErrors('bukti.0');
        $pesanFormat = (string) session('errors')->first('bukti.0');
        $this->assertTrue(
            str_contains($pesanFormat, 'JPG atau PNG') || str_contains($pesanFormat, 'berupa gambar'),
            "Pesan format bukti tidak berbahasa Indonesia: {$pesanFormat}"
        );

        $this->lapor($pelapor, $item, ['setuju' => false])->assertSessionHasErrors('setuju');
        $this->assertSame(0, LaporanMasalah::count());
    }

    public function test_semua_pengguna_dapat_melapor_dengan_bukti_privat_dan_dibatasi(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pelapor = User::factory()->create();

        // Laporan belum selesai tidak dapat dilaporkan
        $aktif = $this->buatItem($penemu);
        $this->lapor($pelapor, $aktif)->assertForbidden();

        // Lebih dari 30 hari sejak selesai tidak dapat dilaporkan
        $itemLama = $this->buatSelesai($penemu, null, ['tanggal_selesai' => now()->subDays(31)])[0];
        $this->lapor($pelapor, $itemLama)->assertForbidden();

        [$item, $arsip] = $this->buatSelesai($penemu);

        $this->lapor($pelapor, $item, [], 2)->assertRedirect();
        $masalah = LaporanMasalah::firstOrFail();

        $this->assertSame('pihak_lain', $masalah->peran_pelapor);
        $this->assertSame('baru', $masalah->status);
        $this->assertFalse($masalah->hubungkan);
        $this->assertSame($pelapor->id, $masalah->user_id);
        $this->assertCount(2, $masalah->buktiPaths());

        foreach ($masalah->buktiPaths() as $path) {
            $this->assertStringStartsWith("masalah/{$arsip->id}/", $path);
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
        }

        // Path bukti tidak ikut terserialisasi ke frontend
        $this->assertArrayNotHasKey('bukti', $masalah->toArray());

        $res = $this->actingAs($pelapor)->get(route('items.show', $item))->assertOk();
        $props = $res->viewData('page')['props'];
        $this->assertTrue($props['bisa_lapor_masalah']);
        $this->assertTrue($props['sudah_lapor_masalah']);
        $this->assertSame('baru', $props['masalah_status']);
        $this->assertNull($props['wa_penemu_url']);

        // Satu laporan masalah per pengguna per laporan
        $this->lapor($pelapor, $item)->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, LaporanMasalah::where('arsip_id', $arsip->id)->count());

        // Pengguna lain tetap dapat melapor pada laporan yang sama
        $lain = User::factory()->create();
        $this->lapor($lain, $item)->assertRedirect();
        $this->assertSame(2, LaporanMasalah::where('arsip_id', $arsip->id)->count());
    }

    public function test_peran_pelapor_dihitung_server_sesuai_prioritas(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $penerima = User::factory()->create();
        $pengklaim = User::factory()->create();
        $pihakLain = User::factory()->create();

        // Penemu
        [$itemPenemu] = $this->buatSelesai($penemu, $penerima);
        Claim::create([
            'item_id' => $itemPenemu->id,
            'user_id' => $penerima->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        $this->lapor($penemu, $itemPenemu)->assertRedirect();
        $this->assertSame('penemu', LaporanMasalah::where('user_id', $penemu->id)->latest('id')->first()->peran_pelapor);

        // Penerima (walau juga memiliki klaim, tetap penerima)
        [$itemPenerima, $arsipPenerima] = $this->buatSelesai($penemu, $penerima);
        Claim::create([
            'item_id' => $itemPenerima->id,
            'user_id' => $penerima->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        $this->lapor($penerima, $itemPenerima)->assertRedirect();
        $this->assertSame(
            'penerima',
            LaporanMasalah::where('arsip_id', $arsipPenerima->id)->where('user_id', $penerima->id)->first()->peran_pelapor
        );

        // Pengklaim (pernah mengajukan klaim, bukan penerima)
        [$itemPengklaim, $arsipPengklaim] = $this->buatSelesai($penemu, $penerima);
        Claim::create([
            'item_id' => $itemPengklaim->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'Anjing',
            'status' => 'ditolak',
        ]);
        $this->lapor($pengklaim, $itemPengklaim)->assertRedirect();
        $this->assertSame(
            'pengklaim',
            LaporanMasalah::where('arsip_id', $arsipPengklaim->id)->where('user_id', $pengklaim->id)->first()->peran_pelapor
        );

        // Pihak lain
        [$itemLain, $arsipLain] = $this->buatSelesai($penemu);
        $this->lapor($pihakLain, $itemLain)->assertRedirect();
        $this->assertSame(
            'pihak_lain',
            LaporanMasalah::where('arsip_id', $arsipLain->id)->where('user_id', $pihakLain->id)->first()->peran_pelapor
        );

        // Peran diabaikan dari input klien
        $this->assertDatabaseHas('laporan_masalah', [
            'arsip_id' => $arsipLain->id,
            'user_id' => $pihakLain->id,
            'peran_pelapor' => 'pihak_lain',
        ]);
    }

    public function test_maksimal_tiga_laporan_masalah_terbuka_per_pengguna(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pelapor = User::factory()->create();
        $items = collect(range(1, 4))->map(
            fn ($i) => $this->buatSelesai($penemu, null, ['nama' => "Barang {$i}"])[0]
        );

        foreach ($items->take(3) as $item) {
            $this->lapor($pelapor, $item)->assertRedirect();
        }
        $this->assertSame(3, LaporanMasalah::where('user_id', $pelapor->id)->count());

        $this->lapor($pelapor, $items[3])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(3, LaporanMasalah::where('user_id', $pelapor->id)->count());

        // Setelah satu laporan ditutup, pelapor dapat mengirim lagi
        LaporanMasalah::where('user_id', $pelapor->id)->first()->update(['status' => 'selesai']);
        $this->lapor($pelapor, $items[3])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(4, LaporanMasalah::where('user_id', $pelapor->id)->count());
    }

    public function test_admin_meninjau_bukti_privat_dan_menghubungkan_whatsapp_hanya_untuk_pelapor(): void
    {
        $f = $this->fixtureLengkap();
        extract($f);

        $this->lapor($pelapor, $item)->assertRedirect();
        $masalah = LaporanMasalah::where('arsip_id', $arsip->id)->where('user_id', $pelapor->id)->firstOrFail();
        $pathBukti = $masalah->buktiPaths()[0];

        // Detail admin: uraian, bukti privat, peran, ringkasan laporan asal, WA, metadata identitas tanpa foto
        $detail = $this->actingAs($admin)->get(route('admin.masalah.show', $masalah))->assertOk();
        $detail->assertInertia(fn (Assert $page) => $page
            ->where('masalah.uraian', $masalah->pesan)
            ->where('masalah.pesan', $masalah->pesan)
            ->where('masalah.peran_pelapor', 'pihak_lain')
            ->where('masalah.peran_label', 'Pihak lain')
            ->where('masalah.hubungkan', false)
            ->where('masalah.bukti.0', route('admin.masalah.bukti', [$masalah->id, 0]))
            ->where('masalah.pelapor.name', $pelapor->name)
            ->where('arsip.nama_barang', $item->nama)
            ->where('arsip.deskripsi_singkat', $item->deskripsi)
            ->where('arsip.penemu_nama', $penemu->name)
            ->where('arsip.penerima_nama', $penerima->name)
            ->where('arsip.penemu_data.name', $penemu->name)
            ->where('arsip.penerima.name', $penerima->name)
            ->where('arsip.foto_barang_url', '/storage/items/dompet.jpg')
            ->where('foto_bukti_url', route('items.foto-bukti', $item->id))
            ->where('verifikasi.id', $verifikasi->id)
            ->where('verifikasi.cek_identitas_url', route('admin.verifikasi', ['claim_id' => $claimPenerima->id]))
            ->missing('verifikasi.berkas')
            ->missing('verifikasi.path_kartu')
            ->missing('verifikasi.path_selfie'));

        $props = $detail->viewData('page')['props'];
        $this->assertStringContainsString('wa.me/6281200000004', $props['masalah']['pelapor']['wa_url']);
        $this->assertStringContainsString('wa.me/6281200000001', $props['arsip']['penemu_data']['wa_url']);
        $this->assertStringContainsString('wa.me/6281200000002', $props['arsip']['penerima']['wa_url']);
        $jsonProps = json_encode($props);
        $this->assertStringNotContainsString($pathBukti, $jsonProps);
        $this->assertStringNotContainsString('verifikasi/kartu.jpg', $jsonProps);
        $this->assertStringNotContainsString('verifikasi/selfie.jpg', $jsonProps);

        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'laporan_masalah',
            'objek_id' => $masalah->id,
        ]);

        // Indeks admin tidak membocorkan path bukti mentah
        $index = $this->actingAs($admin)->get(route('admin.masalah'))->assertOk();
        $index->assertInertia(fn (Assert $page) => $page
            ->where('daftar.data.0.id', $masalah->id)
            ->where('daftar.data.0.peran_pelapor', 'pihak_lain')
            ->missing('daftar.data.0.bukti'));
        $this->assertStringNotContainsString($pathBukti, json_encode($index->viewData('page')['props']));

        // Foto bukti privat: non-admin 403, tamu diarahkan login, admin boleh dan tercatat
        $this->actingAs($pelapor)->get(route('admin.masalah.bukti', [$masalah->id, 0]))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.masalah.bukti', [$masalah->id, 0]))->assertRedirect(route('login'));
        $bukti = $this->actingAs($admin)->get(route('admin.masalah.bukti', [$masalah->id, 0]))->assertOk();
        $this->assertStringContainsString('no-store', (string) $bukti->headers->get('Cache-Control'));
        $this->actingAs($admin)->get(route('admin.masalah.bukti', [$masalah->id, 99]))->assertNotFound();
        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'laporan_masalah',
            'objek_id' => $masalah->id,
            'aksi' => 'buka_bukti',
        ]);

        // Sebelum dihubungkan: tidak ada tautan WhatsApp penemu untuk siapa pun
        $res = $this->actingAs($pelapor)->get(route('items.show', $item))->assertOk();
        $props = $res->viewData('page')['props'];
        $this->assertNull($props['wa_penemu_url']);
        $this->assertNull($props['wa_url']);

        $res = $this->actingAs($pengklaimLain)->get(route('items.show', $item))->assertOk();
        $props = $res->viewData('page')['props'];
        $this->assertNull($props['wa_penemu_url']);
        $this->assertNull($props['wa_url']);

        // Admin menyetujui & menghubungkan
        $this->actingAs($admin)->patch(route('admin.masalah.hubungkan', $masalah))->assertRedirect();
        $masalah->refresh();
        $this->assertTrue($masalah->hubungkan);
        $this->assertSame('diproses', $masalah->status);

        $res = $this->actingAs($pelapor)->get(route('items.show', $item))->assertOk();
        $props = $res->viewData('page')['props'];
        $this->assertNotNull($props['wa_penemu_url']);
        $this->assertStringContainsString('wa.me/6281200000001', $props['wa_penemu_url']);
        $this->assertSame($props['wa_penemu_url'], $props['wa_url']);

        // Pengguna lain dan penemu sendiri tidak mendapatkan tautan itu
        $res = $this->actingAs($pengklaimLain)->get(route('items.show', $item))->assertOk();
        $this->assertNull($res->viewData('page')['props']['wa_penemu_url']);
        $res = $this->actingAs($penemu)->get(route('items.show', $item))->assertOk();
        $this->assertNull($res->viewData('page')['props']['wa_penemu_url']);

        // Admin mencabut hubungan
        $this->actingAs($admin)->patch(route('admin.masalah.cabut', $masalah))->assertRedirect();
        $this->assertFalse($masalah->fresh()->hubungkan);
        $res = $this->actingAs($pelapor)->get(route('items.show', $item))->assertOk();
        $this->assertNull($res->viewData('page')['props']['wa_penemu_url']);

        // Hubungkan lagi lalu tutup sebagai tidak valid: bukti dihapus & hubungan dicabut
        $this->actingAs($admin)->patch(route('admin.masalah.hubungkan', $masalah))->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalah), [
            'status' => 'tidak_valid',
        ])->assertSessionHasErrors('catatan');

        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalah), [
            'status' => 'tidak_valid',
            'catatan' => 'Laporan tidak sesuai fakta',
        ])->assertRedirect();

        $masalah->refresh();
        $this->assertSame('tidak_valid', $masalah->status);
        $this->assertFalse($masalah->hubungkan);
        $this->assertNull($masalah->bukti);
        Storage::disk('local')->assertMissing($pathBukti);

        $this->actingAs($admin)->patch(route('admin.masalah.hubungkan', $masalah))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertFalse($masalah->fresh()->hubungkan);

        // Pengguna lain tetap dapat membuat laporan masalah baru pada laporan ini
        $this->lapor($pengklaimLain, $item)->assertRedirect();
        $masalahLain = LaporanMasalah::where('user_id', $pengklaimLain->id)->firstOrFail();
        $this->assertSame('pengklaim', $masalahLain->peran_pelapor);
    }

    public function test_hapus_laporan_masalah_dan_pembersihan_induk_menghapus_bukti_privat(): void
    {
        $f = $this->fixtureLengkap();
        extract($f);

        // Status selesai menghapus file dan mengosongkan kolom bukti
        $masalahSelesai = LaporanMasalah::create([
            'arsip_id' => $arsip->id,
            'user_id' => $pelapor->id,
            'pesan' => 'Laporan yang akan ditutup sebagai selesai oleh admin.',
            'bukti' => ['masalah/uji/selesai.jpg'],
            'status' => 'baru',
            'hubungkan' => true,
        ]);
        Storage::disk('local')->put('masalah/uji/selesai.jpg', 'bukti');

        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalahSelesai), [
            'status' => 'selesai',
            'catatan' => 'Sudah ditindaklanjuti',
        ])->assertRedirect();

        $masalahSelesai->refresh();
        $this->assertSame('selesai', $masalahSelesai->status);
        $this->assertFalse($masalahSelesai->hubungkan);
        $this->assertNull($masalahSelesai->bukti);
        Storage::disk('local')->assertMissing('masalah/uji/selesai.jpg');

        // Admin menghapus laporan masalah: hanya laporan masalah + buktinya yang hilang
        $masalahHapus = LaporanMasalah::create([
            'arsip_id' => $arsip->id,
            'user_id' => $penerima->id,
            'pesan' => 'Laporan masalah yang akan dihapus admin secara permanen.',
            'bukti' => ['masalah/uji/hapus.jpg'],
            'status' => 'baru',
        ]);
        Storage::disk('local')->put('masalah/uji/hapus.jpg', 'bukti');

        $this->actingAs($admin)->delete(route('admin.masalah.destroy', $masalahHapus))
            ->assertRedirect(route('admin.masalah'));

        $this->assertNull(LaporanMasalah::find($masalahHapus->id));
        Storage::disk('local')->assertMissing('masalah/uji/hapus.jpg');
        $this->assertNotNull(Item::find($item->id));
        $this->assertNotNull(Arsip::find($arsip->id));
        $this->assertNotNull(Claim::find($claimPenerima->id));
        $this->assertNotNull(VerifikasiIdentitas::find($verifikasi->id));
        Storage::disk('public')->assertExists('items/dompet.jpg');
        Storage::disk('local')->assertExists('foto-bukti/serah.jpg');
        Storage::disk('local')->assertExists('verifikasi/kartu.jpg');
        Storage::disk('local')->assertExists('verifikasi/selfie.jpg');

        // Pembersihan laporan induk menghapus bukti masalah, foto, identitas; arsip + baris masalah tetap
        $masalahInduk = LaporanMasalah::create([
            'arsip_id' => $arsip->id,
            'user_id' => $pelapor->id,
            'pesan' => 'Laporan masalah yang menempel pada laporan induk yang dibersihkan.',
            'bukti' => ['masalah/uji/induk.jpg'],
            'status' => 'baru',
        ]);
        Storage::disk('local')->put('masalah/uji/induk.jpg', 'bukti');

        $this->actingAs($admin)->delete(route('admin.laporan.destroy', $item))->assertRedirect();

        $this->assertNull(Item::find($item->id));
        $this->assertSame(0, Claim::where('item_id', $item->id)->count());
        $this->assertNull(VerifikasiIdentitas::find($verifikasi->id));
        Storage::disk('public')->assertMissing('items/dompet.jpg');
        Storage::disk('local')->assertMissing('foto-bukti/serah.jpg');
        Storage::disk('local')->assertMissing('verifikasi/kartu.jpg');
        Storage::disk('local')->assertMissing('verifikasi/selfie.jpg');
        Storage::disk('local')->assertMissing('masalah/uji/induk.jpg');

        $masalahInduk->refresh();
        $this->assertNull($masalahInduk->bukti);
        $this->assertNotNull(Arsip::find($arsip->id));
        $this->assertSame($penemu->name, $arsip->fresh()->penemu_nama);
        $this->assertSame($penerima->name, $arsip->fresh()->penerima_nama);
    }

    public function test_admin_laporan_menampilkan_bukti_serah_terima_dan_penerima_tanpa_foto_identitas(): void
    {
        $f = $this->fixtureLengkap();
        extract($f);

        $res = $this->actingAs($admin)->get(route('admin.laporan', [
            'q' => $item->nama,
            'jenis' => 'temuan',
            'status' => 'selesai',
        ]))->assertOk();

        $res->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.id', $item->id)
            ->where('items.data.0.foto_url', '/storage/items/dompet.jpg')
            ->where('items.data.0.foto_bukti_url', route('items.foto-bukti', $item->id))
            ->where('items.data.0.user.name', $penemu->name)
            ->where('items.data.0.arsip.penerima_nama', $penerima->name)
            ->where('items.data.0.arsip.penerima_claim_id', $claimPenerima->id)
            ->where(
                'items.data.0.arsip.cek_identitas_url',
                route('admin.verifikasi', ['claim_id' => $claimPenerima->id])
            )
            ->missing('items.data.0.verifikasi')
            ->missing('items.data.0.arsip.berkas'));

        $jsonProps = json_encode($res->viewData('page')['props']);
        $this->assertStringNotContainsString('verifikasi/kartu.jpg', $jsonProps);
        $this->assertStringNotContainsString('verifikasi/selfie.jpg', $jsonProps);
        $this->assertStringNotContainsString('path_kartu', $jsonProps);
        $this->assertStringNotContainsString('path_selfie', $jsonProps);
        $this->assertStringNotContainsString('/admin/verifikasi/'.$verifikasi->id.'/berkas/', $jsonProps);
    }

    public function test_admin_klaim_dikelompokkan_per_barang_dengan_filter_tanpa_foto_identitas(): void
    {
        $f = $this->fixtureLengkap();
        extract($f);

        $res = $this->actingAs($admin)->get(route('admin.klaim', ['status_barang' => 'selesai']))->assertOk();

        $res->assertInertia(fn (Assert $page) => $page
            ->where('klaim.data.0.id', $item->id)
            ->where('klaim.data.0.item.id', $item->id)
            ->where('klaim.data.0.item.nama', $item->nama)
            ->where('klaim.data.0.item.kategori', $item->kategori)
            ->where('klaim.data.0.item.jenis', 'temuan')
            ->where('klaim.data.0.item.status', 'selesai')
            ->where('klaim.data.0.item.penemu', $penemu->name)
            ->where('klaim.data.0.item.foto_url', '/storage/items/dompet.jpg')
            ->where('klaim.data.0.penerima_nama', $penerima->name)
            ->has('klaim.data.0.pengklaim', 2)
            ->where('klaim.data.0.pengklaim.0.id', $claimPenerima->id)
            ->where('klaim.data.0.pengklaim.0.nama', $penerima->name)
            ->where('klaim.data.0.pengklaim.0.status', 'disetujui')
            ->where('klaim.data.0.pengklaim.0.penerima', true)
            ->where(
                'klaim.data.0.pengklaim.0.cek_identitas_url',
                route('admin.verifikasi', ['claim_id' => $claimPenerima->id])
            )
            ->where('klaim.data.0.pengklaim.1.nama', $pengklaimLain->name)
            ->where('klaim.data.0.pengklaim.1.status', 'ditolak')
            ->where('klaim.data.0.pengklaim.1.penerima', false)
            ->where(
                'klaim.data.0.pengklaim.1.cek_identitas_url',
                route('admin.verifikasi', ['claim_id' => $claimDitolak->id])
            )
            ->missing('klaim.data.0.pengklaim.0.berkas'));

        $jsonProps = json_encode($res->viewData('page')['props']);
        $this->assertStringNotContainsString('verifikasi/kartu.jpg', $jsonProps);
        $this->assertStringNotContainsString('verifikasi/selfie.jpg', $jsonProps);
        $this->assertStringNotContainsString('/admin/verifikasi/'.$verifikasi->id.'/berkas/', $jsonProps);

        // Filter status barang aktif, pencarian pengklaim, dan status klaim
        $this->actingAs($admin)->get(route('admin.klaim', ['status_barang' => 'aktif']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('klaim.data', 0));

        $this->actingAs($admin)->get(route('admin.klaim', ['q' => 'Pengklaim Ditolak']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('klaim.data.0.id', $item->id)
                ->has('klaim.data.0.pengklaim', 2));

        $this->actingAs($admin)->get(route('admin.klaim', ['status' => 'ditolak']))
            ->assertInertia(fn (Assert $page) => $page->where('klaim.data.0.id', $item->id));

        // Ekspor CSV tetap datar per klaim
        $csv = $this->actingAs($admin)->get(route('admin.klaim.export', ['status_barang' => 'selesai']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString($item->nama, $csv);
        $this->assertStringContainsString($penerima->name, $csv);
        $this->assertStringNotContainsString('verifikasi/kartu.jpg', $csv);
    }

    public function test_admin_verifikasi_mendukung_filter_claim_id_dan_berkas_tetap_dicatat(): void
    {
        $f = $this->fixtureLengkap();
        extract($f);

        $this->actingAs($admin)->get(route('admin.verifikasi', ['claim_id' => $claimPenerima->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filter.claim_id', $claimPenerima->id)
                ->where('daftar.data.0.id', $verifikasi->id)
                ->has('daftar.data', 1));

        // Alias query lama tetap didukung
        foreach (['claim', 'klaim'] as $alias) {
            $this->actingAs($admin)->get(route('admin.verifikasi', [$alias => $claimPenerima->id]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('filter.claim_id', $claimPenerima->id)
                    ->where('daftar.data.0.id', $verifikasi->id)
                    ->has('daftar.data', 1));
        }

        // claim_id tanpa verifikasi -> daftar kosong
        $this->actingAs($admin)->get(route('admin.verifikasi', ['claim_id' => $claimDitolak->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filter.claim_id', $claimDitolak->id)
                ->has('daftar.data', 0));

        // Detail verifikasi memuat tautan berkas, dan pembukaan berkas dicatat di log akses
        $this->actingAs($admin)->get(route('admin.verifikasi.show', $verifikasi))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifikasi.id', $verifikasi->id)
                ->where('verifikasi.berkas.kartu', route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))
                ->where('verifikasi.berkas.selfie', route('admin.verifikasi.berkas', [$verifikasi->id, 'selfie'])));

        $this->actingAs($admin)->get(route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))->assertOk();
        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'verifikasi_identitas',
            'objek_id' => $verifikasi->id,
        ]);
    }

    public function test_semua_route_admin_dan_bukti_menolak_non_admin(): void
    {
        $f = $this->fixtureLengkap();
        extract($f);

        $masalah = LaporanMasalah::create([
            'arsip_id' => $arsip->id,
            'user_id' => $pelapor->id,
            'pesan' => 'Laporan masalah untuk menguji hak akses non-admin.',
            'bukti' => ['masalah/uji/akses.jpg'],
            'status' => 'baru',
        ]);
        Storage::disk('local')->put('masalah/uji/akses.jpg', 'bukti');

        $biasa = User::factory()->create();

        $this->actingAs($biasa)->get(route('admin.masalah'))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.masalah.show', $masalah))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.masalah.bukti', [$masalah->id, 0]))->assertForbidden();
        $this->actingAs($biasa)->patch(route('admin.masalah.hubungkan', $masalah))->assertForbidden();
        $this->actingAs($biasa)->patch(route('admin.masalah.cabut', $masalah))->assertForbidden();
        $this->actingAs($biasa)->patch(route('admin.masalah.update', $masalah), ['status' => 'diproses'])->assertForbidden();
        $this->actingAs($biasa)->delete(route('admin.masalah.destroy', $masalah))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.laporan'))->assertForbidden();
        $this->actingAs($biasa)->delete(route('admin.laporan.destroy', $item))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.klaim'))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.klaim.export'))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.arsip'))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.verifikasi'))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.verifikasi.show', $verifikasi))->assertForbidden();
        $this->actingAs($biasa)->get(route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))->assertForbidden();
        $this->actingAs($biasa)->delete(route('admin.verifikasi.hapusIdentitas', $verifikasi))->assertForbidden();

        $this->assertNotNull(LaporanMasalah::find($masalah->id));
        $this->assertFalse($masalah->fresh()->hubungkan);
        Storage::disk('local')->assertExists('masalah/uji/akses.jpg');
        Storage::disk('local')->assertExists('verifikasi/kartu.jpg');
    }

    public function test_arsip_menyimpan_salinan_teks_dan_tetap_terbaca_setelah_identitas_dan_akun_dihapus(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $penemu = User::factory()->create(['name' => 'Penemu Arsip', 'no_whatsapp' => '081211110001']);
        $penerima = User::factory()->create(['name' => 'Penerima Arsip', 'no_whatsapp' => '081211110002']);
        $pengklaim = User::factory()->create(['name' => 'Pengklaim Arsip', 'no_whatsapp' => '081211110003']);

        $item = $this->buatItem($penemu, [
            'foto' => json_encode(['items/barang-arsip.jpg']),
            'nama' => 'Tas kanvas biru',
            'kategori' => 'Tas',
            'lokasi' => 'Perpustakaan',
            'deskripsi' => 'Tas kanvas biru dengan gantungan kunci kuning.',
        ]);
        Storage::disk('public')->put('items/barang-arsip.jpg', 'foto barang');

        $claimPenerima = Claim::create([
            'item_id' => $item->id,
            'user_id' => $penerima->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'Anjing',
            'status' => 'ditolak',
        ]);
        $verifikasi = VerifikasiIdentitas::create([
            'claim_id' => $claimPenerima->id,
            'jenis_kartu' => 'ktm',
            'path_kartu' => 'verifikasi/kartu.jpg',
            'path_selfie' => 'verifikasi/selfie.jpg',
            'status' => 'tercatat',
        ]);
        Storage::disk('local')->put('verifikasi/kartu.jpg', 'kartu');
        Storage::disk('local')->put('verifikasi/selfie.jpg', 'selfie');

        $this->actingAs($penemu)->post(route('items.selesai', $item), [
            'penerima_id' => $penerima->id,
            'foto_bukti' => UploadedFile::fake()->image('serah.jpg'),
        ])->assertRedirect(route('laporan.saya'));

        $arsip = Arsip::where('item_id', $item->id)->firstOrFail();

        $this->assertSame('Tas kanvas biru', $arsip->nama_barang);
        $this->assertSame('Tas kanvas biru dengan gantungan kunci kuning.', $arsip->deskripsi_singkat);
        $this->assertSame('Penemu Arsip', $arsip->penemu_nama);
        $this->assertSame('Penerima Arsip', $arsip->penerima_nama);
        $this->assertSame(now()->toDateString(), $arsip->tanggal_selesai->toDateString());
        $this->assertSame($claimPenerima->id, $arsip->penerima_claim_id);
        $this->assertSame(now()->format('Y-m'), $arsip->bulan_selesai);
        $this->assertSame([
            ['nama' => 'Penerima Arsip', 'status' => 'disetujui'],
            ['nama' => 'Pengklaim Arsip', 'status' => 'ditolak'],
        ], $arsip->pengklaim);

        $res = $this->actingAs($admin)->get(route('admin.arsip'))->assertOk();
        $res->assertInertia(fn (Assert $page) => $page
            ->where('arsip.data.0.id', $arsip->id)
            ->where('arsip.data.0.nama_barang', 'Tas kanvas biru')
            ->where('arsip.data.0.deskripsi_singkat', 'Tas kanvas biru dengan gantungan kunci kuning.')
            ->where('arsip.data.0.penemu_nama', 'Penemu Arsip')
            ->where('arsip.data.0.penerima_nama', 'Penerima Arsip')
            ->where('arsip.data.0.pengklaim.0.nama', 'Penerima Arsip')
            ->where('arsip.data.0.pengklaim.0.status', 'disetujui')
            ->where('arsip.data.0.pengklaim.1.nama', 'Pengklaim Arsip')
            ->where('arsip.data.0.pengklaim.1.status', 'ditolak')
            ->where('arsip.data.0.tanggal_selesai', now()->toDateString())
            ->where('arsip.data.0.identitas_dihapus', false)
            ->where(
                'arsip.data.0.cek_identitas_url',
                route('admin.verifikasi', ['claim_id' => $claimPenerima->id])
            )
            ->missing('arsip.data.0.foto_url')
            ->missing('arsip.data.0.foto_barang_url'));

        $jsonProps = json_encode($res->viewData('page')['props']);
        $this->assertStringNotContainsString('items/barang-arsip.jpg', $jsonProps);
        $this->assertStringNotContainsString('verifikasi/kartu.jpg', $jsonProps);
        $this->assertStringNotContainsString('verifikasi/selfie.jpg', $jsonProps);

        // Pencarian teks snapshot dan filter bulan
        $this->actingAs($admin)->get(route('admin.arsip', ['q' => 'Penemu Arsip']))
            ->assertInertia(fn (Assert $page) => $page->where('arsip.data.0.id', $arsip->id));
        $this->actingAs($admin)->get(route('admin.arsip', ['q' => 'gantungan kunci']))
            ->assertInertia(fn (Assert $page) => $page->where('arsip.data.0.id', $arsip->id));
        $this->actingAs($admin)->get(route('admin.arsip', ['q' => 'tidak ada']))
            ->assertInertia(fn (Assert $page) => $page->has('arsip.data', 0));
        $this->actingAs($admin)->get(route('admin.arsip', ['bulan_dari' => now()->format('Y-m')]))
            ->assertInertia(fn (Assert $page) => $page->where('arsip.data.0.id', $arsip->id));

        // Hapus data identitas: tautan Cek identitas hilang, status dihapus muncul
        $this->actingAs($admin)->delete(route('admin.verifikasi.hapusIdentitas', $verifikasi))->assertRedirect();

        $this->actingAs($admin)->get(route('admin.arsip'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('arsip.data.0.id', $arsip->id)
                ->where('arsip.data.0.cek_identitas_url', null)
                ->where('arsip.data.0.identitas_dihapus', true));

        // Hapus akun penerima dan penemu: teks arsip tetap terbaca
        $item->update(['tanggal_selesai' => now()->subDays(31)]);
        $arsip->timestamps = false;
        $arsip->created_at = now()->subDays(31);
        $arsip->save();

        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $penerima))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull(User::find($penerima->id));

        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $penemu))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull(User::find($penemu->id));

        $arsip->refresh();
        $this->assertNull(Item::find($item->id));
        $this->assertNull($arsip->penemu_id);
        $this->assertNull($arsip->penerima_id);
        $this->assertSame('Penemu Arsip', $arsip->penemu_nama);
        $this->assertSame('Penerima Arsip', $arsip->penerima_nama);
        $this->assertSame($claimPenerima->id, $arsip->penerima_claim_id);

        $this->actingAs($admin)->get(route('admin.arsip'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('arsip.data.0.id', $arsip->id)
                ->where('arsip.data.0.nama_barang', 'Tas kanvas biru')
                ->where('arsip.data.0.penemu_nama', 'Penemu Arsip')
                ->where('arsip.data.0.penerima_nama', 'Penerima Arsip')
                ->where('arsip.data.0.pengklaim.0.nama', 'Penerima Arsip')
                ->where('arsip.data.0.cek_identitas_url', null)
                ->where('arsip.data.0.identitas_dihapus', true));

        // Ekspor arsip memuat teks snapshot tanpa path foto
        $csv = $this->actingAs($admin)->get(route('admin.arsip.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Tas kanvas biru', $csv);
        $this->assertStringContainsString('Penemu Arsip', $csv);
        $this->assertStringContainsString('Penerima Arsip', $csv);
        $this->assertStringNotContainsString('items/barang-arsip.jpg', $csv);
    }

    public function test_migrasi_mengisi_nama_arsip_lama_dan_aman_dijalankan_ulang(): void
    {
        $penemu = User::factory()->create(['name' => 'Penemu Lama']);
        $penerima = User::factory()->create(['name' => 'Penerima Lama']);
        $item = $this->buatItem($penemu, ['status' => 'selesai', 'tanggal_selesai' => now()]);

        $arsip = Arsip::create([
            'item_id' => $item->id,
            'nama' => 'Dompet lama',
            'jenis' => 'temuan',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'bulan_selesai' => '2026-10',
            'penemu_id' => $penemu->id,
            'penerima_id' => $penerima->id,
        ]);

        $this->assertNull($arsip->penemu_nama);
        $this->assertNull($arsip->penerima_nama);

        $migrasi = require database_path('migrations/2026_12_20_000001_add_masalah_evidence_and_arsip_snapshots.php');
        $migrasi->up();
        $migrasi->up();

        $arsip->refresh();
        $this->assertSame('Penemu Lama', $arsip->penemu_nama);
        $this->assertSame('Penerima Lama', $arsip->penerima_nama);
        $this->assertSame('Dompet lama', $arsip->nama);
    }
}
