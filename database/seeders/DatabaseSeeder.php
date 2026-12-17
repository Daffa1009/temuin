<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh supaya beranda tidak kosong saat dicoba.
 * Jalankan: php artisan db:seed  (password semua akun: password)
 *
 * Seeder ini aman dijalankan ulang: akun dan laporan dicocokkan dulu,
 * jadi tidak membuat duplikat. Foto contoh disalin dari
 * database/seeders/foto-contoh ke storage/app/public/items.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Satu akun admin dari .env (ADMIN_EMAIL / ADMIN_PASSWORD)
        $this->call(AdminSeeder::class);

        $andi = User::firstOrCreate(
            ['email' => 'andi@temu.in'],
            [
                'name' => 'Andi Pratama',
                'no_whatsapp' => '6281234567801',
                'password' => Hash::make('password'),
            ],
        );
        $sari = User::firstOrCreate(
            ['email' => 'sari@temu.in'],
            [
                'name' => 'Sari Wulandari',
                'no_whatsapp' => '6281234567802',
                'password' => Hash::make('password'),
            ],
        );

        $contoh = [
            [
                'user' => $andi, 'jenis' => 'hilang', 'nama' => 'Dompet kulit cokelat',
                'kategori' => 'Dompet', 'lokasi' => 'Kantin',
                'deskripsi' => 'Dompet berisi KTM dan beberapa kartu. Terakhir terlihat di meja dekat kasir.',
                'pertanyaan_verifikasi' => null, 'jawaban_verifikasi' => null,
                'foto' => ['dompet-1'],
            ],
            [
                'user' => $andi, 'jenis' => 'hilang', 'nama' => 'Kunci motor Honda',
                'kategori' => 'Kunci', 'lokasi' => 'Parkiran',
                'deskripsi' => 'Kunci motor dengan gantungan kunci tag merah. Terakhir terlihat di area parkiran.',
                'pertanyaan_verifikasi' => null, 'jawaban_verifikasi' => null,
                'foto' => ['kunci-1'],
            ],
            [
                'user' => $andi, 'jenis' => 'hilang', 'nama' => 'Tas ransel hitam',
                'kategori' => 'Tas', 'lokasi' => 'Perpustakaan',
                'deskripsi' => 'Ransel hitam berisi laptop dan buku catatan, tertinggal di lantai 2.',
                'pertanyaan_verifikasi' => null, 'jawaban_verifikasi' => null,
                'foto' => ['ransel-1'],
            ],
            [
                'user' => $sari, 'jenis' => 'temuan', 'nama' => 'HP Samsung layar retak',
                'kategori' => 'HP', 'lokasi' => 'Masjid',
                'deskripsi' => 'Ditemukan di rak sepatu setelah salat Zuhur. Layar retak di bagian atas, bodi berwarna gelap.',
                'pertanyaan_verifikasi' => 'Apa warna wallpaper HP ini?', 'jawaban_verifikasi' => 'biru laut',
                'foto' => ['hp-1', 'hp-2'],
            ],
            [
                'user' => $sari, 'jenis' => 'temuan', 'nama' => 'Kartu Tanda Mahasiswa',
                'kategori' => 'Kartu', 'lokasi' => 'Gedung Kuliah',
                'deskripsi' => 'Ditemukan holder KTM dan tali lanyard biru bermotif lebah di depan ruang kelas B2.',
                'pertanyaan_verifikasi' => 'Apa motif pada tali lanyard-nya?', 'jawaban_verifikasi' => 'lebah',
                'foto' => ['ktm-1'],
            ],
            [
                'user' => $sari, 'jenis' => 'temuan', 'nama' => 'Payung lipat merah',
                'kategori' => 'Lainnya', 'lokasi' => 'Lapangan',
                'deskripsi' => 'Tertinggal di bangku tribun. Payung berwarna merah dengan gagang kayu.',
                'pertanyaan_verifikasi' => 'Apa warna gagang payung?', 'jawaban_verifikasi' => 'cokelat',
                'foto' => ['payung-1'],
            ],
            [
                'user' => $sari, 'jenis' => 'hilang', 'nama' => 'Earphone putih',
                'kategori' => 'Elektronik', 'lokasi' => 'Asrama',
                'deskripsi' => 'Earphone putih dengan kabel, hilang di lorong asrama putri.',
                'pertanyaan_verifikasi' => null, 'jawaban_verifikasi' => null,
                'foto' => ['earphone-1'],
            ],
            [
                'user' => $andi, 'jenis' => 'temuan', 'nama' => 'Jaket abu-abu',
                'kategori' => 'Pakaian', 'lokasi' => 'Kantin',
                'deskripsi' => 'Jaket hoodie abu-abu tertinggal di kursi.',
                'pertanyaan_verifikasi' => 'Ada tulisan apa di bagian dada?', 'jawaban_verifikasi' => 'sistem informasi',
                'foto' => ['jaket-1'],
            ],
        ];

        foreach ($contoh as $index => $data) {
            $user = $data['user'];
            $foto = $this->siapkanFoto($data['foto']);

            unset($data['user'], $data['foto']);

            $item = Item::updateOrCreate(
                ['user_id' => $user->id, 'nama' => $data['nama']],
                $data + [
                    'tanggal_kejadian' => now()->subDays($index % 5)->toDateString(),
                    'status' => 'aktif',
                ],
            );

            if ($foto) {
                $item->update(['foto' => $foto]);
            }
        }
    }

    /**
     * Salin foto contoh ke storage publik, lalu kembalikan JSON daftar path-nya.
     * Nama file sumber dicari dengan ekstensi apa pun (jpg/png/webp).
     */
    private function siapkanFoto(array $daftar): ?string
    {
        $paths = [];

        foreach ($daftar as $nama) {
            $cocok = glob(database_path("seeders/foto-contoh/{$nama}.*")) ?: [];

            if ($cocok === []) {
                continue;
            }

            $sumber = $cocok[0];
            $ekstensi = strtolower(pathinfo($sumber, PATHINFO_EXTENSION));
            $tujuan = "items/contoh-{$nama}.{$ekstensi}";

            Storage::disk('public')->put($tujuan, file_get_contents($sumber));
            $paths[] = $tujuan;
        }

        return $paths === [] ? null : json_encode($paths);
    }
}
