<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Actions\GetRecipientHistory\GetRecipientHistoryAction;
use App\Http\Requests\RecipientHistoryRequest;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

final class RecipientHistoryController
{
    #[OA\Get(
        path: '/api/v1/recipients/{recipientUuid}/notifications',
        summary: 'История уведомлений получателя',
        tags: ['Notifications'],
        parameters: [
            new OA\Parameter(name: 'recipientUuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['queued', 'sent', 'delivered', 'failed'])),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 50)),
            new OA\Parameter(name: 'cursor', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'OK',
                content: new OA\JsonContent(ref: '#/components/schemas/RecipientHistoryResponse'),
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function __invoke(
        RecipientHistoryRequest $request,
        string $recipientUuid,
        GetRecipientHistoryAction $action,
    ): JsonResponse {
        $result = $action->execute($request->toQuery($recipientUuid));

        return new JsonResponse([
            'items' => NotificationResource::collection($result->items)->resolve(),
            'next_cursor' => $result->nextCursor,
        ]);
    }
}
