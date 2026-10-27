<?php

namespace App\Services\Challenge;

class TurnstileDriver extends AbstractChallengeDriver
{
    public function name(): string
    {
        return 'turnstile';
    }
}
