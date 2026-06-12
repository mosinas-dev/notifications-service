<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Actions\GetRecipientHistory\HistoryQuery;
use App\Domain\Notification\NotificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecipientHistoryRequest extends FormRequest
{
    private const int DEFAULT_LIMIT = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(NotificationStatus::class)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'cursor' => ['nullable', 'uuid'],
        ];
    }

    public function toQuery(string $recipientUuid): HistoryQuery
    {
        $data = $this->validated();

        return new HistoryQuery(
            recipientUuid: $recipientUuid,
            status: isset($data['status']) ? NotificationStatus::from($data['status']) : null,
            limit: (int) ($data['limit'] ?? self::DEFAULT_LIMIT),
            cursor: $data['cursor'] ?? null,
        );
    }
}