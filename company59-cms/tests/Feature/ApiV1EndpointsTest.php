<?php

namespace Tests\Feature;

use App\Models\Congtrinhxaydung;
use App\Models\News;
use App\Models\Recruitment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiV1EndpointsTest extends TestCase
{
    public function test_assign_request_id_middleware_adds_correlation_header(): void
    {
        $response = $this->get('/api/v1/health');
        $response->assertStatus(200);
        $this->assertTrue($response->headers->has('X-Request-ID'));
        $this->assertNotEmpty($response->headers->get('X-Request-ID'));
    }

    public function test_api_v1_health_returns_standard_success_envelope(): void
    {
        $response = $this->get('/api/v1/health');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'status',
                'service',
            ],
            'meta' => [
                'timestamp',
                'version',
            ],
            'error',
        ]);
        $this->assertTrue($response->json('success'));
        $this->assertNull($response->json('error'));
    }

    public function test_api_v1_public_config_returns_settings(): void
    {
        $response = $this->get('/api/v1/config');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'hotline',
                'fax',
                'email',
                'address',
                'facebook',
                'youtube',
                'linkedin',
            ],
        ]);
    }

    public function test_api_v1_projects_listing_and_detail(): void
    {
        $responseList = $this->get('/api/v1/projects');
        $responseList->assertStatus(200);
        $responseList->assertJsonStructure([
            'success',
            'data',
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ]);

        $project = Congtrinhxaydung::where('status', 1)->first();
        if ($project) {
            $responseDetail = $this->get("/api/v1/projects/{$project->congtrinhxaydung_id}");
            $responseDetail->assertStatus(200);
            $responseDetail->assertJsonStructure([
                'success',
                'data' => [
                    'project' => ['id', 'name', 'slug', 'image'],
                    'related_projects',
                ],
            ]);
        }
    }

    public function test_api_v1_validation_error_returns_standard_422_envelope(): void
    {
        $response = $this->postJson('/api/v1/contact', [
            'email' => 'invalid-email',
            // Missing fullname and message
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'success',
            'data',
            'meta',
            'error' => [
                'code',
                'message',
                'details',
            ],
        ]);
        $this->assertFalse($response->json('success'));
        $this->assertEquals('VALIDATION_FAILED', $response->json('error.code'));
    }

    public function test_api_v1_resource_not_found_returns_standard_404_envelope(): void
    {
        $response = $this->getJson('/api/v1/projects/99999999');
        $response->assertStatus(404);
        $response->assertJsonStructure([
            'success',
            'data',
            'meta',
            'error' => [
                'code',
                'message',
            ],
        ]);
        $this->assertFalse($response->json('success'));
        $this->assertEquals('RESOURCE_NOT_FOUND', $response->json('error.code'));
    }

    public function test_api_v1_contact_submission(): void
    {
        $uniqueEmail = 'apitest_' . uniqid() . '@company59.vn';
        $response = $this->postJson('/api/v1/contact', [
            'fullname' => 'API Test User',
            'email'    => $uniqueEmail,
            'phone'    => '0988112233',
            'subject'  => 'API Inquiry',
            'message'  => 'Testing contact submission through API v1 endpoint.',
        ]);

        $response->assertStatus(201);
        $this->assertTrue($response->json('success'));
        $this->assertEquals('API Test User', $response->json('data.fullname'));
    }

    public function test_api_v1_career_apply_with_cv_upload(): void
    {
        Storage::fake('local');

        $job = Recruitment::first();
        if (!$job) {
            $job = Recruitment::create([
                'quantity'      => 1,
                'salary_range'  => '25 Triệu',
                'work_location' => 'Hà Nội',
                'status'        => 1,
            ]);
        }

        $uniqueEmail = 'candidate_api_' . uniqid() . '@company59.vn';
        $pdfFile = $this->fakePdfUpload('test_candidate_resume.pdf');

        $response = $this->post('/api/v1/careers/apply', [
            'recruitment_id' => $job->recruitment_id,
            'fullname'       => 'Nguyen Van Api Candidate',
            'email'          => $uniqueEmail,
            'phone'          => '0988776655',
            'cover_letter'   => 'Application via API v1',
            'cv_file'        => $pdfFile,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(410);
        $response->assertJsonPath(
            'message',
            fn ($message) => is_string($message) && str_contains($message, 'tuyendung@company59.vn')
        );
        $this->assertDatabaseMissing('formtuyendung', ['email' => $uniqueEmail]);
    }
}
