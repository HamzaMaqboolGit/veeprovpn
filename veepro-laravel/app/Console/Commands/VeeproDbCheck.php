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

    private const REQUIRED_COLUMNS = [
        'User' => ['id', 'email', 'passwordHash', 'name', 'phone', 'emailVerifiedAt', 'createdAt', 'updatedAt'],
        'UserRole' => ['userId', 'roleId'],
        'RolePermission' => ['roleId', 'permissionId'],
        'Session' => ['id', 'userId', 'tokenHash', 'expiresAt', 'createdAt'],
        'GuestAccount' => ['id', 'installationId', 'userId', 'packageId', 'sessionTokenHash', 'expiresAt'],
        'Package' => ['id', 'name', 'slug', 'monthlyPrice', 'yearlyPrice', 'currency', 'active', 'displayOrder'],
        'Feature' => ['id', 'key', 'name', 'enabled'],
        'Country' => ['id', 'code', 'name', 'enabled'],
        'Region' => ['id', 'name', 'countryId'],
        'Location' => ['id', 'name', 'city', 'code', 'countryId', 'regionId', 'enabled'],
        'ProxyServer' => ['id', 'identifier', 'hostname', 'ipAddress', 'port', 'protocol', 'enabled', 'maintenance', 'locationId'],
        'ProxySession' => ['id', 'userId', 'serverId', 'status', 'startedAt', 'endedAt'],
        'BandwidthUsage' => ['id', 'userId', 'downloadBytes', 'uploadBytes', 'periodStart', 'periodEnd'],
        'Subscription' => ['id', 'userId', 'packageId', 'status', 'billingCycle', 'currentPeriodEnd', 'stripeSubscriptionId', 'createdAt'],
        'Payment' => ['id', 'userId', 'amount', 'currency', 'status', 'providerId', 'createdAt'],
        'Invoice' => ['id', 'userId', 'amount', 'status', 'issuedAt'],
        'StripeWebhookEvent' => ['id', 'eventId', 'type', 'payload', 'receivedAt', 'processedAt'],
        'GlobalSetting' => ['key', 'value', 'updatedAt'],
        'Notification' => ['id', 'title', 'body', 'targetAudience', 'createdAt'],
        'Campaign' => ['id', 'internalName', 'publicTitle', 'description', 'startsAt', 'active', 'createdAt', 'updatedAt'],
        'CampaignEvent' => ['id', 'campaignId', 'eventType', 'createdAt'],
        'SupportTicket' => ['id', 'ticketNumber', 'customerEmail', 'subject', 'status', 'createdAt', 'updatedAt'],
        'TicketMessage' => ['id', 'ticketId', 'authorEmail', 'body', 'createdAt'],
        'Feedback' => ['id', 'sentiment', 'reviewed', 'resolved', 'createdAt', 'updatedAt'],
        'EmailTemplate' => ['id', 'name', 'subject', 'htmlContent', 'textContent', 'enabled', 'createdAt', 'updatedAt'],
        'sessions' => ['id', 'user_id', 'payload', 'last_activity'],
        'personal_access_tokens' => ['id', 'tokenable_type', 'tokenable_id', 'name', 'token', 'abilities', 'last_used_at', 'created_at', 'updated_at'],
    ];

    public function handle(): int
    {
        $result = [
            'connection' => false,
            'native_pdo' => [
                'connection' => false,
                'driver' => 'mysql',
            ],
            'database' => DB::getDatabaseName(),
            'required_tables' => ['missing' => [], 'count' => 0],
            'required_columns' => ['missing' => []],
            'required_settings' => ['missing' => []],
            'schema_compatible' => false,
        ];

        try {
            $result['native_pdo'] = $this->nativePdoCheck();
            DB::select('SELECT 1 AS connection_check');
            $result['connection'] = true;

            $missing = array_values(array_filter(
                self::REQUIRED_TABLES,
                fn (string $table): bool => ! DB::getSchemaBuilder()->hasTable($table),
            ));
            $result['required_tables'] = ['missing' => $missing, 'count' => count(self::REQUIRED_TABLES) - count($missing)];

            $missingColumns = [];
            foreach (self::REQUIRED_COLUMNS as $table => $columns) {
                if (! DB::getSchemaBuilder()->hasTable($table)) continue;
                $actual = DB::getSchemaBuilder()->getColumnListing($table);
                $missingForTable = array_values(array_diff($columns, $actual));
                if ($missingForTable !== []) $missingColumns[$table] = $missingForTable;
            }
            $result['required_columns'] = ['missing' => $missingColumns];

            if (DB::getSchemaBuilder()->hasTable('GlobalSetting')) {
                $existing = DB::table('GlobalSetting')->whereIn('key', self::REQUIRED_SETTINGS)->pluck('key')->all();
                $result['required_settings']['missing'] = array_values(array_diff(self::REQUIRED_SETTINGS, $existing));
            } else {
                $result['required_settings']['missing'] = self::REQUIRED_SETTINGS;
            }

            $result['schema_compatible'] = $missing === [] && $missingColumns === [];
            $nativeConnection = ($result['native_pdo']['connection'] ?? false) === true;
            if ($nativeConnection && $result['connection'] && $result['schema_compatible'] && $result['required_settings']['missing'] === []) {
                $this->info('VEEPRO database check passed: MySQL query, schema, and system settings are ready.');
                $this->outputResult($result);
                return self::SUCCESS;
            }

            $this->error('VEEPRO database check failed: native PDO, Laravel query, schema, and system settings must all pass.');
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

    /**
     * Make a direct PDO connection using the same individual DB_* values that
     * Laravel uses. This separates PHP/PDO authentication failures from
     * framework configuration and schema failures.
     */
    private function nativePdoCheck(): array
    {
        $host = (string) config('database.connections.mysql.host');
        $port = (int) config('database.connections.mysql.port', 3306);
        $database = (string) config('database.connections.mysql.database');
        $username = (string) config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');
        $charset = (string) config('database.connections.mysql.charset', 'utf8mb4');

        $result = [
            'connection' => false,
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
        ];

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
            $pdo = new \PDO($dsn, $username, $password, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 5,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->query('SELECT 1 AS connection_check')->fetchColumn();
            $result['connection'] = true;
            return $result;
        } catch (\Throwable $exception) {
            $result['error'] = [
                'class' => $exception::class,
                'code' => (string) $exception->getCode(),
                'message' => $this->safeMessage($exception->getMessage()),
            ];
            return $result;
        }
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
