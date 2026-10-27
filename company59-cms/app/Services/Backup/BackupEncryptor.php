<?php

namespace App\Services\Backup;

use RuntimeException;

/**
 * Streaming, authenticated encryption for backup archives.
 *
 * Envelope:
 *   MAGIC (8 bytes) | header length (uint32 BE) | JSON header | ciphertext | HMAC (32 bytes)
 *
 * Ciphertext is AES-256-CTR with a per-file random IV. Consecutive chunks
 * continue the same counter (chunk size is always a multiple of 16 bytes), so
 * the stream is equivalent to encrypting the whole file at once. The HMAC is
 * computed over the ciphertext (encrypt-then-MAC); decryption writes to a
 * .part file and only renames it after the MAC verifies.
 *
 * No key is ever written by this class except by generateKeyFile(), which is
 * called explicitly by the operator-facing `cms:backup-key` command.
 */
class BackupEncryptor
{
    public const MAGIC = 'C59BKP02';
    public const METHOD = 'openssl-aes-256-ctr-hmac-sha256';
    public const METHOD_NONE = 'none';

    private const CIPHER = 'aes-256-ctr';
    private const KEY_BYTES = 32;
    private const IV_BYTES = 16;
    private const SALT_BYTES = 16;
    private const MAC_BYTES = 32;

    private ?string $keyPath;
    private ?string $method;
    private ?string $keyId;
    private ?int $chunkSize;

    public function __construct(
        ?string $keyPath = null,
        ?string $method = null,
        ?string $keyId = null,
        ?int $chunkSize = null
    ) {
        $this->keyPath = $keyPath;
        $this->method = $method;
        $this->keyId = $keyId;
        $this->chunkSize = $chunkSize;
    }

    public function method(): string
    {
        return strtolower((string) ($this->method ?? config('backup.encryption.method', self::METHOD)));
    }

    public function isEnabled(): bool
    {
        return $this->method() !== self::METHOD_NONE;
    }

    public function keyId(): ?string
    {
        return $this->keyId ?? config('backup.encryption.key_id');
    }

    public function keyPath(): string
    {
        $path = $this->keyPath ?? (string) config('backup.encryption.key_path');

        return $this->resolvePath($path);
    }

    public function chunkSize(): int
    {
        $size = $this->chunkSize ?? (int) config('backup.encryption.chunk_size', 1048576);

        if ($size < 16 || $size % 16 !== 0) {
            throw new RuntimeException('BACKUP_ENCRYPTION_CHUNK_SIZE must be a multiple of 16 bytes.');
        }

        return $size;
    }

    public function isEncryptedFile(string $path): bool
    {
        if (!is_file($path)) {
            return false;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        $magic = fread($handle, strlen(self::MAGIC));
        fclose($handle);

        return $magic === self::MAGIC;
    }

    public function encryptFile(string $source, ?string $destination = null): string
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Encryption is disabled; refusing to produce a plaintext backup.');
        }

        if (!is_file($source) || !is_readable($source)) {
            throw new RuntimeException("Backup source is not readable: {$source}");
        }

        $destination = $destination ?? $source . '.enc';
        $this->ensureDirectory(dirname($destination));

        $masterKey = $this->loadKey();
        $salt = random_bytes(self::SALT_BYTES);
        $iv = random_bytes(self::IV_BYTES);
        $chunkSize = $this->chunkSize();
        [$encryptionKey, $authenticationKey] = $this->deriveKeys($masterKey, $salt);

        $header = json_encode([
            'version' => 1,
            'method' => self::METHOD,
            'cipher' => self::CIPHER,
            'mac' => 'hmac-sha256',
            'kdf' => 'HKDF-SHA256',
            'chunk_size' => $chunkSize,
            'salt' => base64_encode($salt),
            'iv' => base64_encode($iv),
            'key_id' => $this->keyId(),
            'created_at' => date('c'),
        ], JSON_UNESCAPED_SLASHES);

        if ($header === false) {
            throw new RuntimeException('Unable to encode the backup envelope header.');
        }

        $input = fopen($source, 'rb');
        $output = fopen($destination, 'wb');

        if ($input === false || $output === false) {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                fclose($output);
            }
            throw new RuntimeException('Unable to open files for backup encryption.');
        }

        try {
            $this->writeAll($output, self::MAGIC . pack('N', strlen($header)) . $header);

            $hmac = hash_init('sha256', HASH_HMAC, $authenticationKey);
            hash_update($hmac, $header);
            $index = 0;

            while (!feof($input)) {
                $chunk = fread($input, $chunkSize);
                if ($chunk === false) {
                    throw new RuntimeException('Unable to read the archive while encrypting.');
                }
                if ($chunk === '') {
                    break;
                }

                $cipher = openssl_encrypt(
                    $chunk,
                    self::CIPHER,
                    $encryptionKey,
                    OPENSSL_RAW_DATA,
                    $this->counterIv($iv, $index, $chunkSize)
                );

                if ($cipher === false) {
                    throw new RuntimeException('OpenSSL failed while encrypting the backup archive.');
                }

                $this->writeAll($output, $cipher);
                hash_update($hmac, $cipher);
                $index++;
            }

            $this->writeAll($output, hash_final($hmac, true));
        } catch (\Throwable $e) {
            fclose($input);
            fclose($output);
            @unlink($destination);
            throw $e;
        }

        fclose($input);
        fclose($output);

        return $destination;
    }

    public function decryptFile(string $source, string $destination): string
    {
        if (!is_file($source) || !is_readable($source)) {
            throw new RuntimeException("Encrypted backup is not readable: {$source}");
        }

        $size = filesize($source);
        if ($size === false || $size < strlen(self::MAGIC) + 4 + self::MAC_BYTES) {
            throw new RuntimeException('Encrypted backup is truncated.');
        }

        $input = fopen($source, 'rb');
        if ($input === false) {
            throw new RuntimeException('Unable to open the encrypted backup.');
        }

        $part = $destination . '.part';
        $this->ensureDirectory(dirname($destination));
        $output = fopen($part, 'wb');

        if ($output === false) {
            fclose($input);
            throw new RuntimeException('Unable to create the decrypted backup file.');
        }

        try {
            $magic = fread($input, strlen(self::MAGIC));
            if ($magic !== self::MAGIC) {
                throw new RuntimeException('File is not a Company59 encrypted backup envelope.');
            }

            $lengthBytes = fread($input, 4);
            if ($lengthBytes === false || strlen($lengthBytes) !== 4) {
                throw new RuntimeException('Encrypted backup header is truncated.');
            }

            $headerLength = unpack('N', $lengthBytes)[1];
            if ($headerLength < 2 || $headerLength > 65535) {
                throw new RuntimeException('Encrypted backup header length is invalid.');
            }

            $headerJson = fread($input, $headerLength);
            if ($headerJson === false || strlen($headerJson) !== $headerLength) {
                throw new RuntimeException('Encrypted backup header is truncated.');
            }

            $header = json_decode($headerJson, true);
            if (!is_array($header) || ($header['method'] ?? null) !== self::METHOD) {
                throw new RuntimeException('Unsupported backup encryption method.');
            }

            $salt = base64_decode((string) ($header['salt'] ?? ''), true);
            $iv = base64_decode((string) ($header['iv'] ?? ''), true);
            $chunkSize = (int) ($header['chunk_size'] ?? 0);

            if ($salt === false || strlen($salt) !== self::SALT_BYTES) {
                throw new RuntimeException('Encrypted backup salt is invalid.');
            }
            if ($iv === false || strlen($iv) !== self::IV_BYTES) {
                throw new RuntimeException('Encrypted backup IV is invalid.');
            }
            if ($chunkSize < 16 || $chunkSize % 16 !== 0) {
                throw new RuntimeException('Encrypted backup chunk size is invalid.');
            }

            [$encryptionKey, $authenticationKey] = $this->deriveKeys($this->loadKey(), $salt);

            $headerEnd = strlen(self::MAGIC) + 4 + $headerLength;
            $cipherLength = $size - $headerEnd - self::MAC_BYTES;
            if ($cipherLength < 0) {
                throw new RuntimeException('Encrypted backup is truncated.');
            }

            $hmac = hash_init('sha256', HASH_HMAC, $authenticationKey);
            hash_update($hmac, $headerJson);
            $remaining = $cipherLength;
            $index = 0;

            while ($remaining > 0) {
                $read = min($chunkSize, $remaining);
                $cipher = fread($input, $read);
                if ($cipher === false || strlen($cipher) !== $read) {
                    throw new RuntimeException('Encrypted backup is truncated.');
                }

                hash_update($hmac, $cipher);
                $plain = openssl_decrypt(
                    $cipher,
                    self::CIPHER,
                    $encryptionKey,
                    OPENSSL_RAW_DATA,
                    $this->counterIv($iv, $index, $chunkSize)
                );

                if ($plain === false) {
                    throw new RuntimeException('OpenSSL failed while decrypting the backup archive.');
                }

                $this->writeAll($output, $plain);
                $remaining -= $read;
                $index++;
            }

            $expectedMac = fread($input, self::MAC_BYTES);
            $actualMac = hash_final($hmac, true);

            if ($expectedMac === false || strlen($expectedMac) !== self::MAC_BYTES || !hash_equals($actualMac, $expectedMac)) {
                throw new RuntimeException('Backup authentication failed: the archive was modified or truncated.');
            }
        } catch (\Throwable $e) {
            fclose($input);
            fclose($output);
            @unlink($part);
            throw $e;
        }

        fclose($input);
        fclose($output);

        if (!@rename($part, $destination)) {
            @unlink($part);
            throw new RuntimeException("Unable to finalise decrypted backup at {$destination}");
        }

        return $destination;
    }

    /**
     * Generate a new 32-byte key file. The key is never printed or logged.
     */
    public function generateKeyFile(string $path, bool $force = false): string
    {
        $path = $this->resolvePath($path);
        $this->assertOutsideWebRoot($path);

        if (is_file($path) && !$force) {
            throw new RuntimeException("Backup key already exists at {$path}; use --force to replace it.");
        }

        $this->ensureDirectory(dirname($path), 0700);

        $key = random_bytes(self::KEY_BYTES);
        if (file_put_contents($path, base64_encode($key) . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException("Unable to write the backup key to {$path}");
        }

        @chmod($path, 0600);

        return $path;
    }

    /**
     * Key fingerprint for audit output; never returns key material.
     */
    public function keyFingerprint(): string
    {
        $path = $this->keyPath();

        if (!is_file($path)) {
            return 'missing';
        }

        return substr(hash_file('sha256', $path), 0, 16);
    }

    private function loadKey(): string
    {
        $path = $this->keyPath();
        $this->assertOutsideWebRoot($path);

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(
                "Backup encryption key not found at {$path}. Generate one with `php artisan cms:backup-key` "
                . 'and store it outside the web root, escrowed offline (OD-11).'
            );
        }

        $contents = trim((string) file_get_contents($path));

        $decoded = base64_decode($contents, true);
        if ($decoded !== false && strlen($decoded) === self::KEY_BYTES) {
            return $decoded;
        }

        if (strlen($contents) === self::KEY_BYTES) {
            return $contents;
        }

        throw new RuntimeException('Backup encryption key must be 32 raw bytes or base64-encoded 32 bytes.');
    }

    /**
     * @return array{0:string,1:string}
     */
    private function deriveKeys(string $masterKey, string $salt): array
    {
        $encryptionKey = hash_hkdf('sha256', $masterKey, self::KEY_BYTES, 'c59-backup/encryption', $salt);
        $authenticationKey = hash_hkdf('sha256', $masterKey, self::KEY_BYTES, 'c59-backup/authentication', $salt);

        return [$encryptionKey, $authenticationKey];
    }

    private function counterIv(string $iv, int $chunkIndex, int $chunkSize): string
    {
        $blocks = $chunkIndex * intdiv($chunkSize, 16);
        if ($blocks === 0) {
            return $iv;
        }

        $bytes = array_values(unpack('C*', $iv));
        $carry = $blocks;

        for ($i = 15; $i >= 0 && $carry > 0; $i--) {
            $sum = $bytes[$i] + ($carry & 0xff);
            $bytes[$i] = $sum & 0xff;
            $carry = ($carry >> 8) + ($sum >> 8);
        }

        return pack('C*', ...$bytes);
    }

    private function assertOutsideWebRoot(string $path): void
    {
        $publicRoot = $this->normalisePath(realpath(public_path()) ?: public_path());
        $candidate = $this->normalisePath(
            (realpath(dirname($path)) ?: dirname($path)) . DIRECTORY_SEPARATOR . basename($path)
        );

        if ($candidate === $publicRoot || str_starts_with($candidate, $publicRoot . '/')) {
            throw new RuntimeException('The backup encryption key must never be stored inside the public web root.');
        }
    }

    private function normalisePath(string $path): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }

        return '/' . implode('/', $parts);
    }

    private function resolvePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException('A backup encryption key path must be configured.');
        }

        if (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function ensureDirectory(string $directory, int $mode = 0750): void
    {
        if (!is_dir($directory) && !@mkdir($directory, $mode, true) && !is_dir($directory)) {
            throw new RuntimeException("Unable to create directory: {$directory}");
        }
    }

    /**
     * @param resource $handle
     */
    private function writeAll($handle, string $data): void
    {
        $length = strlen($data);
        $written = 0;

        while ($written < $length) {
            $result = fwrite($handle, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('Unable to write the encrypted backup archive.');
            }
            $written += $result;
        }
    }
}
