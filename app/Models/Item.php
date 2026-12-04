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
        'user_id', 'jenis', 'nama', 'kategori', 'lokasi', 'tanggal_kejadian',
        'deskripsi', 'foto', 'pertanyaan_verifikasi', 'jawaban_verifikasi', 'status',
    ];

    // Atribut virtual ikut dikirim ke Vue (seperti hari_terlambat di Pertemuan 12)
    protected $appends = ['foto_url', 'waktu'];

    protected function casts(): array
    {
        return [
            'tanggal_kejadian' => 'date:Y-m-d',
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

    /** Alamat foto yang bisa dibuka browser, atau null jika tidak ada foto. */
    protected function fotoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->foto ? '/storage/'.$this->foto : null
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
