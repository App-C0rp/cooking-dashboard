<?php

declare(strict_types=1);

namespace App\Support\ApiDocs;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * Documents the `Accept-Language` header on every endpoint: `SetLocale` answers in that language, or in the first
 * supported one when the header is missing or asks for another language.
 */
final class AcceptLanguageHeaderExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $language = (new StringType)->enum(supportedLocales()->all());
        $language->default(supportedLocales()->first());

        $operation->addParameters([
            Parameter::make('Accept-Language', 'header')
                ->description('The language of every text in the response.')
                ->setSchema(Schema::fromType($language)),
        ]);
    }
}
