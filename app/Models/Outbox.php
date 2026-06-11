<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Запись транзакционного outbox.
 * Пишется в одной транзакции с notifications, публикуется отдельным relay-воркером.
 *
 * @property string $uuid
 * @property string $aggregate_uuid
 * @property array<string, mixed> $payload
 * @property string $target_queue
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $published_at
 */
final class Outbox extends Model
{
    use HasUuids;

    protected $table = 'outbox';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'aggregate_uuid',
        'payload',
        'target_queue',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
