<?php

declare(strict_types=1);

namespace Modules\Recipe\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Recipe\Models\DishType;

class DishTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DishType');
    }

    public function view(AuthUser $authUser, DishType $dishType): bool
    {
        return $authUser->can('View:DishType');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DishType');
    }

    public function update(AuthUser $authUser, DishType $dishType): bool
    {
        return $authUser->can('Update:DishType');
    }

    public function delete(AuthUser $authUser, DishType $dishType): bool
    {
        return $authUser->can('Delete:DishType');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DishType');
    }

    public function restore(AuthUser $authUser, DishType $dishType): bool
    {
        return $authUser->can('Restore:DishType');
    }

    public function forceDelete(AuthUser $authUser, DishType $dishType): bool
    {
        return $authUser->can('ForceDelete:DishType');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DishType');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DishType');
    }

    public function replicate(AuthUser $authUser, DishType $dishType): bool
    {
        return $authUser->can('Replicate:DishType');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DishType');
    }
}
