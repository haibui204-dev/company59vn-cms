<?php

namespace App\Services;

use App\Models\Formtuyendung;
use App\Models\Recruitment;
use App\Services\Notifications\PublicFormNotifier;
use App\Services\Uploads\VirusScanner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CareerService
{
    public function __construct(
        private VirusScanner $virusScanner,
        private PublicFormNotifier $notifier
    ) {
    }

    /**
     * Get active recruitment postings.
     */
    public function getActiveJobs(): Collection
    {
        return Recruitment::with('descriptions')
            ->where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('deadline', 'desc')
            ->get();
    }

    /**
     * Store candidate application with private disk file vault.
     */
    public function applyJob(array $data, ?UploadedFile $file = null): Formtuyendung
    {
        $application = DB::transaction(function () use ($data, $file) {
            $cvPath = null;

            if ($file && $file->isValid()) {
                $validated = UploadValidator::validate($file, ['application/pdf']);
                if (!$validated) {
                    throw ValidationException::withMessages([
                        'cv_file' => 'Tệp đính kèm phải là PDF hợp lệ.',
                    ]);
                }

                // B-12: malware scan hook (disabled locally; fail closed; alerts
                // on rejection).
                $this->virusScanner->assertClean($file, 'cv_file');

                $storedName = 'cv_' . Str::uuid() . '.' . $validated['ext'];
                $cvPath = $file->storeAs('private/cv', $storedName, 'local');
            }

            $consented = (bool) ($data['consent'] ?? false);

            $application = Formtuyendung::create([
                'fullname'       => $data['fullname'],
                'email'          => $data['email'],
                'phone'          => $data['phone'],
                'recruitment_id' => $data['recruitment_id'] ?? null,
                'cv_file'        => $cvPath,
                'note'           => $data['cover_letter'] ?? ($data['note'] ?? null),
                'status'         => 0,
                'consent_at'     => $consented ? now() : null,
                'consent_version' => $consented ? (string) config('privacy.policy.version', 'draft') : null,
            ]);

            // Record ID only: no candidate email or other PII in the log.
            Log::info('Candidate application submitted successfully', [
                'application_id' => $application->formtuyendung_id,
                'recruitment_id' => $data['recruitment_id'] ?? null,
            ]);

            return $application;
        });

        // B-14: notify only after the transaction commits, so a rollback never
        // produces a "new application" email with no row behind it.
        $this->notifier->candidateReceived($application);

        return $application;
    }

    /**
     * Delete application and its physical file.
     */
    public function deleteApplication(int $id): bool
    {
        $app = Formtuyendung::findOrFail($id);

        if ($app->cv_file && Storage::disk('local')->exists($app->cv_file)) {
            Storage::disk('local')->delete($app->cv_file);
        }

        $app->delete();
        Log::info('Candidate application deleted', ['form_id' => $id]);

        return true;
    }
}
