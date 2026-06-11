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
        Schema::create('outbox', function (Blueprint $table) {
            $table->uuid()->primary();
            $table->uuid('aggregate_uuid');
            $table->jsonb('payload');
            $table->string('target_queue');
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('published_at')->nullable();
        });

        // частичный индекс relay читает только неопубликованные записи, ORDER BY uuid (v7) = FIFO
        DB::statement(
            'CREATE INDEX idx_outbox_unpublished ON outbox (uuid) WHERE published_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox');
    }
};
