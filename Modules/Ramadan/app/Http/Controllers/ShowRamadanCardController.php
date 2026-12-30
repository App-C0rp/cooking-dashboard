<?php

declare(strict_types=1);

namespace Modules\Ramadan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Modules\Ramadan\Http\Resources\RamadanCardResource;
use Modules\Ramadan\Support\RamadanClock;

/**
 * The Ramadan card, as it is right now in Cairo.
 */
#[Group('Home', weight: 10)]
class ShowRamadanCardController extends Controller
{
    public function __invoke(): ApiResponse
    {
        return ApiResponse::make(RamadanCardResource::make(RamadanClock::at()));
    }
}
