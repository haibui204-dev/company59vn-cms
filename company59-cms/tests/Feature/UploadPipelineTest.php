<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UploadValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UploadPipelineTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'upload_pipeline_admin_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'upload-pipeline@test.vn',
                'fullname' => 'Upload Pipeline Admin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
        $this->admin->update(['role' => 'superadmin', 'status' => 1]);
    }

    public function test_media_upload_reencodes_images_and_strips_trailing_payload(): void
    {
        $file = UploadedFile::fake()->image('polyglot.jpg', 20, 20);
        file_put_contents($file->getRealPath(), file_get_contents($file->getRealPath()) . '<script>alert(1)</script>');

        $response = $this->actingAs($this->admin)
            ->post('/cpanellogin/media/upload', [
                'file' => $file,
                'alt_text' => 'polyglot',
            ], ['Accept' => 'application/json']);

        $response->assertStatus(201);
        $path = $response->json('media.file_path');
        $absolute = public_path($path);

        try {
            $this->assertFileExists($absolute);
            $this->assertStringNotContainsString('<script>', file_get_contents($absolute));
        } finally {
            File::delete($absolute);
            \Illuminate\Support\Facades\DB::table('media')->where('file_path', $path)->delete();
        }
    }

    public function test_media_upload_records_server_detected_mime_not_client_mime(): void
    {
        $file = UploadedFile::fake()->createWithContent('fake.jpg', 'this is not an image');

        $response = $this->actingAs($this->admin)
            ->post('/cpanellogin/media/upload', ['file' => $file]);

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('media', ['file_name' => 'fake.jpg']);
    }

    public function test_normalize_rejects_non_image_payload_with_image_extension(): void
    {
        $file = UploadedFile::fake()->createWithContent('shell.png', '<?php echo "pwn"; ?>');

        $this->assertNull(UploadValidator::normalize($file, UploadValidator::IMAGE_ALLOW));
    }

    public function test_pdf_uploads_are_served_as_attachments_with_nosniff(): void
    {
        $htaccess = file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('<FilesMatch "\\.pdf$">', $htaccess);
        $this->assertStringContainsString('Header set X-Content-Type-Options "nosniff"', $htaccess);
        $this->assertStringContainsString('Header set Content-Disposition "attachment"', $htaccess);
    }

    protected function tearDown(): void
    {
        User::where('username', 'upload_pipeline_admin_test')->update(['status' => 0]);
        parent::tearDown();
    }
}
