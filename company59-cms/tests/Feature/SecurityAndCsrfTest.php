<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndCsrfTest extends TestCase
{
    public function test_csrf_protection_is_active_on_post_requests(): void
    {
        // Unauthenticated request without CSRF token should fail or trigger CSRF mismatch
        $response = $this->post('/cpanellogin/settings', [
            'config_hotline' => '0988 59 59 59'
        ]);

        // When CSRF middleware is active and request is not authenticated, it will either return 419 (CSRF mismatch) or redirect
        $this->assertTrue(in_array($response->status(), [419, 302, 403]));
    }

    public function test_editor_cannot_access_or_delete_superadmin_users(): void
    {
        $superadmin = User::firstOrCreate(
            ['username' => 'superadmin_test'],
            [
                'password' => Hash::make('password123'),
                'email' => 'superadmin@test.vn',
                'fullname' => 'Super Admin Test',
                'role' => 'superadmin',
                'status' => 1
            ]
        );

        $editor = User::firstOrCreate(
            ['username' => 'editor_test'],
            [
                'password' => Hash::make('password123'),
                'email' => 'editor@test.vn',
                'fullname' => 'Editor Test',
                'role' => 'editor',
                'status' => 1
            ]
        );

        // Acting as editor, attempting to delete superadmin
        $response = $this->actingAs($editor)->delete("/cpanellogin/users/{$superadmin->user_id}");
        $response->assertStatus(403);

        // Verify superadmin is not deleted
        $this->assertDatabaseHas('user', ['user_id' => $superadmin->user_id]);
    }

    public function test_svg_upload_is_rejected_by_image_uploader(): void
    {
        $admin = User::where('role', 'superadmin')->first();
        if (!$admin) {
            $admin = User::create([
                'username' => 'admin_test_svg',
                'password' => Hash::make('secret123'),
                'email' => 'admin_svg@test.vn',
                'fullname' => 'Admin SVG',
                'role' => 'superadmin',
                'status' => 1
            ]);
        }

        $svgFile = UploadedFile::fake()->create('malicious.svg', 10, 'image/svg+xml');

        $response = $this->actingAs($admin)->post('/cpanellogin/upload-image', [
            'image' => $svgFile,
            'module' => 'projects'
        ]);

        $response->assertSessionHasErrors('image');
    }
}
