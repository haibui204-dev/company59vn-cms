<?php

namespace App\Notifications;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * B-14: acknowledgement sent to the person who submitted the contact form.
 */
class ContactAcknowledgedNotification extends Notification implements ShouldQueue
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
            || ! (bool) config('notifications.acknowledgements', true)
            || ! (bool) config('notifications.contact.ack', true)) {
            return [];
        }

        return Contact::whereKey($this->contactId)->exists() ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $contact = Contact::find($this->contactId);

        return (new MailMessage())
            ->subject('Công ty 59 đã nhận được liên hệ của bạn')
            ->greeting('Xin chào ' . ($contact?->fullname ?? 'Quý khách'))
            ->line('Cảm ơn bạn đã gửi thông tin liên hệ tới Công ty TNHH MTV 59 - Bộ Quốc phòng.')
            ->line('Bộ phận phụ trách sẽ phản hồi trong thời gian sớm nhất qua email hoặc điện thoại bạn đã cung cấp.')
            ->action('Chính sách bảo mật', route('privacy'))
            ->line('Nếu bạn không gửi yêu cầu này, vui lòng bỏ qua email.')
            ->salutation('Trân trọng, Công ty 59');
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Contact acknowledgement failed', [
            'contact_id' => $this->contactId,
            'error'      => $e->getMessage(),
        ]);
    }
}
