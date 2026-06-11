<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_audit_log', function (Blueprint $table) {
            $table->uuid()->primary();
            $table->uuid('notification_uuid');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->jsonb('metadata')->nullable();
            $table->timestampTz('occurred_at')->useCurrent();

            $table->foreign('notification_uuid')
                ->references('uuid')
                ->on('notifications')
                ->cascadeOnDelete();

            $table->index(['notification_uuid', 'occurred_at'], 'idx_audit_notification');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_audit_log');
    }
};
