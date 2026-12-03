<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminModuleController;

Route::get('/', function () {
    $storeUrl = null;
    try {
        $storeUrl = DB::table('GlobalSetting')->where('key', 'chromeWebStoreUrl')->value('value');
        $decoded = json_decode((string) $storeUrl, true);
        $storeUrl = is_string($decoded) ? $decoded : $storeUrl;
    } catch (Throwable) {
        // Keep the landing page available while the database is unavailable.
    }
    return view('welcome', ['storeUrl' => $storeUrl]);
});

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/module/{module}', [AdminModuleController::class, 'show'])->name('module');
    Route::post('/module/{module}', [AdminModuleController::class, 'store'])->name('module.store');
    Route::put('/module/{module}/{id}', [AdminModuleController::class, 'update'])->name('module.update');
    Route::delete('/module/{module}/{id}', [AdminModuleController::class, 'destroy'])->name('module.destroy');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
});
