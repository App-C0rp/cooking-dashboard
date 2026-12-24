<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Spatie\Permission\Models\Role;

/**
 * Roles are managed by super admins only. They pass every check through the `Gate::before` in
 * `AdminPanelProvider`, so every ability here is denied: an admin given the Role permissions still can't open the
 * page, which stops them granting their own role more permissions.
 */
class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function view(AuthUser $authUser, Role $role): bool
    {
        return false;
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, Role $role): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, Role $role): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
