<?php

declare(strict_types=1);

namespace Modules\User\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\User\Events\GuestSignedIn;
use Modules\User\Exceptions\InvalidOneTimePasswordException;
use Modules\User\Exceptions\PhoneNotRegisteredException;
use Modules\User\Support\OneTimePassword;

/**
 * Signs in to the account that has the phone number. A guest who signs in is merged into it.
 */
class SignInService
{
    /**
     * @throws InvalidOneTimePasswordException
     * @throws PhoneNotRegisteredException
     */
    public function execute(string $phone, string $code, ?User $currentUser): User
    {
        return app(OneTimePassword::class)->redeem($phone, $code, function () use ($phone, $currentUser): User {
            $user = User::query()->firstWhere('phone', $phone) ?? throw new PhoneNotRegisteredException;

            if ($currentUser?->isGuest()) {
                $this->mergeGuest($currentUser, $user);
            }

            return $user;
        });
    }

    private function mergeGuest(User $guest, User $user): void
    {
        DB::transaction(function () use ($guest, $user): void {
            GuestSignedIn::dispatch($guest, $user);
            $guest->tokens()->delete();
            $guest->delete();
        });
    }
}
