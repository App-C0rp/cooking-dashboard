<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\Cuisine;

class CuisinePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Cuisine');
    }

    public function view(AuthUser $authUser, Cuisine $cuisine): bool
    {
        return $authUser->can('View:Cuisine');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Cuisine');
    }

    public function update(AuthUser $authUser, Cuisine $cuisine): bool
    {
        return $authUser->can('Update:Cuisine');
    }

    public function delete(AuthUser $authUser, Cuisine $cuisine): bool
    {
        return $authUser->can('Delete:Cuisine');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Cuisine');
    }

    public function restore(AuthUser $authUser, Cuisine $cuisine): bool
    {
        return $authUser->can('Restore:Cuisine');
    }

    public function forceDelete(AuthUser $authUser, Cuisine $cuisine): bool
    {
        return $authUser->can('ForceDelete:Cuisine');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Cuisine');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Cuisine');
    }

    public function replicate(AuthUser $authUser, Cuisine $cuisine): bool
    {
        return $authUser->can('Replicate:Cuisine');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Cuisine');
    }
}
