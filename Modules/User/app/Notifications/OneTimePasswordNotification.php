<?php

declare(strict_types=1);

namespace Modules\User\Notifications;

use Illuminate\Notifications\Notification;
use Modules\User\Support\OneTimePassword;
use Modules\User\Support\SmsChannel;

/**
 * Sent during the request, not queued, so the code is never stored in the jobs table.
 */
class OneTimePasswordNotification extends Notification
{
    public function __construct(public readonly string $code) {}

    /**
     * @return array<int, class-string>
     */
    public function via(): array
    {
        return [SmsChannel::class];
    }

    public function toSms(): string
    {
        return __('user::messages.otp_sms', ['code' => $this->code, 'minutes' => OneTimePassword::MINUTES_VALID]);
    }
}
