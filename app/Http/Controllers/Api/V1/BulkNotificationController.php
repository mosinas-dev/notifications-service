<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Actions\SendBulkNotification\SendBulkNotificationAction;
use App\Http\Requests\BulkNotificationRequest;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;


final class BulkNotificationController
{
    #[OA\Post(
        path: '/api/v1/notifications/bulk',
        summary: 'Запуск массовой рассылки уведомлений',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/BulkNotificationRequest'),
        ),
        tags: ['Notifications'],
        parameters: [
            new OA\Parameter(
                name: 'Idempotency-Key',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 202,
                description: 'Accepted',
                content: new OA\JsonContent(ref: '#/components/schemas/BulkAcceptedResponse'),
            ),
            new OA\Response(response: 400, description: 'Missing or invalid Idempotency-Key'),
            new OA\Response(response: 409, description: 'Idempotency conflict or request in progress'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function __invoke(
        BulkNotificationRequest $request,
        SendBulkNotificationAction $action,
    ): JsonResponse {
        $result = $action->execute($request->toDto());

        return new JsonResponse($result->toArray(), 202);
    }
}
