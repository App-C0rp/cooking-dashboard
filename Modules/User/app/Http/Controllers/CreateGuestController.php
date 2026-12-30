<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Modules\User\Http\Resources\UserResource;
use Symfony\Component\HttpFoundation\Response;

#[Group('Authentication', weight: 50)]
class CreateGuestController extends Controller
{
    /**
     * A new guest with a token. The app calls it once, keeps the token, and sends it as a bearer token from then on.
     */
    public function __invoke(): ApiResponse
    {
        $guest = User::query()->create();

        return ApiResponse::make(UserResource::make($guest, $guest->issueToken()), Response::HTTP_CREATED);
    }
}
