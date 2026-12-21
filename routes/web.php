<?php

use App\Http\Controllers\Admin\ArsipController as AdminArsipController;
use App\Http\Controllers\Admin\KlaimController as AdminKlaimController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\LogAksesController as AdminLogAksesController;
use App\Http\Controllers\Admin\MasalahController as AdminMasalahController;
use App\Http\Controllers\Admin\PenggunaController as AdminPenggunaController;
use App\Http\Controllers\Admin\StatistikController as AdminStatistikController;
use App\Http\Controllers\Admin\VerifikasiController as AdminVerifikasiController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VerifikasiIdentitasController;
use Illuminate\Support\Facades\Route;

// ---------- Halaman publik (tanpa login) ----------
Route::get('/', [ItemController::class, 'index'])->name('home');

// Route khusus harus di ATAS route {item}, kalau tidak "cari" dianggap id
Route::get('/items/cari', [ItemController::class, 'cari'])->name('items.cari');

// ---------- Halaman yang wajib login ----------
Route::middleware('auth')->group(function () {
    Route::get('/lapor', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('/laporan-saya', [ItemController::class, 'mine'])->name('laporan.saya');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->whereNumber('item')->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->whereNumber('item')->name('items.update');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->whereNumber('item')->name('items.destroy');

    // "Barang sudah kembali": status selesai + arsip, bukan dihapus
    Route::post('/items/{item}/selesai', [ItemController::class, 'selesai'])->whereNumber('item')->name('items.selesai');
    // Penemu melaporkan masalah pada laporan selesai (maksimal 30 hari)
    Route::post('/items/{item}/masalah', [ItemController::class, 'laporkanMasalah'])->whereNumber('item')->name('items.masalah');

    Route::post('/items/{item}/klaim', [ClaimController::class, 'store'])->whereNumber('item')->name('claims.store');
    // Foto bukti serah terima privat: hanya admin dan pemilik laporan
    Route::get('/items/{item}/foto-bukti', [ItemController::class, 'fotoBukti'])->whereNumber('item')->name('items.foto-bukti');
    Route::get('/klaim-masuk', [ClaimController::class, 'masuk'])->name('claims.masuk');
    Route::get('/klaim-saya', [ClaimController::class, 'saya'])->name('claims.saya');
    Route::patch('/klaim/{claim}/setujui', [ClaimController::class, 'setujui'])->whereNumber('claim')->name('claims.setujui');
    Route::patch('/klaim/{claim}/tolak', [ClaimController::class, 'tolak'])->whereNumber('claim')->name('claims.tolak');
    Route::patch('/klaim/{claim}/batalkan', [ClaimController::class, 'batalkan'])->whereNumber('claim')->name('claims.batalkan');

    // Verifikasi identitas pengklaim (hanya lewat kamera)
    Route::get('/klaim/{claim}/verifikasi', [VerifikasiIdentitasController::class, 'create'])->whereNumber('claim')->name('verifikasi.create');
    Route::post('/klaim/{claim}/verifikasi', [VerifikasiIdentitasController::class, 'store'])->whereNumber('claim')->name('verifikasi.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---------- Halaman admin ----------
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.statistik'))->name('index');

        Route::get('/statistik', AdminStatistikController::class)->name('statistik');

        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/export', [AdminLaporanController::class, 'export'])->name('laporan.export');
        Route::delete('/laporan/{item}', [AdminLaporanController::class, 'destroy'])->whereNumber('item')->name('laporan.destroy');

        Route::get('/klaim', [AdminKlaimController::class, 'index'])->name('klaim');
        Route::get('/klaim/export', [AdminKlaimController::class, 'export'])->name('klaim.export');

        Route::get('/arsip', [AdminArsipController::class, 'index'])->name('arsip');
        Route::get('/arsip/export', [AdminArsipController::class, 'export'])->name('arsip.export');

        Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('pengguna');
        Route::patch('/pengguna/{user}/aktif', [AdminPenggunaController::class, 'toggle'])->whereNumber('user')->name('pengguna.aktif');
        Route::delete('/pengguna/{user}', [AdminPenggunaController::class, 'destroy'])->whereNumber('user')->name('pengguna.destroy');

        Route::get('/verifikasi', [AdminVerifikasiController::class, 'index'])->name('verifikasi');
        Route::delete('/verifikasi/hapus-identitas', [AdminVerifikasiController::class, 'hapusIdentitasMassal'])->name('verifikasi.hapusIdentitasMassal');
        Route::get('/verifikasi/{verifikasi}', [AdminVerifikasiController::class, 'show'])->whereNumber('verifikasi')->name('verifikasi.show');
        Route::delete('/verifikasi/{verifikasi}/hapus-identitas', [AdminVerifikasiController::class, 'hapusIdentitas'])->whereNumber('verifikasi')->name('verifikasi.hapusIdentitas');
        Route::patch('/verifikasi/{verifikasi}', [AdminVerifikasiController::class, 'putuskan'])->whereNumber('verifikasi')->name('verifikasi.putuskan');
        Route::patch('/verifikasi/{verifikasi}/tandai', [AdminVerifikasiController::class, 'tandai'])->whereNumber('verifikasi')->name('verifikasi.tandai');
        Route::patch('/verifikasi/{verifikasi}/hapus-tanda', [AdminVerifikasiController::class, 'hapusTanda'])->whereNumber('verifikasi')->name('verifikasi.hapusTanda');
        Route::get('/verifikasi/{verifikasi}/berkas/{jenis}', [AdminVerifikasiController::class, 'berkas'])
            ->whereNumber('verifikasi')
            ->whereIn('jenis', ['kartu', 'selfie'])
            ->name('verifikasi.berkas');

        Route::get('/masalah', [AdminMasalahController::class, 'index'])->name('masalah');
        Route::get('/masalah/{masalah}/bukti/{index}', [AdminMasalahController::class, 'bukti'])
            ->whereNumber('masalah')
            ->whereNumber('index')
            ->name('masalah.bukti');
        Route::patch('/masalah/{masalah}/hubungkan', [AdminMasalahController::class, 'hubungkan'])->whereNumber('masalah')->name('masalah.hubungkan');
        Route::patch('/masalah/{masalah}/cabut', [AdminMasalahController::class, 'cabut'])->whereNumber('masalah')->name('masalah.cabut');
        Route::get('/masalah/{masalah}', [AdminMasalahController::class, 'show'])->whereNumber('masalah')->name('masalah.show');
        Route::patch('/masalah/{masalah}', [AdminMasalahController::class, 'update'])->whereNumber('masalah')->name('masalah.update');
        Route::delete('/masalah/{masalah}', [AdminMasalahController::class, 'destroy'])->whereNumber('masalah')->name('masalah.destroy');

        Route::get('/log-akses', [AdminLogAksesController::class, 'index'])->name('log');
    });

// Detail laporan boleh dilihat tanpa login (WhatsApp tetap dilindungi di controller)
Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');

require __DIR__.'/auth.php';
