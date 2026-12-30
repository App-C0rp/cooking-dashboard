<?php

declare(strict_types=1);

namespace Modules\User\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\User\Events\GuestSignedIn;
use Modules\User\Exceptions\InvalidOneTimePasswordException;
use Modules\User\Support\OneTimePassword;

/**
 * Signs in with a phone number and its code, registering the number the first time. A guest who signs in becomes the
 * registered user, or is merged into the account that already has the number.
 */
class SignInService
{
    /**
     * @throws InvalidOneTimePasswordException
     */
    public function execute(string $name, string $phone, string $code, ?User $currentUser): User
    {
        throw_unless(app(OneTimePassword::class)->redeem($phone, $code), InvalidOneTimePasswordException::class);

        $guest = $currentUser?->isGuest() ? $currentUser : null;

        return DB::transaction(function () use ($name, $phone, $guest): User {
            $user = User::query()->firstWhere('phone', $phone) ?? $guest ?? new User;
            $user->fill(['name' => $name, 'phone' => $phone])->save();
            $guest?->tokens()->delete();

            if ($guest === null || $user->is($guest)) {
                return $user;
            }

            GuestSignedIn::dispatch($guest, $user);
            $guest->delete();

            return $user;
        });
    }
}
