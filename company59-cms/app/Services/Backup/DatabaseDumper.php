<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Creates a restorable database dump.
 *
 * - MySQL/MariaDB: native `mysqldump --single-transaction --routines --triggers`
 *   with credentials in a short-lived option file (never on the command line).
 * - SQLite: `VACUUM INTO` for a consistent single-file snapshot.
 * - JSON row dump: explicit local/testing fallback only; never the default.
 */
class DatabaseDumper
{
    public function dump(string $workDirectory, bool $allowJsonFallback = false): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if (!is_dir($workDirectory) && !@mkdir($workDirectory, 0750, true) && !is_dir($workDirectory)) {
            throw new RuntimeException("Unable to create backup work directory: {$workDirectory}");
        }

        try {
            if ($driver === 'sqlite') {
                return $this->dumpSqlite($workDirectory, $allowJsonFallback);
            }

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                return $this->dumpMysql($workDirectory, $allowJsonFallback);
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new RuntimeException('Database dump failed: ' . $e->getMessage(), 0, $e);
        }

        throw new RuntimeException("Unsupported database driver for backup: {$driver}");
    }

    private function dumpSqlite(string $workDirectory, bool $allowJsonFallback): array
    {
        $configured = (string) config('database.connections.sqlite.database');
        if ($configured === '' || $configured === ':memory:') {
            throw new RuntimeException('SQLite in-memory databases cannot be backed up; configure a file database.');
        }

        $databasePath = $this->absolutePath($configured);
        if (!is_file($databasePath)) {
            throw new RuntimeException("SQLite database file not found: {$databasePath}");
        }

        $target = $workDirectory . DIRECTORY_SEPARATOR . 'database.sqlite';
        @unlink($target);

        try {
            $pdo = DB::connection()->getPdo();
            $quoted = $pdo->quote(str_replace('\\', '/', $target));
            $pdo->exec('VACUUM INTO ' . $quoted);

            if (!is_file($target) || filesize($target) === 0) {
                throw new RuntimeException('VACUUM INTO produced an empty SQLite snapshot.');
            }

            return $this->result($target, 'sqlite', 'sqlite-snapshot', $this->sqliteTableCount());
        } catch (\Throwable $e) {
            if ($allowJsonFallback) {
                return $this->dumpJsonRows($workDirectory, 'sqlite', $this->sqliteTableNames(), 'sqlite-snapshot failed: ' . $e->getMessage());
            }

            throw new RuntimeException(
                'SQLite snapshot failed (' . $e->getMessage() . '). Stop writes and copy the database, '
                . 'or use --json-fallback in local/testing for a non-restorable row dump.',
                0,
                $e
            );
        }
    }

    private function dumpMysql(string $workDirectory, bool $allowJsonFallback): array
    {
        $config = DB::connection()->getConfig();
        $database = (string) ($config['database'] ?? '');
        if ($database === '') {
            throw new RuntimeException('No MySQL database name is configured.');
        }

        $target = $workDirectory . DIRECTORY_SEPARATOR . 'mysql.sql';
        @unlink($target);

        $binary = (string) config('backup.database.mysqldump_binary', 'mysqldump');
        $options = (array) config('backup.database.mysqldump_options', []);
        $defaultsFile = $workDirectory . DIRECTORY_SEPARATOR . '.mysql-client-' . bin2hex(random_bytes(6)) . '.cnf';

        $this->writeMysqlDefaultsFile($defaultsFile, $config);

        try {
            $command = array_merge(
                [$binary, '--defaults-extra-file=' . $defaultsFile],
                $options,
                ['--result-file=' . $target, $database]
            );

            $process = new Process($command);
            $process->setTimeout(null);
            $process->run();

            if (!$process->isSuccessful()) {
                @unlink($target);
                $error = trim($process->getErrorOutput()) ?: trim($process->getOutput());

                if ($allowJsonFallback) {
                    return $this->dumpJsonRows(
                        $workDirectory,
                        'mysql',
                        $this->mysqlTableNames(),
                        'mysqldump failed: ' . $this->limit($error, 500)
                    );
                }

                throw new RuntimeException(
                    'mysqldump failed. Set BACKUP_MYSQLDUMP_BINARY to the absolute client path and verify DB privileges. '
                    . $this->limit($error, 1000)
                );
            }

            if (!is_file($target) || filesize($target) === 0) {
                throw new RuntimeException('mysqldump produced an empty file.');
            }

            return $this->result($target, 'mysql', 'mysqldump', $this->mysqlTableCount());
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($allowJsonFallback) {
                return $this->dumpJsonRows(
                    $workDirectory,
                    'mysql',
                    $this->mysqlTableNames(),
                    'mysqldump unavailable: ' . $this->limit($e->getMessage(), 500)
                );
            }

            throw new RuntimeException(
                'mysqldump could not be executed (' . $this->limit($e->getMessage(), 500) . '). '
                . 'Install the MySQL client or set BACKUP_MYSQLDUMP_BINARY.',
                0,
                $e
            );
        } finally {
            @unlink($defaultsFile);
        }
    }

    private function dumpJsonRows(string $workDirectory, string $driver, array $tables, string $reason): array
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('JSON row fallback is restricted to local/testing environments.');
        }

        $target = $workDirectory . DIRECTORY_SEPARATOR . 'rows.json';
        $rows = [];

        foreach ($tables as $table) {
            $rows[$table] = DB::table($table)->get()->map(static fn ($row) => (array) $row)->all();
        }

        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Unable to encode the JSON row fallback.');
        }

        if (file_put_contents($target, $json) === false) {
            throw new RuntimeException('Unable to write the JSON row fallback.');
        }

        $result = $this->result($target, $driver, 'json-rows', count($tables));
        $result['restorable'] = false;
        $result['warning'] = 'JSON row fallback is not restorable with standard tooling: ' . $this->limit($reason, 300);

        return $result;
    }

    private function result(string $path, string $driver, string $format, int $tableCount): array
    {
        $size = filesize($path);
        if ($size === false) {
            throw new RuntimeException("Unable to stat database dump: {$path}");
        }

        return [
            'path' => $path,
            'file' => 'database/' . basename($path),
            'driver' => $driver,
            'format' => $format,
            'table_count' => $tableCount,
            'bytes' => $size,
            'sha256' => hash_file('sha256', $path),
            'restorable' => $format !== 'json-rows',
        ];
    }

    private function sqliteTableCount(): int
    {
        return count($this->sqliteTableNames());
    }

    private function sqliteTableNames(): array
    {
        $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

        return array_map(static fn ($row) => (string) $row->name, $rows);
    }

    private function mysqlTableCount(): int
    {
        return count($this->mysqlTableNames());
    }

    private function mysqlTableNames(): array
    {
        return array_map(
            static fn ($row) => (string) array_values((array) $row)[0],
            DB::select('SHOW TABLES')
        );
    }

    private function writeMysqlDefaultsFile(string $path, array $config): void
    {
        $values = [
            'host' => (string) ($config['host'] ?? '127.0.0.1'),
            'port' => (string) ($config['port'] ?? '3306'),
            'user' => (string) ($config['username'] ?? ''),
            'password' => (string) ($config['password'] ?? ''),
        ];

        $lines = ["[client]"];
        foreach ($values as $key => $value) {
            $value = str_replace(["\r", "\n"], '', $value);
            $lines[] = $key . '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
        }
        $lines[] = 'default-character-set=utf8mb4';

        if (file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the temporary MySQL client option file.');
        }

        @chmod($path, 0600);
    }

    private function absolutePath(string $path): string
    {
        if (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function limit(string $value, int $length): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        return strlen($value) > $length ? substr($value, 0, $length) . '...' : $value;
    }
}
