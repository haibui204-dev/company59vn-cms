<?php

namespace App\Traits;

trait AuthorizesDestructiveActions
{
    protected function authorizeDestructive(): void
    {
        if (!in_array(auth()->user()?->role, ['superadmin', 'admin'], true)) {
            abort(403);
        }
    }

    protected function authorizePiiAccess(): void
    {
        if (!in_array(auth()->user()?->role, ['superadmin', 'admin'], true)) {
            abort(403);
        }
    }
}
