<?php

namespace App\Services\Notifications;

use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Notifications\CandidateAcknowledgedNotification;
use App\Notifications\CandidateReceivedNotification;
use App\Notifications\ContactAcknowledgedNotification;
use App\Notifications\ContactReceivedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * B-14 transactional notification hook.
 *
 * The submission itself must never fail because mail/queue is unavailable:
 * dispatch errors are logged and swallowed. The row is already persisted and
 * visible in the CMS. Queued delivery retries per config/notifications.php
 * and lands in the standard `failed_jobs` table after the last attempt.
 */
class PublicFormNotifier
{
    public function contactReceived(Contact $contact): void
    {
        if (! $this->enabled()) {
            return;
        }

        $admin = trim((string) config('notifications.admin_address', ''));
        if ($admin !== '' && (bool) config('notifications.contact.admin', true)) {
            $this->send($admin, new ContactReceivedNotification((int) $contact->contact_id), 'contact.admin', $contact->contact_id);
        }

        $email = trim((string) $contact->email);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
            && (bool) config('notifications.contact.ack', true)) {
            $this->send($email, new ContactAcknowledgedNotification((int) $contact->contact_id), 'contact.ack', $contact->contact_id);
        }
    }

    public function candidateReceived(Formtuyendung $application): void
    {
        if (! $this->enabled()) {
            return;
        }

        $admin = trim((string) config('notifications.admin_address', ''));
        if ($admin !== '' && (bool) config('notifications.career.admin', true)) {
            $this->send($admin, new CandidateReceivedNotification((int) $application->formtuyendung_id), 'career.admin', $application->formtuyendung_id);
        }

        $email = trim((string) $application->email);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
            && (bool) config('notifications.career.ack', true)) {
            $this->send($email, new CandidateAcknowledgedNotification((int) $application->formtuyendung_id), 'career.ack', $application->formtuyendung_id);
        }
    }

    private function enabled(): bool
    {
        return (bool) config('notifications.enabled', true);
    }

    private function send(string $to, object $notification, string $channel, mixed $recordId): void
    {
        try {
            NotificationFacade::route('mail', $to)->notify($notification);
        } catch (\Throwable $e) {
            // No recipient address, candidate name or message body in the log.
            Log::warning('Public form notification dispatch failed', [
                'channel'   => $channel,
                'record_id' => $recordId,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
