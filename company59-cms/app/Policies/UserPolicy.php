<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can view any admin users.
     */
    public function viewAny(User $user): bool
    {
        return AdminPermissions::allows($user, 'users.manage');
    }

    /**
     * Determine if the user can create admin users.
     */
    public function create(User $user): bool
    {
        return AdminPermissions::allows($user, 'users.manage');
    }

    /**
     * Determine if the user can update admin users.
     */
    public function update(User $user, User $model): bool
    {
        return AdminPermissions::allows($user, 'users.manage');
    }

    /**
     * Determine if the user can delete the target admin user.
     */
    public function delete(User $user, User $model): bool
    {
        if (! AdminPermissions::allows($user, 'users.manage')) {
            return false;
        }

        // Cannot delete self
        if ((int)$user->user_id === (int)$model->user_id) {
            return false;
        }

        // Cannot delete last remaining user
        if (User::count() <= 1) {
            return false;
        }

        // Cannot delete the only superadmin account (even when other
        // non-superadmin users exist), nor the last active superadmin while
        // another superadmin row is disabled (B-10 lockout guard).
        if ($model->isLastSuperadmin() || $model->isLastActiveSuperadmin()) {
            return false;
        }

        return true;
    }
}
