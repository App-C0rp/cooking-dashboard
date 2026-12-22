<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Staff accounts, by Shield permission. On top of the permissions, an admin who is not a super admin can never
 * edit or delete a super admin. Super admins pass every check through the `Gate::before` in `AdminPanelProvider`;
 * the dashboard hides the delete action on their own account.
 */
class AdminPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Admin');
    }

    public function view(AuthUser $authUser, Admin $admin): bool
    {
        return $authUser->can('View:Admin');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Admin');
    }

    public function update(AuthUser $authUser, Admin $admin): bool
    {
        return $authUser->can('Update:Admin') && ! $admin->isSuperAdmin();
    }

    public function delete(AuthUser $authUser, Admin $admin): bool
    {
        return $authUser->can('Delete:Admin') && ! $admin->isSuperAdmin() && ! $admin->is($authUser);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Admin');
    }
}
