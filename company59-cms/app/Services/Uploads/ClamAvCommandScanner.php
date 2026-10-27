<?php

namespace App\Services\Uploads;

use App\Contracts\VirusScannerDriver;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * ClamAV-compatible command-line scanner.
 *
 * Exit codes follow clamscan: 0 = clean, 1 = infected, anything else = error.
 * The command is an argument array, so the uploaded path is never interpreted
 * by a shell.
 */
class ClamAvCommandScanner implements VirusScannerDriver
{
    /**
     * @param  string[]  $arguments
     */
    public function __construct(
        private string $command,
        private array $arguments,
        private int $timeout = 30
    ) {
    }

    public function scan(string $absolutePath): VirusScanResult
    {
        $command = trim($this->command);
        if ($command === '') {
            return VirusScanResult::error('No antivirus command is configured.');
        }

        $arguments = array_map(
            static fn (string $argument): string => str_replace('{file}', $absolutePath, $argument),
            $this->arguments
        );

        $process = new Process(array_merge([$command], $arguments));
        $process->setTimeout(max(1, $this->timeout));

        try {
            $process->run();
        } catch (ProcessTimedOutException $e) {
            return VirusScanResult::error('Antivirus scan timed out.');
        } catch (\Throwable $e) {
            return VirusScanResult::error('Antivirus scan could not run: ' . $e->getMessage());
        }

        $exitCode = $process->getExitCode();

        if ($exitCode === 0) {
            return VirusScanResult::clean();
        }

        if ($exitCode === 1) {
            return VirusScanResult::infected($this->threatFromOutput($process->getOutput()));
        }

        $detail = trim($process->getErrorOutput() ?: $process->getOutput());
        $detail = $detail === '' ? 'exit code ' . (string) $exitCode : $this->truncate($detail);

        return VirusScanResult::error('Antivirus scan failed: ' . $detail);
    }

    private function threatFromOutput(string $output): ?string
    {
        if (preg_match('/:\s*([^\r\n:]+?)\s+FOUND\b/i', $output, $matches) === 1) {
            return $this->truncate(trim($matches[1]));
        }

        return null;
    }

    private function truncate(string $value): string
    {
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return mb_substr($value, 0, 160);
    }
}
