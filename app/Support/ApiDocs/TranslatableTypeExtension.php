<?php

declare(strict_types=1);

namespace App\Support\ApiDocs;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Translatable\HasTranslations;

/**
 * Tells Scramble (the API docs) how spatie/laravel-translatable reads: a translatable attribute is its text in the
 * request's language (`string|null`), not the stored JSON; `getTranslations()` is `{field: {locale: text}}` and
 * `getTranslations($field)` is `{locale: text}`, also when a Resource calls them on the model it wraps.
 */
final class TranslatableTypeExtension implements MethodReturnTypeExtension, PropertyTypeExtension
{
    public function shouldHandle(ObjectType $type): bool
    {
        return $type->isInstanceOf(JsonResource::class) || self::isTranslatableModel($type);
    }

    public function getPropertyType(PropertyFetchEvent $event): ?Type
    {
        if (! self::isTranslatableModel($event->getInstance())) {
            return null;
        }

        $model = new ($event->getInstance()->name);

        if (! in_array($event->getName(), $model->getTranslatableAttributes(), true)) {
            return null;
        }

        return Union::wrap([new StringType, new NullType]);
    }

    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        if ($event->getName() !== 'getTranslations') {
            return null;
        }

        $textsByLocale = new ArrayType(value: Union::wrap([new StringType, new NullType]), key: new StringType);

        if ($event->getArg('key', 0, new NullType) instanceof NullType) {
            return new ArrayType(value: $textsByLocale, key: new StringType);
        }

        return $textsByLocale;
    }

    private static function isTranslatableModel(ObjectType $type): bool
    {
        return $type->isInstanceOf(Model::class) && in_array(HasTranslations::class, class_uses_recursive($type->name), true);
    }
}
