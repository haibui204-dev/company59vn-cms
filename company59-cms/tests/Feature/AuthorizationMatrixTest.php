<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationMatrixTest extends TestCase
{
    private User $editor;
    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editor = User::firstOrCreate(
            ['username' => 'matrix_editor_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'matrix_editor@test.vn',
                'fullname' => 'Matrix Editor Test',
                'role'     => 'editor',
                'status'   => 1,
            ]
        );
        $this->editor->update(['role' => 'editor', 'status' => 1]);

        $this->superadmin = User::firstOrCreate(
            ['username' => 'matrix_superadmin_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'matrix_superadmin@test.vn',
                'fullname' => 'Matrix Superadmin Test',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );
        $this->superadmin->update(['role' => 'superadmin', 'status' => 1]);
    }

    public function test_editor_cannot_delete_a_single_record(): void
    {
        $category = Category::create([
            'parent_id'   => 0,
            'module_type' => 'news',
            'slug'        => 'matrix-delete-' . uniqid(),
            'sort_order'  => 1,
            'status'      => 1,
        ]);

        $this->actingAs($this->editor)
            ->delete('/cpanellogin/categories/' . $category->category_id)
            ->assertStatus(403);

        $this->assertDatabaseHas('category', ['category_id' => $category->category_id]);

        $category->delete();
    }

    public function test_editor_cannot_bulk_delete_or_bulk_status(): void
    {
        $contact = Contact::create([
            'fullname'   => 'Matrix Contact',
            'email'      => 'matrix-contact@example.com',
            'message'    => 'hello',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($this->editor)
            ->post(route('admin.contact.bulk-delete'), ['ids' => [$contact->contact_id]])
            ->assertStatus(403);

        $this->assertDatabaseHas('contact', ['contact_id' => $contact->contact_id]);

        $this->actingAs($this->editor)
            ->post(route('admin.hero-slides.bulk-status'), ['ids' => [1], 'status' => 0])
            ->assertStatus(403);

        $contact->delete();
    }

    public function test_editor_cannot_export_pii_or_audit_logs(): void
    {
        $this->actingAs($this->editor)
            ->get(route('admin.export.csv', ['module' => 'contact']))
            ->assertStatus(403);

        $this->actingAs($this->editor)
            ->get(route('admin.audit-logs.export'))
            ->assertStatus(403);

        $this->actingAs($this->editor)
            ->post(route('admin.equipment.import-csv'))
            ->assertStatus(403);
    }

    public function test_editor_cannot_download_candidate_cvs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/cv/matrix_cv.pdf', 'pdf');

        $candidate = Formtuyendung::create([
            'fullname' => 'Matrix Candidate',
            'email'    => 'matrix-candidate-' . uniqid() . '@example.com',
            'phone'    => '0900000000',
            'cv_file'  => 'private/cv/matrix_cv.pdf',
        ]);

        $this->actingAs($this->editor)
            ->get(route('admin.formtuyendung.download', $candidate->formtuyendung_id))
            ->assertStatus(403);

        $this->actingAs($this->editor)
            ->post(route('admin.formtuyendung.bulk-download-zip'), [
                'ids' => [$candidate->formtuyendung_id],
            ])
            ->assertStatus(403);

        $candidate->delete();
    }

    public function test_editor_cannot_update_settings_or_write_tracking_keys(): void
    {
        $originalGa = Setting::where('key', 'config_google_analytics')->value('value');
        $originalMap = Setting::where('key', 'config_map_iframe')->value('value');

        try {
            Setting::setKey('config_google_analytics', 'original-safe-value', 'tracking');

            $this->actingAs($this->editor)
                ->post(route('admin.settings.update'), ['config_hotline' => '0999'])
                ->assertStatus(403);

            $this->actingAs($this->editor)
                ->post(route('admin.homepage-sections.update'), [
                    'home_section_hero_enable' => '1',
                    'config_google_analytics'  => '<script>alert(1)</script>',
                    'config_map_iframe'        => '<iframe src="https://evil.invalid/maps"></iframe>',
                ])
                ->assertRedirect();

            $this->assertSame(
                'original-safe-value',
                Setting::where('key', 'config_google_analytics')->value('value')
            );
            $this->assertSame(
                $originalMap,
                Setting::where('key', 'config_map_iframe')->value('value')
            );
        } finally {
            if ($originalGa === null) {
                Setting::where('key', 'config_google_analytics')->delete();
            } else {
                Setting::setKey('config_google_analytics', $originalGa, 'tracking');
            }
        }
    }

    public function test_editor_cannot_run_batch_operations_or_create_settings_keys(): void
    {
        $this->actingAs($this->editor)
            ->post(route('admin.batch.regenerate-slugs'))
            ->assertStatus(403);

        $this->actingAs($this->superadmin)
            ->post(route('admin.settings.update'), [
                'config_hotline'   => '024 3845 5959',
                'attacker_owned'   => '1',
            ])
            ->assertSessionHasErrors('settings');

        $this->assertDatabaseMissing('setting', ['key' => 'attacker_owned']);
    }

    public function test_superadmin_can_delete_single_record(): void
    {
        $category = Category::create([
            'parent_id'   => 0,
            'module_type' => 'news',
            'slug'        => 'matrix-admin-delete-' . uniqid(),
            'sort_order'  => 1,
            'status'      => 1,
        ]);

        $this->actingAs($this->superadmin)
            ->delete('/cpanellogin/categories/' . $category->category_id)
            ->assertRedirect();

        $this->assertDatabaseMissing('category', ['category_id' => $category->category_id]);
    }

    protected function tearDown(): void
    {
        DB::table('user')
            ->whereIn('username', ['matrix_editor_test', 'matrix_superadmin_test'])
            ->update(['status' => 0]);

        parent::tearDown();
    }
}
