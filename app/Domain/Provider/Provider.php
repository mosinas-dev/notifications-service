<?php

declare(strict_types=1);

namespace App\Domain\Provider;

use App\Models\Notification;

interface Provider
{
    /**
     * @param \App\Models\Notification $notification
     *
     * @return string
     *
     * @throws \App\Domain\Provider\Exceptions\ProviderException
     */
    public function send(Notification $notification): string;
}
