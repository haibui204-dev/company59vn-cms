<?php

namespace Tests\Feature;

use App\Models\Formtuyendung;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * B-12: PDF and CV delivery headers.
 *
 * Media-library PDFs are attachment-only through the controller route. CVs
 * stay private and are only downloadable by an authenticated admin.
 */
class MediaPdfDeliveryTest extends TestCase
{
    /** @var string[] */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->files = [];

        parent::tearDown();
    }

    private function makeMedia(string $uuid, string $relative, string $mime, string $name): void
    {
        $absolute = public_path($relative);
        $directory = dirname($absolute);
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($absolute, "%PDF-1.4\n% B-12 test document\n%%EOF\n");
        $this->files[] = $absolute;

        DB::table('media')->insert([
            'uuid' => $uuid,
            'disk' => 'public',
            'file_path' => $relative,
            'file_name' => $name,
            'mime_type' => $mime,
            'file_size' => filesize($absolute),
            'width' => null,
            'height' => null,
            'alt_text' => 'B-12 test',
            'title' => 'B-12 test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_media_pdf_is_served_as_an_attachment_with_nosniff(): void
    {
        $uuid = (string) Str::uuid();
        $relative = 'uploads/b12/__b12_media_' . $uuid . '.pdf';
        $this->makeMedia($uuid, $relative, 'application/pdf', 'Báo cáo năng lực.pdf');

        $response = $this->get('/media/' . $uuid . '/download');

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));

        DB::table('media')->where('uuid', $uuid)->delete();
    }

    public function test_unknown_media_uuid_returns_404(): void
    {
        $this->get('/media/' . Str::uuid() . '/download')->assertNotFound();
    }

    public function test_non_pdf_media_cannot_use_the_pdf_route(): void
    {
        $uuid = (string) Str::uuid();
        $relative = 'uploads/b12/__b12_media_' . $uuid . '.png';
        $this->makeMedia($uuid, $relative, 'image/png', 'image.png');

        $this->get('/media/' . $uuid . '/download')->assertNotFound();

        DB::table('media')->where('uuid', $uuid)->delete();
    }

    public function test_media_pdf_path_outside_uploads_is_rejected(): void
    {
        $uuid = (string) Str::uuid();
        $this->makeMedia($uuid, 'images/hero/__b12_media_' . $uuid . '.pdf', 'application/pdf', 'bad.pdf');

        $this->get('/media/' . $uuid . '/download')->assertNotFound();

        DB::table('media')->where('uuid', $uuid)->delete();
    }

    public function test_cv_download_is_attachment_and_nosniff_for_an_admin(): void
    {
        $admin = User::firstOrCreate(
            ['username' => 'b12_cv_admin'],
            [
                'password' => Hash::make('password123'),
                'email' => 'b12_cv_admin@test.vn',
                'fullname' => 'B12 CV Admin',
                'role' => 'superadmin',
                'status' => 1,
            ]
        );

        $storedPath = 'private/cv/__b12_test_cv.pdf';
        Storage::disk('local')->put($storedPath, "%PDF-1.4\n% B-12 CV test\n%%EOF\n");

        $submission = Formtuyendung::create([
            'fullname' => 'B12 Candidate',
            'email' => 'b12_candidate@test.vn',
            'phone' => '0912345678',
            'cv_file' => $storedPath,
        ]);

        $response = $this->actingAs($admin)
            ->get('/cpanellogin/formtuyendung/download/' . $submission->formtuyendung_id);

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        Storage::disk('local')->delete($storedPath);
        $submission->delete();
    }

    public function test_media_library_links_pdfs_through_the_attachment_route(): void
    {
        $contents = (string) file_get_contents(resource_path('views/admin/media/index.blade.php'));

        $this->assertStringContainsString("route('media.download'", $contents);
        $this->assertStringContainsString('fa-file-pdf', $contents);
    }

    public function test_anonymous_cv_download_is_not_allowed(): void
    {
        $submission = Formtuyendung::create([
            'fullname' => 'B12 Anonymous Candidate',
            'email' => 'b12_anon@test.vn',
            'phone' => '0912345678',
            'cv_file' => 'private/cv/__b12_anonymous_cv.pdf',
        ]);

        $response = $this->get('/cpanellogin/formtuyendung/download/' . $submission->formtuyendung_id);

        $response->assertRedirect('/cpanellogin/login');
        $submission->delete();
    }
}
