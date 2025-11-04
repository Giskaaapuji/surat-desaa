<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\WargaController;
use App\Http\Controllers\Admin\PermohonanController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

// =====================
// 🏡 HALAMAN AWAL
// =====================
Route::get('/', function () {
    return view('welcome');
});

// =====================
// 🧭 DASHBOARD UMUM (redirect sesuai role)
// =====================
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if (!$user) {
        return redirect('/login');
    }

    return $user->role === 'admin'
        ? redirect()->route('admin.dashboard')
        : redirect()->route('warga.dashboard');
})->middleware('auth')->name('dashboard');

// =====================
// 👑 ROUTE ADMIN
// =====================
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // 🏠 Dashboard
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

        // 📮 Permohonan Masuk (gunakan AdminController)
Route::get('/permohonan', [AdminController::class, 'permohonan'])->name('permohonan.index');

Route::post('/permohonan/{id}/update_status', [AdminController::class, 'updateStatus'])->name('permohonan.update_status');

        // 📋 Data Surat
        Route::get('/surat', [AdminController::class, 'datasurat'])->name('surat');
        Route::get('/surat/{id}', [AdminController::class, 'detailSurat'])->name('surat.detail');
        Route::match(['post', 'patch'], '/surat/{id}/update-status', [AdminController::class, 'updateStatus'])->name('surat.update_status');

        // 🧾 Generate Surat (opsional manual)
        Route::post('/surat/generate/{id}', [AdminController::class, 'generateSurat'])->name('surat.generate');

       // ✍️ Tanda Tangan Digital
Route::get('/ttddigital', [AdminController::class, 'ttddigital'])->name('ttddigital');
Route::post('/ttddigital/upload', [AdminController::class, 'uploadTtdDigital'])->name('ttddigital.upload');
Route::post('/tanda-tangan/simpan/{id}', [AdminController::class, 'simpanTandaTangan'])->name('tanda_tangan.simpan');

        // 👤 Profil Admin
        Route::get('/profil', [AdminController::class, 'profil'])->name('profil');

      
    });

// =====================
// 👥 ROUTE WARGA
// =====================
Route::middleware(['auth', 'role:warga'])
    ->prefix('warga')
    ->name('warga.')
    ->group(function () {

        // 🏠 Dashboard
        Route::get('/dashboard', [WargaController::class, 'index'])->name('dashboard');

        Route::get('/admin/permohonan', [AdminController::class, 'permohonan'])->name('admin.permohonan');


        // ✉️ Pengajuan Surat
        Route::get('/buat-surat', [WargaController::class, 'pilihJenisSurat'])->name('buat_surat');
        Route::get('/buat-surat/{jenis}', [WargaController::class, 'buatSurat'])->name('buat_surat.jenis');
        Route::post('/surat/store', [WargaController::class, 'storeSurat'])->name('surat.store');

        // 📩 Surat Masuk & Riwayat
        // 📩 Surat Masuk
Route::get('/surat/masuk', [WargaController::class, 'suratMasuk'])->name('surat.masuk');

       Route::get('/status', [WargaController::class, 'status'])->name('status');
        Route::get('/riwayat', [WargaController::class, 'riwayat'])->name('riwayat');

        // ⚙️ Profil & Pengaturan
        Route::get('/profil', [WargaController::class, 'profil'])->name('profil');
        Route::get('/pengaturan', [WargaController::class, 'pengaturan'])->name('pengaturan');
    });

// =====================
// 🚪 LOGOUT
// =====================
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/login');
})->middleware('auth')->name('logout');

// =====================
// ⚙️ PROFIL GLOBAL
// =====================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =====================
// 🔐 AUTH ROUTE
// =====================
require __DIR__ . '/auth.php';
