# Langkah Menjalankan Temu.In

Proyek akhir Pemrograman Web II. Stack: Laravel + Vue (Inertia), SQLite, Tailwind, Axios, Chart.js.

## Yang dibutuhkan

- PHP 8.3 atau lebih baru (Laragon / XAMPP / Herd boleh)
- Composer
- Node.js 20 atau lebih baru

## 1. Pasang dan jalankan (sekali saja)

Buka terminal di folder `Temu.In`, lalu jalankan satu per satu:

```bash
composer install
```

Salin file pengaturan lalu buat kunci aplikasi:

```bash
# Windows (CMD)
copy .env.example .env
# Mac / Linux / Git Bash
cp .env.example .env

php artisan key:generate
```

Buat file database SQLite kosong:

```bash
# Windows (CMD)
type nul > database\database.sqlite
# Mac / Linux / Git Bash
touch database/database.sqlite
```

Buat tabel, tautan folder foto, dan (opsional) data contoh:

```bash
php artisan migrate
php artisan storage:link
php artisan db:seed
```

Pasang paket JavaScript:

```bash
npm install
```

## 2. Jalankan aplikasi

Butuh **dua terminal** yang dibiarkan menyala:

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

Buka http://127.0.0.1:8000

## 3. Akun contoh (jika menjalankan `db:seed`)

| Nama | Email | Kata sandi |
|---|---|---|
| Andi Pratama | andi@temu.in | password |
| Sari Wulandari | sari@temu.in | password |

Data contoh sudah memiliki foto. Foto contoh disimpan di `database/seeders/foto-contoh` dan disalin otomatis ke storage saat `db:seed`. Lisensi/sumber foto ada di `database/seeders/foto-contoh/SUMBER.md`.

## 4. Cara mencoba alur utama

Pakai dua browser berbeda (atau satu browser biasa + satu jendela incognito) supaya bisa login sebagai dua orang sekaligus.

1. Login sebagai **Sari**, buat laporan **Saya menemukan** (isi pertanyaan dan jawaban verifikasi, wajib pakai foto).
2. Login sebagai **Andi**, buka laporan itu, jawab pertanyaan verifikasi lalu **Kirim klaim**.
3. Kembali ke Sari: menu **Klaim Masuk** (ada angka di menu). Bandingkan jawaban, lalu **Setujui**. Laporan berubah jadi *Diproses*.
4. Andi membuka lagi laporan itu: tombol **WhatsApp** muncul, pesannya sudah terisi.
5. Sari menekan **Barang sudah kembali**: laporan dan fotonya hilang dari web dan database.
6. Laporan jenis **Saya kehilangan**: siapa pun yang login langsung melihat tombol WhatsApp ke pemilik.

Untuk mencoba pencarian: ketik di kotak cari di Beranda (hasil muncul otomatis tanpa reload), atau pakai chip Hilang / Temuan dan dropdown kategori / lokasi.

## Fitur yang sudah ada

- Daftar dan login (dengan nomor WhatsApp; 0812... otomatis diubah ke 62812...)
- Buat, edit, hapus laporan barang hilang / temuan; hingga 3 foto dengan pratinjau (foto besar dari kamera HP otomatis dikecilkan di browser supaya lolos batas 1 MB per foto)
- Beranda publik: terbaru di atas, cari langsung (Axios), filter, "Muat lebih banyak", kerangka loading, tampilan kosong
- Verifikasi kepemilikan lewat pertanyaan; pemilik membandingkan jawaban lalu setujui / tolak
- Klaim Masuk, Klaim Saya, Laporan Saya, badge jumlah klaim menunggu
- Tombol WhatsApp dengan pesan otomatis (nomor hanya terbuka untuk yang berhak)
- Barang yang sudah kembali dihapus, jadi database tetap ringan
- Dashboard: kartu ringkasan + grafik Chart.js
- Tampilan desktop dan mobile (navigasi bawah di HP), scroll halus, tips keamanan

## Kalau ada error

| Gejala | Penyebab / solusi |
|---|---|
| Halaman putih atau error `Vite manifest not found` | `npm run dev` belum jalan (atau jalankan `npm run build` sekali). |
| Foto tidak tampil | Belum menjalankan `php artisan storage:link`. |
| `could not find driver` | Aktifkan ekstensi `pdo_sqlite` dan `sqlite3` di php.ini. |
| `Database file ... does not exist` | File `database/database.sqlite` belum dibuat (langkah 1). |
| Setelah mengubah `.env` tidak berubah | Jalankan `php artisan config:clear`. |
| `npm install` gagal | Cek versi Node (`node -v`, minimal 20). |

## Catatan jujur dari pembuatnya

Saat proyek ini dibuat, lingkungan kerja saya tidak bisa mengunduh paket Composer (Packagist diblokir), jadi:

- **Sudah diuji:** seluruh sisi Vue (build Vite lolos tanpa error, semua halaman dirender dan dicek di ukuran desktop dan HP) dan sintaks semua file PHP.
- **Belum pernah dijalankan:** sisi Laravel (route, controller, migrasi, seeder) belum sempat dieksekusi karena `composer install` tidak bisa dijalankan di sana. Kodenya sudah saya periksa baris demi baris, tetapi kalau muncul error saat `migrate` atau saat klik sesuatu, kirimkan pesan error-nya ke saya dan saya perbaiki.
- Struktur dasar diambil dari Laravel 13 + Breeze (Vue/Inertia), lalu disesuaikan.
