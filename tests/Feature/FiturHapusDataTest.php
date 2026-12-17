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

class FiturHapusDataTest extends TestCase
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

    private function verifikasi(Claim $claim, string $status = 'tercatat'): VerifikasiIdentitas
    {
        Storage::disk('local')->put('verifikasi/kartu.jpg', 'k');
        Storage::disk('local')->put('verifikasi/selfie.jpg', 's');

        return VerifikasiIdentitas::create([
            'claim_id' => $claim->id,
            'jenis_kartu' => 'ktp',
            'path_kartu' => 'verifikasi/kartu.jpg',
            'path_selfie' => 'verifikasi/selfie.jpg',
            'status' => $status,
        ]);
    }

    public function test_rejecting_claim_deletes_identity_files_but_cancelling_does_not(): void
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
        $verifikasi = $this->verifikasi($claim);

        // Batalkan persetujuan: kembali menunggu, file TIDAK dihapus
        $this->actingAs($penemu)->patch(route('claims.batalkan', $claim))->assertRedirect();
        $this->assertSame('menunggu', $claim->fresh()->status);
        Storage::disk('local')->assertExists($verifikasi->path_kartu);
        Storage::disk('local')->assertExists($verifikasi->path_selfie);
        $this->assertNull($verifikasi->fresh()->file_dihapus_at);

        // Tolak klaim: file dihapus, path dikosongkan, baris tetap ada, dicatat di log
        $this->actingAs($penemu)->patch(route('claims.tolak', $claim))->assertRedirect();
        $this->assertSame('ditolak', $claim->fresh()->status);

        $verifikasi->refresh();
        $this->assertNotNull($verifikasi);
        $this->assertNull($verifikasi->path_kartu);
        $this->assertNull($verifikasi->path_selfie);
        $this->assertNotNull($verifikasi->file_dihapus_at);
        $this->assertSame('ktp', $verifikasi->jenis_kartu);
        $this->assertSame('tercatat', $verifikasi->status);
        Storage::disk('local')->assertMissing('verifikasi/kartu.jpg');
        Storage::disk('local')->assertMissing('verifikasi/selfie.jpg');

        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $penemu->id,
            'objek' => 'verifikasi_identitas',
            'objek_id' => $verifikasi->id,
        ]);

        // Halaman arsip admin menampilkan status file terhapus
        $this->actingAs($admin)->get(route('admin.verifikasi.show', $verifikasi))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifikasi.file_dihapus', true)
                ->where('verifikasi.berkas', null));
        $this->actingAs($admin)->get(route('admin.verifikasi'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('daftar.data.0.file_dihapus_at', fn ($nilai) => ! empty($nilai)));
        $this->actingAs($admin)->get(route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))
            ->assertNotFound();
    }

    public function test_rejecting_claim_keeps_files_when_identity_marked_suspicious(): void
    {
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pengklaim = User::factory()->create();
        $item = $this->item($penemu);

        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'Kucing',
            'status' => 'menunggu',
        ]);
        $verifikasi = $this->verifikasi($claim, 'mencurigakan');

        $this->actingAs($penemu)->patch(route('claims.tolak', $claim))->assertRedirect();

        $verifikasi->refresh();
        $this->assertSame('verifikasi/kartu.jpg', $verifikasi->path_kartu);
        $this->assertSame('verifikasi/selfie.jpg', $verifikasi->path_selfie);
        $this->assertNull($verifikasi->file_dihapus_at);
        Storage::disk('local')->assertExists('verifikasi/kartu.jpg');
        Storage::disk('local')->assertExists('verifikasi/selfie.jpg');
        $this->assertDatabaseMissing('log_akses', ['objek' => 'verifikasi_identitas']);
    }

    public function test_admin_can_delete_user_with_files_and_archive_remains(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['name' => 'Budi Target', 'email' => 'budi@example.com']);
        $pemilikLain = User::factory()->create();

        // Laporan milik target dengan foto barang dan foto bukti
        $itemTarget = $this->item($target, [
            'foto' => json_encode(['items/foto-a.jpg', 'items/foto-b.jpg']),
            'foto_bukti' => 'bukti/serah.jpg',
            'status' => 'selesai',
            'tanggal_selesai' => now()->subDays(40),
        ]);
        Storage::disk('public')->put('items/foto-a.jpg', 'a');
        Storage::disk('public')->put('items/foto-b.jpg', 'b');
        Storage::disk('local')->put('bukti/serah.jpg', 'bukti');

        // Arsip yang menunjuk target sebagai penemu; harus bertahan
        $arsip = Arsip::create([
            'item_id' => $itemTarget->id,
            'nama' => $itemTarget->nama,
            'jenis' => 'temuan',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'bulan_selesai' => now()->subDays(40)->format('Y-m'),
            'penemu_id' => $target->id,
            'penerima_id' => $pemilikLain->id,
        ]);

        // Klaim target pada laporan orang lain beserta file identitas
        $itemLain = $this->item($pemilikLain, ['nama' => 'HP hitam']);
        $claimLain = Claim::create([
            'item_id' => $itemLain->id,
            'user_id' => $target->id,
            'jawaban' => 'Kucing',
            'status' => 'menunggu',
        ]);
        $verifikasi = $this->verifikasi($claimLain);

        // Bukan admin: 403
        $this->actingAs($pemilikLain)->delete(route('admin.pengguna.destroy', $target))->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $target))->assertRedirect();

        $this->assertNull(User::find($target->id));
        $this->assertNull(Item::find($itemTarget->id));
        $this->assertNull(Claim::find($claimLain->id));
        $this->assertNull(VerifikasiIdentitas::find($verifikasi->id));

        Storage::disk('public')->assertMissing('items/foto-a.jpg');
        Storage::disk('public')->assertMissing('items/foto-b.jpg');
        Storage::disk('local')->assertMissing('bukti/serah.jpg');
        Storage::disk('local')->assertMissing('verifikasi/kartu.jpg');
        Storage::disk('local')->assertMissing('verifikasi/selfie.jpg');

        // Arsip dan statistik tetap utuh, relasi pengguna menjadi null
        $arsip->refresh();
        $this->assertNull($arsip->penemu_id);
        $this->assertSame($pemilikLain->id, $arsip->penerima_id);

        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'pengguna',
            'objek_id' => $target->id,
        ]);
    }

    public function test_admin_cannot_delete_self_other_admin_or_guarded_users(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $adminLain = User::factory()->create(['role' => 'admin']);
        $penerima = User::factory()->create();
        $pelapor = User::factory()->create();

        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $admin))->assertRedirect();
        $this->assertNotNull(User::find($admin->id));
        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $adminLain))->assertRedirect();
        $this->assertNotNull(User::find($adminLain->id));

        // Penerima pada laporan selesai dalam 30 hari terakhir
        $arsip = Arsip::create([
            'nama' => 'Dompet',
            'jenis' => 'temuan',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $pelapor->id,
            'penerima_id' => $penerima->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $penerima))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(User::find($penerima->id));

        // Masih punya Laporan Masalah belum selesai
        $masalah = LaporanMasalah::create([
            'arsip_id' => $arsip->id,
            'user_id' => $pelapor->id,
            'pesan' => 'Barang salah serah',
            'status' => 'baru',
        ]);

        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $pelapor))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(User::find($pelapor->id));

        // Setelah laporan masalah selesai dan laporan selesai > 30 hari, boleh dihapus
        $masalah->update(['status' => 'selesai']);
        $arsip->timestamps = false;
        $arsip->created_at = now()->subDays(31);
        $arsip->save();
        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $penerima))
            ->assertRedirect();
        $this->assertNull(User::find($penerima->id));
        $this->actingAs($admin)->delete(route('admin.pengguna.destroy', $pelapor))
            ->assertRedirect();
        $this->assertNull(User::find($pelapor->id));
    }

    public function test_problem_report_tidak_valid_requires_reason_and_is_visible_to_reporter(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $penerima = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $item = $this->item($penemu, ['status' => 'selesai', 'tanggal_selesai' => now()]);
        $ark = Arsip::create([
            'item_id' => $item->id,
            'nama' => $item->nama,
            'jenis' => 'temuan',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
            'penerima_id' => $penerima->id,
        ]);
        $masalah = LaporanMasalah::create([
            'arsip_id' => $ark->id,
            'user_id' => $penemu->id,
            'pesan' => 'Barang salah serah',
            'status' => 'baru',
        ]);

        // Non-admin tidak boleh mengubah atau menghapus laporan masalah
        $this->actingAs($penemu)->delete(route('admin.masalah.destroy', $masalah))->assertForbidden();

        // Alasan wajib saat menandai tidak valid
        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalah), [
            'status' => 'tidak_valid',
        ])->assertSessionHasErrors('catatan');

        $this->actingAs($admin)->patch(route('admin.masalah.update', $masalah), [
            'status' => 'tidak_valid',
            'catatan' => 'Laporan tidak sesuai fakta',
        ])->assertRedirect();
        $this->assertSame('tidak_valid', $masalah->fresh()->status);

        // Pelapor melihat status dan alasan di halaman laporan dan riwayat laporannya
        $this->actingAs($penemu)->get(route('items.show', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('masalah_status', 'tidak_valid')
                ->where('masalah_catatan', 'Laporan tidak sesuai fakta'));
        $this->actingAs($penemu)->get(route('laporan.saya'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('items.0.masalah_status', 'tidak_valid')
                ->where('items.0.masalah_catatan', 'Laporan tidak sesuai fakta'));
    }

    public function test_deleting_problem_report_keeps_related_data_logs_and_badge_counts_only_new(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pengklaim = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $item = $this->item($penemu, [
            'foto' => json_encode(['items/foto.jpg']),
            'foto_bukti' => 'bukti/serah.jpg',
            'status' => 'selesai',
            'tanggal_selesai' => now(),
        ]);
        Storage::disk('public')->put('items/foto.jpg', 'foto');
        Storage::disk('local')->put('bukti/serah.jpg', 'bukti');

        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'Kucing',
            'status' => 'disetujui',
        ]);
        $verifikasi = $this->verifikasi($claim);

        $arsip = Arsip::create([
            'item_id' => $item->id,
            'nama' => $item->nama,
            'jenis' => 'temuan',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
            'penerima_id' => $pengklaim->id,
        ]);

        $masalah = LaporanMasalah::create([
            'arsip_id' => $arsip->id,
            'user_id' => $penemu->id,
            'pesan' => 'Barang salah serah',
            'status' => 'baru',
        ]);

        $arsipLain = Arsip::create([
            'nama' => 'Laporan lain',
            'jenis' => 'temuan',
            'kategori' => 'HP',
            'lokasi' => 'Kantin',
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
        ]);
        $tidakValid = LaporanMasalah::create([
            'arsip_id' => $arsipLain->id,
            'user_id' => $penemu->id,
            'pesan' => 'Laporan iseng',
            'status' => 'tidak_valid',
            'catatan' => 'Tidak valid',
        ]);

        // Badge hanya menghitung status baru
        $this->actingAs($admin)->get(route('admin.statistik'))
            ->assertInertia(fn (Assert $page) => $page->where('masalah_baru', 1));

        // Filter status tidak_valid di daftar admin
        $this->actingAs($admin)->get(route('admin.masalah', ['status' => 'tidak_valid']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('daftar.data.0.id', $tidakValid->id));

        // Hapus laporan masalah: hanya baris laporan masalah yang hilang
        $this->actingAs($admin)->delete(route('admin.masalah.destroy', $masalah))
            ->assertRedirect(route('admin.masalah'));

        $this->assertNull(LaporanMasalah::find($masalah->id));
        $this->assertNotNull(LaporanMasalah::find($tidakValid->id));
        $this->assertNotNull(Item::find($item->id));
        $this->assertNotNull(Claim::find($claim->id));
        $this->assertNotNull(VerifikasiIdentitas::find($verifikasi->id));
        $this->assertNotNull(Arsip::find($arsip->id));
        Storage::disk('public')->assertExists('items/foto.jpg');
        Storage::disk('local')->assertExists('bukti/serah.jpg');
        Storage::disk('local')->assertExists('verifikasi/kartu.jpg');
        Storage::disk('local')->assertExists('verifikasi/selfie.jpg');

        $log = \App\Models\LogAkses::where('objek', 'laporan_masalah')
            ->where('objek_id', $masalah->id)
            ->where('admin_id', $admin->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertNotEmpty($log->ringkasan);

        // Pelapor tidak lagi melihat laporan masalah yang sudah dihapus
        $this->actingAs($penemu)->get(route('items.show', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sudah_lapor_masalah', false)
                ->where('masalah_saya', null));
    }

    public function test_claim_rejection_scenario_end_to_end_deletes_uploaded_identity_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $penemu = User::factory()->create();
        $pengklaim = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $item = $this->item($penemu, ['nama' => 'HP hitam']);

        $this->actingAs($pengklaim)->post(route('claims.store', $item), ['jawaban' => 'Kucing'])->assertRedirect();
        $claim = Claim::where('item_id', $item->id)->firstOrFail();

        // Klaim disetujui -> pengklaim upload identitas
        $this->actingAs($penemu)->patch(route('claims.setujui', $claim))->assertRedirect();
        $this->actingAs($pengklaim)->post(route('verifikasi.store', $claim), [
            'jenis_kartu' => 'ktp',
            'kartu' => UploadedFile::fake()->image('kartu.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'setuju' => true,
        ])->assertRedirect(route('items.show', $item));

        $verifikasi = VerifikasiIdentitas::where('claim_id', $claim->id)->firstOrFail();
        $pathKartu = $verifikasi->path_kartu;
        $pathSelfie = $verifikasi->path_selfie;
        Storage::disk('local')->assertExists($pathKartu);
        Storage::disk('local')->assertExists($pathSelfie);

        // Penemu menekan Tolak
        $this->actingAs($penemu)->patch(route('claims.tolak', $claim))->assertRedirect();
        $this->assertSame('ditolak', $claim->fresh()->status);

        $verifikasi->refresh();
        $this->assertNull($verifikasi->path_kartu);
        $this->assertNull($verifikasi->path_selfie);
        $this->assertSame('klaim_ditolak', $verifikasi->file_dihapus_alasan);
        $this->assertNotNull($verifikasi->file_dihapus_at);
        Storage::disk('local')->assertMissing($pathKartu);
        Storage::disk('local')->assertMissing($pathSelfie);
        $this->assertNotNull(User::find($pengklaim->id));
        $this->assertNotNull($verifikasi->claim->user);

        // Halaman admin menampilkan state foto sudah dihapus
        $this->actingAs($admin)->get(route('admin.verifikasi.show', $verifikasi))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifikasi.file_dihapus', true)
                ->where('verifikasi.file_dihapus_alasan', 'klaim_ditolak')
                ->where('verifikasi.berkas', null)
                ->where('verifikasi.claim.pengklaim.name', $pengklaim->name));
    }

    public function test_admin_can_manually_delete_identity_data_including_suspicious(): void
    {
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
        $verifikasi = $this->verifikasi($claim);

        // Non-admin ditolak 403
        $this->actingAs($pengklaim)->delete(route('admin.verifikasi.hapusIdentitas', $verifikasi))->assertForbidden();

        // Admin menghapus data identitas
        $this->actingAs($admin)->delete(route('admin.verifikasi.hapusIdentitas', $verifikasi))->assertRedirect();

        $verifikasi->refresh();
        $this->assertNotNull($verifikasi);
        $this->assertNull($verifikasi->path_kartu);
        $this->assertNull($verifikasi->path_selfie);
        $this->assertNotNull($verifikasi->file_dihapus_at);
        $this->assertSame('admin', $verifikasi->file_dihapus_alasan);
        $this->assertSame($admin->id, $verifikasi->file_dihapus_oleh);
        $this->assertSame($pengklaim->id, $verifikasi->claim->user_id);
        $this->assertSame('ktp', $verifikasi->jenis_kartu);
        Storage::disk('local')->assertMissing('verifikasi/kartu.jpg');
        Storage::disk('local')->assertMissing('verifikasi/selfie.jpg');

        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek' => 'verifikasi_identitas',
            'objek_id' => $verifikasi->id,
            'aksi' => 'hapus_identitas',
        ]);

        $this->actingAs($admin)->get(route('admin.verifikasi.show', $verifikasi))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifikasi.file_dihapus', true)
                ->where('verifikasi.file_dihapus_alasan', 'admin')
                ->where('verifikasi.berkas', null));

        // Identitas mencurigakan tetap boleh dihapus admin
        $claim2 = Claim::create([
            'item_id' => $this->item($penemu, ['nama' => 'Tas'])->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'Kucing',
            'status' => 'ditolak',
        ]);
        $verifikasi2 = $this->verifikasi($claim2, 'mencurigakan');

        $this->actingAs($admin)->delete(route('admin.verifikasi.hapusIdentitas', $verifikasi2))->assertRedirect();
        $verifikasi2->refresh();
        $this->assertNull($verifikasi2->path_kartu);
        $this->assertNull($verifikasi2->path_selfie);
        $this->assertSame('admin', $verifikasi2->file_dihapus_alasan);
        $this->assertNotNull($verifikasi2->file_dihapus_at);
        $this->assertSame('mencurigakan', $verifikasi2->status);
        $this->assertDatabaseHas('log_akses', [
            'admin_id' => $admin->id,
            'objek_id' => $verifikasi2->id,
            'aksi' => 'hapus_identitas',
        ]);
    }

    public function test_admin_can_bulk_delete_identity_files(): void
    {
        Storage::fake('local');

        $penemu = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $daftar = [];

        for ($i = 0; $i < 3; $i++) {
            $pengklaim = User::factory()->create();
            $claim = Claim::create([
                'item_id' => $this->item($penemu, ['nama' => "Barang {$i}"])->id,
                'user_id' => $pengklaim->id,
                'jawaban' => 'Kucing',
                'status' => 'disetujui',
            ]);
            $verifikasi = $this->verifikasi($claim);
            $verifikasi->update([
                'path_kartu' => "verifikasi/kartu-{$i}.jpg",
                'path_selfie' => "verifikasi/selfie-{$i}.jpg",
            ]);
            Storage::disk('local')->put("verifikasi/kartu-{$i}.jpg", 'k');
            Storage::disk('local')->put("verifikasi/selfie-{$i}.jpg", 's');
            $daftar[] = $verifikasi;
        }

        // Validasi pilihan kosong
        $this->actingAs($admin)->delete(route('admin.verifikasi.hapusIdentitasMassal'), ['ids' => []])
            ->assertSessionHasErrors('ids');

        // Bukan admin: 403
        $this->actingAs(User::factory()->create())->delete(route('admin.verifikasi.hapusIdentitasMassal'), [
            'ids' => [$daftar[0]->id],
        ])->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.verifikasi.hapusIdentitasMassal'), [
            'ids' => [$daftar[0]->id, $daftar[1]->id],
        ])->assertRedirect();

        foreach ([$daftar[0], $daftar[1]] as $i => $verifikasi) {
            $verifikasi->refresh();
            $this->assertNull($verifikasi->path_kartu);
            $this->assertNull($verifikasi->path_selfie);
            $this->assertSame('admin', $verifikasi->file_dihapus_alasan);
            Storage::disk('local')->assertMissing("verifikasi/kartu-{$i}.jpg");
            Storage::disk('local')->assertMissing("verifikasi/selfie-{$i}.jpg");
            $this->assertDatabaseHas('log_akses', [
                'admin_id' => $admin->id,
                'objek' => 'verifikasi_identitas',
                'objek_id' => $verifikasi->id,
                'aksi' => 'hapus_identitas',
            ]);
        }

        // Yang tidak dipilih tetap utuh
        $daftar[2]->refresh();
        $this->assertSame('verifikasi/kartu-2.jpg', $daftar[2]->path_kartu);
        $this->assertNull($daftar[2]->file_dihapus_at);
        Storage::disk('local')->assertExists('verifikasi/kartu-2.jpg');
        Storage::disk('local')->assertExists('verifikasi/selfie-2.jpg');
    }
}
