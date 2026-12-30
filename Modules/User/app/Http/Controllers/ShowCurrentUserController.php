<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Modules\User\Http\Resources\UserResource;

#[Group('Authentication', weight: 50)]
class ShowCurrentUserController extends Controller
{
    /**
     * The user the token belongs to, a guest or a registered user.
     */
    public function __invoke(Request $request): ApiResponse
    {
        return ApiResponse::make(UserResource::make($request->user()));
    }
}
