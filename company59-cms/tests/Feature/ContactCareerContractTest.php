<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\Recruitment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContactCareerContractTest extends TestCase
{
    public function test_validation_errors_redirect_to_canonical_path_without_referer(): void
    {
        $this->get('/lien-he')->assertOk();

        $this->post('/lien-he', [])->assertRedirect('/lien-he');
    }

    public function test_web_contact_redirect_uses_canonical_path_without_referer(): void
    {
        $email = 'redirect-contact-' . uniqid() . '@example.com';

        $this->post('/lien-he', [
            'fullname' => 'Redirect Contact',
            'email'    => $email,
            'phone'    => '0912345678',
            'message'  => 'Redirect contract test',
        ])->assertRedirect('/lien-he');

        Contact::where('email', $email)->delete();
    }

    public function test_web_career_redirect_uses_canonical_path_without_referer(): void
    {
        Storage::fake('local');

        $job = Recruitment::first();
        if (! $job) {
            $job = Recruitment::create([
                'quantity'      => 1,
                'salary_range'  => '20-30 triệu',
                'work_location' => 'Hà Nội',
                'status'        => 1,
            ]);
        }

        $email = 'redirect-career-' . uniqid() . '@example.com';

        $this->post('/tuyen-dung/nop-ho-so', [
            'recruitment_id' => $job->recruitment_id,
            'fullname'       => 'Redirect Candidate',
            'email'          => $email,
            'phone'          => '0901234567',
            'cover_letter'   => 'Redirect contract test',
            'cv_file'        => $this->fakePdfUpload('cv.pdf'),
        ])->assertRedirect('/tuyen-dung');

        Formtuyendung::where('email', $email)->delete();
    }

    public function test_contact_round_trip_persists_message_and_ip_address(): void
    {
        $email = 'roundtrip-' . uniqid() . '@example.com';
        $message = 'Nội dung liên hệ kiểm thử round-trip.';

        $this->post('/lien-he', [
            'fullname' => 'Round Trip Contact',
            'email'    => $email,
            'phone'    => '0912345678',
            'subject'  => 'Contract test',
            'message'  => $message,
        ])->assertSessionHas('success');

        $contact = Contact::where('email', $email)->firstOrFail();

        $this->assertSame($message, $contact->message);
        $this->assertSame('127.0.0.1', $contact->ip_address);
        $this->assertNotEmpty($contact->contact_id);

        $contact->delete();
    }

    public function test_contact_api_round_trip_persists_message_and_ip_address(): void
    {
        $email = 'api-roundtrip-' . uniqid() . '@example.com';

        $response = $this->postJson('/api/v1/contact', [
            'fullname' => 'API Round Trip',
            'email'    => $email,
            'phone'    => '0987654321',
            'message'  => 'API contact message',
        ]);

        $response->assertStatus(201);

        $contact = Contact::where('email', $email)->firstOrFail();
        $this->assertSame('API contact message', $contact->message);
        $this->assertSame('127.0.0.1', $contact->ip_address);

        $contact->delete();
    }

    public function test_career_api_returns_the_real_primary_key_as_application_id(): void
    {
        Storage::fake('local');

        $job = Recruitment::first();
        if (!$job) {
            $job = Recruitment::create([
                'quantity'      => 1,
                'salary_range'  => '20-30 triệu',
                'work_location' => 'Hà Nội',
                'status'        => 1,
            ]);
        }

        $email = 'career-contract-' . uniqid() . '@example.com';
        $response = $this->post('/api/v1/careers/apply', [
            'recruitment_id' => $job->recruitment_id,
            'fullname'       => 'Career Contract Candidate',
            'email'          => $email,
            'phone'          => '0901234567',
            'cover_letter'   => 'Contract test',
            'cv_file'        => $this->fakePdfUpload('cv.pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201);
        $response->assertJsonPath('data.status', 'RECEIVED');

        $application = Formtuyendung::where('email', $email)->firstOrFail();
        $this->assertSame((int) $application->formtuyendung_id, (int) $response->json('data.application_id'));
        $this->assertNotNull($application->cv_file);

        $application->delete();
    }

    public function test_contact_integrity_command_detects_historical_null_rows(): void
    {
        $historical = DB::table('contact')->insertGetId([
            'fullname'   => 'Historical Null Contact',
            'email'      => 'historical-null-' . uniqid() . '@example.com',
            'message'    => null,
            'ip_address' => null,
            'status'     => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->artisan('cms:check-contact-integrity', ['--fail' => true])
                ->expectsOutputToContain('Historical rows with NULL message')
                ->assertExitCode(1);
        } finally {
            DB::table('contact')->where('contact_id', $historical)->delete();
        }
    }
}
