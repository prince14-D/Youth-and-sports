<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class CreateSystemBackup extends Command
{
    protected $signature = 'security:backup';
    protected $description = 'Create an encrypted system backup (database + AES-256-GCM file vault + SHA-256 manifest) in private storage.';

    public function handle(): int
    {
        $this->info('Creating encrypted MYS HRMS system backup...');
        $result = BackupService::createBackup('Artisan CLI');
        $this->info("Backup created: {$result['filename']} ({$result['vault_files']} vault files, " . round($result['size_bytes'] / 1024, 1) . " KB)");
        return self::SUCCESS;
    }
}
