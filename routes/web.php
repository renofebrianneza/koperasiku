<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AngsuranController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimpananController;
use App\Http\Controllers\TransaksiSayaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->middleware('auth');

/*
|--------------------------------------------------------------------------
| Hak akses (lihat dokumen Manajemen Akses)
|--------------------------------------------------------------------------
| admin    : seluruh sistem + manajemen user
| pengurus : operasional koperasi + laporan
| user     : hanya melihat data/transaksi miliknya sendiri
*/

// Semua pengguna yang sudah login.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Detail pinjaman: admin & pengurus melihat semua, user hanya miliknya
// (pemeriksaan kepemilikan ada di PinjamanController::pastikanBolehLihat).
// Dipasang setelah /pinjaman/create agar tidak bentrok.
Route::middleware(['auth', 'role:admin,pengurus,user'])->group(function () {
    Route::get('/pinjaman/{pinjaman}', [PinjamanController::class, 'show'])
        ->whereNumber('pinjaman')->name('pinjaman.show');
});

// Area user: transaksi milik sendiri.
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/transaksi-saya', [TransaksiSayaController::class, 'index'])->name('transaksi.saya');
});

// Admin dan Pengurus: operasional koperasi.
Route::middleware(['auth', 'role:admin,pengurus'])->group(function () {
    // Anggota
    Route::resource('anggota', AnggotaController::class)->except(['show'])
        ->parameters(['anggota' => 'anggota']);

    // Simpanan
    Route::get('/simpanan', [SimpananController::class, 'index'])->name('simpanan.index');
    Route::get('/simpanan/{simpanan}/edit', [SimpananController::class, 'edit'])
        ->whereNumber('simpanan')->name('simpanan.edit');
    Route::put('/simpanan/{simpanan}', [SimpananController::class, 'update'])
        ->whereNumber('simpanan')->name('simpanan.update');
    Route::delete('/simpanan/{simpanan}', [SimpananController::class, 'destroy'])
        ->whereNumber('simpanan')->name('simpanan.destroy');

    // Pinjaman (catatan: /pinjaman/create harus sebelum /pinjaman/{pinjaman})
    Route::get('/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
    Route::get('/pinjaman/create', [PinjamanController::class, 'create'])->name('pinjaman.create');
    Route::post('/pinjaman', [PinjamanController::class, 'store'])->name('pinjaman.store');
    Route::get('/pinjaman/{pinjaman}/edit', [PinjamanController::class, 'edit'])
        ->whereNumber('pinjaman')->name('pinjaman.edit');
    Route::put('/pinjaman/{pinjaman}', [PinjamanController::class, 'update'])
        ->whereNumber('pinjaman')->name('pinjaman.update');
    Route::delete('/pinjaman/{pinjaman}', [PinjamanController::class, 'destroy'])
        ->whereNumber('pinjaman')->name('pinjaman.destroy');

    // Persetujuan, pencairan dana, dan pembayaran angsuran
    Route::post('/pinjaman/{pinjaman}/setujui', [PinjamanController::class, 'approve'])->name('pinjaman.approve');
    Route::post('/pinjaman/{pinjaman}/tolak', [PinjamanController::class, 'reject'])->name('pinjaman.reject');
    Route::post('/pinjaman/{pinjaman}/cairkan', [PinjamanController::class, 'cairkan'])->name('pinjaman.cairkan');
    Route::post('/pinjaman/{pinjaman}/angsuran/{angsuran}/bayar', [PinjamanController::class, 'bayar'])->name('pinjaman.bayar');

    // Angsuran
    Route::get('/angsuran', [AngsuranController::class, 'index'])->name('angsuran.index');
    Route::get('/angsuran/{angsuran}/edit', [AngsuranController::class, 'edit'])
        ->whereNumber('angsuran')->name('angsuran.edit');
    Route::put('/angsuran/{angsuran}', [AngsuranController::class, 'update'])
        ->whereNumber('angsuran')->name('angsuran.update');
    Route::delete('/angsuran/{angsuran}', [AngsuranController::class, 'destroy'])
        ->whereNumber('angsuran')->name('angsuran.destroy');

    // Laporan (tampil, PDF, Excel)
    Route::prefix('laporan')->name('laporan.')->controller(LaporanController::class)->group(function () {
        Route::get('/pinjaman', 'pinjaman')->name('pinjaman');
        Route::get('/simpanan', 'simpanan')->name('simpanan');
        Route::get('/angsuran', 'angsuran')->name('angsuran');

        Route::get('/pinjaman/pdf', 'pinjamanPdf')->name('pinjaman.pdf');
        Route::get('/simpanan/pdf', 'simpananPdf')->name('simpanan.pdf');
        Route::get('/angsuran/pdf', 'angsuranPdf')->name('angsuran.pdf');

        Route::get('/pinjaman/excel', 'pinjamanExcel')->name('pinjaman.excel');
        Route::get('/simpanan/excel', 'simpananExcel')->name('simpanan.excel');
        Route::get('/angsuran/excel', 'angsuranExcel')->name('angsuran.excel');
    });
});

// Admin saja.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('users', UserController::class);
});

require __DIR__.'/auth.php';
