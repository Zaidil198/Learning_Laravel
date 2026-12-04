<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\JadwalKuliahController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KrsController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/registrasi', [PendaftaranController::class, 'start'])->name('registrasi.start');
    Route::get('/registrasi/step/{step}', [PendaftaranController::class, 'show'])
        ->whereNumber('step')
        ->name('registrasi.step');
    Route::post('/registrasi/step/{step}', [PendaftaranController::class, 'store'])
        ->whereNumber('step')
        ->name('registrasi.store');
    Route::get('/registrasi/sukses', [PendaftaranController::class, 'success'])->name('registrasi.sukses');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::middleware('permission:menu-mahasiswa')->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('mahasiswa/export/pdf', [MahasiswaController::class, 'exportPdf'])->name('mahasiswa.export-pdf');
            Route::get('mahasiswa/export/excel', [MahasiswaController::class, 'exportExcel'])->name('mahasiswa.export-excel');
            Route::get('mahasiswa/{mahasiswa}/kartu', [MahasiswaController::class, 'kartu'])->name('mahasiswa.kartu');
            Route::get('mahasiswa/{mahasiswa}/jadwal', [MahasiswaController::class, 'mahasiswaJadwal'])->name('mahasiswa.jadwal');
        });

        Route::resource('mahasiswa', MahasiswaController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('mahasiswa', MahasiswaController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-dosen')->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('dosen/export/pdf', [DosenController::class, 'exportPdf'])->name('dosen.export-pdf');
            Route::get('dosen/export/excel', [DosenController::class, 'exportExcel'])->name('dosen.export-excel');
        });

        Route::resource('dosen', DosenController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('dosen', DosenController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-mata-kuliah')->group(function () {
        Route::resource('mata-kuliah', MataKuliahController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('mata-kuliah', MataKuliahController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-ruangan')->group(function () {
        Route::resource('ruangan', RuanganController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('ruangan', RuanganController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-kelas')->group(function () {
        Route::resource('kelas', KelasController::class)->except(['index', 'show'])->middleware('role:admin')->parameters([
            'kelas' => 'kls',
        ]);
        Route::resource('kelas', KelasController::class)->only(['index', 'show'])->parameters([
            'kelas' => 'kls',
        ]);
    });

    Route::middleware('permission:menu-jadwal-kuliah')->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('jadwal-kuliah/export/pdf', [JadwalKuliahController::class, 'exportPdf'])->name('jadwal-kuliah.export-pdf');
            Route::get('jadwal-kuliah/export/excel', [JadwalKuliahController::class, 'exportExcel'])->name('jadwal-kuliah.export-excel');
        });

        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-krs')->group(function () {
        Route::get('krs', [KrsController::class, 'index'])->name('krs.index');
        Route::get('krs/cetak', [KrsController::class, 'cetak'])->name('krs.cetak');
        Route::post('krs', [KrsController::class, 'store'])->name('krs.store');
        Route::delete('krs', [KrsController::class, 'clear'])->name('krs.clear');
        Route::post('krs/set-sks', [KrsController::class, 'setMaxSks'])->name('krs.setMaxSks');
        Route::post('krs/duplikat', [KrsController::class, 'duplicateLastSemester'])->name('krs.duplicate');
        Route::post('krs/{mataKuliah}', [KrsController::class, 'add'])->name('krs.add');
        Route::delete('krs/{mataKuliah}', [KrsController::class, 'remove'])->name('krs.remove');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('role', RoleController::class)->except('show');
        Route::resource('pengguna', UserController::class)->except('show');
    });
});