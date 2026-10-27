<?php

namespace App\Notifications;

use App\Models\Formtuyendung;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * B-14: internal alert for a new candidate application.
 *
 * The queue payload is the application id only; the CV file is never
 * attached to email. Reviewers open the CV through the authenticated vault.
 */
class CandidateReceivedNotification extends Notification implements ShouldQueue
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
            || ! (bool) config('notifications.career.admin', true)) {
            return [];
        }

        return Formtuyendung::whereKey($this->applicationId)->exists() ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = Formtuyendung::with('recruitment.descriptions')->find($this->applicationId);
        $position = $application?->recruitment?->description(1)?->title ?? 'Tuyển dụng chung';

        $message = (new MailMessage())
            ->subject('Hồ sơ ứng tuyển mới từ website Công ty 59')
            ->greeting('Có một hồ sơ ứng tuyển mới')
            ->line('Họ tên: ' . ($application?->fullname ?? 'Không còn tồn tại'))
            ->line('Email: ' . ($application?->email ?? '—'))
            ->line('Điện thoại: ' . ($application?->phone ?? '—'))
            ->line('Vị trí: ' . $position);

        if ($application?->cv_file) {
            $message->line('Hồ sơ có tệp CV đính kèm trong kho bảo mật.');
        }

        return $message
            ->action('Mở danh sách hồ sơ', route('admin.formtuyendung.index'))
            ->salutation('Hệ thống CMS Công ty 59');
    }

    public function failed(\Throwable $e): void
    {
        // No candidate name, email, phone or CV path in the log.
        Log::error('Candidate notification failed', [
            'application_id' => $this->applicationId,
            'error'          => $e->getMessage(),
        ]);
    }
}
