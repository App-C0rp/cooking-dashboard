<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Modules\User\Http\Requests\RegisterRequest;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Services\RegisterService;
use Modules\User\Support\EgyptianMobileNumber;

#[Group('Authentication', weight: 50)]
class RegisterController extends Controller
{
    /**
     * Registers a phone number with the code texted to it. Send the guest's token to keep what the guest saved; it is
     * replaced by the token returned here. A wrong or expired code is a 400. A number that already has an account is
     * a 409: call `POST /auth/sign-in` with the same code.
     */
    public function __invoke(RegisterRequest $request, RegisterService $register): ApiResponse
    {
        $user = $register->execute(
            $request->validated('name'),
            EgyptianMobileNumber::normalize($request->validated('phone')),
            $request->validated('code'),
            $request->user('sanctum'),
        );

        return ApiResponse::make(UserResource::make($user, $user->issueToken()));
    }
}
