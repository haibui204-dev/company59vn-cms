<?php

namespace App\Console\Commands;

use App\Services\PathContainment;
use App\Services\SlugService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B-11: read-only data integrity and PII inventory report.
 *
 * The legacy `oc_*` tables cannot carry foreign keys safely: the parent keys
 * are `BIGINT UNSIGNED` while the child columns are signed `INT`, so MySQL
 * rejects the constraint without a destructive column rewrite (OD-13 is
 * pending). This command is the periodic orphan check instead. It never
 * prints a name, email, phone, message, CV path or token.
 */
class CheckDataIntegrityCommand extends Command
{
    protected $signature = 'cms:data-integrity
                            {--json : Emit machine-readable JSON}
                            {--fail : Exit non-zero when an integrity error is found}
                            {--strict : Treat data-quality flags as failures too}';

    protected $description = 'Check legacy-table orphans, aliases, CV files, PII stores and audit coverage (read-only)';

    /**
     * Child table => [foreign key, parent table, parent key, nullable].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string, 4: bool}>
     */
    private array $relations = [
        ['congtrinhxaydung_description', 'congtrinhxaydung_id', 'congtrinhxaydung', 'congtrinhxaydung_id', false],
        ['congtrinhxaydung_image', 'congtrinhxaydung_id', 'congtrinhxaydung', 'congtrinhxaydung_id', false],
        ['news_description', 'news_id', 'news', 'news_id', false],
        ['news_image', 'news_id', 'news', 'news_id', false],
        ['duandautu_description', 'duandautu_id', 'duandautu', 'duandautu_id', false],
        ['duandautu_image', 'duandautu_id', 'duandautu', 'duandautu_id', false],
        ['congtythanhvien_description', 'congtythanhvien_id', 'congtythanhvien', 'congtythanhvien_id', false],
        ['category_description', 'category_id', 'category', 'category_id', false],
        ['equipment_description', 'equipment_id', 'equipment', 'equipment_id', false],
        ['recruitment_description', 'recruitment_id', 'recruitment', 'recruitment_id', false],
        ['recruitment_form', 'recruitment_id', 'recruitment', 'recruitment_id', false],
        ['formtuyendung', 'recruitment_id', 'recruitment', 'recruitment_id', true],
        ['menu_description', 'menu_id', 'menu', 'menu_id', false],
        ['hero_slide_description', 'hero_slide_id', 'hero_slide', 'hero_slide_id', false],
        ['history_timeline_description', 'timeline_id', 'history_timeline', 'timeline_id', false],
        ['leadership_description', 'leadership_id', 'leadership', 'leadership_id', false],
        ['video_description', 'video_id', 'video', 'video_id', false],
        ['gioithieu_description', 'gioithieu_id', 'gioithieu', 'gioithieu_id', false],
        ['copyright_description', 'copyright_id', 'copyright', 'copyright_id', false],
        ['capacity_report_description', 'report_id', 'capacity_report', 'report_id', false],
        ['user_roles', 'user_id', 'user', 'user_id', false],
        ['user_roles', 'role_id', 'roles', 'id', false],
        ['audit_logs', 'user_id', 'user', 'user_id', true],
    ];

    /**
     * Actions that must be observable for the B-11 audit-coverage checklist.
     *
     * @var array<int, string>
     */
    private array $requiredAuditActions = [
        'login',
        'login_failed',
        'logout',
        'user_created',
        'user_role_changed',
        'settings_updated',
        'pii_view',
        'cv_download',
        'export',
        'delete',
        'bulk_delete',
        'prune',
    ];

    public function handle(): int
    {
        $checks = [];

        $checks[] = $this->contactQuality();
        $checks = array_merge($checks, $this->cvFileQuality());
        $checks = array_merge($checks, $this->orphanChecks());
        $checks = array_merge($checks, $this->duplicateSlugChecks());
        $checks = array_merge($checks, $this->aliasChecks());
        $checks[] = $this->unusedPiiStore();
        $checks[] = $this->auditCoverage();
        $checks[] = $this->auditRetention();

        $errors = 0;
        $flags = 0;

        foreach ($checks as $check) {
            if ($check['severity'] === 'error' && $check['count'] > 0) {
                $errors++;
            }
            if ($check['severity'] === 'flag' && $check['count'] > 0) {
                $flags++;
            }
        }

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'driver' => DB::connection()->getDriverName(),
                'generated_at' => now()->toIso8601String(),
                'summary' => [
                    'checks' => count($checks),
                    'errors' => $errors,
                    'flags' => $flags,
                ],
                'checks' => $checks,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(
                ['Check', 'Severity', 'Count', 'Status'],
                array_map(fn (array $check) => [
                    $check['id'],
                    $check['severity'],
                    $check['count'],
                    $this->statusLabel($check),
                ], $checks)
            );

            $this->line(sprintf(
                '%d checks, %d errors, %d data-quality flags (driver: %s)',
                count($checks),
                $errors,
                $flags,
                DB::connection()->getDriverName()
            ));

            if ($errors > 0) {
                $this->warn('Integrity errors found. Review the JSON output (--json) for IDs; do not delete data without OD-13 and a verified backup.');
            }
            if ($flags > 0) {
                $this->warn('Data-quality flags found. Historical NULL messages and missing CV files cannot be reconstructed automatically.');
            }
        }

        if ($this->option('fail') && $errors > 0) {
            return self::FAILURE;
        }

        if ($this->option('strict') && ($errors > 0 || $flags > 0)) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function statusLabel(array $check): string
    {
        if ($check['severity'] === 'info') {
            return 'INFO';
        }

        if ($check['count'] === 0) {
            return 'OK';
        }

        return $check['severity'] === 'error' ? 'ERROR' : 'FLAG';
    }

    private function check(string $id, string $severity, int $count, string $message, array $details = []): array
    {
        return [
            'id' => $id,
            'severity' => $severity,
            'count' => $count,
            'message' => $message,
            'details' => $details,
        ];
    }

    private function contactQuality(): array
    {
        if (! Schema::hasTable('contact')) {
            return $this->check('contact.quality', 'info', 0, 'contact table not present');
        }

        $total = DB::table('contact')->count();
        $nullMessages = DB::table('contact')->whereNull('message')->count();
        $emptyMessages = DB::table('contact')->whereRaw("trim(coalesce(message, '')) = ''")->count();
        $ids = DB::table('contact')
            ->where(fn ($q) => $q->whereNull('message')->orWhereRaw("trim(coalesce(message, '')) = ''"))
            ->orderBy('contact_id')
            ->limit(50)
            ->pluck('contact_id')
            ->all();

        return $this->check(
            'contact.empty_message',
            'flag',
            $emptyMessages,
            'Historical contact rows without a message body; the legacy payload was not stored and cannot be reconstructed.',
            ['total' => $total, 'null' => $nullMessages, 'sample_ids' => $ids]
        );
    }

    private function cvFileQuality(): array
    {
        if (! Schema::hasTable('formtuyendung')) {
            return [$this->check('cv.file_presence', 'info', 0, 'formtuyendung table not present')];
        }

        $rows = DB::table('formtuyendung')
            ->whereNotNull('cv_file')
            ->where('cv_file', '!=', '')
            ->get(['formtuyendung_id', 'cv_file']);

        $missing = [];
        $unsafe = [];

        foreach ($rows as $row) {
            $path = (string) $row->cv_file;

            if (! PathContainment::isSafeRelative($path)) {
                $unsafe[] = $row->formtuyendung_id;
                continue;
            }

            $private = PathContainment::storagePath('local', $path, ['private/cv', 'cv']);
            $legacy = PathContainment::publicPath($path, ['uploads', 'cv']);

            if (($private === null || ! is_file($private)) && ($legacy === null || ! is_file($legacy))) {
                $missing[] = $row->formtuyendung_id;
            }
        }

        return [
            $this->check(
                'cv.file_presence',
                'flag',
                count($missing),
                'CV records whose stored file is absent from both private storage and the guarded legacy path.',
                ['sample_ids' => array_slice($missing, 0, 50), 'total_with_path' => $rows->count()]
            ),
            $this->check(
                'cv.unsafe_path',
                'error',
                count($unsafe),
                'CV paths rejected by PathContainment.',
                ['sample_ids' => array_slice($unsafe, 0, 50)]
            ),
        ];
    }

    /**
     * @return array<int, array>
     */
    private function orphanChecks(): array
    {
        $checks = [];

        foreach ($this->relations as [$child, $foreignKey, $parent, $parentKey, $nullable]) {
            if (! Schema::hasTable($child) || ! Schema::hasTable($parent)) {
                continue;
            }
            if (! Schema::hasColumn($child, $foreignKey) || ! Schema::hasColumn($parent, $parentKey)) {
                continue;
            }

            $query = DB::table($child.' as c')
                ->leftJoin($parent.' as p', 'p.'.$parentKey, '=', 'c.'.$foreignKey)
                ->whereNull('p.'.$parentKey);

            if ($nullable) {
                $query->whereNotNull('c.'.$foreignKey);
            }

            $count = $query->count();

            $checks[] = $this->check(
                'orphan.'.$child.'.'.$foreignKey,
                'error',
                $count,
                "Rows in {$child} whose {$foreignKey} has no parent in {$parent}.",
                ['child' => $child, 'parent' => $parent]
            );
        }

        return $checks;
    }

    /**
     * @return array<int, array>
     */
    private function duplicateSlugChecks(): array
    {
        $checks = [];

        $tables = [];
        foreach (SlugService::TYPES as $config) {
            $tables[$config['table']] = $config['key'];
        }
        $tables['category'] = 'category_id';

        foreach ($tables as $table => $key) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'slug')) {
                continue;
            }

            $duplicates = DB::table($table)
                ->select('slug', DB::raw('count(*) as total'))
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->groupBy('slug')
                ->havingRaw('count(*) > 1')
                ->get();

            $checks[] = $this->check(
                'duplicate_slug.'.$table,
                'error',
                $duplicates->count(),
                "Duplicate non-empty slug values in {$table}.",
                ['sample_slugs' => $duplicates->take(20)->pluck('slug')->all()]
            );
        }

        return $checks;
    }

    /**
     * @return array<int, array>
     */
    private function aliasChecks(): array
    {
        if (! Schema::hasTable('url_alias_description')) {
            return [$this->check('alias.integrity', 'info', 0, 'url_alias_description table not present')];
        }

        $empty = DB::table('url_alias_description')
            ->whereRaw("trim(coalesce(link_than_thien, '')) = ''")
            ->count();

        $orphans = 0;
        $sample = [];

        $rows = DB::table('url_alias_description')->get(['url_alias_id', 'query']);

        foreach ($rows as $row) {
            $query = (string) $row->query;
            $matched = false;

            foreach (array_keys(SlugService::TYPES) as $type) {
                $id = SlugService::entityIdFromQuery($type, $query);

                if ($id === null) {
                    continue;
                }

                $matched = true;
                $config = SlugService::config($type);

                if (! Schema::hasTable($config['table'])) {
                    continue;
                }

                if (! DB::table($config['table'])->where($config['key'], $id)->exists()) {
                    $orphans++;
                    if (count($sample) < 50) {
                        $sample[] = $row->url_alias_id;
                    }
                }

                break;
            }

            if (! $matched && str_contains($query, '_id=')) {
                $orphans++;
                if (count($sample) < 50) {
                    $sample[] = $row->url_alias_id;
                }
            }
        }

        return [
            $this->check(
                'alias.empty_link',
                'error',
                $empty,
                'url_alias rows with an empty friendly URL.',
            ),
            $this->check(
                'alias.orphan_entity',
                'error',
                $orphans,
                'Alias rows whose query id has no entity, or whose query cannot be parsed.',
                ['sample_alias_ids' => $sample]
            ),
        ];
    }

    private function unusedPiiStore(): array
    {
        $counts = [];

        foreach (['contact_enquiries', 'job_applications', 'contact_locations'] as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
            }
        }

        $rows = array_sum($counts);

        return $this->check(
            'legacy_pii.unused_store',
            'flag',
            (int) ($counts['contact_enquiries'] ?? 0) + (int) ($counts['job_applications'] ?? 0),
            'Unused target-schema tables that can hold PII outside the admin UI. Disposition requires OD-13; see docs/data/DUAL-SCHEMA-PII-INVENTORY.md.',
            $counts
        );
    }

    private function auditCoverage(): array
    {
        if (! Schema::hasTable('audit_logs')) {
            return $this->check('audit.coverage', 'info', 0, 'audit_logs table not present');
        }

        $present = DB::table('audit_logs')->distinct()->pluck('action')->all();
        $missing = array_values(array_diff($this->requiredAuditActions, $present));

        return $this->check(
            'audit.coverage',
            'info',
            count($missing),
            'Required audit action classes not yet observed in this database.',
            ['missing_actions' => $missing, 'observed_actions' => count($present)]
        );
    }

    private function auditRetention(): array
    {
        return $this->check(
            'audit.retention',
            'info',
            (int) config('audit.retention_days', 0),
            'Configured audit retention in days (0 = no policy, automatic pruning disabled).',
            ['prune_enabled' => (bool) config('audit.prune_enabled', false)]
        );
    }
}
