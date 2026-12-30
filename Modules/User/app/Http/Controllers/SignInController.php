<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Modules\User\Http\Requests\SignInRequest;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Services\SignInService;
use Modules\User\Support\EgyptianMobileNumber;

#[Group('Authentication', weight: 50)]
class SignInController extends Controller
{
    /**
     * Signs in to an existing account with the code texted to its phone number. Send the guest's token to add what the
     * guest saved to the account; it is replaced by the token returned here. A wrong or expired code is a 400. A
     * number with no account is a 404: ask for a name and call `POST /auth/register` with the same code.
     */
    public function __invoke(SignInRequest $request, SignInService $signIn): ApiResponse
    {
        $user = $signIn->execute(
            EgyptianMobileNumber::normalize($request->validated('phone')),
            $request->validated('code'),
            $request->user('sanctum'),
        );

        return ApiResponse::make(UserResource::make($user, $user->issueToken()));
    }
}
