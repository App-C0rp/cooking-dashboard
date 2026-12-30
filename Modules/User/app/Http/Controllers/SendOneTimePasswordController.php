<?php

declare(strict_types=1);

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\V1\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Support\Facades\Notification;
use Modules\User\Http\Requests\SendOneTimePasswordRequest;
use Modules\User\Notifications\OneTimePasswordNotification;
use Modules\User\Support\EgyptianMobileNumber;
use Modules\User\Support\OneTimePassword;
use Modules\User\Support\SmsChannel;

#[Group('Authentication', weight: 50)]
class SendOneTimePasswordController extends Controller
{
    /**
     * Texts a sign-in code to an Egyptian mobile number, registered or not. One code a minute and five an hour per number.
     */
    public function __invoke(SendOneTimePasswordRequest $request, OneTimePassword $oneTimePassword): ApiResponse
    {
        $phone = EgyptianMobileNumber::normalize($request->validated('phone'));

        Notification::route(SmsChannel::class, $phone)
            ->notify(new OneTimePasswordNotification($oneTimePassword->issue($phone)));

        return ApiResponse::message(__('user::messages.otp_sent'));
    }
}
