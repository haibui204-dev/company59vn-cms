<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\Recruitment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicFormSubmissionTest extends TestCase
{
    public function test_contact_form_submission_saves_to_database(): void
    {
        $uniqueEmail = 'nguyenvanb_' . uniqid() . '@company59.vn';
        $payload = [
            'fullname' => 'Test Nguyen Van B',
            'email'    => $uniqueEmail,
            'phone'    => '0988595959',
            'subject'  => 'Tu van xay lap cong trinh',
            'message'  => 'Chung toi muon tu van thi cong du an tai Bac Ninh.'
        ];

        $response = $this->post('/lien-he', $payload);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('contact', [
            'fullname' => 'Test Nguyen Van B',
            'email'    => $uniqueEmail,
        ]);
    }

    public function test_career_application_saves_cv_file_securely_in_private_storage(): void
    {
        Storage::fake('local');

        $job = Recruitment::first();
        if (!$job) {
            $job = Recruitment::create([
                'quantity'      => 1,
                'salary_range'  => '20-30 Triệu',
                'work_location' => 'Hà Nội',
                'status'        => 1
            ]);
        }

        $uniqueEmail = 'ungvientest_' . uniqid() . '@gmail.com';
        $pdfFile = UploadedFile::fake()->create('candidate_cv.pdf', 300, 'application/pdf');

        $response = $this->post('/tuyen-dung/nop-ho-so', [
            'recruitment_id' => $job->recruitment_id,
            'fullname'       => 'Ung Vien Test A',
            'email'          => $uniqueEmail,
            'phone'          => '0912345678',
            'cover_letter'   => 'Toi xin ung tuyen vi tri chi huy truong.',
            'cv_file'        => $pdfFile,
        ]);

        $response->assertSessionHas('success');

        $submission = Formtuyendung::where('email', $uniqueEmail)->first();
        $this->assertNotNull($submission);
        $this->assertNotNull($submission->cv_file);
        $this->assertEquals('Toi xin ung tuyen vi tri chi huy truong.', $submission->note);

        // Verify file is saved in private disk
        Storage::disk('local')->assertExists($submission->cv_file);
    }
}
