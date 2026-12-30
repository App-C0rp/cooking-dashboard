<?php

declare(strict_types=1);

namespace Modules\User\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A guest signed in to an account that already existed. The guest is deleted right after this event, in the same
 * transaction, so a listener that keeps the guest's data moves it to `$user` during the request (not queued).
 */
class GuestSignedIn
{
    use Dispatchable;

    public function __construct(public readonly User $guest, public readonly User $user) {}
}
