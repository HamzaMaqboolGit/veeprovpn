<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * This migration is deliberately non-destructive. It records that the
     * Laravel codebase was checked against the existing VEEPRO schema.
     */
    public function up(): void
    {
        if (! Schema::hasTable('GlobalSetting')) {
            // Empty installs can create Laravel's support tables first. The
            // VEEPRO schema is still required before the application is used;
            // `veepro:db-check` reports that state explicitly.
            return;
        }

        DB::select('SELECT 1');

        // Laravel infrastructure only; legacy VEEPRO tables and records are not altered.
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->string('user_id', 191)->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->text('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        // No destructive rollback is allowed for the existing VEEPRO schema.
    }
};
