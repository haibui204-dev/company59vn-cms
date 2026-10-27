<?php

namespace App\Services;

use App\Models\Contact;
use App\Services\Notifications\PublicFormNotifier;
use Illuminate\Support\Facades\Log;

class ContactService
{
    public function __construct(private PublicFormNotifier $notifier)
    {
    }

    /**
     * Submit contact inquiry.
     */
    public function submitContact(array $data, ?string $ip = null): Contact
    {
        $consented = (bool) ($data['consent'] ?? false);

        $contact = Contact::create([
            'fullname' => $data['fullname'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'subject'  => $data['subject'] ?? 'Liên hệ từ website',
            'message'    => $data['message'] ?? ($data['content'] ?? ''),
            'status'     => 0,
            'ip_address' => $ip,
            'consent_at' => $consented ? now() : null,
            'consent_version' => $consented ? (string) config('privacy.policy.version', 'draft') : null,
        ]);

        Log::info('Contact message received', [
            'contact_id' => $contact->id ?? $contact->contact_id,
            'email'      => $data['email'],
            'ip'         => $ip,
        ]);

        // B-14: queued transactional hook. A mail/queue failure is logged and
        // swallowed; the message is already persisted.
        $this->notifier->contactReceived($contact);

        return $contact;
    }
}
