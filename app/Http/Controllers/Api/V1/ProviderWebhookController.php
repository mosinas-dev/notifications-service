<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Actions\HandleProviderCallback\HandleProviderCallbackAction;
use App\Http\Requests\ProviderWebhookRequest;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

final class ProviderWebhookController
{
    #[OA\Post(
        path: '/api/v1/providers/webhook',
        summary: 'Вебхук провайдера: смена статуса доставки',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['external_id', 'status'],
                properties: [
                    new OA\Property(property: 'external_id', type: 'string', example: 'sms_a1b2c3d4'),
                    new OA\Property(property: 'status', type: 'string', example: 'delivered', enum: ['delivered', 'failed']),
                    new OA\Property(property: 'occurred_at', type: 'string', format: 'date-time', nullable: true),
                ],
            ),
        ),
        tags: ['Providers'],
        responses: [
            new OA\Response(response: 200, description: 'OK'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function __invoke(
        ProviderWebhookRequest $request,
        HandleProviderCallbackAction $action,
    ): JsonResponse {
        $action->execute($request->toDto());

        return new JsonResponse(['status' => 'ok']);
    }
}
