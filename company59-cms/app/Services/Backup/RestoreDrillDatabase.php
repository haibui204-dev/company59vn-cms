<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\File;
use PDO;
use PDOException;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Restores a manifest database dump into an explicitly named scratch target.
 *
 * Split from RestoreDrill so archive, manifest and checksum verification stay
 * in the drill while SQLite/MySQL restore mechanics live here.
 */
class RestoreDrillDatabase
{
    public function __construct(private BackupPaths $paths)
    {
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<string, mixed>  $options
     * @param  array<int, array{name: string, status: string, detail: string}>  $checks
     */
    public function restore(string $extractDirectory, array $manifest, string $tempDirectory, array $options, array &$checks): void
    {
        $database = is_array($manifest['database'] ?? null) ? $manifest['database'] : [];
        $driver = (string) ($database['driver'] ?? '');
        $format = (string) ($database['format'] ?? '');
        $entry = (string) ($database['file'] ?? '');
        $tableCount = (int) ($database['table_count'] ?? 0);

        if ($format === 'json-rows' || ($database['restorable'] ?? true) === false) {
            $this->addCheck(
                $checks,
                'Database restore',
                'NOT RUN',
                'JSON row fallback cannot be restored automatically; use the documented manual import path.'
            );
            return;
        }

        if ($entry === '' || $this->paths->isUnsafeRelativePath($entry)) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Manifest database entry is invalid.');
            return;
        }

        $dumpPath = $extractDirectory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entry);
        if (!is_file($dumpPath)) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Database dump missing from archive: ' . $entry);
            return;
        }

        if ($driver === 'sqlite') {
            $this->restoreSqlite($dumpPath, $tableCount, $tempDirectory, $options, $checks);
            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true) && $format === 'mysqldump') {
            $this->restoreMysql($dumpPath, $tableCount, $tempDirectory, $options, $checks);
            return;
        }

        $this->addCheck($checks, 'Database restore', 'NOT RUN', "Unsupported dump driver/format: {$driver}/{$format}.");
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<int, array{name: string, status: string, detail: string}>  $checks
     */
    private function restoreSqlite(string $dumpPath, int $expectedTables, string $tempDirectory, array $options, array &$checks): void
    {
        $scratch = (string) ($options['scratch_db'] ?? '');
        $explicitScratch = $scratch !== '';
        $scratch = $explicitScratch ? $this->paths->resolve($scratch) : $tempDirectory . DIRECTORY_SEPARATOR . 'scratch.sqlite';

        if (str_contains($scratch, ':memory:')) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'An in-memory SQLite database cannot be used as a restore target.');
            return;
        }

        $production = (string) config('database.connections.sqlite.database');
        if ($production !== '' && $production !== ':memory:' && $this->paths->same($scratch, $this->paths->resolve($production))) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Refusing to restore over the configured application SQLite database.');
            return;
        }

        if (is_file($scratch) && (int) filesize($scratch) > 0 && !((bool) ($options['force'] ?? false))) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Scratch SQLite target exists; pass --force to overwrite: ' . $scratch);
            return;
        }

        File::ensureDirectoryExists(dirname($scratch));
        if (!copy($dumpPath, $scratch)) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Unable to copy the SQLite snapshot to the scratch target.');
            return;
        }

        try {
            $pdo = new PDO('sqlite:' . $scratch);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            if ($integrity !== 'ok') {
                $this->addCheck($checks, 'Database restore', 'FAIL', 'SQLite integrity_check failed: ' . $this->limit((string) $integrity, 300));
                return;
            }

            $tables = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchColumn();
            if ((int) $tables !== $expectedTables) {
                $this->addCheck(
                    $checks,
                    'Database restore',
                    'FAIL',
                    "Restored table count mismatch: expected {$expectedTables}, found {$tables}."
                );
                return;
            }

            $this->addCheck(
                $checks,
                'Database restore',
                'PASS',
                "SQLite integrity_check=ok, {$tables} tables restored into scratch."
            );
            $this->addCheck(
                $checks,
                'Scratch database',
                'PASS',
                $explicitScratch ? $scratch : 'Temporary scratch file (removed with the drill).'
            );
        } catch (PDOException $e) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Scratch SQLite open failed: ' . $this->limit($e->getMessage(), 300));
        }
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<int, array{name: string, status: string, detail: string}>  $checks
     */
    private function restoreMysql(string $dumpPath, int $expectedTables, string $tempDirectory, array $options, array &$checks): void
    {
        $scratch = trim((string) ($options['scratch_db'] ?? config('backup.restore.scratch_database', '')));
        if ($scratch === '') {
            $this->addCheck(
                $checks,
                'Database restore',
                'NOT RUN',
                'MySQL dump present; provide --scratch-db=<empty database> to run the restore drill.'
            );
            return;
        }

        if (preg_match('/^[A-Za-z0-9_]+$/', $scratch) !== 1) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Scratch MySQL database name contains invalid characters.');
            return;
        }

        $connection = (array) config('database.connections.mysql', []);
        $production = (string) ($connection['database'] ?? '');
        if ($production !== '' && strcasecmp($scratch, $production) === 0) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Refusing to restore into the configured production MySQL database.');
            return;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $connection['host'] ?? '127.0.0.1',
            $connection['port'] ?? '3306',
            $scratch
        );

        try {
            $pdo = new PDO($dsn, (string) ($connection['username'] ?? ''), (string) ($connection['password'] ?? ''));
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            $this->addCheck(
                $checks,
                'Database restore',
                'NOT RUN',
                'Scratch MySQL database is not reachable; verify server/client. ' . $this->limit($e->getMessage(), 200)
            );
            return;
        }

        $existing = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
        if ($existing > 0 && !((bool) ($options['force'] ?? false))) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Scratch MySQL database is not empty; pass --force to overwrite.');
            return;
        }

        $defaultsFile = $tempDirectory . DIRECTORY_SEPARATOR . '.mysql-restore-' . bin2hex(random_bytes(6)) . '.cnf';
        $this->writeMysqlDefaultsFile($defaultsFile, $connection);
        $binary = (string) config('backup.restore.mysql_binary', 'mysql');
        $input = fopen($dumpPath, 'rb');

        if ($input === false) {
            @unlink($defaultsFile);
            $this->addCheck($checks, 'Database restore', 'FAIL', 'Unable to open the MySQL dump for restore.');
            return;
        }

        try {
            $process = new Process([$binary, '--defaults-extra-file=' . $defaultsFile, '--database=' . $scratch]);
            $process->setInput($input);
            $process->setTimeout(null);
            $process->run();

            if (!$process->isSuccessful()) {
                $error = trim($process->getErrorOutput()) ?: trim($process->getOutput());
                $this->addCheck($checks, 'Database restore', 'FAIL', 'mysql restore failed: ' . $this->limit($error, 600));
                return;
            }

            $pdo = new PDO($dsn, (string) ($connection['username'] ?? ''), (string) ($connection['password'] ?? ''));
            $tables = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();

            if ($tables !== $expectedTables) {
                $this->addCheck(
                    $checks,
                    'Database restore',
                    'FAIL',
                    "Restored MySQL table count mismatch: expected {$expectedTables}, found {$tables}."
                );
                return;
            }

            $this->addCheck($checks, 'Database restore', 'PASS', "{$tables} tables restored into MySQL scratch database {$scratch}.");
            $this->addCheck($checks, 'Scratch database', 'PASS', $scratch);
        } catch (\Throwable $e) {
            $this->addCheck($checks, 'Database restore', 'NOT RUN', 'MySQL client unavailable: ' . $this->limit($e->getMessage(), 300));
        } finally {
            fclose($input);
            @unlink($defaultsFile);
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function writeMysqlDefaultsFile(string $path, array $config): void
    {
        $values = [
            'host' => (string) ($config['host'] ?? '127.0.0.1'),
            'port' => (string) ($config['port'] ?? '3306'),
            'user' => (string) ($config['username'] ?? ''),
            'password' => (string) ($config['password'] ?? ''),
        ];

        $lines = ['[client]'];
        foreach ($values as $key => $value) {
            $value = str_replace(["\r", "\n"], '', $value);
            $lines[] = $key . '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
        }

        if (file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the temporary MySQL restore option file.');
        }

        @chmod($path, 0600);
    }

    /**
     * @param  array<int, array{name: string, status: string, detail: string}>  $checks
     */
    private function addCheck(array &$checks, string $name, string $status, string $detail): void
    {
        $checks[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
    }

    private function limit(string $value, int $length): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        return strlen($value) > $length ? substr($value, 0, $length) . '...' : $value;
    }
}
