<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AuditLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Notification
 */
final class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'recipient_uuid' => $this->recipient_uuid,
            'channel' => $this->channel->value,
            'priority' => $this->priority->value,
            'status' => $this->status->value,
            'external_id' => $this->external_id,
            'attempts' => $this->attempts,
            'created_at' => $this->created_at?->toIso8601String(),
            'timeline' => $this->auditLogs
                ->sortBy('occurred_at')
                ->values()
                ->map(static fn (AuditLog $log): array => [
                    'from' => $log->from_status?->value,
                    'to' => $log->to_status->value,
                    'metadata' => $log->metadata,
                    'occurred_at' => $log->occurred_at?->toIso8601String(),
                ])
                ->all(),
        ];
    }
}