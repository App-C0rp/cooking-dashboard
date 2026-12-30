<?php

declare(strict_types=1);

namespace App\Support\ApiDocs;

use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Tells Scramble (the API docs) how spatie/laravel-translatable reads: a translatable attribute is its text in the
 * request's language (`string|null`), not the stored JSON.
 */
final class TranslatableTypeExtension implements PropertyTypeExtension
{
    public function shouldHandle(ObjectType $type): bool
    {
        return self::isTranslatableModel($type);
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

    private static function isTranslatableModel(ObjectType $type): bool
    {
        return $type->isInstanceOf(Model::class) && in_array(HasTranslations::class, class_uses_recursive($type->name), true);
    }
}
