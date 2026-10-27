<?php

namespace App\Console\Commands;

use App\Services\ProductionDataCheck;
use Database\Seeders\SeederInventory;
use Illuminate\Console\Command;

/**
 * Read-only dry run for demo content. It never deletes or updates anything:
 * cleanup is owner-gated and documented in docs/deployment/demo-content-cleanup.md.
 */
class AuditDemoContentCommand extends Command
{
    protected $signature = 'cms:demo-content-audit
                            {--json : Emit the structured report as JSON}';

    protected $description = 'Dry-run audit for demo content, seeded demo records and demo accounts (read-only).';

    public function handle(ProductionDataCheck $check): int
    {
        $report = $check->check();
        $decision = SeederInventory::ownerDecision();

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'command' => 'cms:demo-content-audit',
                'read_only' => true,
                'od14' => [
                    'status' => $decision['status'] ?? 'unknown',
                    'summary' => $decision['summary'] ?? null,
                ],
                'ok' => $report['ok'],
                'summary' => $report['summary'],
                'findings' => $report['findings'],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return $report['ok'] ? self::SUCCESS : self::FAILURE;
        }

        $this->info('===============================================================');
        $this->info('  COMPANY 59 - DEMO CONTENT AUDIT (READ-ONLY DRY RUN)          ');
        $this->info('===============================================================');
        $this->newLine();
        $this->line('OD-14 production content baseline: ' . strtoupper((string) ($decision['status'] ?? 'unknown')));
        $this->line('Scanned content tables: ' . $report['summary']['tables_scanned']
            . ' | markers: ' . $report['summary']['markers_checked']);
        $this->newLine();

        if ($report['findings'] === []) {
            $this->info('✔ PASS - no demo content, seeded demo records or demo accounts detected.');
            $this->newLine();
            $this->line('No data was changed. Production content still requires the OD-14 owner baseline.');

            return self::SUCCESS;
        }

        $rows = array_map(static function (array $finding): array {
            $sample = $finding['sample'] ?? [];

            return [
                'Code' => (string) ($finding['code'] ?? ''),
                'Table' => (string) ($finding['table'] ?? ''),
                'Marker' => (string) ($finding['marker'] ?? ''),
                'Rows' => (string) ($finding['count'] ?? 0),
                'Sample IDs' => implode(', ', array_slice((array) $sample, 0, 5)),
                'Description' => (string) ($finding['label'] ?? ''),
            ];
        }, $report['findings']);

        $this->table(['Code', 'Table', 'Marker', 'Rows', 'Sample IDs', 'Description'], $rows);
        $this->newLine();
        $this->warn('✖ FAIL - ' . count($report['findings']) . ' demo-content finding(s). No data was changed.');
        $this->line('Cleanup is owner-gated: take a verified backup, review docs/deployment/demo-content-cleanup.md,');
        $this->line('and never run migrate:fresh against an existing database.');

        return self::FAILURE;
    }
}
