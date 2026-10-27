<?php

namespace App\Services\Uploads;

/**
 * Immutable result of a malware scan.
 *
 * The threat detail is written to the log only; user-facing errors never echo
 * the scanner signature or the file path.
 */
final class VirusScanResult
{
    public const CLEAN = 'clean';
    public const INFECTED = 'infected';
    public const ERROR = 'error';
    public const DISABLED = 'disabled';
    public const SKIPPED = 'skipped';

    private function __construct(
        public readonly string $status,
        public readonly ?string $threat = null,
        public readonly ?string $message = null
    ) {
    }

    public static function clean(): self
    {
        return new self(self::CLEAN);
    }

    public static function infected(?string $threat = null): self
    {
        return new self(self::INFECTED, $threat);
    }

    public static function error(string $message): self
    {
        return new self(self::ERROR, null, $message);
    }

    public static function disabled(): self
    {
        return new self(self::DISABLED);
    }

    public static function skipped(string $reason = 'mime-not-scanned'): self
    {
        return new self(self::SKIPPED, null, $reason);
    }

    public function isClean(): bool
    {
        return in_array($this->status, [self::CLEAN, self::DISABLED, self::SKIPPED], true);
    }

    public function isInfected(): bool
    {
        return $this->status === self::INFECTED;
    }

    public function isError(): bool
    {
        return $this->status === self::ERROR;
    }

    public function isDisabled(): bool
    {
        return $this->status === self::DISABLED;
    }
}
