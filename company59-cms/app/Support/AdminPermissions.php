<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Single source of truth for the admin authorization matrix (B-05 / P0-5).
 *
 * The matrix lives in config/admin_permissions.php so a role change is a
 * configuration change, not a code change. OD-10 approval is still pending;
 * see the header of that file.
 */
final class AdminPermissions
{
    /**
     * Abilities granted to the user's role.
     *
     * @return array<int, string>
     */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $role = (string) ($user->role ?? '');
        if ($role === '') {
            return [];
        }

        $roles = (array) config('admin_permissions.roles', []);
        if (! array_key_exists($role, $roles)) {
            return [];
        }

        $granted = (array) $roles[$role];

        return in_array('*', $granted, true)
            ? self::abilities()
            : array_values(array_intersect(self::abilities(), $granted));
    }

    public static function allows(?User $user, string $ability): bool
    {
        return in_array($ability, self::for($user), true);
    }

    /**
     * Abort with 403 unless the authenticated user has the ability.
     */
    public static function authorize(string $ability): void
    {
        if (! self::allows(auth()->user(), $ability)) {
            abort(403);
        }
    }

    /**
     * The declared ability vocabulary.
     *
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return array_values(array_unique((array) config('admin_permissions.abilities', [])));
    }

    /**
     * Resolve a named route to its ability. First matching pattern wins.
     */
    public static function abilityForRoute(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        foreach ((array) config('admin_permissions.route_abilities', []) as $pattern => $ability) {
            if (Str::is($pattern, $routeName)) {
                return $ability;
            }
        }

        return null;
    }

    /**
     * Named admin routes are protected by AdminAbility; these are the only
     * routes under /cpanellogin that are intentionally outside the matrix
     * (login/logout, password reset, self-service password change).
     *
     * @return array<int, string>
     */
    public static function selfServiceRouteAllowlist(): array
    {
        return [
            'admin.login',
            'admin.login.submit',
            'admin.logout',
            'admin.password.request',
            'admin.password.email',
            'admin.password.reset',
            'admin.password.store',
            'admin.change-password',
            'admin.change-password.submit',
            'admin.logout-other-sessions',
            'admin.mfa.challenge',
            'admin.mfa.challenge.submit',
            'admin.mfa.setup',
            'admin.mfa.setup.begin',
            'admin.mfa.enable',
            'admin.mfa.recovery-codes',
            'admin.mfa.recovery-codes.regenerate',
            'admin.mfa.disable',
        ];
    }
}
