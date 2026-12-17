<?php

declare(strict_types=1);

namespace Modules\Explore\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Explore\Models\DailyIdea;

class DailyIdeaPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DailyIdea');
    }

    public function view(AuthUser $authUser, DailyIdea $dailyIdea): bool
    {
        return $authUser->can('View:DailyIdea');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DailyIdea');
    }

    public function update(AuthUser $authUser, DailyIdea $dailyIdea): bool
    {
        return $authUser->can('Update:DailyIdea');
    }

    public function delete(AuthUser $authUser, DailyIdea $dailyIdea): bool
    {
        return $authUser->can('Delete:DailyIdea');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DailyIdea');
    }

    public function restore(AuthUser $authUser, DailyIdea $dailyIdea): bool
    {
        return $authUser->can('Restore:DailyIdea');
    }

    public function forceDelete(AuthUser $authUser, DailyIdea $dailyIdea): bool
    {
        return $authUser->can('ForceDelete:DailyIdea');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DailyIdea');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DailyIdea');
    }

    public function replicate(AuthUser $authUser, DailyIdea $dailyIdea): bool
    {
        return $authUser->can('Replicate:DailyIdea');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DailyIdea');
    }
}
