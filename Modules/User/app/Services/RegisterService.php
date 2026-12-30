<?php

declare(strict_types=1);

namespace Modules\User\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\User\Exceptions\InvalidOneTimePasswordException;
use Modules\User\Exceptions\PhoneAlreadyRegisteredException;
use Modules\User\Support\OneTimePassword;

/**
 * Registers a phone number. A guest who registers becomes the registered user and keeps everything they saved.
 */
class RegisterService
{
    /**
     * @throws InvalidOneTimePasswordException
     * @throws PhoneAlreadyRegisteredException
     */
    public function execute(string $name, string $phone, string $code, ?User $currentUser): User
    {
        return app(OneTimePassword::class)->redeem($phone, $code, function () use ($name, $phone, $currentUser): User {
            throw_if(User::query()->where('phone', $phone)->exists(), PhoneAlreadyRegisteredException::class);

            $user = $currentUser?->isGuest() ? $currentUser : new User;

            return DB::transaction(function () use ($user, $name, $phone): User {
                $user->fill(['name' => $name, 'phone' => $phone])->save();
                $user->tokens()->delete();

                return $user;
            });
        });
    }
}
