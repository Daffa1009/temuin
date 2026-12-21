<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\Claim;
use App\Models\Item;
use App\Models\LaporanMasalah;
use App\Models\User;
use App\Models\VerifikasiIdentitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FiturBaruTest extends TestCase
{
    use RefreshDatabase;

    private function item(User $user, array $attributes = []): Item
    {
        return Item::create($attributes + [
            'user_id' => $user->id,
            'jenis' => 'temuan',
            'nama' => 'Dompet hitam',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'tanggal_kejadian' => now()->toDateString(),
            'deskripsi' => 'Dompet kulit',
            'foto' => null,
            'pertanyaan_verifikasi' => 'Ada stiker apa?',
            'jawaban_verifikasi' => 'Kucing',
            'status' => 'aktif',
        ]);
    }

    public function test_only_admin_can_open_admin_pages(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('admin.statistik'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.statistik'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.laporan'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.klaim'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.arsip'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.pengguna'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.verifikasi'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.masalah'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.log'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.statistik'))->assertOk();
        $this->actingAs($admin)->get(route('admin.laporan'))->assertOk();
        $this->actingAs($admin)->get(route('admin.klaim'))->assertOk();
        $this->actingAs($admin)->get(route('admin.arsip'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pengguna'))->assertOk();
        $this->actingAs($admin)->get(route('admin.verifikasi'))->assertOk();
        $this->actingAs($admin)->get(route('admin.masalah'))->assertOk();
        $this->actingAs($admin)->get(route('admin.log'))->assertOk();
    }

    public function test_inactive_user_cannot_login_and_active_session_is_ended(): void
    {
        $user = User::factory()->create(['aktif' => false, 'password' => 'password']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $user->update(['aktif' => true]);
        $this->actingAs($user)->get(route('home'))->assertOk();
        $user->update(['aktif' => false]);
        $this->actingAs($user)->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_claims_stay_open_and_multiple_claims_can_be_approved_and_cancelled(): void
    {
        $penemu = User::factory()->create();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $item = $this->item($penemu);

        $this->actingAs($a)->post(route('claims.store', $item), ['jawaban' => 'Kucing'])->assertRedirect();
        $this->actingAs($b)->post(route('claims.store', $item), ['jawaban' => 'Kucing'])->assertRedirect();

        $ka = Claim::where('user_id', $a->id)->firstOrFail();
        $kb = Claim::where('user_id', $b->id)->firstOrFail();

        $this->actingAs($penemu)->patch(route('claims.setujui', $ka))->assertRedirect();
        $this->assertSame('disetujui', $ka->fresh()->status);
        $this->assertSame('menunggu', $kb->fresh()->status);
        $this->assertSame('diproses', $item->fresh()->status);

        // User lain tetap bisa mengajukan klaim saat laporan diproses
        $c = User::factory()->create();
        $this->actingAs($c)->post(route('claims.store', $item), ['jawaban' => 'Kucing'])->assertRedirect();
        $this->assertDatabaseHas('claims', ['item_id' => $item->id, 'user_id' => $c->id]);

        // Penemu boleh menyetujui lebih dari satu klaim
        $this->actingAs($penemu)->patch(route('claims.setujui', $kb))->assertRedirect();
        $this->assertSame('disetujui', $kb->fresh()->status);

        // Batalkan persetujuan: kembali menunggu, laporan tetap diproses karena masih ada yang disetujui
        $this->actingAs($penemu)->patch(route('claims.batalkan', $kb))->assertRedirect();
        $this->assertSame('menunggu', $kb->fresh()->status);
        $this->assertSame('diproses', $item->fresh()->status);

        $this->actingAs($penemu)->patch(route('claims.batalkan', $ka))->assertRedirect();
        $this->assertSame('aktif', $item->fresh()->status);

        // Laporan diproses tetap tampil di beranda dan bisa dibuka publik
        $this->actingAs($penemu)->patch(route('claims.setujui', $ka))->assertRedirect();
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('items.data.0.id', $item->id)
                ->where('items.data.0.status', 'diproses'));
        $this->get(route('items.show', $item))->assertOk();
    }

    public function test_identity_verification_is_recorded_without_admin_queue_and_logs_access(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pengklaim = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $item = $this->item($penemu);
        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        $item->update(['status' => 'diproses']);

        // Sebelum mencatat identitas, tombol WhatsApp belum muncul
        $this->actingAs($pengklaim)->get(route('items.show', $item))
            ->assertInertia(fn (Assert $page) => $page
                ->where('wa_url', null)
                ->where('klaim_saya.identitas_tercatat', false));

        $this->actingAs($pengklaim)->get(route('verifikasi.create', $claim))->assertOk();

        // Validasi server: jenis kartu hanya ktp/ktm dan dua foto wajib
        $this->actingAs($pengklaim)->post(route('verifikasi.store', $claim), [
            'jenis_kartu' => 'sim',
            'setuju' => true,
        ])->assertSessionHasErrors(['jenis_kartu', 'kartu', 'selfie']);

        // Persetujuan pemakaian data wajib
        $this->actingAs($pengklaim)->post(route('verifikasi.store', $claim), [
            'jenis_kartu' => 'ktp',
            'kartu' => UploadedFile::fake()->image('kartu.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'setuju' => false,
        ])->assertSessionHasErrors('setuju');

        // Satu kartu (KTP) + selfie cukup; status otomatis "tercatat"
        $this->actingAs($pengklaim)->post(route('verifikasi.store', $claim), [
            'jenis_kartu' => 'ktp',
            'kartu' => UploadedFile::fake()->image('kartu.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'setuju' => true,
        ])->assertRedirect(route('items.show', $item));

        $verifikasi = VerifikasiIdentitas::where('claim_id', $claim->id)->firstOrFail();
        $this->assertSame('tercatat', $verifikasi->status);
        Storage::disk('local')->assertExists($verifikasi->path_kartu);
        Storage::disk('local')->assertExists($verifikasi->path_selfie);
        Storage::disk('public')->assertMissing($verifikasi->path_kartu);

        // Tombol WhatsApp langsung aktif tanpa persetujuan admin
        $this->actingAs($pengklaim)->get(route('items.show', $item))
            ->assertInertia(fn (Assert $page) => $page
                ->where('klaim_saya.identitas_tercatat', true)
                ->whereNot('wa_url', null));

        // Berkas hanya untuk admin
        $this->actingAs($pengklaim)->get(route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))->assertForbidden();

        // Admin melihat arsip, membuka berkas -> tercatat di log_akses
        $this->actingAs($admin)->get(route('admin.verifikasi.show', $verifikasi))->assertOk();
        $this->actingAs($admin)->get(route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))->assertOk();
        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'verifikasi_identitas',
            'objek_id' => $verifikasi->id,
        ]);

        // Penemu hanya melihat "Identitas tercatat" dan nama, tanpa file
        $this->actingAs($penemu)->get(route('items.show', $item))
            ->assertInertia(fn (Assert $page) => $page
                ->where('klaim.0.identitas_tercatat', true)
                ->missing('klaim.0.path_kartu')
                ->missing('klaim.0.verifikasi'));

        // Tandai mencurigakan wajib catatan
        $this->actingAs($admin)->patch(route('admin.verifikasi.tandai', $verifikasi), [])
            ->assertSessionHasErrors('catatan');
        $this->actingAs($admin)->patch(route('admin.verifikasi.tandai', $verifikasi), [
            'catatan' => 'Kartu tidak sesuai',
        ])->assertRedirect();
        $this->assertSame('mencurigakan', $verifikasi->fresh()->status);

        // Pengklaim bertanda mencurigakan tidak bisa mengajukan klaim baru
        $item2 = $this->item($penemu, ['nama' => 'HP hitam']);
        $this->actingAs($pengklaim)->post(route('claims.store', $item2), ['jawaban' => 'Kucing'])
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('claims', ['item_id' => $item2->id, 'user_id' => $pengklaim->id]);

        // Hapus tanda -> boleh klaim lagi
        $this->actingAs($admin)->patch(route('admin.verifikasi.hapusTanda', $verifikasi))->assertRedirect();
        $this->assertSame('tercatat', $verifikasi->fresh()->status);
        $this->actingAs($pengklaim)->post(route('claims.store', $item2), ['jawaban' => 'Kucing'])->assertRedirect();
        $this->assertDatabaseHas('claims', ['item_id' => $item2->id, 'user_id' => $pengklaim->id]);
    }

    public function test_complete_requires_proof_photo_creates_archive_and_cleanup_keeps_archive(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $penerima = User::factory()->create();
        $lain = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $item = $this->item($penemu, [
            'foto' => json_encode(['items/foto.jpg']),
            'latitude' => -6.2,
            'longitude' => 106.8,
        ]);
        Storage::disk('public')->put('items/foto.jpg', 'foto');

        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $penerima->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        $item->update(['status' => 'diproses']);

        $verifikasi = VerifikasiIdentitas::create([
            'claim_id' => $claim->id,
            'jenis_kartu' => 'ktm',
            'path_kartu' => 'verifikasi/kartu.jpg',
            'path_selfie' => 'verifikasi/selfie.jpg',
            'status' => 'tercatat',
        ]);
        Storage::disk('local')->put('verifikasi/kartu.jpg', 'k');
        Storage::disk('local')->put('verifikasi/selfie.jpg', 's');

        // Foto bukti wajib
        $this->actingAs($penemu)->post(route('items.selesai', $item), [
            'penerima_id' => $penerima->id,
        ])->assertSessionHasErrors('foto_bukti');

        // Penerima wajib dipilih dari klaim disetujui
        $this->actingAs($penemu)->post(route('items.selesai', $item), [
            'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors('penerima_id');

        $this->actingAs($penemu)->post(route('items.selesai', $item), [
            'penerima_id' => $penerima->id,
            'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect(route('laporan.saya'));

        $item->refresh();
        $this->assertSame('selesai', $item->status);
        $this->assertNotNull($item->tanggal_selesai);
        $this->assertNotEmpty($item->foto_bukti);
        $pathBukti = $item->foto_bukti;
        Storage::disk('local')->assertExists($pathBukti);

        $arsip = Arsip::where('item_id', $item->id)->firstOrFail();
        $this->assertSame($penerima->id, $arsip->penerima_id);
        $this->assertSame($penemu->id, $arsip->penemu_id);
        $this->assertSame(now()->format('Y-m'), $arsip->bulan_selesai);

        // Foto bukti: hanya pemilik laporan dan admin
        $this->actingAs($penemu)->get(route('items.foto-bukti', $item))->assertOk();
        $this->actingAs($lain)->get(route('items.foto-bukti', $item))->assertForbidden();
        $this->actingAs($admin)->get(route('items.foto-bukti', $item))->assertOk();
        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'foto_bukti',
            'objek_id' => $item->id,
        ]);
        auth()->logout();
        $this->get(route('items.foto-bukti', $item))->assertRedirect(route('login'));

        // Penemu melihat foto bukti di riwayat laporan selesai
        $this->actingAs($penemu)->get(route('laporan.saya'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('items.0.foto_bukti_url', route('items.foto-bukti', $item->id)));

        // Laporan selesai tidak masuk daftar utama, masuk tab Selesai
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('items.data', []));
        $this->get(route('home', ['status' => 'selesai']))
            ->assertInertia(fn (Assert $page) => $page->where('items.data.0.id', $item->id));

        // Laporkan masalah; admin membuka detail (tercatat di log), ubah status + catatan
        $this->actingAs($penemu)->post(route('items.masalah', $item), [
            'uraian' => 'Barang yang diserahkan ternyata salah serah kepada orang lain.',
            'bukti' => [UploadedFile::fake()->image('bukti-masalah.jpg')],
            'setuju' => true,
        ])->assertRedirect();
        $masalah = LaporanMasalah::firstOrFail();
        $this->assertNotEmpty($masalah->buktiPaths());
        $pathBuktiMasalah = $masalah->buktiPaths()[0];
        Storage::disk('local')->assertExists($pathBuktiMasalah);

        $this->assertSame('penemu', $masalah->peran_pelapor);
        $this->assertFalse($masalah->hubungkan);
        $this->actingAs($penerima)->get(route('admin.masalah.show', $masalah))->assertForbidden();
        $this->actingAs($penerima)->get(route('admin.masalah.bukti', [$masalah, 0]))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.masalah.show', $masalah))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('masalah.pesan', 'Barang yang diserahkan ternyata salah serah kepada orang lain.')
                ->where('verifikasi.id', $verifikasi->id)
                ->where('foto_bukti_url', route('items.foto-bukti', $item->id)));
        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'laporan_masalah',
            'objek_id' => $masalah->id,
        ]);

        // Badge menu admin melihat jumlah laporan masalah berstatus baru
        $this->actingAs($admin)->get(route('admin.statistik'))
            ->assertInertia(fn (Assert $page) => $page->where('masalah_baru', 1));

        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalah), [
            'status' => 'diproses',
            'catatan' => 'Sedang dihubungi',
        ])->assertRedirect();
        $this->assertSame('diproses', $masalah->fresh()->status);
        $this->assertSame('Sedang dihubungi', $masalah->fresh()->catatan);

        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalah), [
            'status' => 'tidak-valid',
        ])->assertSessionHasErrors('status');

        // Lebih dari 30 hari: laporan, klaim, identitas, foto bukti terhapus; arsip tetap
        $item->update(['tanggal_selesai' => now()->subDays(31)]);
        $this->artisan('laporan:bersihkan-selesai')->assertSuccessful();

        $this->assertNull(Item::find($item->id));
        $this->assertSame(0, Claim::where('item_id', $item->id)->count());
        $this->assertNull(VerifikasiIdentitas::find($verifikasi->id));
        Storage::disk('public')->assertMissing('items/foto.jpg');
        Storage::disk('local')->assertMissing('verifikasi/kartu.jpg');
        Storage::disk('local')->assertMissing('verifikasi/selfie.jpg');
        Storage::disk('local')->assertMissing($pathBukti);
        Storage::disk('local')->assertMissing($pathBuktiMasalah);
        $this->assertNull($masalah->fresh()->bukti);
        $this->assertDatabaseHas('arsip', ['id' => $arsip->id, 'penerima_id' => $penerima->id]);
    }

    public function test_location_fields_and_admin_manage_users_and_reports(): void
    {
        Storage::fake('public');

        $penemu = User::factory()->create();
        $pelapor = User::factory()->create();

        $this->actingAs($penemu)->post(route('items.store'), [
            'jenis' => 'temuan',
            'nama' => 'HP hitam',
            'kategori' => 'HP',
            'lokasi' => 'Masjid',
            'latitude' => -6.123456,
            'longitude' => 106.123456,
            'tanggal_kejadian' => now()->toDateString(),
            'deskripsi' => 'Layar retak',
            'foto' => [UploadedFile::fake()->image('hp.jpg')],
            'pertanyaan_verifikasi' => 'Warna case?',
            'jawaban_verifikasi' => 'Hitam',
        ])->assertRedirect();

        $item = Item::firstOrFail();
        $this->assertEqualsWithDelta(-6.123456, $item->latitude, 0.000001);
        $this->assertEqualsWithDelta(106.123456, $item->longitude, 0.000001);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch(route('admin.pengguna.aktif', $pelapor))->assertRedirect();
        $this->assertFalse($pelapor->fresh()->aktif);

        // Admin tidak bisa menonaktifkan akun admin
        $this->actingAs($admin)->patch(route('admin.pengguna.aktif', $admin))->assertRedirect();
        $this->assertTrue($admin->fresh()->aktif);

        // Admin hapus laporan: item dan foto hilang, arsip tetap
        $item->update(['status' => 'selesai', 'tanggal_selesai' => now()]);
        $arsip = Arsip::create([
            'item_id' => $item->id,
            'nama' => $item->nama,
            'jenis' => $item->jenis,
            'kategori' => $item->kategori,
            'lokasi' => $item->lokasi,
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.laporan.destroy', $item))->assertRedirect();
        $this->assertNull(Item::find($item->id));
        $this->assertDatabaseHas('arsip', ['id' => $arsip->id]);
    }
}
