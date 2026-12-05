<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminModuleController;
use App\Http\Controllers\Admin\AdminImportController;
use App\Http\Controllers\LandingPageController;
use App\Http\Middleware\VeeproDatabaseAvailable;

Route::get('/', LandingPageController::class)->withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    VerifyCsrfToken::class,
]);

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware([VeeproDatabaseAvailable::class, 'throttle:admin-login'])->name('admin.login.submit');
Route::middleware([VeeproDatabaseAvailable::class, 'auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/account-settings', [AdminAuthController::class, 'accountSettings'])->name('account-settings');
    Route::put('/account-settings', [AdminAuthController::class, 'updateAccountSettings'])->name('account-settings.update');
    Route::get('/module/users', [AdminModuleController::class, 'users'])->name('module.users');
    Route::get('/module/usage-analytics/export', [AdminModuleController::class, 'usageExport'])->name('module.usage-export');
    Route::post('/module/general-settings/save', [AdminModuleController::class, 'saveGeneralSettings'])->name('module.general-settings.save');
    Route::post('/module/appearance/save', [AdminModuleController::class, 'saveAppearanceSettings'])->name('module.appearance.save');
    Route::post('/module/email-smtp/save', [AdminModuleController::class, 'saveSmtpSettings'])->name('module.smtp-save');
    Route::get('/module/import-history', [AdminImportController::class, 'history'])->name('module.import-history');
    Route::get('/module/import-history/{id}/errors', [AdminImportController::class, 'errors'])->name('module.import-errors');
    Route::get('/module/{module}/import/template/{format}', [AdminImportController::class, 'template'])->name('module.import-template');
    Route::post('/module/{module}/import/preview', [AdminImportController::class, 'preview'])->name('module.import-preview');
    Route::post('/module/{module}/import/commit', [AdminImportController::class, 'commit'])->name('module.import-commit');
    Route::get('/module/{module}', [AdminModuleController::class, 'show'])->name('module');
    Route::post('/module/integrations/stripe-test', [AdminModuleController::class, 'testStripe'])->name('module.stripe-test');
    Route::post('/module/backups-restore/create', [AdminModuleController::class, 'createBackup'])->name('module.backup-create');
    Route::delete('/module/backups-restore/{name}', [AdminModuleController::class, 'deleteBackup'])->name('module.backup-delete');
    Route::post('/module/{module}', [AdminModuleController::class, 'store'])->name('module.store');
    Route::put('/module/{module}/{id}', [AdminModuleController::class, 'update'])->name('module.update');
    Route::delete('/module/{module}/{id}', [AdminModuleController::class, 'destroy'])->name('module.destroy');
    Route::post('/module/{module}/bulk-delete', [AdminModuleController::class, 'bulkDelete'])->name('module.bulk-delete');
    Route::post('/module/{module}/bulk-status', [AdminModuleController::class, 'bulkStatus'])->name('module.bulk-status');
    Route::post('/module/packages/{id}/duplicate', [AdminModuleController::class, 'duplicatePackage'])->name('module.package-duplicate');
    Route::post('/module/packages/{id}/active', [AdminModuleController::class, 'setPackageActive'])->name('module.package-active');
    Route::post('/module/roles-permissions/{id}/permissions', [AdminModuleController::class, 'saveRolePermissions'])->name('module.permissions');
    Route::post('/module/support-tickets/{id}/messages', [AdminModuleController::class, 'addTicketMessage'])->name('module.ticket-message');
    Route::post('/module/user-feedback/{id}/status', [AdminModuleController::class, 'updateFeedback'])->name('module.feedback-status');
    Route::post('/module/subscriptions/{id}/cancel', [AdminModuleController::class, 'cancelSubscription'])->name('module.subscription-cancel');
    Route::post('/module/subscriptions/{id}/change', [AdminModuleController::class, 'changeSubscription'])->name('module.subscription-change');
    Route::post('/module/subscriptions/{id}/resume', [AdminModuleController::class, 'resumeSubscription'])->name('module.subscription-resume');
    Route::post('/module/email-smtp/test-connection', [AdminModuleController::class, 'testSmtp'])->name('module.smtp-test');
    Route::post('/module/email-smtp/send-test', [AdminModuleController::class, 'sendSmtpTest'])->name('module.smtp-send-test');
    Route::post('/module/email-templates/{id}/restore', [AdminModuleController::class, 'restoreEmailTemplate'])->name('module.email-template-restore');
    Route::post('/module/email-templates/{id}/send-test', [AdminModuleController::class, 'sendEmailTemplateTest'])->name('module.email-template-test');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
});
