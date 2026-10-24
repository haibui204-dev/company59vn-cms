<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckContactIntegrityCommand extends Command
{
    protected $signature = 'cms:check-contact-integrity {--fail : Return a non-zero exit code when historical NULL rows exist}';

    protected $description = 'Audit historical contact rows for the pre-fix NULL message/ip_address data loss.';

    public function handle(): int
    {
        if (!Schema::hasTable('contact')) {
            $this->error('The contact table does not exist.');
            return self::FAILURE;
        }

        $total = DB::table('contact')->count();
        $nullMessages = DB::table('contact')->whereNull('message')->count();
        $nullIps = DB::table('contact')->whereNull('ip_address')->count();

        $this->table(['Metric', 'Count'], [
            ['Total contact rows', $total],
            ['Historical rows with NULL message', $nullMessages],
            ['Historical rows with NULL ip_address', $nullIps],
        ]);

        if ($nullMessages > 0) {
            $this->warn('Historical NULL messages cannot be reconstructed (the legacy payload was not stored). Review/export these rows before pruning.');
        }

        if ($this->option('fail') && $nullMessages > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
