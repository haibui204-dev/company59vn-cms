<?php

namespace Tests\Feature;

use App\Models\Formtuyendung;
use App\Models\Setting;
use App\Models\User;
use App\Services\PathContainment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PathContainmentTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['username' => 'path_containment_admin_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'path_containment@test.vn',
                'fullname' => 'Path Containment Admin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
        $this->admin->update(['role' => 'superadmin', 'status' => 1]);

        Storage::fake('local');
    }

    public function test_safe_relative_path_guard_rejects_traversal_forms(): void
    {
        $unsafe = [
            '../.env',
            'private/cv/../../.env',
            'C:\\Windows\\win.ini',
            '\\\\server\\share\\file.pdf',
            '/etc/passwd',
            '%2e%2e/private/cv/cv.pdf',
            'private/cv/%2e%2e/%2e%2e/.env',
            'private/cv/file.pdf%00.jpg',
            'file:///etc/passwd',
            '//evil.example/file.pdf',
        ];

        foreach ($unsafe as $path) {
            $this->assertFalse(PathContainment::isSafeRelative($path), $path);
        }

        $this->assertTrue(PathContainment::isSafeRelative('private/cv/cv_abc.pdf'));
        $this->assertTrue(PathContainment::isSafeRelative('uploads/banners/banner.jpg'));
    }

    public function test_public_and_storage_resolution_stays_inside_expected_roots(): void
    {
        File::ensureDirectoryExists(public_path('uploads/path-test'));
        File::put(public_path('uploads/path-test/sentinel.txt'), 'sentinel');

        try {
            $resolved = PathContainment::publicPath('uploads/path-test/sentinel.txt', ['uploads']);
            $this->assertNotNull($resolved);
            $this->assertStringEndsWith('sentinel.txt', str_replace('\\', '/', $resolved));

            $this->assertNull(PathContainment::publicPath('../.env', ['uploads']));
            $this->assertNull(PathContainment::publicPath('uploads/path-test/sentinel.txt', ['images']));
        } finally {
            File::deleteDirectory(public_path('uploads/path-test'));
        }

        Storage::disk('local')->put('private/cv/path-test.pdf', 'pdf');
        $this->assertNotNull(PathContainment::storagePath('local', 'private/cv/path-test.pdf', ['private/cv']));
        $this->assertNull(PathContainment::storagePath('local', 'private/cv/path-test.pdf', ['cv-other']));
        $this->assertNull(PathContainment::storagePath('local', 'private/cv/../../outside.pdf', ['private/cv']));
    }

    public function test_cv_download_rejects_traversal_paths(): void
    {
        foreach (['../../.env', 'C:\\Windows\\win.ini', '%2e%2e/private/cv/cv.pdf'] as $path) {
            $candidate = Formtuyendung::create([
                'fullname' => 'Traversal Candidate',
                'email'    => 'traversal-' . uniqid() . '@example.com',
                'phone'    => '0900000001',
                'cv_file'  => $path,
            ]);

            $response = $this->actingAs($this->admin)
                ->get(route('admin.formtuyendung.download', $candidate->formtuyendung_id));

            $response->assertRedirect();
            $response->assertSessionHas('error');

            $candidate->delete();
        }
    }

    public function test_cv_delete_and_zip_do_not_touch_files_outside_vault(): void
    {
        Storage::disk('local')->put('outside.txt', 'must survive');

        $candidate = Formtuyendung::create([
            'fullname' => 'Traversal Delete Candidate',
            'email'    => 'traversal-delete-' . uniqid() . '@example.com',
            'phone'    => '0900000002',
            'cv_file'  => 'private/cv/../../outside.txt',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.formtuyendung.destroy', $candidate->formtuyendung_id))
            ->assertRedirect();

        $this->assertFalse(Formtuyendung::whereKey($candidate->formtuyendung_id)->exists());
        Storage::disk('local')->assertExists('outside.txt');

        $zipCandidate = Formtuyendung::create([
            'fullname' => 'Traversal Zip Candidate',
            'email'    => 'traversal-zip-' . uniqid() . '@example.com',
            'phone'    => '0900000003',
            'cv_file'  => 'private/cv/../../outside.txt',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.formtuyendung.bulk-download-zip'), [
                'ids' => [$zipCandidate->formtuyendung_id],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        Storage::disk('local')->assertExists('outside.txt');
        $zipCandidate->delete();
    }

    public function test_media_delete_does_not_unlink_outside_expected_roots(): void
    {
        File::ensureDirectoryExists(public_path('uploads/path-media-test'));
        $sentinel = public_path('uploads/path-media-test/sentinel.jpg');
        File::put($sentinel, 'sentinel');

        try {
            $mediaId = DB::table('media')->insertGetId([
                'uuid'       => (string) \Illuminate\Support\Str::uuid(),
                'disk'       => 'public',
                'file_path'  => 'uploads/path-media-test/../path-media-test/sentinel.jpg',
                'file_name'  => 'sentinel.jpg',
                'mime_type'  => 'image/jpeg',
                'file_size'  => 8,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->actingAs($this->admin)
                ->delete(route('admin.media.destroy', $mediaId))
                ->assertRedirect();

            $this->assertFileExists($sentinel);
        } finally {
            File::deleteDirectory(public_path('uploads/path-media-test'));
            DB::table('media')->where('file_path', 'like', '%path-media-test%')->delete();
        }
    }

    public function test_banner_rejects_unsafe_image_references_and_accepts_safe_ones(): void
    {
        foreach ([
            'data:text/html;base64,AAAA',
            '//evil.example/banner.jpg',
            'C:\\Windows\\win.ini',
            'https://evil.example/banner.js',
            '../secret.jpg',
            '%2e%2e/secret.jpg',
        ] as $unsafe) {
            $this->actingAs($this->admin)
                ->post(route('admin.banners.update'), [
                    'page_key'     => 'gioi_thieu',
                    'banner_image' => $unsafe,
                ])
                ->assertSessionHasErrors('banner_image');
        }

        $this->actingAs($this->admin)
            ->post(route('admin.banners.update'), [
                'page_key'     => 'gioi_thieu',
                'banner_image' => 'uploads/banners/safe-banner.jpg',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_image_reference_accepts_plain_https_image_urls(): void
    {
        $this->assertTrue(PathContainment::isSafeImageReference('https://cdn.example.com/banner.jpg'));
        $this->assertTrue(PathContainment::isSafeImageReference('https://cdn.example.com/banner.webp?v=2'));
        $this->assertTrue(PathContainment::isSafeImageReference('uploads/banners/safe-banner.png'));

        $this->assertFalse(PathContainment::isSafeImageReference('http://cdn.example.com/banner.jpg'));
        $this->assertFalse(PathContainment::isSafeImageReference('javascript:alert(1)'));
        $this->assertFalse(PathContainment::isSafeImageReference('https://cdn.example.com/banner.js'));
        $this->assertFalse(PathContainment::isSafeImageReference('https://cdn.example.com/banner.jpg"><script>'));

        $this->actingAs($this->admin)
            ->post(route('admin.banners.update'), [
                'page_key'     => 'gioi_thieu',
                'banner_image' => 'https://cdn.example.com/banner.jpg',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(
            'https://cdn.example.com/banner.jpg',
            Setting::where('key', 'banner_gioi_thieu_img')->value('value')
        );
    }
}
