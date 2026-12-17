<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    // Pilihan dropdown (dipakai form dan validasi, ditulis di satu tempat)
    public const KATEGORI = [
        'Dompet', 'HP', 'Kunci', 'Tas', 'Kartu', 'Elektronik', 'Pakaian', 'Lainnya',
    ];

    public const LOKASI = [
        'Perpustakaan', 'Kantin', 'Masjid', 'Parkiran', 'Gedung Kuliah',
        'Lapangan', 'Asrama', 'Lainnya',
    ];

    protected $fillable = [
        'user_id', 'jenis', 'nama', 'kategori', 'lokasi', 'latitude', 'longitude',
        'tanggal_kejadian', 'deskripsi', 'foto', 'foto_bukti', 'pertanyaan_verifikasi',
        'jawaban_verifikasi', 'status', 'tanggal_selesai',
    ];

    // Atribut virtual ikut dikirim ke Vue (seperti hari_terlambat di Pertemuan 12)
    protected $appends = ['foto_url', 'foto_urls', 'waktu'];

    // Kolom foto menyimpan JSON daftar path; jangan kirim path mentah ke browser.
    protected $hidden = ['foto', 'foto_bukti'];

    protected function casts(): array
    {
        return [
            'tanggal_kejadian' => 'date:Y-m-d',
            'tanggal_selesai' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    /** Baris arsip yang dibuat saat laporan ditandai selesai. */
    public function arsip()
    {
        return $this->hasOne(Arsip::class, 'item_id');
    }

    /**
     * Daftar path foto di storage (maksimal 3).
     * Data lama hanya berisi satu nama file, data baru berupa JSON array,
     * jadi keduanya dibaca dengan cara yang sama.
     */
    public function fotoPaths(): array
    {
        $nilai = $this->attributes['foto'] ?? null;

        if (! $nilai) {
            return [];
        }

        if (str_starts_with($nilai, '[')) {
            $paths = json_decode($nilai, true);

            return is_array($paths) ? array_values(array_filter($paths)) : [];
        }

        return [$nilai];
    }

    /** Alamat semua foto yang bisa dibuka browser. */
    protected function fotoUrls(): Attribute
    {
        return Attribute::make(
            get: fn () => array_map(fn ($path) => '/storage/'.$path, $this->fotoPaths())
        );
    }

    /** Foto utama (pertama), atau null jika tidak ada foto. */
    protected function fotoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->foto_urls[0] ?? null
        );
    }

    /** Waktu relatif, misalnya "2 jam yang lalu". */
    protected function waktu(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->created_at?->diffForHumans()
        );
    }

    /** Hanya laporan yang masih tampil di beranda. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /** Laporan yang masih tampil di daftar utama (aktif atau sedang diproses). */
    public function scopeTampil(Builder $query): Builder
    {
        return $query->whereIn('status', ['aktif', 'diproses']);
    }

    /** Laporan yang sudah selesai (tampil di tab terpisah). */
    public function scopeSelesai(Builder $query): Builder
    {
        return $query->where('status', 'selesai');
    }

    /** Menerapkan filter jenis, kategori, lokasi, dan kata kunci. */
    public function scopeFilter(Builder $query, array $filter): Builder
    {
        return $query
            ->when($filter['jenis'] ?? null, fn ($q, $nilai) => $q->where('jenis', $nilai))
            ->when($filter['kategori'] ?? null, fn ($q, $nilai) => $q->where('kategori', $nilai))
            ->when($filter['lokasi'] ?? null, fn ($q, $nilai) => $q->where('lokasi', $nilai))
            ->when($filter['q'] ?? null, function ($q, $kataKunci) {
                // Kondisi nama ATAU deskripsi dikelompokkan dalam satu function
                $q->where(function ($w) use ($kataKunci) {
                    $w->where('nama', 'like', "%{$kataKunci}%")
                        ->orWhere('deskripsi', 'like', "%{$kataKunci}%");
                });
            });
    }
}
