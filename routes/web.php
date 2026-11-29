<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\ProfilSekolahController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\SekolahPublikController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Profil sekolah
Route::get('sekolah/{sekolah}/profil',
    [ProfilSekolahController::class, 'edit'])->name('sekolah.profil.edit');
Route::put('sekolah/{sekolah}/profil',
    [ProfilSekolahController::class, 'update'])->name('sekolah.profil.update');

// Publik
Route::controller(PetaController::class)->group(function () {
    Route::get('/', 'index')->name('peta.index');
    Route::get('/pencarian', 'cari')->name('peta.cari');
    Route::get('/klaster', 'klaster')->name('peta.klaster');
    Route::get('/peta-panas', 'panas')->name('peta.panas');
    Route::get('/wilayah', 'wilayah')->name('peta.wilayah');
    Route::get('/rute', 'rute')->name('peta.rute');
    Route::get('/cek-alamat', 'alamat')->name('peta.alamat');
    Route::get('/data/sekolah', 'geojson')->name('peta.data');
    Route::get('/data/wilayah', 'geojsonWilayah')->name('peta.data.wilayah');
    Route::get('/gabungan', 'gabungan')->name('peta.gabungan');
    Route::get('/batas-kecamatan', 'batas')->name('peta.batas');
    Route::get('/peta-dinamis', 'dinamis')->name('peta.dinamis');
    Route::get('/data/sekolah-sekitar', 'sekitar')->name('peta.sekitar');
});

// Pemeriksaan kesehatan aplikasi dan koneksi database (uji pasca-deploy)
Route::get('/health', function () {
    try {
        DB::select('select 1');

        return response()->json([
            'status' => 'ok',
            'database' => 'ok',
            'waktu' => now()->toIso8601String(),
        ]);
    } catch (\Throwable $e) {
        report($e);

        return response()->json([
            'status' => 'error',
            'database' => 'gagal',
        ], 503);
    }
})->name('health');

Route::get('/sekolah/{sekolah:npsn}', [SekolahPublikController::class, 'show'])
    ->name('sekolah.show');

// Tamu
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
});

// Pengguna yang sudah login dan akun aktif
Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
    Route::get('/dashboard', DashboardController::class)
        ->name('dashboard');

    // Admin dan Dinas: melihat log aktivitas
    Route::middleware('role:admin,dinas')
        ->get('/log-aktivitas', [ActivityLogController::class, 'index'])
        ->name('log.index');

    // Ubah kata sandi pengguna
    Route::get('/password/edit', [PasswordController::class, 'edit'])
        ->name('password.edit');
    Route::put('/password/update', [PasswordController::class, 'update'])
        ->name('password.update');

    // Dinas: daftar, tambah, dan hapus sekolah
    Route::middleware('role:dinas')->prefix('dinas')->name('dinas.')
        ->group(function () {
            Route::resource('sekolah', SekolahController::class)
                ->only(['index', 'create', 'store', 'destroy']);
        });

    // Admin: kelola pengguna
    Route::middleware('role:admin')->prefix('admin')->name('admin.')
        ->group(function () {
            Route::resource('users', UserController::class)->except('show');
            Route::patch('users/{user}/aktif', [UserController::class, 'toggleAktif'])
                ->name('users.aktif');
        });

    // Dinas dan Sekolah: ubah data (dibatasi Policy)
    Route::middleware('role:dinas,sekolah')->group(function () {
        Route::get('sekolah/{sekolah}/edit', [SekolahController::class, 'edit'])
            ->name('sekolah.edit');
        Route::put('sekolah/{sekolah}', [SekolahController::class, 'update'])
            ->name('sekolah.update');
    });
});