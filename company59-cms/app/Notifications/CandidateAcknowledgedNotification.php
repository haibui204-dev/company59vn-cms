<?php

namespace App\Notifications;

use App\Models\Formtuyendung;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * B-14: acknowledgement sent to a candidate after a successful application.
 */
class CandidateAcknowledgedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $backoff = [60, 300];

    public function __construct(public int $applicationId)
    {
        $this->tries = max(1, (int) config('notifications.tries', 3));
        $this->backoff = (array) config('notifications.backoff', [60, 300]);
        $this->queue = (string) config('notifications.queue', 'default');
    }

    public function via(object $notifiable): array
    {
        if (! (bool) config('notifications.enabled', true)
            || ! (bool) config('notifications.acknowledgements', true)
            || ! (bool) config('notifications.career.ack', true)) {
            return [];
        }

        return Formtuyendung::whereKey($this->applicationId)->exists() ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = Formtuyendung::find($this->applicationId);

        return (new MailMessage())
            ->subject('Công ty 59 đã nhận hồ sơ ứng tuyển của bạn')
            ->greeting('Xin chào ' . ($application?->fullname ?? 'Ứng viên'))
            ->line('Hồ sơ của bạn đã được tiếp nhận an toàn và chuyển tới bộ phận Nhân sự Công ty 59.')
            ->line('Chúng tôi sẽ liên hệ với bạn nếu hồ sơ phù hợp với vị trí đang tuyển.')
            ->action('Chính sách bảo mật và thời hạn lưu hồ sơ', route('privacy'))
            ->line('Vui lòng không trả lời trực tiếp email tự động này.')
            ->salutation('Trân trọng, Công ty 59');
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Candidate acknowledgement failed', [
            'application_id' => $this->applicationId,
            'error'          => $e->getMessage(),
        ]);
    }
}
