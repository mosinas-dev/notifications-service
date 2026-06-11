<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Notification\NotificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only журнал переходов статуса.
 *
 * @property string $uuid
 * @property string $notification_uuid
 * @property NotificationStatus|null $from_status
 * @property NotificationStatus $to_status
 * @property array<string, mixed>|null $metadata
 * @property \Illuminate\Support\Carbon $occurred_at
 */
final class AuditLog extends Model
{
    use HasUuids;

    protected $table = 'notification_audit_log';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'notification_uuid',
        'from_status',
        'to_status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => NotificationStatus::class,
            'to_status' => NotificationStatus::class,
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Notification, $this>
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'notification_uuid', 'uuid');
    }
}
