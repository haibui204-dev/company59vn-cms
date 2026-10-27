<?php

namespace App\Console\Commands;

use App\Services\SlugService;
use Illuminate\Console\Command;

class BackfillSlugs extends Command
{
    protected $signature = 'cms:backfill-slugs
        {--type= : Only backfill one entity type (project, news, investment, subsidiary)}
        {--dry-run : Report what would change without writing}';

    protected $description = 'Backfill the indexed canonical slug columns for projects, news, investments and subsidiaries (B-08)';

    public function handle(): int
    {
        $type = $this->option('type');

        if ($type !== null && ! isset(SlugService::TYPES[$type])) {
            $this->error('Unknown type: '.$type);
            $this->line('Valid types: '.implode(', ', array_keys(SlugService::TYPES)));

            return self::FAILURE;
        }

        $stats = SlugService::backfill($type, (bool) $this->option('dry-run'));

        foreach ($stats as $entityType => $row) {
            $this->line(sprintf(
                '%s: filled=%d collisions=%d alias=%d kept=%d',
                $entityType,
                $row['filled'],
                $row['collisions'],
                $row['alias'],
                $row['kept']
            ));
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run: no rows were written.');
        }

        return self::SUCCESS;
    }
}
