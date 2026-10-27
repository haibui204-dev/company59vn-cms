<?php

namespace App\Services\Challenge;

/**
 * Outcome of the server-side challenge verification.
 *
 * `skipped` is only produced when the hook is deliberately disabled
 * (OD-22 pending). An enabled but misconfigured hook is a failure, never a
 * skip: public forms must not silently fall back to the honeypot.
 */
final class ChallengeResult
{
    private function __construct(
        public readonly bool $passed,
        public readonly bool $skipped,
        public readonly string $reason
    ) {
    }

    public static function passed(): self
    {
        return new self(true, false, 'passed');
    }

    public static function skipped(): self
    {
        return new self(true, true, 'disabled');
    }

    public static function failed(string $reason): self
    {
        return new self(false, false, $reason);
    }

    public function message(): string
    {
        return 'Không thể xác minh yêu cầu gửi biểu mẫu. Vui lòng tải lại trang và thử lại.';
    }
}
