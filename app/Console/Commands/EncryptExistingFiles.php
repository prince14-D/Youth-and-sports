<?php

namespace App\Console\Commands;

use App\Services\EncryptedFileService;
use Illuminate\Console\Command;

class EncryptExistingFiles extends Command
{
    protected $signature = 'security:encrypt-files';
    protected $description = 'Encrypt all existing unencrypted uploaded files into the AES-256-GCM private vault and remove public plaintext copies.';

    public function handle(): int
    {
        $this->info('Scanning storage for unencrypted files...');
        $result = EncryptedFileService::encryptAllLegacyFiles();

        $this->info("Encrypted & migrated: {$result['encrypted']}");
        $this->info("Already encrypted: {$result['already_encrypted']}");
        if ($result['errors'] > 0) {
            $this->error("Errors encountered: {$result['errors']}");
            return self::FAILURE;
        }

        $this->info('All uploaded files are now secured in the AES-256-GCM private vault.');
        return self::SUCCESS;
    }
}
