<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->call(function () {
            $dir = storage_path('app/temp');
            if (!is_dir($dir)) return;
            foreach (glob($dir . '/CV_Goi_Ung_Vien_*.zip') ?: [] as $f) {
                if (is_file($f) && (time() - filemtime($f)) > 86400) {
                    @unlink($f);
                }
            }
        })->daily();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
    }
}
