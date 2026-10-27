<?php

namespace App\Contracts;

/**
 * B-14/OD-22: server-side verification of a public-form challenge token.
 *
 * Implementations are provider adapters. They never receive form content or
 * a raw IP beyond the optional remote-IP hint the provider supports.
 */
interface ChallengeDriver
{
    /**
     * Provider key used in configuration/log context.
     */
    public function name(): string;

    /**
     * Request field that carries the widget token.
     */
    public function field(): string;

    /**
     * Verify a token with the provider. Returns true only on an explicit
     * provider success. Network/parse failures must return false.
     */
    public function verify(string $token, ?string $ip = null): bool;
}
