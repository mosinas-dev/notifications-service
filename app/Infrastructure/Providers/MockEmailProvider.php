<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

final class MockEmailProvider extends AbstractMockProvider
{
    protected function prefix(): string
    {
        return 'email';
    }
}