<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Modules\User\Http\Requests\SignInRequest;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Services\SignInService;
use Modules\User\Support\EgyptianMobileNumber;

class SignInController extends Controller
{
    /**
     * Signs in with the code texted to the phone number, registering the number the first time; the account takes the
     * given name. Send the guest's token to keep what the guest saved; it is replaced by the token returned here.
     * A wrong or expired code is a 400.
     */
    public function __invoke(SignInRequest $request, SignInService $signIn): ApiResponse
    {
        $user = $signIn->execute(
            $request->validated('name'),
            EgyptianMobileNumber::normalize($request->validated('phone')),
            $request->validated('code'),
            $request->user('sanctum'),
        );

        return ApiResponse::make(UserResource::make($user, $user->issueToken()));
    }
}
