<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionConfigurationTest extends TestCase
{
    public function test_api_docs_are_hidden_in_production_for_guests(): void
    {
        config(['app.env' => 'production']);

        $this->get('/api/docs')->assertNotFound();
        $this->get('/api/openapi.yaml')->assertNotFound();
    }

    public function test_api_docs_are_available_to_superadmin_in_production(): void
    {
        config(['app.env' => 'production']);

        $superadmin = User::firstOrCreate(
            ['username' => 'production_docs_superadmin_test'],
            [
                'password' => Hash::make('StrongPass123!'),
                'email'    => 'production-docs@test.vn',
                'fullname' => 'Production Docs Superadmin',
                'role'     => 'superadmin',
                'status'   => 1,
            ]
        );

        $this->actingAs($superadmin)
            ->get('/api/docs')
            ->assertStatus(200);

        $superadmin->update(['status' => 0]);
    }

    public function test_hsts_is_emitted_when_app_url_is_https(): void
    {
        config([
            'app.url' => 'https://company59.vn',
            'app.trusted_proxies' => null,
        ]);

        $this->get('https://company59.vn/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_insecure_web_requests_redirect_to_https_when_app_url_is_https(): void
    {
        config([
            'app.url' => 'https://company59.vn',
            'app.trusted_proxies' => null,
        ]);

        $this->get('http://company59.vn/?q=1')
            ->assertStatus(301)
            ->assertRedirect('https://company59.vn/?q=1');
    }

    public function test_local_http_requests_are_not_redirected(): void
    {
        config([
            'app.url' => 'http://localhost',
            'app.trusted_proxies' => null,
        ]);

        $this->get('http://localhost/')->assertOk();
    }

    public function test_hsts_is_emitted_behind_a_trusted_proxy(): void
    {
        config([
            'app.url' => 'http://internal-app:8080',
            'app.trusted_proxies' => '*',
        ]);

        $this->withHeader('X-Forwarded-Proto', 'https')
            ->get('/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_hsts_is_not_trusted_from_an_unconfigured_proxy(): void
    {
        config([
            'app.url' => 'http://internal-app:8080',
            'app.trusted_proxies' => null,
        ]);

        $this->withHeader('X-Forwarded-Proto', 'https')
            ->get('/')
            ->assertOk();

        $this->assertFalse(
            $this->get('/')->headers->has('Strict-Transport-Security')
        );
    }
}
