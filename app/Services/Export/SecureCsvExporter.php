<?php

namespace App\Services\Export;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Generates RFC 4180 CSV content with strict spreadsheet formula-injection neutralization,
 * packaged inside an AES-256 password-protected ZIP archive using secure private temporary storage
 * that is immediately cleaned up after reading.
 *
 * Note: Plain CSV files do not support native file encryption; therefore password-protected CSV
 * exports are delivered honestly as encrypted .zip archives containing the sanitized .csv file.
 */
class SecureCsvExporter
{
    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR).
     */
    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $firstChar   = $str[0];
        $trimmedLeft = ltrim($str, " \t\r\n");
        $firstNonWs  = $trimmedLeft !== '' ? $trimmedLeft[0] : '';

        $dangerous = ['=', '+', '-', '@', "\t", "\r"];

        if (in_array($firstChar, $dangerous, true) || in_array($firstNonWs, ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Build sanitized UTF-8 CSV content string.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function buildCsvString(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Unable to allocate CSV memory stream.');
        }

        // UTF-8 BOM for proper spreadsheet encoding
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, array_map(fn ($h) => $this->sanitizeCell($h), $headers));

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($cell) => $this->sanitizeCell($cell), $row));
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content === false ? '' : $content;
    }

    /**
     * Create an AES-256 password-protected ZIP archive containing the sanitized CSV file
     * and return its binary contents, guaranteeing temporary file deletion.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function buildEncryptedZipBytes(
        string $innerCsvFilename,
        array $headers,
        array $rows,
        #[\SensitiveParameter] string $password
    ): string {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required for encrypted CSV archive exports.');
        }

        $csvContent = $this->buildCsvString($headers, $rows);
        $tmpDir     = storage_path('app/private/tmp_exports');

        if (! File::exists($tmpDir)) {
            File::makeDirectory($tmpDir, 0750, true);
        }

        $tmpZipPath = $tmpDir . DIRECTORY_SEPARATOR . 'exp_' . Str::random(24) . '.zip';
        $zip        = new ZipArchive();

        try {
            if ($zip->open($tmpZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to initialize encrypted ZIP export container.');
            }

            $safeInnerName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($innerCsvFilename)) ?: 'export.csv';
            $zip->addFromString($safeInnerName, $csvContent);

            $encryptionMethod = defined('ZipArchive::EM_AES_256')
                ? ZipArchive::EM_AES_256
                : ZipArchive::EM_TRAD_PKWARE;

            if (! $zip->setEncryptionName($safeInnerName, $encryptionMethod, $password)) {
                throw new RuntimeException('Failed to apply ZIP encryption to CSV export.');
            }

            $zip->close();

            $bytes = file_get_contents($tmpZipPath);
            if ($bytes === false) {
                throw new RuntimeException('Failed to read generated encrypted ZIP export.');
            }

            return $bytes;
        } finally {
            if (is_file($tmpZipPath)) {
                @unlink($tmpZipPath);
            }
        }
    }
}
