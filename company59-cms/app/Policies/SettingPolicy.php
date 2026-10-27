<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Auth\Access\HandlesAuthorization;

class SettingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can view settings.
     */
    public function viewAny(User $user): bool
    {
        return AdminPermissions::allows($user, 'settings.view');
    }

    /**
     * Determine if the user can update settings.
     */
    public function update(User $user): bool
    {
        return AdminPermissions::allows($user, 'settings.update');
    }

}
