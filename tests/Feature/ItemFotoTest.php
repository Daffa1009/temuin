<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemFotoTest extends TestCase
{
    use RefreshDatabase;

    private function data(string $jenis = 'temuan'): array
    {
        return [
            'jenis' => $jenis,
            'nama' => 'Dompet cokelat',
            'kategori' => 'Dompet',
            'lokasi' => 'Kantin',
            'tanggal_kejadian' => now()->toDateString(),
            'deskripsi' => 'Dompet kulit berisi kartu',
            'pertanyaan_verifikasi' => 'Ada stiker apa?',
            'jawaban_verifikasi' => 'Kucing',
        ];
    }

    public function test_store_up_to_three_photos(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('items.store'), $this->data() + [
            'foto' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
                UploadedFile::fake()->image('c.jpg'),
            ],
        ]);

        $response->assertRedirect();
        $item = Item::firstOrFail();
        $this->assertCount(3, $item->fotoPaths());
        $this->assertCount(3, $item->foto_urls);
        foreach ($item->fotoPaths() as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_more_than_three_photos_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('items.store'), $this->data() + [
            'foto' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
                UploadedFile::fake()->image('c.jpg'),
                UploadedFile::fake()->image('d.jpg'),
            ],
        ])->assertSessionHasErrors('foto');

        $this->assertSame(0, Item::count());
    }

    public function test_update_can_replace_and_remove_photos(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('items.store'), $this->data() + [
            'foto' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ],
        ]);

        $item = Item::firstOrFail();
        [$pertama, $kedua] = $item->fotoPaths();

        $this->actingAs($user)->put(route('items.update', $item), $this->data() + [
            'hapus_foto' => [0],
            'foto' => [UploadedFile::fake()->image('c.jpg')],
        ])->assertRedirect();

        $item->refresh();
        $this->assertCount(2, $item->fotoPaths());
        Storage::disk('public')->assertMissing($pertama);
        Storage::disk('public')->assertExists($kedua);
        $this->assertNotContains($pertama, $item->fotoPaths());
    }

    public function test_temuan_must_keep_at_least_one_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('items.store'), $this->data() + [
            'foto' => [UploadedFile::fake()->image('a.jpg')],
        ]);

        $item = Item::firstOrFail();

        $this->actingAs($user)->put(route('items.update', $item), $this->data() + [
            'hapus_foto' => [0],
        ])->assertSessionHasErrors('foto');

        $item->refresh();
        $this->assertCount(1, $item->fotoPaths());
        Storage::disk('public')->assertExists($item->fotoPaths()[0]);
    }

    public function test_old_single_photo_data_still_works(): void
    {
        $user = User::factory()->create();
        $item = Item::create($this->data() + [
            'user_id' => $user->id,
            'foto' => 'items/lama.jpg',
        ]);

        $this->assertSame(['items/lama.jpg'], $item->fotoPaths());
        $this->assertSame(['/storage/items/lama.jpg'], $item->foto_urls);
        $this->assertSame('/storage/items/lama.jpg', $item->foto_url);
    }
}
