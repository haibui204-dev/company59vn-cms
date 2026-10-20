<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BulkActionService;
use Tests\TestCase;

class AuditLogAndSwaggerTest extends TestCase
{
    protected function getAdminUser(): User
    {
        $user = User::where('username', 'admin')->first();
        if (!$user) {
            $user = User::create([
                'username'      => 'admin',
                'email'         => 'admin@company59.vn',
                'password'      => bcrypt('admin123'),
                'user_group_id' => 1,
                'status'        => 1,
            ]);
        }
        return $user;
    }

    /**
     * Test AuditLogService records audit trail in database.
     */
    public function test_audit_log_service_creates_records()
    {
        $admin = $this->getAdminUser();

        $this->actingAs($admin);

        $log = AuditLogService::log('create', 'projects', '101', [
            'name' => 'Sở Chỉ Huy Quân Khu',
        ]);

        $this->assertNotNull($log);
        $this->assertDatabaseHas('audit_logs', [
            'action'    => 'create',
            'module'    => 'projects',
            'entity_id' => '101',
            'username'  => 'admin',
        ]);
    }

    /**
     * Test CMS audit logs index page permissions and filters.
     */
    public function test_admin_can_access_audit_logs_page()
    {
        $admin = $this->getAdminUser();

        // Guest is redirected
        $guestResp = $this->get('/cpanellogin/audit-logs');
        $guestResp->assertRedirect('/cpanellogin/login');

        // Admin can view
        $adminResp = $this->actingAs($admin)->get('/cpanellogin/audit-logs');
        $adminResp->assertStatus(200);
        $adminResp->assertSee('NHẬT KÝ HỆ THỐNG');
    }

    /**
     * Test BulkActionService logs audit record on execution.
     */
    public function test_bulk_action_service_triggers_audit_log()
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        $contact = Contact::create([
            'fullname' => 'Nguyễn Văn Kiểm Thử',
            'email'    => 'audit_test@company59.vn',
            'phone'    => '0901234567',
            'title'    => 'Test Audit',
            'content'  => 'Kiểm thử nhật ký tự động',
            'status'   => 0,
        ]);

        $service = new BulkActionService();
        $result = $service->executeBulkDelete(Contact::class, [$contact->contact_id], 'contact_id', null, 'hộp thư liên hệ');

        $this->assertTrue($result['success']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bulk_delete',
            'module' => 'hộp thư liên hệ',
        ]);
    }

    /**
     * Test Swagger UI documentation page.
     */
    public function test_swagger_ui_page_renders_cleanly()
    {
        $response = $this->get('/api/docs');
        $response->assertStatus(200);
        $response->assertSee('Company 59 Corporate REST API v1');
        $response->assertSee('swagger-ui');
    }

    /**
     * Test OpenAPI YAML specification endpoint.
     */
    public function test_openapi_yaml_endpoint_serves_valid_spec()
    {
        $response = $this->get('/api/openapi.yaml');
        $response->assertStatus(200);
        $response->assertSee('openapi: 3.0.3');
        $response->assertSee('Company 59 Corporate REST API');
    }

    /**
     * Test Admin can export audit logs as CSV.
     */
    public function test_admin_can_export_audit_logs_as_csv()
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        AuditLogService::log('create', 'projects', '999', ['name' => 'Project Export Test']);

        $response = $this->get('/cpanellogin/audit-logs/export');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertTrue(str_contains($response->headers->get('Content-Disposition'), 'company59_audit_logs_'));
    }

    /**
     * Test Admin can prune old audit logs older than specified days.
     */
    public function test_admin_can_prune_audit_logs_older_than_days()
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        // Seed an old audit log (e.g. 70 days ago)
        $oldLog = AuditLog::create([
            'user_id'    => $admin->user_id,
            'username'   => $admin->username,
            'action'     => 'legacy_test',
            'module'     => 'system',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDays(70),
            'updated_at' => now()->subDays(70),
        ]);

        $response = $this->post('/cpanellogin/audit-logs/prune', [
            'retention' => '60',
        ]);

        $response->assertRedirect('/cpanellogin/audit-logs');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('audit_logs', ['id' => $oldLog->id]);
    }

    /**
     * Test Admin can prune all audit logs.
     */
    public function test_admin_can_prune_all_audit_logs()
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        $response = $this->post('/cpanellogin/audit-logs/prune', [
            'retention' => 'all',
        ]);

        $response->assertRedirect('/cpanellogin/audit-logs');
        $response->assertSessionHas('success');
        
        // Only the prune_all log should exist now
        $this->assertDatabaseHas('audit_logs', ['action' => 'prune_all']);
    }

    /**
     * Test audit:prune artisan console command.
     */
    public function test_audit_prune_artisan_command()
    {
        // Seed an old log
        $oldLog = AuditLog::create([
            'username'   => 'cron_tester',
            'action'     => 'old_action',
            'module'     => 'system',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDays(100),
            'updated_at' => now()->subDays(100),
        ]);

        $this->artisan('audit:prune', ['--days' => 90, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $oldLog->id]);
    }
}

