<?php

declare(strict_types=1);

namespace Modules\Explore\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Explore\Models\Reel;

class ReelPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Reel');
    }

    public function view(AuthUser $authUser, Reel $reel): bool
    {
        return $authUser->can('View:Reel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Reel');
    }

    public function update(AuthUser $authUser, Reel $reel): bool
    {
        return $authUser->can('Update:Reel');
    }

    public function delete(AuthUser $authUser, Reel $reel): bool
    {
        return $authUser->can('Delete:Reel');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Reel');
    }

    public function restore(AuthUser $authUser, Reel $reel): bool
    {
        return $authUser->can('Restore:Reel');
    }

    public function forceDelete(AuthUser $authUser, Reel $reel): bool
    {
        return $authUser->can('ForceDelete:Reel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Reel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Reel');
    }

    public function replicate(AuthUser $authUser, Reel $reel): bool
    {
        return $authUser->can('Replicate:Reel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Reel');
    }
}
