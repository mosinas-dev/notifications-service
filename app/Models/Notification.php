<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Notification\Channel;
use App\Domain\Notification\NotificationStatus;
use App\Domain\Notification\Priority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $uuid
 * @property string $batch_uuid
 * @property string $idempotency_key
 * @property string $recipient_uuid
 * @property Channel $channel
 * @property Priority $priority
 * @property string $message
 * @property NotificationStatus $status
 * @property string|null $external_id
 * @property int $attempts
 * @property string|null $last_error
 */
final class Notification extends Model
{
    use HasUuids;

    protected $table = 'notifications';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'batch_uuid',
        'idempotency_key',
        'recipient_uuid',
        'channel',
        'priority',
        'message',
        'status',
        'external_id',
        'attempts',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'priority' => Priority::class,
            'status' => NotificationStatus::class,
            'attempts' => 'integer',
        ];
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'notification_uuid', 'uuid');
    }
}
