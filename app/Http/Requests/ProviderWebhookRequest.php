<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Actions\HandleProviderCallback\ProviderCallbackDto;
use Illuminate\Foundation\Http\FormRequest;

final class ProviderWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'external_id' => ['required', 'string'],
            'status' => ['required', 'string'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }

    public function toDto(): ProviderCallbackDto
    {
        $data = $this->validated();

        return new ProviderCallbackDto(
            externalId: $data['external_id'],
            status: $data['status'],
            occurredAt: $data['occurred_at'] ?? null,
        );
    }
}
