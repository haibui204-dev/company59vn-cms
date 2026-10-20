<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can view any admin users.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'superadmin';
    }

    /**
     * Determine if the user can create admin users.
     */
    public function create(User $user): bool
    {
        return $user->role === 'superadmin';
    }

    /**
     * Determine if the user can update admin users.
     */
    public function update(User $user, User $model): bool
    {
        return $user->role === 'superadmin';
    }

    /**
     * Determine if the user can delete the target admin user.
     */
    public function delete(User $user, User $model): bool
    {
        if ($user->role !== 'superadmin') {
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

        return true;
    }
}
