<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForcePasswordChangeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportPhotoController;
use App\Http\Controllers\StafMasterController;
use App\Http\Controllers\StafReportController;
use App\Http\Controllers\TeknisiTaskController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'welcome'])->name('home');

Route::get('/dashboard', function () {
    $user = Auth::user();

    return match ($user->peran) {
        User::ROLE_STAF => redirect()->route('staf.dashboard'),
        User::ROLE_TEKNISI => redirect()->route('teknisi.tasks.index'),
        default => redirect()->route('mahasiswa.home'),
    };
})->middleware(['auth', 'active'])->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/ganti-password-wajib', [ForcePasswordChangeController::class, 'show'])->name('password.force.show');
    Route::post('/ganti-password-wajib', [ForcePasswordChangeController::class, 'update'])->name('password.force.update');

    Route::get('/laporan/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('/laporan/{report}/komentar', [ReportController::class, 'comment'])->name('reports.comment');
    Route::get('/foto/{photo}', [ReportPhotoController::class, 'show'])->name('photos.show');

    Route::get('/notifikasi/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/beranda', [DashboardController::class, 'mahasiswaHome'])->name('home');
    Route::get('/lapor', [ReportController::class, 'create'])->name('reports.create');
    Route::get('/lapor/serupa', [ReportController::class, 'similar'])->name('reports.similar');
    Route::post('/lapor', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan/{report}/reopen', [ReportController::class, 'reopen'])->name('reports.reopen');
    Route::post('/laporan/{report}/rating', [ReportController::class, 'rate'])->name('reports.rate');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
});

Route::middleware(['auth', 'role:staf'])->prefix('staf')->name('staf.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'stafDashboard'])->name('dashboard');
    Route::get('/antrean', [StafReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan/{report}/tugaskan', [StafReportController::class, 'assign'])->name('reports.assign');
    Route::post('/laporan/{report}/tolak', [StafReportController::class, 'reject'])->name('reports.reject');

    Route::get('/pengguna', [StafMasterController::class, 'users'])->name('users.index');
    Route::post('/pengguna', [StafMasterController::class, 'storeUser'])->name('users.store');
    Route::patch('/pengguna/{user}/toggle', [StafMasterController::class, 'toggleUser'])->name('users.toggle');
    Route::post('/pengguna/{user}/reset-password', [StafMasterController::class, 'resetPassword'])->name('users.reset-password');

    Route::get('/lokasi', [StafMasterController::class, 'locations'])->name('locations.index');
    Route::post('/lokasi', [StafMasterController::class, 'storeLocation'])->name('locations.store');
    Route::patch('/lokasi/{location}/toggle', [StafMasterController::class, 'toggleLocation'])->name('locations.toggle');

    Route::get('/kategori', [StafMasterController::class, 'categories'])->name('categories.index');
    Route::post('/kategori', [StafMasterController::class, 'storeCategory'])->name('categories.store');
    Route::patch('/kategori/{category}/toggle', [StafMasterController::class, 'toggleCategory'])->name('categories.toggle');

    Route::get('/sla', [StafMasterController::class, 'sla'])->name('sla.index');
    Route::put('/sla', [StafMasterController::class, 'updateSla'])->name('sla.update');
});

Route::middleware(['auth', 'role:teknisi'])->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::get('/tugas', [DashboardController::class, 'teknisiTasks'])->name('tasks.index');
    Route::post('/laporan/{report}/proses', [TeknisiTaskController::class, 'process'])->name('reports.process');
    Route::post('/laporan/{report}/selesai', [TeknisiTaskController::class, 'complete'])->name('reports.complete');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
});

require __DIR__.'/auth.php';
