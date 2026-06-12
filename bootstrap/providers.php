<?php

use App\Providers\AppServiceProvider;
use App\Providers\DeliveryServiceProvider;
use App\Providers\MessagingServiceProvider;

return [
    AppServiceProvider::class,
    MessagingServiceProvider::class,
    DeliveryServiceProvider::class,
];