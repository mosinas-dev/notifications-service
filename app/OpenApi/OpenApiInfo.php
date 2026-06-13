<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'Асинхронная массовая рассылка SMS/Email: идемпотентный приём, '
        .'приоритетные очереди, доставка через провайдеров, вебхуки статусов и история получателя.',
    title: 'Notification Service API',
)]
#[OA\Server(
    url: 'http://localhost:8000',
    description: 'Локальное окружение',
)]
#[OA\Tag(name: 'Notifications', description: 'Приём рассылок и история уведомлений')]
#[OA\Tag(name: 'Providers', description: 'Вебхуки провайдеров доставки')]
final class OpenApiInfo
{
}
