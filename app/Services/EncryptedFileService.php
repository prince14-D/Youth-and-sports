<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EncryptedFileService
{
    public const MAGIC_HEADER = 'MYSENC01';
    public const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    /**
     * MIME types that must never be served inline (prevents stored XSS).
     */
    private const FORCE_DOWNLOAD_MIMES = [
        'text/html',
        'application/xhtml+xml',
        'image/svg+xml',
        'application/javascript',
        'text/javascript',
        'application/x-httpd-php',
        'text/x-php',
    ];

    public static function vaultDisk(): string
    {
        return (string) config('security.file_vault_disk', 'local');
    }

    /**
     * Encrypt and store an UploadedFile inside the private encrypted vault.
     */
    public static function storeUploadedFile(UploadedFile $file, string $directory, ?string $prefix = null): string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new RuntimeException('Uploaded file could not be read for encryption.');
        }

        $plaintext = file_get_contents($realPath);
        if ($plaintext === false) {
            throw new RuntimeException('Failed to read uploaded file contents.');
        }

        $safeDir = trim(str_replace('\\', '/', $directory), '/');
        $safePrefix = $prefix ? Str::slug($prefix) . '_' : '';
        $filename = $safePrefix . Str::uuid()->toString() . '.enc';
        $relativePath = $safeDir !== '' ? "{$safeDir}/{$filename}" : $filename;

        $payload = config('security.file_encryption_enabled', true)
            ? self::encryptBytes($plaintext)
            : $plaintext;

        Storage::disk(self::vaultDisk())->put($relativePath, $payload);

        return $relativePath;
    }

    /**
     * Encrypt and store raw binary contents (e.g., webcam snapshots) in the private vault.
     */
    public static function storeContents(string $plaintext, string $directory, ?string $prefix = null): string
    {
        $safeDir = trim(str_replace('\\', '/', $directory), '/');
        $safePrefix = $prefix ? Str::slug($prefix) . '_' : '';
        $filename = $safePrefix . Str::uuid()->toString() . '.enc';
        $relativePath = $safeDir !== '' ? "{$safeDir}/{$filename}" : $filename;

        $payload = config('security.file_encryption_enabled', true)
            ? self::encryptBytes($plaintext)
            : $plaintext;

        Storage::disk(self::vaultDisk())->put($relativePath, $payload);

        return $relativePath;
    }

    /**
     * Encrypt raw plaintext bytes using authenticated AES-256-GCM.
     */
    public static function encryptBytes(string $plaintext): string
    {
        $key = self::deriveKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            self::MAGIC_HEADER,
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('File encryption failed.');
        }

        return self::MAGIC_HEADER . $iv . $tag . $ciphertext;
    }

    /**
     * Decrypt encrypted vault bytes (or pass through legacy unencrypted bytes safely).
     */
    public static function decryptBytes(string $raw): string
    {
        $headerLen = strlen(self::MAGIC_HEADER);
        if (!str_starts_with($raw, self::MAGIC_HEADER)) {
            // Backward compatibility for legacy unencrypted files not yet migrated
            return $raw;
        }

        $minLen = $headerLen + self::IV_LENGTH + self::TAG_LENGTH;
        if (strlen($raw) < $minLen) {
            throw new RuntimeException('Encrypted file payload is corrupted or truncated.');
        }

        $iv = substr($raw, $headerLen, self::IV_LENGTH);
        $tag = substr($raw, $headerLen + self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($raw, $minLen);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::deriveKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            self::MAGIC_HEADER
        );

        if ($plaintext === false) {
            throw new RuntimeException('File decryption or integrity verification failed.');
        }

        return $plaintext;
    }

    /**
     * Check whether a file exists in the encrypted vault or legacy public storage.
     */
    public static function exists(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return false;
        }

        return Storage::disk(self::vaultDisk())->exists($normalized)
            || Storage::disk('public')->exists($normalized);
    }

    /**
     * Read and decrypt a stored file from the private vault (falling back to legacy public disk).
     */
    public static function getDecryptedContents(string $path): string
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            throw new RuntimeException('Invalid file path.');
        }

        $vault = Storage::disk(self::vaultDisk());
        if ($vault->exists($normalized)) {
            $raw = $vault->get($normalized);
            if ($raw === null) {
                throw new RuntimeException('Encrypted file could not be read.');
            }
            return self::decryptBytes($raw);
        }

        $public = Storage::disk('public');
        if ($public->exists($normalized)) {
            $raw = $public->get($normalized);
            if ($raw === null) {
                throw new RuntimeException('Legacy file could not be read.');
            }
            return self::decryptBytes($raw);
        }

        throw new RuntimeException('Requested file not found.');
    }

    /**
     * Decrypt an image/file in memory and return a base64 Data URI (for PDFs / inline images).
     */
    public static function toDataUri(?string $path): ?string
    {
        if (!$path || !self::exists($path)) {
            return null;
        }

        try {
            $bytes = self::getDecryptedContents($path);
            $mime = self::detectMimeType($bytes, $path);
            return 'data:' . $mime . ';base64,' . base64_encode($bytes);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Stream/return a decrypted HTTP response with strict security headers.
     */
    public static function response(
        string $path,
        ?string $downloadName = null,
        bool $inline = false,
        ?string $hintMime = null
    ): Response {
        abort_unless(self::exists($path), 404, 'File not found.');

        $bytes = self::getDecryptedContents($path);
        $mime = self::detectMimeType($bytes, $downloadName ?: $path, $hintMime);

        // Never render active HTML/SVG/JS inline
        if (in_array(strtolower($mime), self::FORCE_DOWNLOAD_MIMES, true)) {
            $inline = false;
        }

        $safeName = self::sanitizeFilename($downloadName ?: basename($path), $mime);
        $disposition = ($inline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"';

        return response($bytes, 200, [
            'Content-Type'              => $mime,
            'Content-Length'            => (string) strlen($bytes),
            'Content-Disposition'       => $disposition,
            'X-Content-Type-Options'    => 'nosniff',
            'Cache-Control'             => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'                    => 'no-cache',
        ]);
    }

    /**
     * Delete a file from both private vault and legacy public storage.
     */
    public static function delete(?string $path): void
    {
        if (!$path) {
            return;
        }

        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return;
        }

        if (Storage::disk(self::vaultDisk())->exists($normalized)) {
            Storage::disk(self::vaultDisk())->delete($normalized);
        }
        if (Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }

    /**
     * Check if a stored file is currently encrypted with MYSENC01.
     */
    public static function isEncrypted(string $path): bool
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return false;
        }

        $vault = Storage::disk(self::vaultDisk());
        if ($vault->exists($normalized)) {
            $raw = $vault->get($normalized);
            return is_string($raw) && str_starts_with($raw, self::MAGIC_HEADER);
        }

        return false;
    }

    /**
     * Encrypt all existing legacy plaintext files on both `public` and `local` disks
     * into the encrypted private vault and remove plaintext copies from `public`.
     */
    public static function encryptAllLegacyFiles(): array
    {
        $vault = Storage::disk(self::vaultDisk());
        $public = Storage::disk('public');

        $encrypted = 0;
        $alreadyEncrypted = 0;
        $errors = 0;

        // 1. Migrate & encrypt every file currently in storage/app/public
        foreach ($public->allFiles() as $file) {
            if (basename($file) === '.gitignore') {
                continue;
            }
            try {
                $raw = $public->get($file);
                if ($raw === null) {
                    continue;
                }
                $payload = str_starts_with($raw, self::MAGIC_HEADER)
                    ? $raw
                    : self::encryptBytes($raw);

                $vault->put($file, $payload);
                $public->delete($file);
                $encrypted++;
            } catch (\Throwable $e) {
                $errors++;
            }
        }

        // 2. Encrypt any unencrypted files sitting in storage/app/private
        foreach ($vault->allFiles() as $file) {
            if (basename($file) === '.gitignore' || str_starts_with($file, 'livewire-tmp/')) {
                continue;
            }
            try {
                $raw = $vault->get($file);
                if ($raw === null) {
                    continue;
                }
                if (str_starts_with($raw, self::MAGIC_HEADER)) {
                    $alreadyEncrypted++;
                    continue;
                }
                $vault->put($file, self::encryptBytes($raw));
                $encrypted++;
            } catch (\Throwable $e) {
                $errors++;
            }
        }

        return [
            'encrypted'         => $encrypted,
            'already_encrypted' => $alreadyEncrypted,
            'errors'            => $errors,
        ];
    }

    /**
     * Return encryption statistics for the System Settings Security Dashboard.
     */
    public static function vaultStats(): array
    {
        $vault = Storage::disk(self::vaultDisk());
        $public = Storage::disk('public');

        $encryptedCount = 0;
        $legacyPrivateCount = 0;
        $legacyPublicCount = 0;
        $totalBytes = 0;

        foreach ($vault->allFiles() as $file) {
            if (basename($file) === '.gitignore' || str_starts_with($file, 'livewire-tmp/')) {
                continue;
            }
            $size = (int) $vault->size($file);
            $totalBytes += $size;

            $stream = $vault->readStream($file);
            $header = $stream ? fread($stream, strlen(self::MAGIC_HEADER)) : '';
            if (is_resource($stream)) {
                fclose($stream);
            }

            if ($header === self::MAGIC_HEADER) {
                $encryptedCount++;
            } else {
                $legacyPrivateCount++;
            }
        }

        foreach ($public->allFiles() as $file) {
            if (basename($file) === '.gitignore') {
                continue;
            }
            $legacyPublicCount++;
            $totalBytes += (int) $public->size($file);
        }

        return [
            'cipher'              => strtoupper(self::CIPHER),
            'enabled'             => (bool) config('security.file_encryption_enabled', true),
            'encrypted_count'     => $encryptedCount,
            'legacy_count'        => $legacyPrivateCount + $legacyPublicCount,
            'legacy_public_count' => $legacyPublicCount,
            'total_bytes'         => $totalBytes,
        ];
    }

    public static function detectMimeType(string $bytes, ?string $filename = null, ?string $hintMime = null): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($bytes);
            if (is_string($detected) && $detected !== '' && $detected !== 'application/octet-stream') {
                return $detected;
            }
        }

        if ($hintMime && $hintMime !== 'application/octet-stream') {
            return $hintMime;
        }

        if ($filename) {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            return match ($ext) {
                'pdf'         => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png'         => 'image/png',
                'gif'         => 'image/gif',
                'webp'        => 'image/webp',
                'doc'         => 'application/msword',
                'docx'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xls'         => 'application/vnd.ms-excel',
                'xlsx'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'csv'         => 'text/csv',
                'txt'         => 'text/plain',
                default       => 'application/octet-stream',
            };
        }

        return 'application/octet-stream';
    }

    private static function sanitizeFilename(string $filename, string $mime): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($filename)) ?: 'document';
        $clean = trim($clean, ". \t\n\r\0\x0B");

        // Replace internal .enc extension with real extension matching MIME type
        if (str_ends_with(strtolower($clean), '.enc')) {
            $clean = substr($clean, 0, -4);
        }

        if (!str_contains($clean, '.')) {
            $ext = match ($mime) {
                'application/pdf' => 'pdf',
                'image/jpeg'      => 'jpg',
                'image/png'       => 'png',
                'image/gif'       => 'gif',
                'image/webp'      => 'webp',
                'application/msword' => 'doc',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                'application/vnd.ms-excel' => 'xls',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                'text/csv'        => 'csv',
                'text/plain'      => 'txt',
                default           => 'bin',
            };
            $clean .= '.' . $ext;
        }

        return $clean;
    }

    private static function normalizePath(string $path): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($normalized === '' || str_contains($normalized, '../') || $normalized === '..') {
            return null;
        }
        return $normalized;
    }

    private static function deriveKey(): string
    {
        $rawKey = (string) (config('security.file_encryption_key') ?: config('app.key'));
        if ($rawKey === '') {
            throw new RuntimeException('No encryption key configured (APP_KEY / FILE_ENCRYPTION_KEY).');
        }

        if (str_starts_with($rawKey, 'base64:')) {
            $decoded = base64_decode(substr($rawKey, 7), true);
            if ($decoded !== false && $decoded !== '') {
                $rawKey = $decoded;
            }
        }

        return hash_hkdf('sha256', $rawKey, 32, 'mys-hrms-file-vault-v1');
    }
}
