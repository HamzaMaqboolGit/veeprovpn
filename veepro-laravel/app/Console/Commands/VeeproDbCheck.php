<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class VeeproDbCheck extends Command
{
    protected $signature = 'veepro:db-check {--json : Print machine-readable output}';
    protected $description = 'Verify VEEPRO MySQL connectivity, schema compatibility, and required system settings.';

    private const REQUIRED_TABLES = [
        'User', 'Role', 'Permission', 'UserRole', 'RolePermission', 'Session',
        'GuestAccount', 'RefreshToken', 'EmailVerificationToken', 'PasswordResetToken',
        'Package', 'Feature', 'PackageFeature', 'Subscription', 'SubscriptionHistory',
        'Country', 'Region', 'Location', 'ProxyServer', 'ServerHealth', 'PackageLocation',
        'PackageServer', 'FavoriteLocation', 'ProxySession', 'Device', 'BandwidthUsage',
        'UsageRecord', 'UsageQuota', 'Payment', 'Invoice', 'Refund', 'StripeWebhookEvent',
        'Notification', 'UserNotification', 'UserPreference', 'GlobalSetting', 'FeatureFlag',
        'AppearanceSetting', 'AuditLog', 'LoginAttempt', 'BackgroundJob', 'ScheduledJob',
        'RateLimitRecord', 'SupportTicket', 'TicketMessage', 'EmailTemplate',
        'EmailDeliveryLog', 'Campaign', 'PopupTemplate', 'Coupon', 'CouponRedemption',
        'CampaignEvent', 'Feedback', 'sessions', 'personal_access_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    private const REQUIRED_SETTINGS = [
        'applicationName', 'maintenanceMode', 'minimumSupportedVersion',
        'guestAccessEnabled', 'guestPackageSlug', 'guestSessionDurationDays',
        'guestBandwidthGb',
    ];

    public function handle(): int
    {
        $result = [
            'connection' => false,
            'database' => DB::getDatabaseName(),
            'required_tables' => ['missing' => [], 'count' => 0],
            'required_settings' => ['missing' => []],
            'schema_compatible' => false,
        ];

        try {
            DB::select('SELECT 1 AS connection_check');
            $result['connection'] = true;

            $missing = array_values(array_filter(
                self::REQUIRED_TABLES,
                fn (string $table): bool => ! DB::getSchemaBuilder()->hasTable($table),
            ));
            $result['required_tables'] = ['missing' => $missing, 'count' => count(self::REQUIRED_TABLES) - count($missing)];

            if (DB::getSchemaBuilder()->hasTable('GlobalSetting')) {
                $existing = DB::table('GlobalSetting')->whereIn('key', self::REQUIRED_SETTINGS)->pluck('key')->all();
                $result['required_settings']['missing'] = array_values(array_diff(self::REQUIRED_SETTINGS, $existing));
            } else {
                $result['required_settings']['missing'] = self::REQUIRED_SETTINGS;
            }

            $result['schema_compatible'] = $missing === [];
            if ($result['connection'] && $result['schema_compatible'] && $result['required_settings']['missing'] === []) {
                $this->info('VEEPRO database check passed: MySQL query, schema, and system settings are ready.');
                $this->outputResult($result);
                return self::SUCCESS;
            }

            $this->error('VEEPRO database check failed: review missing tables or system settings.');
        } catch (Throwable $exception) {
            $result['error'] = [
                'class' => $exception::class,
                'message' => $this->safeMessage($exception->getMessage()),
            ];
            $this->error('VEEPRO database check failed: '.$this->safeMessage($exception->getMessage()));
        }

        $this->outputResult($result);
        return self::FAILURE;
    }

    private function outputResult(array $result): void
    {
        if ($this->option('json')) {
            $this->line((string) json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }

    private function safeMessage(string $message): string
    {
        $password = (string) config('database.connections.mysql.password');
        if ($password !== '') $message = str_replace($password, '[REDACTED]', $message);
        return preg_replace('/(password|pwd)=([^;\s]+)/i', '$1=[REDACTED]', $message) ?? '[database error]';
    }
}
