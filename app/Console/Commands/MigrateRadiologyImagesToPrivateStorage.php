<?php

namespace App\Console\Commands;

use App\Models\RadiologyImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Safely relocates pre-existing Radiology imaging files from the legacy 'public'
 * disk to the private RIS disk (default: 'local' -> storage/app/private).
 *
 * Safety guarantees:
 * - Repeatable / idempotent: skips files already verified on the private disk.
 * - Never crashes or deletes DB records when a historical placeholder file is absent on disk.
 * - Verifies destination existence, byte size, and SHA-256 hash match before reporting success.
 * - Never deletes source files unless --cleanup-source is explicitly passed AND hash verification succeeded.
 */
class MigrateRadiologyImagesToPrivateStorage extends Command
{
    protected $signature = 'ris:migrate-private-storage
                            {--dry-run : Inspect files and report planned actions without copying or modifying anything}
                            {--cleanup-source : Delete verified legacy source files from the public disk after SHA-256 integrity confirmation}';

    protected $description = 'Safely copy existing RIS imaging files from public storage to private local storage with SHA-256 integrity checks';

    public function handle(): int
    {
        $dryRun        = (bool) $this->option('dry-run');
        $cleanupSource = (bool) $this->option('cleanup-source');

        $privateDiskName = (string) config('radiology.storage_disk', 'local');
        $legacyDiskName  = (string) config('radiology.legacy_fallback_disk', 'public');

        if ($privateDiskName === 'public') {
            $this->error('Configured radiology.storage_disk is "public". Set RIS_STORAGE_DISK=local before migrating.');
            return self::FAILURE;
        }

        $privateDisk = Storage::disk($privateDiskName);
        $legacyDisk  = Storage::disk($legacyDiskName);

        $stats = [
            'already_private' => 0,
            'copied'          => 0,
            'cleaned_source'  => 0,
            'missing'         => 0,
            'failed'          => 0,
        ];

        $this->info(sprintf(
            'RIS Storage Relocation [%s -> %s]%s',
            $legacyDiskName,
            $privateDiskName,
            $dryRun ? ' (DRY RUN)' : ''
        ));

        foreach (RadiologyImage::orderBy('id')->cursor() as $image) {
            $rawPath = (string) $image->file_path;
            $normalizedPath = ltrim($rawPath, '/');
            if (str_starts_with($normalizedPath, 'storage/')) {
                $normalizedPath = substr($normalizedPath, strlen('storage/'));
            }

            if ($normalizedPath === '' || str_contains($normalizedPath, '..')) {
                $this->warn("  [SKIP] Image #{$image->id}: invalid path [{$rawPath}]");
                $stats['missing']++;
                continue;
            }

            // Already exists on private disk
            if ($privateDisk->exists($normalizedPath)) {
                $stats['already_private']++;
                if ($cleanupSource && ! $dryRun && $legacyDisk->exists($normalizedPath)) {
                    $srcHash = hash_file('sha256', $legacyDisk->path($normalizedPath));
                    $dstHash = hash_file('sha256', $privateDisk->path($normalizedPath));
                    if ($srcHash !== false && $srcHash === $dstHash) {
                        $legacyDisk->delete($normalizedPath);
                        $stats['cleaned_source']++;
                        $this->line("  [CLEANED] Image #{$image->id}: verified copy exists on [{$privateDiskName}]; removed legacy source.");
                    } else {
                        $this->warn("  [KEEP SOURCE] Image #{$image->id}: hash mismatch between legacy and private copy; source NOT deleted.");
                    }
                }
                continue;
            }

            // Check legacy public disk
            if (! $legacyDisk->exists($normalizedPath)) {
                $this->warn("  [MISSING] Image #{$image->id} ({$image->file_name}): not found on [{$legacyDiskName}] or [{$privateDiskName}]. DB record preserved.");
                $stats['missing']++;
                continue;
            }

            $srcFullPath = $legacyDisk->path($normalizedPath);
            $srcSize     = filesize($srcFullPath);
            $srcHash     = hash_file('sha256', $srcFullPath);

            if ($dryRun) {
                $this->line("  [DRY-RUN COPY] Image #{$image->id}: {$normalizedPath} ({$srcSize} bytes)");
                $stats['copied']++;
                continue;
            }

            $stream = $legacyDisk->readStream($normalizedPath);
            if ($stream === false) {
                $this->error("  [FAIL] Image #{$image->id}: unable to open read stream for {$normalizedPath}.");
                $stats['failed']++;
                continue;
            }

            $written = $privateDisk->writeStream($normalizedPath, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            if (! $written || ! $privateDisk->exists($normalizedPath)) {
                $this->error("  [FAIL] Image #{$image->id}: copy to [{$privateDiskName}] failed.");
                $stats['failed']++;
                continue;
            }

            $dstFullPath = $privateDisk->path($normalizedPath);
            $dstSize     = filesize($dstFullPath);
            $dstHash     = hash_file('sha256', $dstFullPath);

            if ($dstSize !== $srcSize || $dstHash !== $srcHash) {
                $privateDisk->delete($normalizedPath);
                $this->error("  [FAIL] Image #{$image->id}: integrity check failed (size/SHA-256 mismatch). Destination removed; source preserved.");
                $stats['failed']++;
                continue;
            }

            // Update DB path only if it required normalization, and only AFTER verified copy
            if ($image->file_path !== $normalizedPath) {
                $image->update(['file_path' => $normalizedPath]);
            }

            $stats['copied']++;
            $this->info("  [COPIED] Image #{$image->id}: {$normalizedPath} (SHA-256 verified, {$dstSize} bytes)");

            if ($cleanupSource) {
                $legacyDisk->delete($normalizedPath);
                $stats['cleaned_source']++;
                $this->line("  [CLEANED] Image #{$image->id}: removed verified legacy source from [{$legacyDiskName}].");
            }
        }

        $this->newLine();
        $this->table(
            ['Already Private', 'Copied & Verified', 'Sources Cleaned', 'Missing / Placeholder', 'Failed'],
            [[
                $stats['already_private'],
                $stats['copied'],
                $stats['cleaned_source'],
                $stats['missing'],
                $stats['failed'],
            ]]
        );

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
