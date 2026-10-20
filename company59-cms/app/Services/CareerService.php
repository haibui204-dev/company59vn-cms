<?php

namespace App\Services;

use App\Models\Formtuyendung;
use App\Models\Recruitment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CareerService
{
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
        return DB::transaction(function () use ($data, $file) {
            $cvPath = null;

            if ($file && $file->isValid()) {
                $ext = $file->getClientOriginalExtension() ?: 'pdf';
                $storedName = 'cv_' . Str::uuid() . '.' . $ext;
                $cvPath = $file->storeAs('private/cv', $storedName, 'local');
            }

            $application = Formtuyendung::create([
                'fullname'       => $data['fullname'],
                'email'          => $data['email'],
                'phone'          => $data['phone'],
                'recruitment_id' => $data['recruitment_id'] ?? null,
                'cv_file'        => $cvPath,
                'note'           => $data['cover_letter'] ?? ($data['note'] ?? null),
            ]);

            Log::info('Candidate application submitted successfully', [
                'application_id' => $application->formtuyendung_id,
                'email'          => $data['email'],
                'recruitment_id' => $data['recruitment_id'] ?? null,
            ]);

            return $application;
        });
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
