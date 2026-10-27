<?php

namespace App\Support;

/**
 * B-14 candidate/contact workflow vocabulary.
 *
 * The legacy tables store a tinyint status. The values and the allowed
 * transitions live here (not in Blade) so controllers, views, tests and the
 * audit event use one definition. Same-status updates are always allowed and
 * only change the reviewer note.
 */
final class PublicFormWorkflow
{
    public const CANDIDATE_NEW = 0;
    public const CANDIDATE_REVIEWING = 1;
    public const CANDIDATE_INTERVIEWED = 2;
    public const CANDIDATE_REJECTED = 3;

    public const CONTACT_NEW = 0;
    public const CONTACT_READ = 1;
    public const CONTACT_REPLIED = 2;

    /**
     * @return array<int, array{label: string, tone: string}>
     */
    public static function candidateStatuses(): array
    {
        return [
            self::CANDIDATE_NEW        => ['label' => 'Mới tiếp nhận', 'tone' => 'info'],
            self::CANDIDATE_REVIEWING  => ['label' => 'Đang xem xét', 'tone' => 'warning'],
            self::CANDIDATE_INTERVIEWED => ['label' => 'Đã phỏng vấn', 'tone' => 'success'],
            self::CANDIDATE_REJECTED   => ['label' => 'Từ chối', 'tone' => 'danger'],
        ];
    }

    /**
     * @return array<int, array{label: string, tone: string}>
     */
    public static function contactStatuses(): array
    {
        return [
            self::CONTACT_NEW    => ['label' => 'Mới nhận', 'tone' => 'info'],
            self::CONTACT_READ   => ['label' => 'Đã đọc', 'tone' => 'warning'],
            self::CONTACT_REPLIED => ['label' => 'Đã phản hồi', 'tone' => 'success'],
        ];
    }

    public static function candidateLabel(int $status): string
    {
        return self::candidateStatuses()[$status]['label'] ?? 'Không xác định';
    }

    public static function contactLabel(int $status): string
    {
        return self::contactStatuses()[$status]['label'] ?? 'Không xác định';
    }

    public static function candidateTone(int $status): string
    {
        return self::candidateStatuses()[$status]['tone'] ?? 'neutral';
    }

    public static function contactTone(int $status): string
    {
        return self::contactStatuses()[$status]['tone'] ?? 'neutral';
    }

    public static function isValidCandidateStatus(int $status): bool
    {
        return array_key_exists($status, self::candidateStatuses());
    }

    public static function isValidContactStatus(int $status): bool
    {
        return array_key_exists($status, self::contactStatuses());
    }

    /**
     * Allowed candidate transitions. A rejected application may be reopened
     * for review; an interviewed application may be rejected but not moved
     * backwards to "reviewing" without an explicit reopen.
     */
    public static function canTransitionCandidate(int $from, int $to): bool
    {
        if (! self::isValidCandidateStatus($from) || ! self::isValidCandidateStatus($to)) {
            return false;
        }

        if ($from === $to) {
            return true;
        }

        return in_array($to, match ($from) {
            self::CANDIDATE_NEW         => [self::CANDIDATE_REVIEWING, self::CANDIDATE_REJECTED],
            self::CANDIDATE_REVIEWING   => [self::CANDIDATE_INTERVIEWED, self::CANDIDATE_REJECTED],
            self::CANDIDATE_INTERVIEWED => [self::CANDIDATE_REJECTED],
            self::CANDIDATE_REJECTED    => [self::CANDIDATE_REVIEWING],
            default                     => [],
        }, true);
    }

    /**
     * Allowed contact transitions. A message may move directly from new to
     * replied (the reviewer read and replied in the same action), and a
     * replied thread may be reopened as read.
     */
    public static function canTransitionContact(int $from, int $to): bool
    {
        if (! self::isValidContactStatus($from) || ! self::isValidContactStatus($to)) {
            return false;
        }

        if ($from === $to) {
            return true;
        }

        return in_array($to, match ($from) {
            self::CONTACT_NEW     => [self::CONTACT_READ, self::CONTACT_REPLIED],
            self::CONTACT_READ    => [self::CONTACT_REPLIED],
            self::CONTACT_REPLIED => [self::CONTACT_READ],
            default               => [],
        }, true);
    }
}
