<?php

declare(strict_types=1);

namespace App\Domain\Provider;

use App\Domain\Notification\Channel;

interface ProviderRegistry
{
    public function for(Channel $channel): Provider;
}
