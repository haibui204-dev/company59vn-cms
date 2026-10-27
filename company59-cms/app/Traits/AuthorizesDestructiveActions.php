<?php

namespace App\Traits;

use App\Support\AdminPermissions;

/**
 * Controller-level defence in depth for the admin ability matrix.
 *
 * The AdminAbility route middleware is the primary gate; these helpers are
 * called at the top of sensitive methods so no data is read before the check
 * even if a route rule is ever missing.
 */
trait AuthorizesDestructiveActions
{
    protected function authorizeDestructive(): void
    {
        AdminPermissions::authorize('content.delete');
    }

    protected function authorizePiiAccess(): void
    {
        AdminPermissions::authorize('pii.view');
    }

    protected function authorizePiiExport(): void
    {
        AdminPermissions::authorize('pii.export');
    }

    protected function authorizeAuditRead(): void
    {
        AdminPermissions::authorize('audit.view');
    }

    protected function authorizeAuditExport(): void
    {
        AdminPermissions::authorize('audit.export');
    }

    protected function authorizeAuditPrune(): void
    {
        AdminPermissions::authorize('audit.prune');
    }

    protected function authorizeSettingsAccess(): void
    {
        AdminPermissions::authorize('settings.view');
    }

    protected function authorizeSettingsUpdate(): void
    {
        AdminPermissions::authorize('settings.update');
    }

    protected function authorizeSeoView(): void
    {
        AdminPermissions::authorize('seo.view');
    }

    protected function authorizeSeoWrite(): void
    {
        AdminPermissions::authorize('seo.manage');
    }

    protected function authorizeExports(): void
    {
        AdminPermissions::authorize('exports.run');
    }
}
