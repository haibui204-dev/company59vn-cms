<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

class TrustHosts extends Middleware
{
    /**
     * Host patterns accepted by Symfony's trusted-host check.
     *
     * The APP_URL host and its subdomains are always accepted; TRUSTED_HOSTS
     * adds hostnames or *.example.com wildcards for additional vhosts. Laravel
     * skips this middleware in local/testing, so the production probe is the
     * real check (see B02-REPORT.md).
     */
    public function hosts(): array
    {
        $hosts = [
            $this->allSubdomainsOfApplicationUrl(),
        ];

        if ($this->app->environment(['local', 'testing'])) {
            $hosts[] = '^localhost$';
            $hosts[] = '^127\.0\.0\.1$';
            $hosts[] = '^\[::1\]$';
        }

        $configured = config('app.trusted_hosts');

        if (is_string($configured) && trim($configured) !== '') {
            foreach (explode(',', $configured) as $host) {
                $host = strtolower(trim($host));

                if ($host === '') {
                    continue;
                }

                if (str_starts_with($host, '*.')) {
                    $hosts[] = '^(.+\.)?'.preg_quote(substr($host, 2)).'$';
                } else {
                    $hosts[] = '^'.preg_quote($host).'$';
                }
            }
        }

        return array_values(array_filter($hosts));
    }
}
