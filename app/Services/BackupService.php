<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class BackupService
{
    public const BACKUP_DIR = 'backups';

    /**
     * Create a timestamped ZIP backup inside private storage containing the
     * encrypted database snapshot, encrypted file vault contents, and SHA-256 manifest.
     * Uses ZipArchive when available, with a pure-PHP ZIP writer fallback so it works
     * on any Windows/Linux PHP setup without requiring ext-zip.
     *
     * @return array{filename: string, size_bytes: int, vault_files: int, created_at: string}
     */
    public static function createBackup(?string $triggeredBy = null): array
    {
        $disk = Storage::disk(EncryptedFileService::vaultDisk());
        $disk->makeDirectory(self::BACKUP_DIR);

        $timestamp = now()->format('Ymd_His');
        $filename = "mys_hrms_backup_{$timestamp}.zip";
        $relativePath = self::BACKUP_DIR . '/' . $filename;
        $fullZipPath = $disk->path($relativePath);

        $manifest = [
            'system'       => config('app.name', 'MYS HRMS'),
            'created_at'   => now()->toIso8601String(),
            'triggered_by' => $triggeredBy ?: 'CLI / System',
            'cipher'       => EncryptedFileService::CIPHER,
            'database'     => config('database.default'),
            'files'        => [],
        ];

        $entries = [];

        // 1. Database snapshot (encrypted SQLite file if active)
        $dbConnection = (string) config('database.default');
        if ($dbConnection === 'sqlite') {
            $sqlitePath = (string) config('database.connections.sqlite.database');
            if ($sqlitePath && is_file($sqlitePath)) {
                $dbBytes = file_get_contents($sqlitePath);
                if ($dbBytes !== false) {
                    $encryptedDb = config('security.file_encryption_enabled', true)
                        ? EncryptedFileService::encryptBytes($dbBytes)
                        : $dbBytes;
                    $entryName = config('security.file_encryption_enabled', true)
                        ? 'database/database.sqlite.enc'
                        : 'database/database.sqlite';
                    $entries[$entryName] = $encryptedDb;
                    $manifest['files'][$entryName] = hash('sha256', $encryptedDb);
                }
            }
        }

        // 2. Encrypted file vault snapshot (skip backups/ and livewire-tmp/)
        $vaultFilesCount = 0;
        foreach ($disk->allFiles() as $file) {
            if (
                basename($file) === '.gitignore'
                || str_starts_with($file, self::BACKUP_DIR . '/')
                || str_starts_with($file, 'livewire-tmp/')
            ) {
                continue;
            }

            $absFile = $disk->path($file);
            if (is_file($absFile)) {
                $content = file_get_contents($absFile);
                if ($content !== false) {
                    $zipEntry = 'vault/' . str_replace('\\', '/', $file);
                    $entries[$zipEntry] = $content;
                    $manifest['files'][$zipEntry] = hash('sha256', $content);
                    $vaultFilesCount++;
                }
            }
        }

        $manifest['vault_files_count'] = $vaultFilesCount;
        $entries['backup-manifest.json'] = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($fullZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create backup archive on disk.');
            }
            foreach ($entries as $name => $data) {
                $zip->addFromString($name, $data);
            }
            $zip->close();
        } else {
            self::writePurePhpZip($fullZipPath, $entries);
        }

        return [
            'filename'    => $filename,
            'size_bytes'  => is_file($fullZipPath) ? (int) filesize($fullZipPath) : 0,
            'vault_files' => $vaultFilesCount,
            'created_at'  => now()->format('d M Y, h:i A'),
        ];
    }

    /**
     * List existing backups sorted newest-first.
     */
    public static function listBackups(): array
    {
        $disk = Storage::disk(EncryptedFileService::vaultDisk());
        if (!$disk->exists(self::BACKUP_DIR)) {
            return [];
        }

        $items = [];
        foreach ($disk->files(self::BACKUP_DIR) as $file) {
            if (!str_ends_with($file, '.zip')) {
                continue;
            }
            $name = basename($file);
            $size = (int) $disk->size($file);
            $mtime = (int) $disk->lastModified($file);
            $items[] = [
                'filename'   => $name,
                'size_bytes' => $size,
                'size_human' => self::formatBytes($size),
                'created_at' => date('d M Y, h:i A', $mtime),
                'timestamp'  => $mtime,
            ];
        }

        usort($items, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $items;
    }

    public static function resolveBackupPath(string $filename): ?string
    {
        $clean = basename($filename);
        if (!preg_match('/^mys_hrms_backup_\d{8}_\d{6}\.zip$/', $clean)) {
            return null;
        }

        $disk = Storage::disk(EncryptedFileService::vaultDisk());
        $relative = self::BACKUP_DIR . '/' . $clean;
        if (!$disk->exists($relative)) {
            return null;
        }

        return $disk->path($relative);
    }

    public static function deleteBackup(string $filename): bool
    {
        $clean = basename($filename);
        if (!preg_match('/^mys_hrms_backup_\d{8}_\d{6}\.zip$/', $clean)) {
            return false;
        }
        $disk = Storage::disk(EncryptedFileService::vaultDisk());
        $relative = self::BACKUP_DIR . '/' . $clean;
        return $disk->exists($relative) ? $disk->delete($relative) : false;
    }

    /**
     * Write a standard PKZIP 2.0 archive using pure PHP (deflate if zlib available, else store).
     *
     * @param array<string, string> $entries
     */
    private static function writePurePhpZip(string $outputPath, array $entries): void
    {
        $fh = @fopen($outputPath, 'wb');
        if (!$fh) {
            throw new RuntimeException('Unable to open backup file for writing.');
        }

        $centralDirectory = '';
        $offset = 0;
        $count = 0;
        $useDeflate = function_exists('gzdeflate');

        foreach ($entries as $name => $rawData) {
            $name = str_replace('\\', '/', $name);
            $uncompressedLen = strlen($rawData);
            $crc = crc32($rawData);
            if ($crc < 0) {
                $crc += 4294967296;
            }

            $method = 0;
            $compressed = $rawData;
            if ($useDeflate && $uncompressedLen > 0) {
                $deflated = gzdeflate($rawData, 6);
                if ($deflated !== false && strlen($deflated) < $uncompressedLen) {
                    $compressed = $deflated;
                    $method = 8;
                }
            }
            $compressedLen = strlen($compressed);
            $nameLen = strlen($name);

            // Local file header
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0
            );

            fwrite($fh, $localHeader . $name . $compressed);

            // Central directory record
            $centralDirectory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
                0,
                0,
                0,
                32,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $nameLen + $compressedLen;
            $count++;
        }

        $cdSize = strlen($centralDirectory);
        fwrite($fh, $centralDirectory);

        // End of central directory record
        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            $cdSize,
            $offset,
            0
        );
        fwrite($fh, $eocd);
        fclose($fh);
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
