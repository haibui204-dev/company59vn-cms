<?php

namespace App\Services;

use App\Models\Contact;
use Illuminate\Support\Facades\Log;

class ContactService
{
    /**
     * Submit contact inquiry.
     */
    public function submitContact(array $data, ?string $ip = null): Contact
    {
        $contact = Contact::create([
            'fullname' => $data['fullname'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'subject'  => $data['subject'] ?? 'Liên hệ từ website',
            'message'    => $data['message'] ?? ($data['content'] ?? ''),
            'status'     => 0,
            'ip_address' => $ip,
        ]);

        Log::info('Contact message received', [
            'contact_id' => $contact->id ?? $contact->contact_id,
            'email'      => $data['email'],
            'ip'         => $ip,
        ]);

        return $contact;
    }
}
