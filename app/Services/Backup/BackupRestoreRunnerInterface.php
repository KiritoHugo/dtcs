<?php

namespace App\Services\Backup;

interface BackupRestoreRunnerInterface
{
    /**
     * Restore a verified SQL dump file into the active database connection.
     *
     * @return array{success: bool, error: ?string}
     */
    public function restore(string $sqlAbsolutePath): array;
}
