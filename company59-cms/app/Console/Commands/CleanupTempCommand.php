<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanupTempCommand extends Command
{
    protected $signature = 'cms:cleanup-temp {--hours=24 : Age threshold in hours}';

    protected $description = 'Remove stale CV ZIP archives from storage/app/temp (pattern + age scoped).';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $directory = storage_path('app/temp');

        if (!is_dir($directory)) {
            $this->info('Temp directory does not exist; nothing to clean.');
            return self::SUCCESS;
        }

        $deleted = 0;
        foreach (glob($directory . '/CV_Goi_Ung_Vien_*.zip') ?: [] as $file) {
            if (is_file($file) && (time() - filemtime($file)) > ($hours * 3600)) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }

        $this->info("Removed {$deleted} stale CV archive(s).");

        return self::SUCCESS;
    }
}
