<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Restores a backup into a scratch target and verifies it without touching the
 * configured application database.
 *
 * Checks: archive readability, authentication (encryption MAC), sidecar hash,
 * manifest/schema, every checksum, absence of .env, media counts, SQLite
 * integrity + table count, or a MySQL dump into an explicitly named scratch DB.
 */
class RestoreDrill
{
    public function __construct(private BackupEncryptor $encryptor)
    {
    }

    /**
     * @param callable(string):void|null $progress
     */
    public function run(?string $archive, array $options = [], ?callable $progress = null): array
    {
        $progress ??= static function (string $message): void {
        };

        $encryptor = !empty($options['key'])
            ? new BackupEncryptor((string) $options['key'])
            : $this->encryptor;

        $checks = [];
        $encrypted = false;
        $archivePath = $this->resolveArchive($archive);
        $tempRoot = $this->resolvePath((string) config('backup.restore.temp_path', storage_path('app/temp')));
        $tempDirectory = $tempRoot . DIRECTORY_SEPARATOR . 'restore-drill-' . now()->format('Ymd-His') . '-' . Str::lower(Str::random(6));
        $extractDirectory = $tempDirectory . DIRECTORY_SEPARATOR . 'extracted';
        $archiveCopy = $tempDirectory . DIRECTORY_SEPARATOR . 'archive.zip';
        $keep = (bool) ($options['keep'] ?? false);

        if (!is_dir($tempDirectory) && !@mkdir($tempDirectory, 0750, true) && !is_dir($tempDirectory)) {
            throw new RuntimeException("Unable to create restore-drill directory: {$tempDirectory}");
        }

        try {
            $this->addCheck($checks, 'Archive', 'PASS', $archivePath);

            $this->verifySidecar($archivePath, $checks);

            $encrypted = $encryptor->isEncryptedFile($archivePath);
            if ($encrypted) {
                $progress('Decrypting archive...');
                $encryptor->decryptFile($archivePath, $archiveCopy);
                $this->addCheck($checks, 'Authenticity', 'PASS', 'Encrypted envelope and HMAC verified.');
            } else {
                copy($archivePath, $archiveCopy);
                $status = (bool) ($options['require_encryption'] ?? false) ? 'FAIL' : 'WARN';
                $this->addCheck($checks, 'Authenticity', $status, 'Archive is not encrypted; no MAC to verify.');
            }

            $progress('Extracting archive...');
            $this->extractArchive($archiveCopy, $extractDirectory);
            $this->addCheck($checks, 'Extraction', 'PASS', 'Extracted without path traversal.');

            $manifest = $this->readManifest($extractDirectory);
            $this->addCheck(
                $checks,
                'Manifest',
                'PASS',
                sprintf('%s / %s / %s', $manifest['schema'], $manifest['type'] ?? 'unknown', $manifest['created_at'] ?? 'unknown')
            );

            $this->checkEnvironmentFiles($extractDirectory, $checks);
            $this->verifyChecksums($extractDirectory, $manifest, $checks);
            $this->verifyGroupCounts($extractDirectory, $manifest, $checks);

            $this->restoreDatabase($extractDirectory, $manifest, $tempDirectory, $options, $checks);

            if (!empty($options['extract_to'])) {
                $destination = $this->resolvePath((string) $options['extract_to']);
                if (is_dir($destination) && count(File::allFiles($destination)) > 0) {
                    $this->addCheck($checks, 'Extract copy', 'FAIL', 'Destination is not empty: ' . $destination);
                } else {
                    File::ensureDirectoryExists($destination);
                    File::copyDirectory($extractDirectory, $destination);
                    $this->addCheck($checks, 'Extract copy', 'PASS', $destination);
                }
            }

            if ($keep) {
                $this->addCheck($checks, 'Cleanup', 'SKIPPED', 'Temporary files kept at ' . $tempDirectory);
            } else {
                File::deleteDirectory($tempDirectory);
                $this->addCheck($checks, 'Cleanup', 'PASS', 'Temporary files removed.');
            }
        } catch (\Throwable $e) {
            $this->addCheck($checks, 'Restore drill', 'FAIL', $this->limit($e->getMessage(), 800));
            if (!$keep && is_dir($tempDirectory)) {
                File::deleteDirectory($tempDirectory);
            }
        }

        $summary = ['PASS' => 0, 'FAIL' => 0, 'WARN' => 0, 'NOT RUN' => 0, 'SKIPPED' => 0];
        foreach ($checks as $check) {
            $summary[$check['status']] = ($summary[$check['status']] ?? 0) + 1;
        }

        $requireDbRestore = (bool) ($options['require_db_restore'] ?? false);
        if ($requireDbRestore && $summary['NOT RUN'] > 0) {
            $checks[] = ['name' => 'Restore requirement', 'status' => 'FAIL', 'detail' => '--require-db-restore set but a database restore was NOT RUN.'];
            $summary['FAIL']++;
        }

        return [
            'archive' => $archivePath,
            'encrypted' => $encrypted,
            'checks' => $checks,
            'summary' => $summary,
            'passed' => $summary['FAIL'] === 0,
            'temporary_path' => $keep ? $tempDirectory : null,
        ];
    }

    private function verifySidecar(string $archivePath, array &$checks): void
    {
        $sidecar = $archivePath . '.sha256';
        if (!is_file($sidecar)) {
            $this->addCheck($checks, 'SHA-256 sidecar', 'WARN', 'No sidecar found next to the archive.');
            return;
        }

        $contents = trim((string) file_get_contents($sidecar));
        if (!preg_match('/^([a-f0-9]{64})/', $contents, $matches)) {
            $this->addCheck($checks, 'SHA-256 sidecar', 'FAIL', 'Sidecar format is invalid.');
            return;
        }

        $actual = hash_file('sha256', $archivePath);
        $this->addCheck(
            $checks,
            'SHA-256 sidecar',
            hash_equals($matches[1], (string) $actual) ? 'PASS' : 'FAIL',
            hash_equals($matches[1], (string) $actual) ? 'Archive hash matches the sidecar.' : 'Archive hash does not match the sidecar.'
        );
    }

    private function extractArchive(string $archivePath, string $destination): void
    {
        $zip = new ZipArchive();
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('Unable to open the backup ZIP archive.');
        }

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                if ($stat === false) {
                    throw new RuntimeException('Unable to read a ZIP entry.');
                }

                $name = str_replace('\\', '/', (string) $stat['name']);
                $this->assertSafeArchivePath($name);

                $mode = ((int) ($stat['external_attributes'] ?? 0)) >> 16;
                if (($mode & 0170000) === 0120000) {
                    throw new RuntimeException('Archive contains a symbolic link entry: ' . $name);
                }

                $target = $destination . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);

                if (str_ends_with($name, '/')) {
                    File::ensureDirectoryExists(rtrim($target, '\\/'));
                    continue;
                }

                File::ensureDirectoryExists(dirname($target));
                $stream = $zip->getStream($name);
                if ($stream === false) {
                    throw new RuntimeException('Unable to read ZIP entry stream: ' . $name);
                }

                $output = fopen($target, 'wb');
                if ($output === false) {
                    fclose($stream);
                    throw new RuntimeException('Unable to create extracted file: ' . $name);
                }

                $copied = stream_copy_to_stream($stream, $output);
                fclose($stream);
                fclose($output);

                if ($copied === false || $copied !== (int) $stat['size']) {
                    throw new RuntimeException('Extracted size mismatch for ' . $name);
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function assertSafeArchivePath(string $name): void
    {
        if ($name === '' || str_contains($name, "\0")) {
            throw new RuntimeException('Archive contains an empty or invalid path.');
        }

        if (str_starts_with($name, '/') || preg_match('#^[A-Za-z]:#', $name) === 1) {
            throw new RuntimeException('Archive contains an absolute path: ' . $name);
        }

        foreach (explode('/', $name) as $part) {
            if ($part === '..') {
                throw new RuntimeException('Archive contains a path traversal entry: ' . $name);
            }
        }
    }

    private function readManifest(string $extractDirectory): array
    {
        $path = $extractDirectory . DIRECTORY_SEPARATOR . 'manifest.json';
        if (!is_file($path)) {
            throw new RuntimeException('Backup manifest.json is missing.');
        }

        $manifest = json_decode((string) file_get_contents($path), true);
        if (!is_array($manifest) || ($manifest['schema'] ?? null) !== 'c59-backup/1') {
            throw new RuntimeException('Backup manifest schema is missing or unsupported.');
        }

        return $manifest;
    }

    private function checkEnvironmentFiles(string $extractDirectory, array &$checks): void
    {
        $found = [];
        foreach (File::allFiles($extractDirectory, true) as $file) {
            $basename = strtolower($file->getFilename());
            if (str_starts_with($basename, '.env')) {
                $found[] = $file->getRelativePathname();
            }
        }

        $this->addCheck(
            $checks,
            'No .env in archive',
            $found === [] ? 'PASS' : 'FAIL',
            $found === [] ? 'No environment file entries found.' : 'Found: ' . implode(', ', array_slice($found, 0, 5))
        );
    }

    private function verifyChecksums(string $extractDirectory, array $manifest, array &$checks): void
    {
        $path = $extractDirectory . DIRECTORY_SEPARATOR . 'checksums.sha256';
        if (!is_file($path)) {
            $this->addCheck($checks, 'Checksums', 'FAIL', 'checksums.sha256 is missing.');
            return;
        }

        $checksumContents = (string) file_get_contents($path);
        $listed = [];
        $missing = [];
        $mismatched = [];
        $invalid = 0;
        $lines = preg_split('/\r\n|\n|\r/', trim((string) file_get_contents($path))) ?: [];

        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }

            if (!preg_match('/^([a-f0-9]{64})  (.+)$/', $line, $matches)) {
                $invalid++;
                continue;
            }

            $relative = str_replace('\\', '/', $matches[2]);
            if ($this->isUnsafeRelativePath($relative)) {
                $invalid++;
                continue;
            }

            $listed[$relative] = true;
            $absolute = $extractDirectory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

            if (!is_file($absolute)) {
                $missing[] = $relative;
                continue;
            }

            if (!hash_equals($matches[1], (string) hash_file('sha256', $absolute))) {
                $mismatched[] = $relative;
            }
        }

        $unexpected = [];
        foreach (File::allFiles($extractDirectory, true) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());
            if (in_array($relative, ['manifest.json', 'checksums.sha256'], true)) {
                continue;
            }
            if (!isset($listed[$relative])) {
                $unexpected[] = $relative;
            }
        }

        $ok = $invalid === 0 && $missing === [] && $mismatched === [] && $unexpected === [];

        $manifestChecksum = (string) ($manifest['checksums']['sha256'] ?? '');
        $actualChecksum = hash('sha256', $checksumContents);
        if ($manifestChecksum === '' || !hash_equals($manifestChecksum, $actualChecksum)) {
            $ok = false;
        }

        $expectedFiles = (int) ($manifest['totals']['files'] ?? -1);
        if ($expectedFiles !== count($listed)) {
            $ok = false;
        }

        $detail = sprintf(
            '%d entries verified; invalid=%d, missing=%d, mismatched=%d, unlisted=%d, manifest-total=%d',
            count($listed),
            $invalid,
            count($missing),
            count($mismatched),
            count($unexpected),
            $expectedFiles
        );

        $this->addCheck($checks, 'Checksums', $ok ? 'PASS' : 'FAIL', $detail);
    }

    private function verifyGroupCounts(string $extractDirectory, array $manifest, array &$checks): void
    {
        $groups = is_array($manifest['groups'] ?? null) ? $manifest['groups'] : [];
        $prefixes = [
            'private_cv' => 'private/cv',
            'public_uploads' => 'uploads',
            'public_storage' => 'storage/public',
        ];

        $problems = [];
        foreach ($groups as $label => $group) {
            $prefix = $prefixes[$label] ?? null;
            if ($prefix === null) {
                continue;
            }

            $directory = $extractDirectory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $prefix);
            $count = is_dir($directory) ? count(File::allFiles($directory, true)) : 0;
            $expected = (int) ($group['files'] ?? 0);

            if ($count !== $expected) {
                $problems[] = "{$label}: expected {$expected}, found {$count}";
            }
        }

        $this->addCheck(
            $checks,
            'File groups',
            $problems === [] ? 'PASS' : 'FAIL',
            $problems === [] ? 'Private CVs and public uploads match the manifest.' : implode('; ', $problems)
        );
    }

    private function restoreDatabase(string $extractDirectory, array $manifest, string $tempDirectory, array $options, array &$checks): void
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

        if ($entry === '' || $this->isUnsafeRelativePath($entry)) {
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

    private function restoreSqlite(string $dumpPath, int $expectedTables, string $tempDirectory, array $options, array &$checks): void
    {
        $scratch = (string) ($options['scratch_db'] ?? '');
        $explicitScratch = $scratch !== '';
        $scratch = $explicitScratch ? $this->resolvePath($scratch) : $tempDirectory . DIRECTORY_SEPARATOR . 'scratch.sqlite';

        if (str_contains($scratch, ':memory:')) {
            $this->addCheck($checks, 'Database restore', 'FAIL', 'An in-memory SQLite database cannot be used as a restore target.');
            return;
        }

        $production = (string) config('database.connections.sqlite.database');
        if ($production !== '' && $production !== ':memory:' && $this->samePath($scratch, $this->absolutePath($production))) {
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

    private function resolveArchive(?string $archive): string
    {
        if ($archive !== null && trim($archive) !== '') {
            $candidate = $this->resolvePath($archive);
            if (is_file($candidate)) {
                return $candidate;
            }

            $inLocalDirectory = $this->localDirectory() . DIRECTORY_SEPARATOR . basename($archive);
            if (is_file($inLocalDirectory)) {
                return $inLocalDirectory;
            }

            throw new RuntimeException("Backup archive not found: {$archive}");
        }

        $candidates = array_merge(
            glob($this->localDirectory() . DIRECTORY_SEPARATOR . 'company59_backup_*.zip.enc') ?: [],
            glob($this->localDirectory() . DIRECTORY_SEPARATOR . 'company59_backup_*.zip') ?: []
        );

        if ($candidates === []) {
            throw new RuntimeException('No backup archive found; pass an archive path.');
        }

        usort($candidates, static fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        return $candidates[0];
    }

    private function localDirectory(): string
    {
        return $this->resolvePath((string) config('backup.local.path', storage_path('app/backups')));
    }

    private function resolvePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException('A required path is empty.');
        }

        if (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function absolutePath(string $path): string
    {
        return $this->resolvePath($path);
    }

    private function samePath(string $a, string $b): bool
    {
        $normalise = static function (string $path): string {
            $real = realpath($path);

            return strtolower(str_replace('\\', '/', $real !== false ? $real : $path));
        };

        return $normalise($a) === $normalise($b);
    }

    private function isUnsafeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0") || str_starts_with($path, '/') || preg_match('#^[A-Za-z]:#', $path) === 1) {
            return true;
        }

        return in_array('..', explode('/', str_replace('\\', '/', $path)), true);
    }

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
