<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TempCleanupCommandTest extends TestCase
{
    public function test_scheduled_cleanup_removes_only_stale_cv_zips(): void
    {
        $directory = storage_path('app/temp');
        File::ensureDirectoryExists($directory);

        $stale = $directory . '/CV_Goi_Ung_Vien_stale_' . uniqid() . '.zip';
        $fresh = $directory . '/CV_Goi_Ung_Vien_fresh_' . uniqid() . '.zip';
        $unrelated = $directory . '/unrelated_' . uniqid() . '.zip';

        File::put($stale, 'stale');
        File::put($fresh, 'fresh');
        File::put($unrelated, 'keep');
        touch($stale, time() - 90000);
        touch($unrelated, time() - 90000);

        try {
            $this->artisan('cms:cleanup-temp', ['--hours' => 24])
                ->expectsOutputToContain('Removed 1 stale CV archive(s)')
                ->assertExitCode(0);

            $this->assertFileDoesNotExist($stale);
            $this->assertFileExists($fresh);
            $this->assertFileExists($unrelated);
        } finally {
            File::delete([$stale, $fresh, $unrelated]);
        }
    }
}
