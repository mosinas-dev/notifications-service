<?php

declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'BulkAcceptedResponse')]
final class BulkAcceptedResponse
{
    #[OA\Property(type: 'string', format: 'uuid')]
    public string $batch_id;

    #[OA\Property(type: 'integer', example: 100, minimum: 0)]
    public int $accepted_count;
}
