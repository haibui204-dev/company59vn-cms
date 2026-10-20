<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SettingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can view settings.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'admin']) || ($user->user_group_id ?? 0) == 1;
    }

    /**
     * Determine if the user can update settings.
     */
    public function update(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'admin']) || ($user->user_group_id ?? 0) == 1;
    }

}
