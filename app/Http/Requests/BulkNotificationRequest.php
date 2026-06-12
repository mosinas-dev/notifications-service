<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Actions\SendBulkNotification\BulkNotificationDto;
use App\Domain\Notification\Channel;
use App\Domain\Notification\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::enum(Channel::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'message' => ['required', 'string', 'max:1000'],
            'recipient_ids' => ['required', 'array', 'min:1', 'max:10000'],
            'recipient_ids.*' => ['uuid'],
        ];
    }

    public function toDto(): BulkNotificationDto
    {
        /** @var array{channel: string, priority: string, message: string, recipient_ids: list<string>} $data */
        $data = $this->validated();

        return new BulkNotificationDto(
            idempotencyKey: (string) $this->header('Idempotency-Key'),
            channel: Channel::from($data['channel']),
            priority: Priority::from($data['priority']),
            message: $data['message'],
            recipientUuids: array_values($data['recipient_ids']),
        );
    }
}