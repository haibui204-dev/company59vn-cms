<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * B-05 route inventory: proves that every protected admin/API route resolves
 * to an ability in the matrix, and that only self-service routes sit outside
 * the AdminAbility middleware.
 */
class AdminRouteInventoryTest extends TestCase
{
    /**
     * @return array<int, \Illuminate\Routing\Route>
     */
    private function adminRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (str_starts_with($uri, 'cpanellogin') || str_starts_with($uri, 'api/v1/admin')) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    public function test_every_admin_ability_route_has_a_matrix_rule(): void
    {
        $checked = 0;

        foreach ($this->adminRoutes() as $route) {
            if (! in_array('admin.ability', $route->gatherMiddleware(), true)) {
                continue;
            }

            $checked++;
            $name = $route->getName();

            $this->assertNotNull(
                $name,
                "Protected route {$route->uri()} has no name, so its ability cannot be resolved."
            );

            $ability = AdminPermissions::abilityForRoute($name);

            $this->assertNotNull(
                $ability,
                "Admin route '{$name}' ({$route->uri()}) has no ability rule in config/admin_permissions.php."
            );

            $this->assertContains(
                $ability,
                AdminPermissions::abilities(),
                "Admin route '{$name}' maps to unknown ability '{$ability}'."
            );
        }

        $this->assertGreaterThan(100, $checked, 'The admin route inventory is unexpectedly small.');
    }

    public function test_only_self_service_admin_routes_skip_the_matrix(): void
    {
        $allowlist = AdminPermissions::selfServiceRouteAllowlist();
        $unprotected = [];

        foreach ($this->adminRoutes() as $route) {
            if (in_array('admin.ability', $route->gatherMiddleware(), true)) {
                continue;
            }

            $name = $route->getName();

            if ($name !== null && in_array($name, $allowlist, true)) {
                continue;
            }

            $unprotected[] = ($name ?? 'NULL') . ' ' . implode('|', $route->methods()) . ' /' . $route->uri();
        }

        $this->assertSame(
            [],
            $unprotected,
            "Admin routes without a matrix rule and not explicitly self-service:\n" . implode("\n", $unprotected)
        );
    }

    public function test_every_api_admin_route_is_protected_and_named(): void
    {
        $seen = 0;

        foreach ($this->adminRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/admin')) {
                continue;
            }

            $seen++;
            $name = $route->getName();

            $this->assertNotNull($name, "API admin route {$route->uri()} must be named.");
            $this->assertNotNull(AdminPermissions::abilityForRoute($name), "API route '{$name}' has no rule.");
            $this->assertContains('admin.ability', $route->gatherMiddleware());

            if (in_array('DELETE', $route->methods(), true)) {
                $this->assertContains(
                    'admin.destructive',
                    $route->gatherMiddleware(),
                    "API DELETE route {$route->uri()} must carry admin.destructive."
                );
            }
        }

        $this->assertSame(7, $seen, 'Unexpected number of /api/v1/admin routes.');
    }

    public function test_matrix_role_grants_match_the_approved_default(): void
    {
        $superadmin = new User(['role' => 'superadmin']);
        $admin = new User(['role' => 'admin']);
        $editor = new User(['role' => 'editor']);
        $roleless = new User();

        // Superadmin: everything.
        foreach (AdminPermissions::abilities() as $ability) {
            $this->assertTrue(AdminPermissions::allows($superadmin, $ability), "superadmin missing {$ability}");
        }

        // Admin: content/PII/exports/settings/SEO, no users/audit/tracking.
        foreach ([
            'content.delete', 'content.import', 'pii.view', 'pii.export',
            'settings.view', 'settings.update', 'seo.view', 'seo.manage', 'exports.run',
        ] as $ability) {
            $this->assertTrue(AdminPermissions::allows($admin, $ability), "admin missing {$ability}");
        }
        foreach (['users.manage', 'audit.view', 'audit.export', 'audit.prune', 'tracking.update', 'api.docs.view'] as $ability) {
            $this->assertFalse(AdminPermissions::allows($admin, $ability), "admin must not have {$ability}");
        }

        // Editor: content read/create/edit only.
        foreach (['admin.access', 'content.view', 'content.create', 'content.update'] as $ability) {
            $this->assertTrue(AdminPermissions::allows($editor, $ability), "editor missing {$ability}");
        }
        foreach ([
            'content.delete', 'content.import', 'pii.view', 'pii.export',
            'settings.view', 'settings.update', 'tracking.update', 'seo.view', 'seo.manage',
            'users.manage', 'audit.view', 'audit.export', 'audit.prune', 'exports.run', 'api.docs.view',
        ] as $ability) {
            $this->assertFalse(AdminPermissions::allows($editor, $ability), "editor must not have {$ability}");
        }

        // Unknown/empty role fails closed.
        $this->assertSame([], AdminPermissions::for(null));
        $this->assertSame([], AdminPermissions::for($roleless));
    }
}
