<?php

/*
|--------------------------------------------------------------------------
| Admin authorization matrix (B-05 / audit P0-5)
|--------------------------------------------------------------------------
|
| OD-10 is a PROTECTED owner decision. The values below are the audit
| recommendation implemented as the *proposed default*; they are not an
| owner approval. Relaxing or tightening a role is a configuration change
| here (no code change), followed by the route-inventory test.
|
| Ability               | superadmin | admin | editor
| --------------------- | ---------- | ----- | ------
| admin.access          |    yes     |  yes  |  yes
| content.view          |    yes     |  yes  |  yes
| content.create        |    yes     |  yes  |  yes
| content.update        |    yes     |  yes  |  yes
| content.delete        |    yes     |  yes  |  no    (single + bulk)
| content.import        |    yes     |  yes  |  no
| pii.view              |    yes     |  yes  |  no
| pii.export            |    yes     |  yes  |  no    (CV download + ZIP)
| settings.view         |    yes     |  yes  |  no
| settings.update       |    yes     |  yes  |  no    (approved settings)
| tracking.update       |    yes     |  no   |  no    (GA id / map embed)
| seo.view              |    yes     |  yes  |  no    (redirects / aliases)
| seo.manage            |    yes     |  yes  |  no
| users.manage          |    yes     |  no   |  no
| audit.view            |    yes     |  no*  |  no
| audit.export          |    yes     |  no*  |  no
| audit.prune           |    yes     |  no   |  no
| exports.run           |    yes     |  yes  |  no    (CSV exports)
| api.docs.view         |    yes     |  no   |  no
|
| (*) Default is superadmin-only audit read/export/prune. If OD-10 later
|     approves admin read-only audit access, add `audit.view` (and only
|     then `audit.export`) to the admin role below. Do not add
|     `audit.prune` for admin.
|
| Editor is deliberately "content create/edit only": no delete/bulk,
| no PII, no audit, no settings, no SEO surface, no exports.
|
| Redirects and URL aliases are an SEO/settings surface, so writes are
| admin+ by default. If the owner later disagrees, grant `seo.manage` to
| editor here; the route map and tests pick it up unchanged.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | The complete vocabulary. A route or controller may only reference an
    | ability listed here; the inventory test fails on an unknown name.
    |
    */
    'abilities' => [
        'admin.access',
        'content.view',
        'content.create',
        'content.update',
        'content.delete',
        'content.import',
        'pii.view',
        'pii.export',
        'settings.view',
        'settings.update',
        'tracking.update',
        'seo.view',
        'seo.manage',
        'users.manage',
        'audit.view',
        'audit.export',
        'audit.prune',
        'exports.run',
        'api.docs.view',
    ],

    /*
    |--------------------------------------------------------------------------
    | Role → ability grants
    |--------------------------------------------------------------------------
    |
    | `*` means every ability in the list above. Unknown roles receive no
    | admin capability (fail closed).
    |
    */
    'roles' => [
        'superadmin' => ['*'],

        'admin' => [
            'admin.access',
            'content.view',
            'content.create',
            'content.update',
            'content.delete',
            'content.import',
            'pii.view',
            'pii.export',
            'settings.view',
            'settings.update',
            'seo.view',
            'seo.manage',
            'exports.run',
            // audit.* and users.manage and tracking.update intentionally absent.
        ],

        'editor' => [
            'admin.access',
            'content.view',
            'content.create',
            'content.update',
            // no delete/bulk, no PII, no audit, no settings, no SEO, no exports.
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Route → ability rules
    |--------------------------------------------------------------------------
    |
    | Ordered: the first matching pattern wins, so put exact/exceptional
    | routes before the generic `admin.*` fallbacks. Patterns use Laravel
    | `Str::is()` semantics (`*` matches any run of characters).
    |
    | `App\Http\Middleware\AdminAbility` aborts 403 when an admin route has
    | no rule (fail closed), and `AdminRouteInventoryTest` asserts that every
    | protected admin/API route resolves to an ability from the list above.
    |
    */
    'route_abilities' => [
        // Self / dashboard.
        'admin.dashboard' => 'admin.access',
        'admin.'          => 'admin.access', // literal name of /cpanellogin/dashboard
        'admin.image.upload' => 'content.create',
        'admin.api.quick-search' => 'admin.access',

        // PII (candidate CVs and contact inbox).
        'admin.formtuyendung.index' => 'pii.view',
        'admin.formtuyendung.status' => 'content.update',
        'admin.formtuyendung.download' => 'pii.export',
        'admin.formtuyendung.bulk-download-zip' => 'pii.export',
        'admin.formtuyendung.destroy' => 'content.delete',
        'admin.formtuyendung.bulk-delete' => 'content.delete',
        'admin.contact.index' => 'pii.view',
        'admin.contact.status' => 'content.update',
        'admin.contact.destroy' => 'content.delete',
        'admin.contact.bulk-delete' => 'content.delete',

        // Audit trail (superadmin-only default; see OD-10 note above).
        'admin.audit-logs.index' => 'audit.view',
        'admin.audit-logs.export' => 'audit.export',
        'admin.audit-logs.prune' => 'audit.prune',

        // Users and settings.
        'admin.users.*' => 'users.manage',
        'admin.settings.index' => 'settings.view',
        'admin.settings.update' => 'settings.update',

        // SEO redirects and URL aliases (admin+ surface).
        'admin.redirects.index' => 'seo.view',
        'admin.url-alias.index' => 'seo.view',
        'admin.redirects.store' => 'seo.manage',
        'admin.url-alias.store' => 'seo.manage',
        'admin.redirects.destroy' => 'seo.manage',
        'admin.redirects.bulk-delete' => 'seo.manage',
        'admin.url-alias.destroy' => 'seo.manage',
        'admin.url-alias.bulk-delete' => 'seo.manage',

        // Exports / imports.
        'admin.export.csv' => 'exports.run',
        'admin.equipment.import-csv' => 'content.import',

        // B-16 draft previews: read-only content surface. Editors with
        // content.view may inspect their own drafts; no publish/write right.
        'admin.previews.*' => 'content.view',

        // Bulk batch jobs are destructive by nature.
        'admin.batch.*' => 'content.delete',

        // Generic content CRUD. Destructive/bulk rules first.
        'admin.*.bulk-delete' => 'content.delete',
        'admin.*.bulk-status' => 'content.delete',
        'admin.*.bulk-category' => 'content.delete',
        'admin.*.reset' => 'content.delete',
        'admin.*.destroy' => 'content.delete',
        'admin.*.store' => 'content.create',
        'admin.*.upload' => 'content.create',
        'admin.*.update' => 'content.update',
        'admin.*.sync' => 'content.update',
        'admin.*.index' => 'content.view',
        'admin.*.create' => 'content.view',
        'admin.*.edit' => 'content.view',
        'admin.*.api' => 'content.view',

        // Authenticated API (routes names added in routes/api.php).
        'api.admin.projects.store' => 'content.create',
        'api.admin.projects.update' => 'content.update',
        'api.admin.projects.destroy' => 'content.delete',
        'api.admin.news.store' => 'content.create',
        'api.admin.news.update' => 'content.update',
        'api.admin.news.destroy' => 'content.delete',
        'api.admin.settings.update' => 'settings.update',
    ],
];
