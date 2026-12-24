<?php

declare(strict_types=1);

namespace App\Support\ApiDocs;

use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\Type;

/**
 * Keeps the type of the data passed to `ApiResponse::make($data)` as the response's template type, so
 * `ApiResponseToSchema` can document the body. Scramble can't follow it through `ApiResponse::toResponse()`.
 */
final class ApiResponseTypeExtension implements StaticMethodReturnTypeExtension
{
    public function shouldHandle(string $name): bool
    {
        return $name === ApiResponse::class;
    }

    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        if ($event->getName() !== 'make') {
            return null;
        }

        return new Generic(ApiResponse::class, [$event->getArg('data', 0)]);
    }
}
