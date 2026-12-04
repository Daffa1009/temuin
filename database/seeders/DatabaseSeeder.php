<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh supaya beranda tidak kosong saat dicoba.
 * Jalankan: php artisan db:seed  (password semua akun: password)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $andi = User::create([
            'name' => 'Andi Pratama', 'email' => 'andi@temu.in',
            'no_whatsapp' => '6281234567801', 'password' => Hash::make('password'),
        ]);
        $sari = User::create([
            'name' => 'Sari Wulandari', 'email' => 'sari@temu.in',
            'no_whatsapp' => '6281234567802', 'password' => Hash::make('password'),
        ]);

        $contoh = [
            [$andi, 'hilang', 'Dompet kulit cokelat', 'Dompet', 'Kantin', 'Dompet berisi KTM dan beberapa kartu. Terakhir terlihat di meja dekat kasir.', null, null],
            [$andi, 'hilang', 'Kunci motor Honda', 'Kunci', 'Parkiran', 'Gantungan kunci warna biru dengan boneka kecil.', null, null],
            [$andi, 'hilang', 'Tas ransel hitam', 'Tas', 'Perpustakaan', 'Ransel hitam berisi laptop dan buku catatan, tertinggal di lantai 2.', null, null],
            [$sari, 'temuan', 'HP Samsung layar retak', 'HP', 'Masjid', 'Ditemukan di rak sepatu setelah salat Zuhur. Casing transparan.', 'Apa warna wallpaper HP ini?', 'biru laut'],
            [$sari, 'temuan', 'Kartu Tanda Mahasiswa', 'Kartu', 'Gedung Kuliah', 'KTM tergeletak di depan ruang kelas B2.', 'Sebutkan 3 digit terakhir NIM pada kartu.', '025'],
            [$sari, 'temuan', 'Payung lipat merah', 'Lainnya', 'Lapangan', 'Tertinggal di bangku tribun.', 'Ada gambar apa di gagang payung?', 'bunga'],
            [$sari, 'hilang', 'Earphone putih', 'Elektronik', 'Asrama', 'Earphone dengan kotak putih, hilang di lorong asrama putri.', null, null],
            [$andi, 'temuan', 'Jaket abu-abu', 'Pakaian', 'Kantin', 'Jaket hoodie abu-abu tertinggal di kursi.', 'Ada tulisan apa di bagian dada?', 'sistem informasi'],
        ];

        foreach ($contoh as $i => [$user, $jenis, $nama, $kategori, $lokasi, $deskripsi, $tanya, $jawab]) {
            Item::create([
                'user_id' => $user->id,
                'jenis' => $jenis,
                'nama' => $nama,
                'kategori' => $kategori,
                'lokasi' => $lokasi,
                'tanggal_kejadian' => now()->subDays($i % 5)->toDateString(),
                'deskripsi' => $deskripsi,
                'pertanyaan_verifikasi' => $tanya,
                'jawaban_verifikasi' => $jawab,
            ]);
        }
    }
}
