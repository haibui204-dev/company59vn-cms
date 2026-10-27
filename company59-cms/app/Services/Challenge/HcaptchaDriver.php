<?php

namespace App\Services\Challenge;

class HcaptchaDriver extends AbstractChallengeDriver
{
    public function name(): string
    {
        return 'hcaptcha';
    }
}
