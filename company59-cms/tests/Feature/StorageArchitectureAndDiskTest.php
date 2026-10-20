<?php

namespace Tests\Feature;

use App\Models\Formtuyendung;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageArchitectureAndDiskTest extends TestCase
{
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'storage_tester_admin'],
            [
                'password' => Hash::make('password123'),
                'email'    => 'storage_tester@test.vn',
                'fullname' => 'Storage Tester Admin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
    }

    public function test_local_public_and_private_disks_are_configured_and_resolvable(): void
    {
        $this->assertNotNull(config('filesystems.disks.local'), 'Disk [local] must be configured.');
        $this->assertNotNull(config('filesystems.disks.public'), 'Disk [public] must be configured.');
        $this->assertNotNull(config('filesystems.disks.private'), 'Disk [private] must be configured.');

        // Test writing and reading to local disk
        Storage::disk('local')->put('test_integrity_check.txt', 'Storage Architecture OK');
        $this->assertTrue(Storage::disk('local')->exists('test_integrity_check.txt'));
        $this->assertEquals('Storage Architecture OK', Storage::disk('local')->get('test_integrity_check.txt'));
        Storage::disk('local')->delete('test_integrity_check.txt');
        $this->assertFalse(Storage::disk('local')->exists('test_integrity_check.txt'));
    }

    public function test_formtuyendung_download_handles_missing_file_gracefully_without_exception(): void
    {
        $submission = Formtuyendung::create([
            'fullname' => 'Test Candidate Missing CV',
            'email'    => 'missingcv@test.vn',
            'phone'    => '0912345678',
            'cv_file'  => 'private/cv/non_existent_cv_file.pdf',
        ]);

        $response = $this->actingAs($this->admin)->get("/cpanellogin/formtuyendung/download/{$submission->formtuyendung_id}");

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Không tìm thấy tệp CV trên hệ thống máy chủ.');
    }

    public function test_formtuyendung_download_and_destroy_with_real_local_disk_file(): void
    {
        $testPath = 'private/cv/test_candidate_real_cv.pdf';
        Storage::disk('local')->put($testPath, '%PDF-1.4 Mock CV Content');

        $submission = Formtuyendung::create([
            'fullname' => 'Candidate Real CV',
            'email'    => 'realcv@test.vn',
            'phone'    => '0912345678',
            'cv_file'  => $testPath,
        ]);

        // Test Download
        $downloadResponse = $this->actingAs($this->admin)->get("/cpanellogin/formtuyendung/download/{$submission->formtuyendung_id}");
        $downloadResponse->assertOk();

        // Test Destroy
        $destroyResponse = $this->actingAs($this->admin)->delete("/cpanellogin/formtuyendung/{$submission->formtuyendung_id}");
        $destroyResponse->assertRedirect();
        $this->assertFalse(Storage::disk('local')->exists($testPath));
    }
}
