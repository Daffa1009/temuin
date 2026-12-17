<?php

namespace Tests\Feature;

use App\Models\Arsip;
use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Models\VerifikasiIdentitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FiturEksporAdminTest extends TestCase
{
    use RefreshDatabase;

    private function buatItem(User $user, array $attributes = []): Item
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
            'jawaban_verifikasi' => 'JawabanRahasia',
            'status' => 'aktif',
        ]);
    }

    public function test_csv_exports_are_streamed_with_bom_semicolon_and_no_sensitive_data(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $penemu = User::factory()->create(['name' => 'Penemu Satu', 'no_whatsapp' => '081299998888']);
        $pengklaim = User::factory()->create(['name' => 'Pengklaim Dua', 'email' => 'klaim@example.com', 'no_whatsapp' => '081277776666']);
        $adminBiasa = User::factory()->create(['role' => 'user']);

        $item = $this->buatItem($penemu, ['nama' => 'Dompet Ekspor', 'status' => 'diproses']);
        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'JawabanKlaimRahasia',
            'status' => 'disetujui',
        ]);
        VerifikasiIdentitas::create([
            'claim_id' => $claim->id,
            'jenis_kartu' => 'ktp',
            'path_kartu' => 'verifikasi/rahasia-kartu.jpg',
            'path_selfie' => 'verifikasi/rahasia-selfie.jpg',
            'status' => 'tercatat',
        ]);
        Arsip::create([
            'item_id' => $item->id,
            'nama' => 'Dompet Ekspor',
            'jenis' => 'temuan',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'bulan_selesai' => now()->format('Y-m'),
            'penemu_id' => $penemu->id,
            'penerima_id' => $pengklaim->id,
        ]);

        // Item lama di luar rentang bulan tidak ikut terekspor
        $itemLama = $this->buatItem($penemu, ['nama' => 'Barang Bulan Lalu']);
        $itemLama->forceFill(['created_at' => now()->subMonths(2)])->save();

        // Hanya admin yang boleh unduh
        foreach (['admin.laporan.export', 'admin.klaim.export', 'admin.arsip.export'] as $rute) {
            $this->actingAs($adminBiasa)->get(route($rute))->assertForbidden();
        }

        $bulan = now()->format('Y-m');

        $respons = $this->actingAs($admin)->get(route('admin.laporan.export', [
            'bulan_dari' => $bulan,
            'bulan_sampai' => $bulan,
        ]));
        $respons->assertOk();
        $this->assertStringContainsString('text/csv', $respons->headers->get('Content-Type'));
        $isi = $respons->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('ID;"Nama Barang";Jenis;Kategori', $isi);
        $this->assertStringContainsString('Dompet Ekspor', $isi);
        $this->assertStringNotContainsString('Barang Bulan Lalu', $isi);
        $this->assertStringNotContainsString('081299998888', $isi);
        $this->assertStringNotContainsString('JawabanRahasia', $isi);

        $respons = $this->actingAs($admin)->get(route('admin.klaim.export'));
        $respons->assertOk();
        $isi = $respons->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('"Email Pengklaim"', $isi);
        $this->assertStringContainsString('Pengklaim Dua', $isi);
        $this->assertStringNotContainsString('JawabanKlaimRahasia', $isi);
        $this->assertStringNotContainsString('081277776666', $isi);
        $this->assertStringNotContainsString('verifikasi/', $isi);
        $this->assertStringNotContainsString('ktp', $isi);

        $respons = $this->actingAs($admin)->get(route('admin.arsip.export', [
            'bulan_dari' => $bulan,
            'bulan_sampai' => $bulan,
        ]));
        $respons->assertOk();
        $isi = $respons->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('"Bulan Selesai";Penemu;Penerima', $isi);
        $this->assertStringContainsString('Penemu Satu', $isi);
        $this->assertStringContainsString('Pengklaim Dua', $isi);
        $this->assertStringNotContainsString('081299998888', $isi);
    }

    public function test_admin_indexes_support_search_and_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Filter', 'aktif' => true]);
        $aktif = User::factory()->create(['role' => 'user', 'name' => 'Pengguna Aktif', 'aktif' => true]);
        $nonaktif = User::factory()->create(['role' => 'user', 'name' => 'Pengguna Nonaktif', 'aktif' => false]);

        $penemu = User::factory()->create(['name' => 'Penemu Filter']);
        $itemHilang = $this->buatItem($penemu, ['jenis' => 'hilang', 'nama' => 'Kunci Hilang', 'status' => 'aktif']);
        $itemTemuan = $this->buatItem($penemu, ['jenis' => 'temuan', 'nama' => 'Tas Temuan', 'status' => 'selesai']);

        Claim::create([
            'item_id' => $itemTemuan->id,
            'user_id' => $aktif->id,
            'jawaban' => 'X',
            'status' => 'ditolak',
        ]);

        Arsip::create([
            'item_id' => $itemTemuan->id,
            'nama' => 'Tas Temuan',
            'jenis' => 'temuan',
            'kategori' => 'Tas',
            'lokasi' => 'Masjid',
            'bulan_selesai' => '2026-10',
            'penemu_id' => $penemu->id,
            'penerima_id' => $aktif->id,
        ]);
        Arsip::create([
            'item_id' => $itemHilang->id,
            'nama' => 'Kunci Hilang',
            'jenis' => 'hilang',
            'kategori' => 'Kunci',
            'lokasi' => 'Kantin',
            'bulan_selesai' => '2026-09',
            'penemu_id' => $penemu->id,
        ]);

        // Filter pengguna: peran + status
        $this->actingAs($admin)->get(route('admin.pengguna', ['role' => 'user', 'status' => 'nonaktif']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.id', $nonaktif->id)
                ->has('users.data', 1));

        // Filter laporan: jenis + status + pencarian
        $this->actingAs($admin)->get(route('admin.laporan', [
            'q' => 'Tas',
            'jenis' => 'temuan',
            'status' => 'selesai',
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.id', $itemTemuan->id)
            ->has('items.data', 1));

        // Filter klaim: status + pencarian
        $this->actingAs($admin)->get(route('admin.klaim', [
            'q' => 'Tas',
            'status' => 'ditolak',
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('klaim.data.0.item.id', $itemTemuan->id)
            ->has('klaim.data', 1));

        // Filter arsip: rentang bulan
        $this->actingAs($admin)->get(route('admin.arsip', [
            'bulan_dari' => '2026-10',
            'bulan_sampai' => '2026-10',
        ]))->assertInertia(fn (Assert $page) => $page
            ->where('arsip.data.0.nama', 'Tas Temuan')
            ->has('arsip.data', 1));
    }

    public function test_log_akses_page_lists_admin_access_with_object_filter(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Log']);
        $penemu = User::factory()->create();
        $pengklaim = User::factory()->create();

        $item = $this->buatItem($penemu);
        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'X',
            'status' => 'disetujui',
        ]);
        $verifikasi = VerifikasiIdentitas::create([
            'claim_id' => $claim->id,
            'jenis_kartu' => 'ktm',
            'path_kartu' => 'verifikasi/k.jpg',
            'path_selfie' => 'verifikasi/s.jpg',
            'status' => 'tercatat',
        ]);
        Storage::disk('local')->put('verifikasi/k.jpg', 'k');

        $this->actingAs($admin)->get(route('admin.verifikasi.berkas', [$verifikasi->id, 'kartu']))->assertOk();

        $this->actingAs($admin)->get(route('admin.log', ['objek' => 'verifikasi_identitas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.data.0.admin.name', 'Admin Log')
                ->where('logs.data.0.objek', 'verifikasi_identitas')
                ->where('logs.data.0.objek_id', $verifikasi->id));

        $this->actingAs($admin)->get(route('admin.log', ['objek' => 'foto_bukti']))
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
    }

    public function test_putuskan_legacy_route_supports_marking_and_clearing_suspicious(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penemu = User::factory()->create();
        $pengklaim = User::factory()->create();
        $item = $this->buatItem($penemu);
        $claim = Claim::create([
            'item_id' => $item->id,
            'user_id' => $pengklaim->id,
            'jawaban' => 'X',
            'status' => 'disetujui',
        ]);
        $verifikasi = VerifikasiIdentitas::create([
            'claim_id' => $claim->id,
            'jenis_kartu' => 'ktp',
            'path_kartu' => 'k.jpg',
            'path_selfie' => 's.jpg',
        ]);
        $this->assertSame('tercatat', $verifikasi->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.verifikasi.putuskan', $verifikasi), [
            'status' => 'mencurigakan',
            'catatan' => 'Perlu dicek',
        ])->assertRedirect();
        $this->assertSame('mencurigakan', $verifikasi->fresh()->status);
        $this->assertSame('Perlu dicek', $verifikasi->fresh()->catatan);

        $this->actingAs($admin)->patch(route('admin.verifikasi.putuskan', $verifikasi), [
            'status' => 'tercatat',
        ])->assertRedirect();
        $this->assertSame('tercatat', $verifikasi->fresh()->status);
        $this->assertNull($verifikasi->fresh()->catatan);
    }
}
