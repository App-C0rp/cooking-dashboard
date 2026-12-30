<?php

declare(strict_types=1);

namespace Modules\User\Support;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Log;
use Modules\User\Notifications\OneTimePasswordNotification;
use RuntimeException;

/**
 * Where text messages leave the app. No SMS provider is chosen yet, so messages go to the log, except in production,
 * where sending fails rather than writing sign-in codes to the log. The provider's API call goes here.
 */
class SmsChannel
{
    public function send(AnonymousNotifiable $notifiable, OneTimePasswordNotification $notification): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('No SMS provider is configured, so the sign-in code was not sent.');
        }

        Log::info('SMS', [
            'to' => $notifiable->routeNotificationFor(self::class),
            'text' => $notification->toSms(),
        ]);
    }
}
