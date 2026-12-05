<?php

namespace App\Services\Backup;

use Symfony\Component\Process\Process;

class MysqlRestoreRunner implements BackupRestoreRunnerInterface
{
    public function restore(string $sqlAbsolutePath): array
    {
        if (! is_file($sqlAbsolutePath) || filesize($sqlAbsolutePath) === 0) {
            return [
                'success' => false,
                'error'   => 'Verified SQL source file is missing or empty.',
            ];
        }

        $connectionName = config('database.default', 'mysql');
        $dbConfig       = config("database.connections.{$connectionName}", []);

        $host     = $dbConfig['host'] ?? '127.0.0.1';
        $port     = $dbConfig['port'] ?? '3306';
        $database = $dbConfig['database'] ?? '';
        $username = $dbConfig['username'] ?? 'root';
        $password = $dbConfig['password'] ?? '';

        $binary = env('DB_MYSQL_BINARY_PATH', 'mysql');

        $tempCnf = tempnam(sys_get_temp_dir(), 'hims_restore_my_');
        $cnfContent = "[client]\nuser=\"{$username}\"\npassword=\"{$password}\"\nhost=\"{$host}\"\nport=\"{$port}\"\n";
        file_put_contents($tempCnf, $cnfContent);

        try {
            $sqlStream = fopen($sqlAbsolutePath, 'rb');
            if ($sqlStream === false) {
                return [
                    'success' => false,
                    'error'   => 'Unable to open SQL dump file for reading.',
                ];
            }

            $cmd = [
                $binary,
                "--defaults-extra-file={$tempCnf}",
                $database,
            ];

            $process = new Process($cmd);
            $process->setTimeout(600);
            $process->setInput($sqlStream);
            $process->run();

            if (is_resource($sqlStream)) {
                fclose($sqlStream);
            }

            if (! $process->isSuccessful()) {
                return [
                    'success' => false,
                    'error'   => 'mysql restore failed: ' . mb_substr(trim($process->getErrorOutput() ?: $process->getOutput()), 0, 500),
                ];
            }

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => 'Database restore exception: ' . $e->getMessage(),
            ];
        } finally {
            if ($tempCnf && file_exists($tempCnf)) {
                @unlink($tempCnf);
            }
        }
    }
}
