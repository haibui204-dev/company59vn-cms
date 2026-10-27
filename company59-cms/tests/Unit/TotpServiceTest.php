<?php

namespace Tests\Unit;

use App\Services\TotpService;
use Tests\TestCase;

class TotpServiceTest extends TestCase
{
    private TotpService $totp;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mfa.digits' => 6, 'mfa.period' => 30, 'mfa.window' => 1]);
        $this->totp = new TotpService();
    }

    public function test_base32_round_trip(): void
    {
        $binary = '12345678901234567890';
        $encoded = $this->totp->base32Encode($binary);

        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $encoded);
        $this->assertSame($binary, $this->totp->base32Decode($encoded));
    }

    public function test_rfc4226_hotp_vectors(): void
    {
        $secret = $this->totp->base32Encode('12345678901234567890');

        $this->assertSame('755224', $this->totp->codeForStep($secret, 0));
        $this->assertSame('287082', $this->totp->codeForStep($secret, 1));
        $this->assertSame('359152', $this->totp->codeForStep($secret, 2));
    }

    public function test_rfc6238_sha1_eight_digit_vector(): void
    {
        config(['mfa.digits' => 8]);

        $secret = $this->totp->base32Encode('12345678901234567890');

        $this->assertSame('94287082', $this->totp->codeForTimestamp($secret, 59));
        $this->assertSame('07081804', $this->totp->codeForTimestamp($secret, 1111111109));
        $this->assertSame('14050471', $this->totp->codeForTimestamp($secret, 1111111111));
    }

    public function test_verify_accepts_current_and_adjacent_steps(): void
    {
        $secret = $this->totp->generateSecret();
        $now = 1_700_000_000;

        $current = $this->totp->codeForTimestamp($secret, $now);
        $previous = $this->totp->codeForTimestamp($secret, $now - 30);
        $next = $this->totp->codeForTimestamp($secret, $now + 30);

        $this->assertNotNull($this->totp->verify($secret, $current, 1, null, $now));
        $this->assertNotNull($this->totp->verify($secret, $previous, 1, null, $now));
        $this->assertNotNull($this->totp->verify($secret, $next, 1, null, $now));
    }

    public function test_verify_rejects_wrong_code_and_replay(): void
    {
        $secret = $this->totp->generateSecret();
        $now = 1_700_000_000;
        $code = $this->totp->codeForTimestamp($secret, $now);
        $step = intdiv($now, 30);

        $this->assertNull($this->totp->verify($secret, '000000', 1, null, $now));
        $this->assertNull($this->totp->verify($secret, $code, 1, $step, $now));
    }

    public function test_provisioning_uri_contains_label_and_secret(): void
    {
        $uri = $this->totp->provisioningUri('Company 59 CMS', 'admin', 'JBSWY3DPEHPK3PXP');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('Company%2059%20CMS:admin', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
        $this->assertStringContainsString('digits=6', $uri);
        $this->assertStringContainsString('period=30', $uri);
    }
}
