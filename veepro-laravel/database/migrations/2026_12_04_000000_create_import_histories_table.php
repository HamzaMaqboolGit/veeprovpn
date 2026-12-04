<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('ImportHistory')) return;
        Schema::create('ImportHistory', function (Blueprint $table): void {
            $table->string('id', 191)->primary();
            $table->string('module', 80);
            $table->string('fileName', 255);
            $table->string('importedBy', 191)->nullable();
            $table->unsignedInteger('totalRecords')->default(0);
            $table->unsignedInteger('successfulRecords')->default(0);
            $table->unsignedInteger('updatedRecords')->default(0);
            $table->unsignedInteger('skippedRecords')->default(0);
            $table->unsignedInteger('failedRecords')->default(0);
            $table->string('status', 30)->default('pending');
            $table->longText('errors')->nullable();
            $table->dateTime('createdAt')->useCurrent();
            $table->dateTime('completedAt')->nullable();
            $table->index(['module', 'createdAt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ImportHistory');
    }
};
