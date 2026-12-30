<?php

declare(strict_types=1);

namespace App\Support\ApiDocs;

use Dedoc\Scramble\Infer\Extensions\AnyMethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\Event\AnyMethodCallEvent;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\TypeWalker;
use Dedoc\Scramble\Support\Type\UnknownType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Tells Scramble (the API docs) that the `paginateFilter()` scope of `FilterableWithModule` returns a length-aware
 * paginator of the query's model, as `paginate()` does. Scramble can't follow a scope called through the builder.
 */
final class PaginateFilterReturnTypeExtension implements AnyMethodReturnTypeExtension
{
    public function getMethodReturnType(AnyMethodCallEvent $event): ?Type
    {
        if ($event->name !== 'paginateFilter') {
            return null;
        }

        $model = (new TypeWalker)->first($event->getInstance(), fn (Type $type): bool => $type->isInstanceOf(Model::class));

        return new Generic(LengthAwarePaginator::class, [new IntegerType, $model ?: new UnknownType]);
    }
}
