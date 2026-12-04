<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\ConfigController;
use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\EmailController;
use App\Http\Middleware\VeeproDatabaseAvailable;

Route::get('/v1/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'veepro-laravel',
    'timestamp' => now()->toISOString(),
]));

Route::get('/v1/health/database', function () {
    try {
        DB::select('SELECT 1');
        return response()->json(['status' => 'ok']);
    } catch (Throwable) {
        return response()->json(['status' => 'unavailable', 'dependency' => 'database'], 503);
    }
});

Route::prefix('v1')->group(function (): void {
    // Check MySQL before the database-backed API throttle can touch the cache.
    Route::middleware([VeeproDatabaseAvailable::class, 'throttle:api'])->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/guest', [AuthController::class, 'guest']);
        Route::post('/auth/refresh', [AuthController::class, 'refresh']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
        Route::post('/auth/verify-email', [AuthController::class, 'verifyEmail']);
        Route::get('/packages', [CatalogController::class, 'packages']);
        Route::get('/countries', [CatalogController::class, 'countries']);
        Route::get('/regions', [CatalogController::class, 'regions']);
        Route::get('/locations', [CatalogController::class, 'locations']);
        Route::get('/config/public', [ConfigController::class, 'getPublic']);
        Route::get('/features', [ConfigController::class, 'features']);
        Route::get('/campaigns/active', [ConfigController::class, 'campaigns']);
        Route::get('/notifications', [ConfigController::class, 'notifications']);
        Route::post('/support-tickets', [ConfigController::class, 'supportTicket']);
        Route::post('/campaigns/events', [ConfigController::class, 'campaignEvent']);
        Route::post('/feedback', [ConfigController::class, 'feedback']);
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('/auth/checkout', [PaymentController::class, 'checkout']);
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::post('/auth/me', [AuthController::class, 'me']);
            Route::get('/auth/notifications/unread-count', [AuthController::class, 'unreadNotifications']);
            Route::get('/auth/notifications', [AuthController::class, 'notifications']);
            Route::post('/auth/notifications/read', [AuthController::class, 'markNotificationRead']);
            Route::get('/auth/favorites', [AuthController::class, 'favorites']);
            Route::post('/auth/favorites', [AuthController::class, 'addFavorite']);
            Route::delete('/auth/favorites/{locationId}', [AuthController::class, 'removeFavorite']);
            Route::get('/auth/usage', [AuthController::class, 'usage']);
            Route::get('/auth/connection', [AuthController::class, 'connectionStatus']);
            Route::post('/auth/connection/connect', [AuthController::class, 'connect']);
            Route::post('/auth/connection/disconnect', [AuthController::class, 'disconnectConnection']);
            Route::get('/auth/entitlements', [AuthController::class, 'entitlements']);
            Route::get('/auth/invoices', [AuthController::class, 'invoices']);
            Route::get('/auth/invoices/{id}/receipt', [AuthController::class, 'invoiceReceipt']);
            Route::post('/auth/subscription/cancel', [AuthController::class, 'cancelSubscription']);
            Route::post('/auth/subscription/change', [AuthController::class, 'changeSubscription']);
            Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
            Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
            Route::get('/auth/sessions', [AuthController::class, 'sessions']);
            Route::post('/auth/sessions/{id}/revoke', [AuthController::class, 'revokeSession']);
            Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
            Route::post('/auth/delete-account', [AuthController::class, 'deleteAccount']);
            Route::post('/auth/resend-verification', [AuthController::class, 'resendVerification']);
            // These mutations intentionally retain the original top-level
            // catalog paths used by the existing admin client.
            Route::middleware('admin')->group(function (): void {
                Route::post('/packages', [CatalogController::class, 'createPackage']);
                Route::put('/packages/{id}', [CatalogController::class, 'updatePackage']);
                Route::delete('/packages/{id}', [CatalogController::class, 'archivePackage']);
                Route::post('/packages/{id}/duplicate', [CatalogController::class, 'duplicatePackage']);
                Route::post('/packages/{id}/activate', fn (string $id, CatalogController $controller) => $controller->setPackageActive($id, true));
                Route::post('/packages/{id}/deactivate', fn (string $id, CatalogController $controller) => $controller->setPackageActive($id, false));
                Route::post('/locations', [CatalogController::class, 'createLocation']);
                Route::put('/locations/{id}', [CatalogController::class, 'updateLocation']);
                Route::delete('/locations/{id}', [CatalogController::class, 'archiveLocation']);
            });
            Route::middleware('admin')->prefix('admin')->group(function (): void {
                Route::get('/locations', [CatalogController::class, 'adminLocations']);
                Route::post('/packages', [CatalogController::class, 'createPackage']);
                Route::put('/packages/{id}', [CatalogController::class, 'updatePackage']);
                Route::delete('/packages/{id}', [CatalogController::class, 'archivePackage']);
                Route::post('/locations', [CatalogController::class, 'createLocation']);
                Route::put('/locations/{id}', [CatalogController::class, 'updateLocation']);
                Route::delete('/locations/{id}', [CatalogController::class, 'deleteLocation'])->name('admin.locations.delete');
                Route::get('/dashboard', [AdminController::class, 'dashboard']);
                Route::get('/health', [AdminController::class, 'serviceHealth']);
                Route::get('/usage', [AdminController::class, 'usage']);
                Route::get('/settings', [AdminController::class, 'settings']);
                Route::post('/settings', [AdminController::class, 'saveSetting']);
                Route::post('/settings/batch', [AdminController::class, 'saveSettingsBatch']);
                Route::post('/settings/stripe/test', [AdminController::class, 'stripeTest']);
                Route::get('/infrastructure', [AdminController::class, 'infrastructure']);
                Route::get('/backups', [AdminController::class, 'backups']);
                Route::post('/backups', [AdminController::class, 'createBackup']);
                Route::delete('/backups/{name}', [AdminController::class, 'deleteBackup']);
                Route::get('/feedback', [AdminController::class, 'feedbackIndex']);
                Route::put('/feedback/{id}', [AdminController::class, 'updateFeedback']);
                Route::post('/subscriptions/{id}/change', [AdminController::class, 'changeAdminSubscription']);
                Route::post('/subscriptions/{id}/cancel', [AdminController::class, 'cancelAdminSubscription']);
                Route::post('/subscriptions/{id}/resume', [AdminController::class, 'resumeAdminSubscription']);
                foreach (['features', 'notifications', 'campaigns', 'popup-templates', 'coupons', 'support-tickets', 'email-templates', 'roles', 'permissions', 'proxy-servers', 'users', 'admin-users'] as $resource) {
                    Route::post('/'.$resource, [AdminController::class, 'store']);
                    Route::put('/'.$resource.'/{id}', [AdminController::class, 'update']);
                    Route::delete('/'.$resource.'/{id}', [AdminController::class, 'destroy']);
                }
                Route::post('/email/test-connection', [EmailController::class, 'testConnection']);
                Route::post('/email/send-test', [EmailController::class, 'sendTest']);
                Route::post('/email-templates/{id}/restore', [EmailController::class, 'restoreTemplate']);
                Route::post('/email-templates/{id}/preview', [EmailController::class, 'previewTemplate']);
                Route::post('/email-templates/{id}/send-test', [EmailController::class, 'sendTemplateTest']);
                Route::get('/campaigns/{id}/analytics', [AdminController::class, 'campaignAnalytics']);
                Route::post('/popup-templates/{id}/duplicate', fn (string $id, AdminController $controller) => $controller->duplicate('popup-templates', $id));
                Route::post('/popup-templates/{id}/activate', fn (string $id, AdminController $controller) => $controller->toggle('popup-templates', $id, true));
                Route::post('/popup-templates/{id}/deactivate', fn (string $id, AdminController $controller) => $controller->toggle('popup-templates', $id, false));
                Route::put('/roles/{id}/permissions', [AdminController::class, 'rolePermissions']);
                Route::post('/support-tickets/{id}/messages', [AdminController::class, 'ticketMessages']);
                foreach (['users', 'admin-users', 'guest-accounts', 'devices', 'subscriptions', 'payments', 'invoices', 'refunds', 'proxy-servers', 'proxy-sessions', 'server-health', 'bandwidth-usage', 'usage-records', 'usage-quotas', 'features', 'notifications', 'user-notifications', 'user-preferences', 'feedback', 'campaigns', 'campaign-events', 'popup-templates', 'coupons', 'coupon-redemptions', 'support-tickets', 'email-templates', 'email-delivery-logs', 'audit-logs', 'login-attempts', 'background-jobs', 'scheduled-jobs', 'rate-limit-records', 'stripe-webhook-events', 'countries', 'regions', 'roles', 'permissions'] as $resource) {
                    Route::get('/'.$resource, [AdminController::class, 'index']);
                }
            });
        });
    });
});
// Stripe webhooks write idempotency, subscription, payment and campaign rows.
// Keep the dependency guard on this route even though it sits outside the
// authenticated API group: Stripe must receive an explicit retryable 503 when
// MySQL is unavailable, rather than a framework 500 or a partial write.
Route::post('/v1/payments/stripe/webhook', [PaymentController::class, 'webhook'])
    ->middleware(VeeproDatabaseAvailable::class);
