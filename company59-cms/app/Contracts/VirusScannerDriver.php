<?php

namespace App\Contracts;

use App\Services\Uploads\VirusScanResult;

/**
 * A malware scanner adapter.
 *
 * Implementations must never execute the tested file; they only inspect it.
 * The command adapter uses a shell-free argument array.
 */
interface VirusScannerDriver
{
    public function scan(string $absolutePath): VirusScanResult;
}
