<?php

namespace Tests\Feature;

use App\Contracts\VirusScannerDriver;
use App\Models\Formtuyendung;
use App\Models\Recruitment;
use App\Models\User;
use App\Services\Uploads\ClamAvCommandScanner;
use App\Services\Uploads\VirusScanner;
use App\Services\Uploads\VirusScanResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * B-12: the CV/PDF malware-scanning hook.
 *
 * The hook is disabled by default because no ClamAV binary is installed. These
 * tests prove the disabled path is a no-op and the enabled path rejects an
 * infected file before it is persisted.
 */
class UploadScanningTest extends TestCase
{
    /** @var string[] */
    private array $cleanupFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];

        parent::tearDown();
    }

    private function recruitment(): Recruitment
    {
        return Recruitment::first() ?: Recruitment::create([
            'quantity' => 1,
            'salary_range' => '20-30 Triệu',
            'work_location' => 'Hà Nội',
            'status' => 1,
        ]);
    }

    public function test_hook_is_disabled_by_default_and_never_calls_the_driver(): void
    {
        $this->assertFalse((bool) config('uploads.av.enabled'), 'B-12 ships the AV hook disabled.');

        $fake = new B12FakeVirusScannerDriver(VirusScanResult::infected('Should not be called'));
        $this->app->instance(VirusScannerDriver::class, $fake);

        $result = app(VirusScanner::class)->scan($this->fakePdfUpload());

        $this->assertTrue($result->isDisabled());
        $this->assertCount(0, $fake->scanned);
    }

    public function test_enabled_clean_scanner_allows_a_cv_upload_and_is_called(): void
    {
        Storage::fake('local');
        config(['uploads.av.enabled' => true]);

        $fake = new B12FakeVirusScannerDriver(VirusScanResult::clean());
        $this->app->instance(VirusScannerDriver::class, $fake);

        $job = $this->recruitment();
        $email = 'b12_clean_' . uniqid() . '@test.vn';

        $response = $this->post('/tuyen-dung/nop-ho-so', [
            'recruitment_id' => $job->recruitment_id,
            'fullname' => 'B12 Clean Candidate',
            'email' => $email,
            'phone' => '0912345678',
            'cover_letter' => 'B-12 scanner test.',
            'cv_file' => $this->fakePdfUpload('b12_clean.pdf'),
        ]);

        $response->assertSessionHas('success');
        $this->assertCount(1, $fake->scanned, 'The enabled scanner must inspect the CV.');

        $submission = Formtuyendung::where('email', $email)->first();
        $this->assertNotNull($submission);
        $this->assertNotNull($submission->cv_file);
        Storage::disk('local')->assertExists($submission->cv_file);
        $submission->delete();
    }

    public function test_infected_cv_is_rejected_before_persistence(): void
    {
        Storage::fake('local');
        config(['uploads.av.enabled' => true]);

        $fake = new B12FakeVirusScannerDriver(VirusScanResult::infected('Eicar-Test-Signature'));
        $this->app->instance(VirusScannerDriver::class, $fake);

        $job = $this->recruitment();
        $email = 'b12_infected_' . uniqid() . '@test.vn';

        $response = $this->post('/tuyen-dung/nop-ho-so', [
            'recruitment_id' => $job->recruitment_id,
            'fullname' => 'B12 Infected Candidate',
            'email' => $email,
            'phone' => '0912345678',
            'cv_file' => $this->fakePdfUpload('b12_infected.pdf'),
        ]);

        $response->assertSessionHasErrors('cv_file');
        $this->assertDatabaseMissing('formtuyendung', ['email' => $email]);
        $this->assertCount(1, $fake->scanned);
    }

    public function test_infected_upload_raises_a_pii_free_alert(): void
    {
        Storage::fake('local');
        Http::fake();

        config([
            'uploads.av.enabled' => true,
            'operations.alerts.enabled' => true,
            'operations.alerts.webhook_url' => 'https://ops.test/upload-alert',
        ]);

        $this->app->instance(
            VirusScannerDriver::class,
            new B12FakeVirusScannerDriver(VirusScanResult::infected('Eicar-Test-Signature'))
        );

        $job = $this->recruitment();
        $email = 'b12_alert_' . uniqid() . '@test.vn';

        $this->post('/tuyen-dung/nop-ho-so', [
            'recruitment_id' => $job->recruitment_id,
            'fullname' => 'B12 Alert Candidate',
            'email' => $email,
            'phone' => '0912345678',
            'cv_file' => $this->fakePdfUpload('b12_alert.pdf'),
        ])->assertSessionHasErrors('cv_file');

        Http::assertSent(function ($request) use ($email) {
            $body = json_encode($request->data()) ?: '';

            return ($request->data()['event'] ?? null) === 'upload.av.infected'
                && ! str_contains($body, $email)
                && ! str_contains($body, '0912345678');
        });
    }

    public function test_infected_media_pdf_is_rejected_before_persistence(): void
    {
        config(['uploads.av.enabled' => true]);

        $admin = User::firstOrCreate(
            ['username' => 'b12_media_admin'],
            [
                'password' => Hash::make('password123'),
                'email' => 'b12_media_admin@test.vn',
                'fullname' => 'B12 Media Admin',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );

        $fake = new B12FakeVirusScannerDriver(VirusScanResult::infected('Eicar-Test-Signature'));
        $this->app->instance(VirusScannerDriver::class, $fake);

        $name = 'b12_infected_' . uniqid() . '.pdf';

        $response = $this->actingAs($admin)->post('/cpanellogin/media/upload', [
            'file' => $this->fakePdfUpload($name),
            'title' => 'B12 infected media',
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('media', ['file_name' => $name]);
        $this->assertCount(1, $fake->scanned);
    }

    public function test_scanner_error_fails_closed_by_default(): void
    {
        config([
            'uploads.av.enabled' => true,
            'uploads.av.fail_closed' => true,
        ]);

        $this->app->instance(
            VirusScannerDriver::class,
            new B12FakeVirusScannerDriver(VirusScanResult::error('clamscan exited 2'))
        );

        $this->expectException(ValidationException::class);

        app(VirusScanner::class)->assertClean($this->fakePdfUpload(), 'cv_file');
    }

    public function test_scanner_error_can_be_configured_to_fail_open(): void
    {
        config([
            'uploads.av.enabled' => true,
            'uploads.av.fail_closed' => false,
        ]);

        $this->app->instance(
            VirusScannerDriver::class,
            new B12FakeVirusScannerDriver(VirusScanResult::error('clamscan exited 2'))
        );

        $result = app(VirusScanner::class)->assertClean($this->fakePdfUpload(), 'cv_file');

        $this->assertTrue($result->isError(), 'Fail-open must still report the scanner error to the caller.');
    }

    public function test_non_pdf_uploads_are_skipped_when_the_hook_is_enabled(): void
    {
        config(['uploads.av.enabled' => true]);

        $fake = new B12FakeVirusScannerDriver(VirusScanResult::infected('should not run for images'));
        $this->app->instance(VirusScannerDriver::class, $fake);

        $image = UploadedFile::fake()->image('b12.png', 10, 10);
        $result = app(VirusScanner::class)->scan($image);

        $this->assertSame(VirusScanResult::SKIPPED, $result->status);
        $this->assertCount(0, $fake->scanned);
    }

    public function test_clamav_command_adapter_maps_exit_codes(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'b12_av_');
        file_put_contents($file, "%PDF-1.4\n% scanner fixture\n%%EOF\n");
        $this->cleanupFiles[] = $file;

        $fixtures = base_path('tests/Fixtures/av');

        $clean = new ClamAvCommandScanner(PHP_BINARY, [$fixtures . '/clamav-clean.php', '{file}'], 10);
        $this->assertSame(VirusScanResult::CLEAN, $clean->scan($file)->status);

        $infected = new ClamAvCommandScanner(PHP_BINARY, [$fixtures . '/clamav-infected.php', '{file}'], 10);
        $infectedResult = $infected->scan($file);
        $this->assertSame(VirusScanResult::INFECTED, $infectedResult->status);
        $this->assertStringContainsString('Eicar', (string) $infectedResult->threat);

        $error = new ClamAvCommandScanner(PHP_BINARY, [$fixtures . '/clamav-error.php', '{file}'], 10);
        $errorResult = $error->scan($file);
        $this->assertSame(VirusScanResult::ERROR, $errorResult->status);
        $this->assertStringContainsString('signature database', (string) $errorResult->message);
    }

    public function test_clamav_adapter_never_uses_a_shell_string(): void
    {
        $source = (string) file_get_contents(app_path('Services/Uploads/ClamAvCommandScanner.php'));

        $this->assertStringContainsString('new Process(array_merge([$command], $arguments))', $source);
        $this->assertStringNotContainsString('fromShellCommandline', $source);
        $this->assertStringNotContainsString('exec(', $source);
        $this->assertStringNotContainsString('shell_exec', $source);
    }

    public function test_media_upload_has_a_burst_limit_and_keeps_the_size_limit(): void
    {
        $route = app('router')->getRoutes()->getByName('admin.media.upload');
        $this->assertNotNull($route, 'admin.media.upload route is missing.');
        $this->assertContains('throttle:media-upload', $route->gatherMiddleware());

        $this->assertSame(30, (int) config('uploads.rate_limits.media_upload_per_minute'));

        $controller = (string) file_get_contents(app_path('Http/Controllers/Admin/MediaController.php'));
        $this->assertStringContainsString('max:10240', $controller, 'The existing 10 MB limit must not be weakened.');
    }
}

/**
 * Test double for the scanner adapter. Records the paths it was asked to scan.
 */
class B12FakeVirusScannerDriver implements VirusScannerDriver
{
    /** @var string[] */
    public array $scanned = [];

    public function __construct(private VirusScanResult $result)
    {
    }

    public function scan(string $absolutePath): VirusScanResult
    {
        $this->scanned[] = $absolutePath;

        return $this->result;
    }
}
