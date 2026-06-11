<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid()->primary();
            $table->uuid('batch_uuid');
            $table->string('idempotency_key');
            $table->uuid('recipient_uuid');
            $table->string('channel');
            $table->string('priority');
            $table->text('message');
            $table->string('status');
            $table->string('external_id')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestampsTz();

            // идемпотентности: дубли отсекаются на уровне БД даже при race condition
            $table->unique(['idempotency_key', 'recipient_uuid', 'channel'], 'idx_notifications_idempotency');

            // история получателя (ORDER BY created_at DESC сканируется и по этому индексу)
            $table->index(['recipient_uuid', 'created_at'], 'idx_notifications_recipient');

            // быстрый фильтр по статусу/приоритету
            $table->index(['status', 'priority'], 'idx_notifications_status_priority');
        });

        // частичный индекс — нужен только для webhook-матчинга по непустому external_id
        DB::statement(
            'CREATE INDEX idx_notifications_external_id ON notifications (external_id) WHERE external_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
