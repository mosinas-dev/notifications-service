<?php

declare(strict_types=1);

namespace App\Application\Actions\HandleProviderCallback;

/**
 * Входной DTO вебхука провайдера.
 */
final class ProviderCallbackDto
{
    public function __construct(
        public readonly string $externalId,
        public readonly string $status,
        public readonly ?string $occurredAt = null,
    ) {}
}