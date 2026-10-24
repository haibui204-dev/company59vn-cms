<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\Recruitment;
use App\Services\PublicFormGuard;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicFormGuardTest extends TestCase
{
    public function test_time_trap_detects_bot_fast_submissions(): void
    {
        $fast = Request::create('/lien-he', 'POST', ['form_loaded_at' => time()]);
        $slow = Request::create('/lien-he', 'POST', ['form_loaded_at' => time() - 30]);
        $missing = Request::create('/lien-he', 'POST');

        $this->assertTrue(PublicFormGuard::submittedTooFast($fast));
        $this->assertFalse(PublicFormGuard::submittedTooFast($slow));
        $this->assertFalse(PublicFormGuard::submittedTooFast($missing));
    }

    public function test_daily_quota_allows_configured_number_of_submissions(): void
    {
        RateLimiter::clear('public-form:guard-test:203.0.113.10');

        $this->assertTrue(PublicFormGuard::allowSubmission('guard-test', '203.0.113.10', 2));
        $this->assertTrue(PublicFormGuard::allowSubmission('guard-test', '203.0.113.10', 2));
        $this->assertFalse(PublicFormGuard::allowSubmission('guard-test', '203.0.113.10', 2));

        RateLimiter::clear('public-form:guard-test:203.0.113.10');
    }

    public function test_honeypot_and_time_trap_drop_contact_without_persisting(): void
    {
        $honeypotEmail = 'honeypot-' . uniqid() . '@example.com';
        $this->post('/lien-he', [
            'fullname'     => 'Honeypot Bot',
            'email'        => $honeypotEmail,
            'message'      => 'spam message',
            'website_url'  => 'https://spam.example',
        ])->assertSessionHas('success');

        $this->assertDatabaseMissing('contact', ['email' => $honeypotEmail]);

        $fastEmail = 'fast-bot-' . uniqid() . '@example.com';
        $this->post('/lien-he', [
            'fullname'      => 'Fast Bot',
            'email'         => $fastEmail,
            'message'        => 'spam message',
            'form_loaded_at' => time(),
        ])->assertSessionHas('success');

        $this->assertDatabaseMissing('contact', ['email' => $fastEmail]);
    }

    public function test_contact_daily_quota_returns_429(): void
    {
        RateLimiter::clear('public-form:contact:127.0.0.1');
        config(['cms.public_forms.contact_daily_limit' => 1]);

        $email = 'quota-' . uniqid() . '@example.com';
        $payload = [
            'fullname' => 'Quota Contact',
            'email'    => $email,
            'message'  => 'first message',
        ];

        try {
            $this->post('/lien-he', $payload)->assertSessionHas('success');
            $this->post('/lien-he', $payload)->assertStatus(429);
        } finally {
            Contact::where('email', $email)->delete();
            RateLimiter::clear('public-form:contact:127.0.0.1');
            config(['cms.public_forms.contact_daily_limit' => 20]);
        }
    }

    public function test_cv_storage_quota_is_fail_closed(): void
    {
        $directory = storage_path('app/private/cv');
        File::ensureDirectoryExists($directory);
        $probe = $directory . '/quota-probe-' . uniqid() . '.pdf';
        File::put($probe, str_repeat('x', 32));

        try {
            config(['cms.public_forms.cv_quota_bytes' => 1]);
            $this->assertTrue(PublicFormGuard::cvQuotaExceeded());
        } finally {
            File::delete($probe);
            config(['cms.public_forms.cv_quota_bytes' => 5 * 1024 * 1024 * 1024]);
        }
    }

    public function test_career_submission_is_rejected_when_cv_quota_is_full(): void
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

        $directory = storage_path('app/private/cv');
        File::ensureDirectoryExists($directory);
        $probe = $directory . '/career-quota-probe-' . uniqid() . '.pdf';
        File::put($probe, 'x');

        $email = 'career-quota-' . uniqid() . '@example.com';

        try {
            config(['cms.public_forms.cv_quota_bytes' => 1]);

            $this->post('/tuyen-dung/nop-ho-so', [
                'recruitment_id' => $job->recruitment_id,
                'fullname'       => 'Quota Candidate',
                'email'          => $email,
                'phone'          => '0901234567',
                'cv_file'        => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
            ])->assertSessionHas('error');

            $this->assertDatabaseMissing('formtuyendung', ['email' => $email]);
        } finally {
            File::delete($probe);
            config(['cms.public_forms.cv_quota_bytes' => 5 * 1024 * 1024 * 1024]);
            Formtuyendung::where('email', $email)->delete();
        }
    }
}
