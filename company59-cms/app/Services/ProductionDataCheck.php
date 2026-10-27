<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Read-only production demo-content check (B-03 / P0-2).
 *
 * Detects demo markers, seeded demo record ranges and demo/fixture accounts in
 * content tables. It is deliberately read-only and PII-safe: candidate, contact,
 * CV, token and audit tables are listed as excluded in the manifest and are
 * never queried.
 */
class ProductionDataCheck
{
    /** @var array<string, mixed> */
    private array $manifest;

    /**
     * @param array<string, mixed>|null $manifest Test seam; production reads database/seeders/demo-content-manifest.php.
     */
    public function __construct(?array $manifest = null)
    {
        if ($manifest === null) {
            /** @var array<string, mixed> $loaded */
            $loaded = require database_path('seeders/demo-content-manifest.php');
            $manifest = $loaded;
        }

        $this->manifest = $manifest;
    }

    /**
     * @return array{
     *     ok: bool,
     *     findings: list<array<string, mixed>>,
     *     summary: array{tables_scanned: int, markers_checked: int, findings: int},
     *     od14_status: string
     * }
     */
    public function check(): array
    {
        $findings = [];

        foreach ($this->markerFindings() as $finding) {
            $findings[] = $finding;
        }

        foreach ($this->demoRecordFindings() as $finding) {
            $findings[] = $finding;
        }

        $demoUserFinding = $this->demoUserFinding();

        if ($demoUserFinding !== null) {
            $findings[] = $demoUserFinding;
        }

        return [
            'ok' => $findings === [],
            'findings' => $findings,
            'summary' => [
                'tables_scanned' => count($this->scanTables()),
                'markers_checked' => count($this->markers()),
                'findings' => count($findings),
            ],
            'od14_status' => (string) ($this->manifest['owner_decision']['status'] ?? 'unknown'),
        ];
    }

    public function passes(): bool
    {
        return $this->check()['ok'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function markerFindings(): array
    {
        $findings = [];
        $markers = $this->markers();

        foreach ($this->scanTables() as $table => $columns) {
            if (! $this->tableExists($table)) {
                continue;
            }

            $columns = array_values(array_filter(
                $columns,
                fn ($column): bool => is_string($column) && $this->columnExists($table, $column)
            ));

            if ($columns === []) {
                continue;
            }

            try {
                if (! DB::table($table)->exists()) {
                    continue;
                }
            } catch (Throwable $exception) {
                $findings[] = $this->errorFinding($table, $exception);
                continue;
            }

            foreach ($markers as $marker) {
                $value = (string) ($marker['value'] ?? '');

                if ($value === '') {
                    continue;
                }

                try {
                    $query = DB::table($table)->where(function ($query) use ($columns, $value): void {
                        foreach ($columns as $column) {
                            $query->orWhere($column, 'like', '%' . $value . '%');
                        }
                    });

                    $count = (int) $query->count();

                    if ($count === 0) {
                        continue;
                    }

                    $findings[] = [
                        'code' => 'demo_marker',
                        'severity' => 'fail',
                        'table' => $table,
                        'marker' => $value,
                        'label' => (string) ($marker['label'] ?? 'demo marker'),
                        'count' => $count,
                        'sample' => $this->sampleKeys($table, clone $query),
                    ];
                } catch (Throwable $exception) {
                    $findings[] = $this->errorFinding($table, $exception);
                }
            }
        }

        return $findings;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function demoRecordFindings(): array
    {
        $findings = [];
        $records = $this->manifest['demo_records'] ?? [];

        if (! is_array($records)) {
            return $findings;
        }

        foreach ($records as $record) {
            if (! is_array($record)) {
                continue;
            }

            $table = (string) ($record['table'] ?? '');
            $key = (string) ($record['key'] ?? '');
            $ids = array_values(array_filter((array) ($record['ids'] ?? []), 'is_scalar'));

            if ($table === '' || $key === '' || $ids === [] || ! $this->tableExists($table) || ! $this->columnExists($table, $key)) {
                continue;
            }

            $signature = $record['signature'] ?? null;

            if (is_array($signature)) {
                $signatureColumn = (string) ($signature['column'] ?? '');
                $signatureValues = array_values(array_filter((array) ($signature['values'] ?? []), 'is_scalar'));

                if ($signatureColumn === '' || $signatureValues === [] || ! $this->columnExists($table, $signatureColumn)) {
                    // Without a usable signature, do not flag by ID alone: a real
                    // record can legitimately reuse an ID after cleanup.
                    continue;
                }
            }

            try {
                $query = DB::table($table)->whereIn($key, $ids);

                if (is_array($signature)) {
                    $query->whereIn((string) $signature['column'], array_values((array) $signature['values']));
                }

                $count = (int) $query->count();

                if ($count === 0) {
                    continue;
                }

                $findings[] = [
                    'code' => 'demo_record',
                    'severity' => 'fail',
                    'table' => $table,
                    'marker' => $key . ' in seeded demo range',
                    'label' => (string) ($record['label'] ?? 'seeded demo records'),
                    'count' => $count,
                    'sample' => $this->sampleKeys($table, clone $query),
                ];
            } catch (Throwable $exception) {
                $findings[] = $this->errorFinding($table, $exception);
            }
        }

        return $findings;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function demoUserFinding(): ?array
    {
        if (! $this->tableExists('user')) {
            return null;
        }

        $config = $this->manifest['demo_users'] ?? [];

        if (! is_array($config)) {
            return null;
        }

        $usernames = array_values(array_filter((array) ($config['usernames'] ?? []), 'is_string'));
        $emails = array_values(array_filter((array) ($config['emails'] ?? []), 'is_string'));
        $patterns = array_values(array_filter((array) ($config['patterns'] ?? []), 'is_string'));

        try {
            $query = DB::table('user')->where(function ($query) use ($usernames, $emails, $patterns): void {
                if ($usernames !== []) {
                    $query->orWhereIn('username', $usernames);
                }

                if ($emails !== []) {
                    $query->orWhereIn('email', $emails);
                }

                foreach ($patterns as $pattern) {
                    $query->orWhere('username', 'like', $pattern);
                }
            });

            $count = (int) $query->count();

            if ($count === 0) {
                return null;
            }

            return [
                'code' => 'demo_user',
                'severity' => 'fail',
                'table' => 'user',
                'marker' => 'demo/fixture account',
                'label' => 'Demo or fixture administrator account present',
                'count' => $count,
                'sample' => DB::table('user')
                    ->where(function ($query) use ($usernames, $emails, $patterns): void {
                        if ($usernames !== []) {
                            $query->orWhereIn('username', $usernames);
                        }

                        if ($emails !== []) {
                            $query->orWhereIn('email', $emails);
                        }

                        foreach ($patterns as $pattern) {
                            $query->orWhere('username', 'like', $pattern);
                        }
                    })
                    ->orderBy('user_id')
                    ->limit(5)
                    ->pluck('username')
                    ->map(static fn ($username): string => (string) $username)
                    ->all(),
            ];
        } catch (Throwable $exception) {
            return $this->errorFinding('user', $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function errorFinding(string $table, Throwable $exception): array
    {
        return [
            'code' => 'demo_check_error',
            'severity' => 'fail',
            'table' => $table,
            'marker' => 'check failed',
            'label' => 'Demo-content check could not read ' . $table . ': ' . $exception->getMessage(),
            'count' => 0,
            'sample' => [],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function scanTables(): array
    {
        $tables = $this->manifest['scan']['tables'] ?? [];

        if (! is_array($tables)) {
            return [];
        }

        $normalised = [];

        foreach ($tables as $table => $columns) {
            if (! is_string($table) || $table === '') {
                continue;
            }

            $normalised[$table] = is_array($columns)
                ? array_values(array_filter($columns, 'is_string'))
                : [];
        }

        return $normalised;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function markers(): array
    {
        $markers = $this->manifest['markers'] ?? [];

        if (! is_array($markers)) {
            return [];
        }

        return array_values(array_filter(
            $markers,
            static fn ($marker): bool => is_array($marker) && is_string($marker['value'] ?? null)
        ));
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (Throwable $exception) {
            return false;
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            return Schema::hasColumn($table, $column);
        } catch (Throwable $exception) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function sampleKeys(string $table, \Illuminate\Database\Query\Builder $query): array
    {
        try {
            $columns = Schema::getColumnListing($table);
            $key = $columns[0] ?? null;

            if ($key === null) {
                return [];
            }

            return $query->select($key)->limit(5)->pluck($key)
                ->map(static fn ($value): string => (string) $value)
                ->all();
        } catch (Throwable $exception) {
            return [];
        }
    }
}
