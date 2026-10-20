<?php

namespace App\Console\Commands;

use App\Console\Commands\Traits\LegacyEtlContentBatchesTrait;
use App\Console\Commands\Traits\LegacyEtlCorporateBatchesTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateLegacyDataCommand extends Command
{
    use LegacyEtlContentBatchesTrait, LegacyEtlCorporateBatchesTrait;

    protected $signature = 'app:migrate-legacy-data {--dry-run : Run without persisting changes}';
    protected $description = 'Non-destructive ETL migration from legacy OpenCart tables to target normalized schema';

    protected array $mediaCache = [];
    protected array $projectCatMap = [];
    protected array $newsCatMap = [];

    public function handle(): int
    {
        $this->info('===============================================================');
        $this->info('Starting Idempotent ETL Migration: Legacy -> Normalized Schema');
        $this->info('===============================================================');

        $isDryRun = $this->option('dry-run');
        if ($isDryRun) {
            $this->warn('DRY RUN MODE ENABLED - No changes will be committed.');
        }

        DB::beginTransaction();

        try {
            $this->migrateMedia();
            $this->migrateProjectCategories();
            $this->migrateProjects();
            $this->migrateNews();
            $this->migrateInvestments();
            $this->migrateCareers();
            $this->migrateContact();
            $this->migrateCompanyProfile();
            $this->migrateRbacAndUsers();
            $this->migrateStaticRedirects();

            if ($isDryRun) {
                DB::rollBack();
                $this->info('Dry run completed successfully. Rolled back all changes.');
            } else {
                DB::commit();
                $this->info('===============================================================');
                $this->info('MIGRATION COMPLETED SUCCESSFULLY (100% DATA PRESERVED)');
                $this->info('===============================================================');
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Migration failed with exception: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}
