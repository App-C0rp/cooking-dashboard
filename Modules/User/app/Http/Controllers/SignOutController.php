<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;

#[Group('Authentication', weight: 50)]
class SignOutController extends Controller
{
    /**
     * Revokes the token the request was sent with. The user's other devices stay signed in.
     */
    public function __invoke(Request $request): ApiResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::message(__('user::messages.signed_out'));
    }
}
