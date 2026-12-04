<?php

use App\Http\Controllers\ClaimController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ---------- Halaman publik (tanpa login) ----------
Route::get('/', [ItemController::class, 'index'])->name('home');

// Route khusus harus di ATAS route {item}, kalau tidak "cari" dianggap id
Route::get('/items/cari', [ItemController::class, 'cari'])->name('items.cari');

// ---------- Halaman yang wajib login ----------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/lapor', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('/laporan-saya', [ItemController::class, 'mine'])->name('laporan.saya');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->whereNumber('item')->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->whereNumber('item')->name('items.update');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->whereNumber('item')->name('items.destroy');
    // "Barang sudah kembali": laporan dihapus supaya database tetap ringan
    Route::delete('/items/{item}/selesai', [ItemController::class, 'selesai'])->whereNumber('item')->name('items.selesai');

    Route::post('/items/{item}/klaim', [ClaimController::class, 'store'])->whereNumber('item')->name('claims.store');
    Route::get('/klaim-masuk', [ClaimController::class, 'masuk'])->name('claims.masuk');
    Route::get('/klaim-saya', [ClaimController::class, 'saya'])->name('claims.saya');
    Route::patch('/klaim/{claim}/setujui', [ClaimController::class, 'setujui'])->whereNumber('claim')->name('claims.setujui');
    Route::patch('/klaim/{claim}/tolak', [ClaimController::class, 'tolak'])->whereNumber('claim')->name('claims.tolak');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Detail laporan boleh dilihat tanpa login (WhatsApp tetap dilindungi di controller)
Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');

require __DIR__.'/auth.php';
