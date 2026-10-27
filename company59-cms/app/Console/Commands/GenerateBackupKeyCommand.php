<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupEncryptor;
use Illuminate\Console\Command;
use Throwable;

class GenerateBackupKeyCommand extends Command
{
    protected $signature = 'cms:backup-key
        {--path= : Key file path (defaults to backup.encryption.key_path)}
        {--force : Replace an existing key file}';

    protected $description = 'Generate a 32-byte backup encryption key outside the web root. The key is never printed.';

    public function handle(): int
    {
        $path = (string) ($this->option('path') ?: config('backup.encryption.key_path'));

        try {
            $written = app(BackupEncryptor::class)->generateKeyFile($path, (bool) $this->option('force'));
        } catch (Throwable $e) {
            $this->error('BACKUP KEY NOT CREATED: ' . $e->getMessage());
            return Command::FAILURE;
        }

        $this->info('Backup encryption key created.');
        $this->table(['Parameter', 'Details'], [
            ['Path', $written],
            ['Fingerprint', substr((string) hash_file('sha256', $written), 0, 16)],
            ['Permissions', '0600 (best effort on Windows)'],
        ]);
        $this->warn('Store an offline escrow copy now. Losing this key makes every encrypted backup unrecoverable.');

        return Command::SUCCESS;
    }
}
