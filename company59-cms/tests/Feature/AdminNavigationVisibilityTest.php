<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * B-05 server-rendered navigation/action visibility. This is the automated
 * substitute for browser QA of the role-aware UI: the assertions run on the
 * HTML the server actually sends, not on CSS classes.
 */
class AdminNavigationVisibilityTest extends TestCase
{
    private function user(string $username, string $role): User
    {
        $user = User::firstOrCreate(
            ['username' => $username],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => $username . '@test.vn',
                'fullname' => 'B05 Nav ' . $role,
                'role'     => $role,
                'status'   => 1,
            ]
        );

        $user->update(['role' => $role, 'status' => 1]);

        return $user;
    }

    public function test_editor_navigation_hides_forbidden_surfaces(): void
    {
        $editor = $this->user('b05_nav_editor', 'editor');

        try {
            $response = $this->actingAs($editor)->get(route('admin.dashboard'));
            $response->assertOk();

            // Content workspace remains visible.
            $response->assertSee(route('admin.projects.index'), false);
            $response->assertSee('Bảng điều khiển');

            // Forbidden navigation is not rendered.
            $response->assertDontSee(route('admin.users.index'), false);
            $response->assertDontSee(route('admin.audit-logs.index'), false);
            $response->assertDontSee(route('admin.settings.index'), false);
            $response->assertDontSee(route('admin.redirects.index'), false);
            $response->assertDontSee(route('admin.formtuyendung.index'), false);
            $response->assertDontSee(route('admin.contact.index'), false);
            $response->assertDontSee('/api/docs', false);
        } finally {
            $editor->update(['status' => 0]);
        }
    }

    public function test_admin_navigation_shows_approved_surfaces_but_not_users_or_audit(): void
    {
        $admin = $this->user('b05_nav_admin', 'admin');

        try {
            $response = $this->actingAs($admin)->get(route('admin.dashboard'));
            $response->assertOk();

            $response->assertSee(route('admin.settings.index'), false);
            $response->assertSee(route('admin.redirects.index'), false);
            $response->assertSee(route('admin.formtuyendung.index'), false);
            $response->assertSee(route('admin.contact.index'), false);

            $response->assertDontSee(route('admin.users.index'), false);
            $response->assertDontSee(route('admin.audit-logs.index'), false);
            $response->assertDontSee('/api/docs', false);
        } finally {
            $admin->update(['status' => 0]);
        }
    }

    public function test_superadmin_navigation_shows_every_section(): void
    {
        $superadmin = $this->user('b05_nav_superadmin', 'superadmin');

        try {
            $response = $this->actingAs($superadmin)->get(route('admin.dashboard'));
            $response->assertOk();

            $response->assertSee(route('admin.users.index'), false);
            $response->assertSee(route('admin.audit-logs.index'), false);
            $response->assertSee(route('admin.settings.index'), false);
            $response->assertSee(route('admin.redirects.index'), false);
            $response->assertSee(route('admin.formtuyendung.index'), false);
            $response->assertSee(route('admin.contact.index'), false);
            $response->assertSee('/api/docs', false);
        } finally {
            $superadmin->update(['status' => 0]);
        }
    }

    public function test_editor_dashboard_does_not_render_recent_contact_pii(): void
    {
        $editor = $this->user('b05_nav_editor', 'editor');
        $admin = $this->user('b05_nav_admin', 'admin');

        $contact = Contact::create([
            'fullname' => 'B05 Dashboard Contact',
            'email'    => 'b05-dashboard@example.test',
            'phone'    => '0900000059',
            'subject'  => 'Synthetic B-05 fixture',
            'message'  => 'Synthetic fixture, no real personal data.',
            'status'   => 0,
        ]);

        try {
            $editorPage = $this->actingAs($editor)->get(route('admin.dashboard'));
            $editorPage->assertOk();
            $editorPage->assertDontSee($contact->fullname);
            $editorPage->assertDontSee($contact->email);
            $editorPage->assertDontSee($contact->phone);

            $adminPage = $this->actingAs($admin)->get(route('admin.dashboard'));
            $adminPage->assertOk();
            $adminPage->assertSee($contact->fullname);
            $adminPage->assertSee($contact->email);
        } finally {
            $contact->delete();
            $editor->update(['status' => 0]);
            $admin->update(['status' => 0]);
        }
    }

    public function test_editor_does_not_see_destructive_or_export_actions(): void
    {
        $editor = $this->user('b05_nav_editor', 'editor');
        $admin = $this->user('b05_nav_admin', 'admin');

        try {
            $editorPage = $this->actingAs($editor)->get(route('admin.news.index'));
            $editorPage->assertOk();
            $editorPage->assertDontSee('bulk-action-delete', false);
            $editorPage->assertDontSee('Xóa các mục đã chọn');
            $editorPage->assertDontSee(route('admin.news.bulk-delete'), false);
            $editorPage->assertDontSee(route('admin.export.csv', 'news'), false);
            $editorPage->assertDontSee('name="_method" value="DELETE"', false);

            $adminPage = $this->actingAs($admin)->get(route('admin.news.index'));
            $adminPage->assertOk();
            $adminPage->assertSee('bulk-action-delete', false);
            $adminPage->assertSee('Xóa các mục đã chọn');
            $adminPage->assertSee(route('admin.news.bulk-delete'), false);
            $adminPage->assertSee(route('admin.export.csv', 'news'), false);
            $adminPage->assertSee('name="_method" value="DELETE"', false);
        } finally {
            $editor->update(['status' => 0]);
            $admin->update(['status' => 0]);
        }
    }
}
