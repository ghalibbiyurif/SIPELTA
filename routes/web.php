<?php

use App\Http\Controllers\ConfiscatedItemController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SupabaseSessionController;
use App\Http\Controllers\ViolationReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'login']);
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::post('/auth/session', [SupabaseSessionController::class, 'store'])->name('supabase.session.store');
Route::post('/logout', [SupabaseSessionController::class, 'destroy'])->name('logout');

Route::middleware('supabase.auth')->group(function () {
    Route::get('/admin', [PageController::class, 'adminDashboard'])
        ->middleware('supabase.role:admin')
        ->name('admin.dashboard');
    Route::get('/admin/tren-pelanggaran', [PageController::class, 'adminViolationTrends'])
        ->middleware('supabase.role:admin')
        ->name('admin.trends');

    Route::get('/guru', [PageController::class, 'guruDashboard'])
        ->middleware('supabase.role:admin,guru')
        ->name('guru.dashboard');
    Route::get('/guru/{page}', [PageController::class, 'guruPage'])
        ->whereIn('page', ['catat-keterlambatan', 'periksa-barang', 'verifikasi-laporan', 'riwayat-pelanggaran'])
        ->middleware('supabase.role:admin,guru')
        ->name('guru.page');

    Route::get('/osis', [PageController::class, 'osisDashboard'])
        ->middleware('supabase.role:osis')
        ->name('osis.dashboard');

    Route::get('/data-master', [PageController::class, 'dataMaster'])
        ->middleware('supabase.role:admin')
        ->name('data-master');

    Route::middleware('supabase.role:admin')->group(function () {
        Route::get('/data-master/siswa/tambah', [StudentController::class, 'create'])->name('students.create');
        Route::post('/data-master/siswa', [StudentController::class, 'store'])->name('students.store');
        Route::get('/data-master/siswa/{student}/ubah', [StudentController::class, 'edit'])->whereNumber('student')->name('students.edit');
        Route::put('/data-master/siswa/{student}', [StudentController::class, 'update'])->whereNumber('student')->name('students.update');
        Route::delete('/data-master/siswa/{student}', [StudentController::class, 'destroy'])->whereNumber('student')->name('students.destroy');
        Route::get('/data-master/template-siswa', [StudentController::class, 'template'])->name('students.template');
        Route::post('/data-master/impor-siswa', [StudentController::class, 'import'])->name('students.import');
        Route::get('/data-master/{entity}/buat', [MasterDataController::class, 'create'])
            ->whereIn('entity', ['users', 'classes', 'categories'])
            ->name('master-data.create');
        Route::get('/data-master/{entity}/{id}/ubah', [MasterDataController::class, 'edit'])
            ->whereIn('entity', ['users', 'classes', 'categories'])
            ->name('master-data.edit');
        Route::post('/data-master/{entity}', [MasterDataController::class, 'store'])
            ->whereIn('entity', ['users', 'classes', 'categories'])
            ->name('master-data.store');
        Route::put('/data-master/{entity}/{id}', [MasterDataController::class, 'update'])
            ->whereIn('entity', ['users', 'classes', 'categories'])
            ->name('master-data.update');
        Route::delete('/data-master/{entity}/{id}', [MasterDataController::class, 'destroy'])
            ->whereIn('entity', ['users', 'classes', 'categories'])
            ->name('master-data.destroy');
    });

    Route::middleware('supabase.role:admin,guru')->group(function () {
        Route::post('/laporan', [ViolationReportController::class, 'store'])->name('reports.store');
        Route::post('/barang-sitaan', [ConfiscatedItemController::class, 'store'])->name('confiscated-items.store');
        Route::get('/laporan/export', [ViolationReportController::class, 'export'])->name('reports.export');
        Route::patch('/laporan/{report}/verifikasi', [ViolationReportController::class, 'verify'])->whereNumber('report')->name('reports.verify');
        Route::patch('/barang-sitaan/{item}/kembali', [ConfiscatedItemController::class, 'returnItem'])->whereNumber('item')->name('confiscated-items.return');
    });

    Route::middleware('supabase.role:osis')->group(function () {
        Route::post('/osis/inspeksi', [InspectionController::class, 'store'])->name('inspections.store');
        Route::put('/osis/inspeksi/{inspection}', [InspectionController::class, 'update'])->whereNumber('inspection')->name('inspections.update');
    });

    Route::get('/bukti-inspeksi/{evidence}', [InspectionController::class, 'evidence'])
        ->whereNumber('evidence')
        ->name('inspection-evidence.show');
});
