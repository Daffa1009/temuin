<?php

// Pesan validasi bahasa Indonesia (hanya aturan yang dipakai aplikasi ini)
return [
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'email' => 'Format :attribute tidak valid.',
    'lowercase' => ':attribute harus berhuruf kecil.',
    'unique' => ':attribute sudah dipakai.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'regex' => 'Format :attribute tidak valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'date' => ':attribute bukan tanggal yang valid.',
    'before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berformat JPG atau PNG.',
    'uploaded' => ':attribute gagal diunggah. Ukuran maksimal 1 MB.',
    'current_password' => 'Kata sandi saat ini salah.',
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'file' => ':attribute maksimal :max KB.',
    ],
    'min' => [
        'string' => ':attribute minimal :min karakter.',
    ],

    'custom' => [
        'no_whatsapp' => [
            'regex' => 'Nomor WhatsApp tidak valid. Contoh: 08123456789.',
            'unique' => 'Nomor WhatsApp ini sudah terdaftar.',
        ],
        'email' => [
            'unique' => 'Email ini sudah terdaftar.',
        ],
    ],

    'attributes' => [
        'name' => 'Nama',
        'email' => 'Email',
        'no_whatsapp' => 'Nomor WhatsApp',
        'password' => 'Kata sandi',
        'current_password' => 'Kata sandi saat ini',
        'nama' => 'Nama barang',
        'kategori' => 'Kategori',
        'lokasi' => 'Lokasi',
        'tanggal_kejadian' => 'Tanggal',
        'deskripsi' => 'Ciri-ciri barang',
        'foto' => 'Foto',
        'jenis' => 'Jenis laporan',
        'pertanyaan_verifikasi' => 'Pertanyaan verifikasi',
        'jawaban_verifikasi' => 'Jawaban yang benar',
        'jawaban' => 'Jawaban',
    ],
];
