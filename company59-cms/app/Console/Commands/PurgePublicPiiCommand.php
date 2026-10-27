<?php

namespace App\Console\Commands;

use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Services\AuditLogService;
use App\Services\PathContainment;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * B-14 public-form retention purge.
 *
 * OD-13 is pending, so the command is inert until the owner enables
 * `privacy.retention.enabled`. Even when enabled, deletion requires an
 * explicit --force; without it the command behaves as a dry run. Output and
 * audit details contain counts only (never names, emails, phones or paths).
 */
class PurgePublicPiiCommand extends Command
{
    protected $signature = 'cms:purge-public-pii
                            {--dry-run : Report what would be deleted without deleting}
                            {--force : Delete the expired rows (otherwise dry run)}
                            {--candidates : Only candidate applications}
                            {--contacts : Only contact messages}';

    protected $description = 'Purge public-form PII older than the configured retention period (disabled until OD-13)';

    public function handle(): int
    {
        if (! (bool) config('privacy.retention.enabled', false)) {
            $this->info('Public-form retention is disabled (OD-13 pending). Nothing was deleted.');

            return Command::SUCCESS;
        }

        $onlyCandidates = (bool) $this->option('candidates');
        $onlyContacts = (bool) $this->option('contacts');
        $doCandidates = $onlyCandidates || ! $onlyContacts;
        $doContacts = $onlyContacts || ! $onlyCandidates;
        $dryRun = (bool) $this->option('dry-run') || ! (bool) $this->option('force');

        $candidateDays = max(0, (int) config('privacy.retention.candidate_days', 0));
        $contactDays = max(0, (int) config('privacy.retention.contact_days', 0));

        $candidateCutoff = $candidateDays > 0 ? Carbon::now()->subDays($candidateDays) : null;
        $contactCutoff = $contactDays > 0 ? Carbon::now()->subDays($contactDays) : null;

        $candidateCount = 0;
        $contactCount = 0;
        $cvDeleted = 0;
        $candidateDeleted = 0;
        $contactDeleted = 0;

        if ($doCandidates && $candidateCutoff !== null) {
            $candidateCount = Formtuyendung::where('created_at', '<', $candidateCutoff)->count();
        }

        if ($doContacts && $contactCutoff !== null) {
            $contactCount = Contact::where('created_at', '<', $contactCutoff)->count();
        }

        if ($candidateCount === 0 && $contactCount === 0) {
            $this->info('No public-form rows are older than the configured retention period.');

            return Command::SUCCESS;
        }

        if ($dryRun) {
            $this->info(sprintf(
                'Dry run: would purge %d candidate application(s) and %d contact message(s)%s.',
                $candidateCount,
                $contactCount,
                (bool) $this->option('force') ? '' : ' — pass --force to delete'
            ));

            return Command::SUCCESS;
        }

        if ($doCandidates && $candidateCutoff !== null && $candidateCount > 0) {
            Formtuyendung::where('created_at', '<', $candidateCutoff)
                ->select(['formtuyendung_id', 'cv_file'])
                ->chunkById(200, function ($rows) use (&$cvDeleted, &$candidateDeleted) {
                    foreach ($rows as $row) {
                        $fileRemoved = true;

                        if ($row->cv_file) {
                            $absolute = PathContainment::storagePath('local', (string) $row->cv_file, ['private/cv', 'cv']);
                            if ($absolute && is_file($absolute)) {
                                // A failed file delete keeps the row for the next
                                // run instead of orphaning the CV in the vault.
                                $fileRemoved = (bool) Storage::disk('local')->delete($row->cv_file);
                                if ($fileRemoved) {
                                    $cvDeleted++;
                                } else {
                                    Log::warning('Public-form retention purge could not delete a CV; row kept', [
                                        'formtuyendung_id' => $row->formtuyendung_id,
                                    ]);
                                }
                            }
                        }

                        if ($fileRemoved && Formtuyendung::whereKey($row->formtuyendung_id)->delete()) {
                            $candidateDeleted++;
                        }
                    }
                }, 'formtuyendung_id');
        }

        if ($doContacts && $contactCutoff !== null && $contactCount > 0) {
            $contactDeleted = Contact::where('created_at', '<', $contactCutoff)->delete();
        }

        AuditLogService::log('pii_purge', 'privacy', null, [
            'candidates_deleted' => $candidateDeleted,
            'contacts_deleted'   => $contactDeleted,
            'cv_files_deleted'   => $cvDeleted,
            'candidate_days'     => $candidateDays,
            'contact_days'       => $contactDays,
            'method'             => 'cli_purge',
        ]);

        Log::info('Public-form retention purge completed', [
            'candidates' => $candidateDeleted,
            'contacts'   => $contactDeleted,
            'cv_files'   => $cvDeleted,
        ]);

        $this->info(sprintf(
            'Purged %d candidate application(s), %d contact message(s) and %d CV file(s).',
            $candidateDeleted,
            $contactDeleted,
            $cvDeleted
        ));

        return Command::SUCCESS;
    }
}
