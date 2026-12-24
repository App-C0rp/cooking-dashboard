<?php

declare(strict_types=1);

namespace App\Support\ApiDocs;

use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Extensions\TypeToSchemaExtension;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ObjectType as OpenApiObjectType;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * Documents an `ApiResponse::make($data)` response (see `ApiResponseTypeExtension`): a Resource as Laravel renders
 * it (`{data: …}`), cut to `ApiResponse`'s shape for a paginated list (no `links`, only the v1 `meta` keys);
 * anything else as `{data: $data}`.
 */
final class ApiResponseToSchema extends TypeToSchemaExtension
{
    private const string JSON = 'application/json';

    public function shouldHandle(Type $type): bool
    {
        return $type instanceof Generic && $type->isInstanceOf(ApiResponse::class) && count($type->templateTypes) === 1;
    }

    /**
     * @param  Generic  $type
     */
    public function toResponse(Type $type): Response|Reference|null
    {
        $data = $type->templateTypes[0];

        if ($data instanceof ObjectType && $data->isInstanceOf(JsonResource::class)) {
            return $this->withApiResponsePagination($this->openApiTransformer->toResponse($data));
        }

        return Response::make(200)->setContent(self::JSON, Schema::fromType(
            $this->openApiTransformer->transform(new KeyedArrayType([new ArrayItemType_('data', $data)])),
        ));
    }

    private function withApiResponsePagination(Response|Reference|null $response): Response|Reference|null
    {
        $body = $response instanceof Response ? $response->getContent(self::JSON)?->type : null;
        $meta = $body instanceof OpenApiObjectType && $body->hasProperty('meta') ? $body->getProperty('meta') : null;

        if (! $meta instanceof OpenApiObjectType) {
            return $response;
        }

        $body->properties = Arr::except($body->properties, ['links']);
        $body->setRequired(array_values(array_diff($body->required, ['links'])));
        $meta->properties = Arr::only($meta->properties, ApiResponse::PAGINATION_META_KEYS);
        $meta->setRequired(ApiResponse::PAGINATION_META_KEYS);

        return $response;
    }
}
