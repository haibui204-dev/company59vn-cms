<?php

namespace App\Notifications;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * B-14: internal alert for a new contact message.
 *
 * The queue payload contains only the contact id. Name, email, phone and the
 * message body are loaded when the queued notification is rendered.
 */
class ContactReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $backoff = [60, 300];

    public function __construct(public int $contactId)
    {
        $this->tries = max(1, (int) config('notifications.tries', 3));
        $this->backoff = (array) config('notifications.backoff', [60, 300]);
        $this->queue = (string) config('notifications.queue', 'default');
    }

    public function via(object $notifiable): array
    {
        if (! (bool) config('notifications.enabled', true)
            || ! (bool) config('notifications.contact.admin', true)) {
            return [];
        }

        return Contact::whereKey($this->contactId)->exists() ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $contact = Contact::find($this->contactId);

        $message = (new MailMessage())
            ->subject('Liên hệ mới từ website Công ty 59')
            ->greeting('Có một liên hệ mới')
            ->line('Họ tên: ' . ($contact?->fullname ?? 'Không còn tồn tại'))
            ->line('Email: ' . ($contact?->email ?? '—'))
            ->line('Điện thoại: ' . ($contact?->phone ?: '—'))
            ->line('Tiêu đề: ' . ($contact?->subject ?: 'Không có tiêu đề'));

        if ($contact?->message) {
            $message->line('Nội dung:')->line($contact->message);
        }

        return $message
            ->action('Mở hộp thư liên hệ', route('admin.contact.index'))
            ->salutation('Hệ thống CMS Công ty 59');
    }

    public function failed(\Throwable $e): void
    {
        // Never include the message body or the sender's details in a log.
        Log::error('Contact notification failed', [
            'contact_id' => $this->contactId,
            'error'      => $e->getMessage(),
        ]);
    }
}
