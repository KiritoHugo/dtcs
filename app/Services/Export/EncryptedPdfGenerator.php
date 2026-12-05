<?php

namespace App\Services\Export;

/**
 * Pure-PHP Standards-Compliant PDF 1.4 Generator with RC4-128 Standard Security Handler Encryption.
 *
 * Implements ISO 32000-1 / PDF 1.4 Standard Security Handler (/Filter /Standard /V 2 /R 3 /Length 128)
 * Algorithms 1, 2, 3, and 5 so generated PDFs genuinely require the user's Print Password to open
 * in Chrome, Edge, Adobe Acrobat, and macOS Preview — with encrypted content streams and zero
 * external package or network dependencies.
 */
class EncryptedPdfGenerator
{
    /** Standard 32-byte PDF encryption padding string (ISO 32000-1 Section 7.6.3.3). */
    private const PADDING = "\x28\xBF\x4E\x5E\x4E\x75\x8A\x41\x64\x00\x4E\x56\xFF\xFA\x01\x08\x2E\x2E\x00\xB6\xD0\x68\x3E\x80\x2F\x0C\xA9\xFE\x64\x53\x69\x7A";

    private const PAGE_WIDTH  = 595.28; // A4 Portrait
    private const PAGE_HEIGHT = 841.89;
    private const MARGIN_X    = 42.0;
    private const MARGIN_TOP  = 46.0;
    private const MARGIN_BOT  = 48.0;

    /**
     * Generate an encrypted PDF binary document from structured DTCS export payload.
     *
     * @param  array{
     *   hospital_name: string,
     *   department: string,
     *   title: string,
     *   reference: string,
     *   generated_at: string,
     *   exported_by: string,
     *   metadata: array<string, string>,
     *   sections: array<int, array{heading: string, lines?: array<int, string>, kv?: array<string, string>}>,
     *   table?: array{heading?: string, headers: array<int, string>, rows: array<int, array<int, string>>}
     * }  $doc
     */
    public function generate(array $doc, #[\SensitiveParameter] string $userPassword): string
    {
        $pages = $this->layoutPages($doc);

        return $this->assembleEncryptedPdf($pages, $doc, $userPassword);
    }

    /**
     * Lay out structured document content into PDF content stream strings (one per A4 page).
     *
     * @param  array<string, mixed>  $doc
     * @return array<int, string>
     */
    protected function layoutPages(array $doc): array
    {
        $pages   = [];
        $current = '';
        $y       = self::PAGE_HEIGHT - self::MARGIN_TOP;
        $usableW = self::PAGE_WIDTH - (self::MARGIN_X * 2);

        $startPage = function (bool $isFirst) use (&$current, &$y, $doc, $usableW): void {
            $current = '';
            $y       = self::PAGE_HEIGHT - self::MARGIN_TOP;

            // Deep navy top header band
            $bandH = $isFirst ? 62.0 : 34.0;
            $bandY = $y - $bandH;
            $current .= "q 0.06 0.09 0.16 rg " . sprintf('%.2f %.2f %.2f %.2f re f Q', self::MARGIN_X, $bandY, $usableW, $bandH) . "\n";

            if ($isFirst) {
                $current .= $this->pdfText(self::MARGIN_X + 12, $y - 20, $this->cleanText((string) ($doc['hospital_name'] ?? 'DTCS Hospital Information Management System')), 12, true, [1, 1, 1]);
                $current .= $this->pdfText(self::MARGIN_X + 12, $y - 35, $this->cleanText((string) ($doc['title'] ?? 'Clinical Record Export')), 10, true, [0.80, 0.94, 0.92]);
                $current .= $this->pdfText(self::MARGIN_X + 12, $y - 50, $this->cleanText('Department: ' . ($doc['department'] ?? 'DTCS') . '  |  Ref: ' . ($doc['reference'] ?? 'N/A') . '  |  Generated: ' . ($doc['generated_at'] ?? '')), 8, false, [0.82, 0.86, 0.92]);
            } else {
                $current .= $this->pdfText(self::MARGIN_X + 12, $y - 21, $this->cleanText(($doc['title'] ?? 'DTCS Export') . ' — Ref: ' . ($doc['reference'] ?? 'N/A') . ' (Continued)'), 9, true, [1, 1, 1]);
            }

            $y = $bandY - 14.0;
        };

        $flushPage = function () use (&$pages, &$current): void {
            if ($current !== '') {
                $pages[] = $current;
                $current = '';
            }
        };

        $ensureSpace = function (float $needed) use (&$y, $flushPage, $startPage): void {
            if (($y - $needed) < (self::MARGIN_BOT + 18)) {
                $flushPage();
                $startPage(false);
            }
        };

        $startPage(true);

        // 1. Metadata Key-Value Box
        $metadata = $doc['metadata'] ?? [];
        if (! empty($metadata)) {
            $pairs   = array_values(array_map(fn ($k, $v) => [(string) $k, $this->cleanText((string) $v)], array_keys($metadata), $metadata));
            $rowCnt  = (int) ceil(count($pairs) / 2);
            $boxH    = ($rowCnt * 18.0) + 14.0;
            $ensureSpace($boxH + 8);

            $boxY = $y - $boxH;
            $current .= "q 0.97 0.98 0.99 rg 0.82 0.86 0.91 RG 0.6 w " . sprintf('%.2f %.2f %.2f %.2f re B Q', self::MARGIN_X, $boxY, $usableW, $boxH) . "\n";

            $colW = ($usableW - 24) / 2;
            $cy   = $y - 16.0;
            for ($i = 0; $i < count($pairs); $i += 2) {
                [$k1, $v1] = $pairs[$i];
                $current .= $this->pdfText(self::MARGIN_X + 10, $cy, $this->truncate($k1 . ': ', 24), 8, true, [0.28, 0.33, 0.41]);
                $current .= $this->pdfText(self::MARGIN_X + 10 + 95, $cy, $this->truncate($v1, 34), 8.5, false, [0.06, 0.09, 0.16]);

                if (isset($pairs[$i + 1])) {
                    [$k2, $v2] = $pairs[$i + 1];
                    $x2 = self::MARGIN_X + 14 + $colW;
                    $current .= $this->pdfText($x2, $cy, $this->truncate($k2 . ': ', 24), 8, true, [0.28, 0.33, 0.41]);
                    $current .= $this->pdfText($x2 + 95, $cy, $this->truncate($v2, 34), 8.5, false, [0.06, 0.09, 0.16]);
                }
                $cy -= 18.0;
            }
            $y = $boxY - 14.0;
        }

        // 2. Narrative / Key-Value Sections
        foreach (($doc['sections'] ?? []) as $section) {
            $heading = $this->cleanText((string) ($section['heading'] ?? 'Details'));
            $ensureSpace(34.0);

            $current .= $this->pdfText(self::MARGIN_X, $y, strtoupper($heading), 9, true, [0.06, 0.46, 0.43]);
            $y -= 4.0;
            $current .= "q 0.06 0.46 0.43 RG 0.8 w " . sprintf('%.2f %.2f m %.2f %.2f l S Q', self::MARGIN_X, $y, self::MARGIN_X + $usableW, $y) . "\n";
            $y -= 14.0;

            foreach (($section['kv'] ?? []) as $k => $v) {
                $wrapped = $this->wrapText($this->cleanText((string) $v), 74);
                $needed  = max(1, count($wrapped)) * 12.5 + 3.0;
                $ensureSpace($needed);

                $current .= $this->pdfText(self::MARGIN_X + 2, $y, $this->truncate($this->cleanText((string) $k), 28) . ':', 8.5, true, [0.28, 0.33, 0.41]);
                foreach ($wrapped as $idx => $line) {
                    $current .= $this->pdfText(self::MARGIN_X + 135, $y - ($idx * 12.5), $line, 8.5, false, [0.06, 0.09, 0.16]);
                }
                $y -= $needed;
            }

            foreach (($section['lines'] ?? []) as $rawLine) {
                $wrapped = $this->wrapText($this->cleanText((string) $rawLine), 95);
                foreach ($wrapped as $line) {
                    $ensureSpace(14.0);
                    $current .= $this->pdfText(self::MARGIN_X + 2, $y, $line, 8.5, false, [0.12, 0.16, 0.23]);
                    $y -= 13.0;
                }
            }

            $y -= 6.0;
        }

        // 3. Structured Data Table
        $table = $doc['table'] ?? null;
        if (is_array($table) && ! empty($table['headers'])) {
            $headers = array_values($table['headers']);
            $rows    = array_values($table['rows'] ?? []);
            $colCnt  = count($headers);
            $colW    = $usableW / max(1, $colCnt);
            $maxCh   = max(10, (int) floor(($colW - 8) / 4.4));

            if (! empty($table['heading'])) {
                $ensureSpace(46.0);
                $current .= $this->pdfText(self::MARGIN_X, $y, strtoupper($this->cleanText((string) $table['heading'])), 9, true, [0.06, 0.46, 0.43]);
                $y -= 12.0;
            }

            $drawTableHeader = function () use (&$current, &$y, $headers, $colW, $usableW, $maxCh): void {
                $hdrH = 18.0;
                $hdrY = $y - $hdrH;
                $current .= "q 0.94 0.96 0.98 rg 0.78 0.82 0.88 RG 0.5 w " . sprintf('%.2f %.2f %.2f %.2f re B Q', self::MARGIN_X, $hdrY, $usableW, $hdrH) . "\n";
                foreach ($headers as $cIdx => $hLabel) {
                    $cx = self::MARGIN_X + ($cIdx * $colW) + 4;
                    $current .= $this->pdfText($cx, $hdrY + 5.5, $this->truncate($this->cleanText((string) $hLabel), $maxCh), 7.5, true, [0.12, 0.16, 0.23]);
                }
                $y = $hdrY;
            };

            $ensureSpace(38.0);
            $drawTableHeader();

            if (empty($rows)) {
                $rowH = 20.0;
                $rowY = $y - $rowH;
                $current .= "q 0.88 0.90 0.94 RG 0.4 w " . sprintf('%.2f %.2f %.2f %.2f re S Q', self::MARGIN_X, $rowY, $usableW, $rowH) . "\n";
                $current .= $this->pdfText(self::MARGIN_X + 8, $rowY + 6.5, 'No records available for the selected parameters.', 8, false, [0.39, 0.45, 0.54]);
                $y = $rowY;
            } else {
                foreach ($rows as $rIdx => $row) {
                    $rowH = 16.5;
                    if (($y - $rowH) < (self::MARGIN_BOT + 18)) {
                        $flushPage();
                        $startPage(false);
                        $drawTableHeader();
                    }
                    $rowY = $y - $rowH;
                    if ($rIdx % 2 === 1) {
                        $current .= "q 0.98 0.99 1.00 rg " . sprintf('%.2f %.2f %.2f %.2f re f Q', self::MARGIN_X, $rowY, $usableW, $rowH) . "\n";
                    }
                    $current .= "q 0.88 0.90 0.94 RG 0.35 w " . sprintf('%.2f %.2f m %.2f %.2f l S Q', self::MARGIN_X, $rowY, self::MARGIN_X + $usableW, $rowY) . "\n";

                    foreach ($headers as $cIdx => $_) {
                        $val = $this->cleanText((string) ($row[$cIdx] ?? '—'));
                        $cx  = self::MARGIN_X + ($cIdx * $colW) + 4;
                        $current .= $this->pdfText($cx, $rowY + 5.0, $this->truncate($val, $maxCh), 7.5, false, [0.10, 0.14, 0.20]);
                    }
                    $y = $rowY;
                }
            }
        }

        $flushPage();

        // Stamp confidential footer & page X of Y on every page
        $totalPages = count($pages);
        $exportedBy = $this->cleanText((string) ($doc['exported_by'] ?? 'Authorized DTCS User'));
        $genAt      = $this->cleanText((string) ($doc['generated_at'] ?? ''));

        foreach ($pages as $idx => &$content) {
            $pageNum = $idx + 1;
            $fy      = self::MARGIN_BOT - 14.0;
            $content .= "q 0.82 0.86 0.91 RG 0.5 w " . sprintf('%.2f %.2f m %.2f %.2f l S Q', self::MARGIN_X, $fy + 12, self::PAGE_WIDTH - self::MARGIN_X, $fy + 12) . "\n";
            $content .= $this->pdfText(self::MARGIN_X, $fy, "CONFIDENTIAL DTCS RECORD  |  Exported by: {$exportedBy}  |  {$genAt}", 7, false, [0.40, 0.46, 0.55]);
            $content .= $this->pdfText(self::PAGE_WIDTH - self::MARGIN_X - 58, $fy, "Page {$pageNum} of {$totalPages}", 7.5, true, [0.28, 0.33, 0.41]);
        }
        unset($content);

        return $pages;
    }

    /**
     * Assemble final PDF 1.4 binary with RC4-128 encryption dictionary (/Encrypt).
     *
     * @param  array<int, string>  $pageStreams
     * @param  array<string, mixed>  $doc
     */
    protected function assembleEncryptedPdf(array $pageStreams, array $doc, #[\SensitiveParameter] string $userPassword): string
    {
        $fileIdBytes = random_bytes(16);
        $fileIdHex   = bin2hex($fileIdBytes);

        // Permissions: allow printing (bit 3 = 4) and high-res print (bit 12 = 2048); disallow copy/edit (-44 & ~16)
        $permissions = -1852;
        $ownerPass   = bin2hex(random_bytes(16));

        $oValue = $this->computeOwnerEntry($ownerPass, $userPassword);
        $encKey = $this->computeEncryptionKey($userPassword, $oValue, $permissions, $fileIdBytes);
        $uValue = $this->computeUserEntry($encKey, $fileIdBytes);

        $objects = [];
        $nextId  = 1;

        $catalogId = $nextId++; // 1
        $pagesId   = $nextId++; // 2
        $fontRegId = $nextId++; // 3
        $fontBldId = $nextId++; // 4
        $infoId    = $nextId++; // 5
        $encryptId = $nextId++; // 6

        $pageObjIds = [];
        foreach ($pageStreams as $stream) {
            $contentId    = $nextId++;
            $pageId       = $nextId++;
            $pageObjIds[] = $pageId;

            $encryptedStream = $this->encryptObjectData($encKey, $contentId, $stream);
            $objects[$contentId] = "<< /Length " . strlen($encryptedStream) . " >>\nstream\n{$encryptedStream}\nendstream";

            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> /Contents %d 0 R >>",
                $pagesId,
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $fontRegId,
                $fontBldId,
                $contentId
            );
        }

        $kidsStr = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjIds));
        $objects[$catalogId] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";
        $objects[$pagesId]   = "<< /Type /Pages /Kids [ {$kidsStr} ] /Count " . count($pageObjIds) . " >>";
        $objects[$fontRegId] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[$fontBldId] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $encTitle   = $this->pdfEncryptedHexString($encKey, $infoId, $this->cleanText((string) ($doc['title'] ?? 'DTCS Secure Export')));
        $encCreator = $this->pdfEncryptedHexString($encKey, $infoId, 'DTCS Secure Export Engine');
        $objects[$infoId] = "<< /Title {$encTitle} /Creator {$encCreator} /Producer {$encCreator} >>";

        $objects[$encryptId] = sprintf(
            "<< /Filter /Standard /V 2 /R 3 /Length 128 /P %d /O <%s> /U <%s> >>",
            $permissions,
            strtoupper(bin2hex($oValue)),
            strtoupper(bin2hex($uValue))
        );

        ksort($objects);

        $pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count      = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root %d 0 R /Info %d 0 R /Encrypt %d 0 R /ID [<%s> <%s>] >>\nstartxref\n%d\n%%%%EOF\n",
            $count,
            $catalogId,
            $infoId,
            $encryptId,
            strtoupper($fileIdHex),
            strtoupper($fileIdHex),
            $xrefOffset
        );

        return $pdf;
    }

    /** Algorithm 3 — Compute /O value (PDF 1.4 /R 3). */
    protected function computeOwnerEntry(string $ownerPass, string $userPass): string
    {
        $paddedOwner = $this->padPassword($ownerPass);
        $hash        = md5($paddedOwner, true);
        for ($i = 0; $i < 50; $i++) {
            $hash = md5($hash, true);
        }
        $rc4Key = substr($hash, 0, 16);

        $paddedUser = $this->padPassword($userPass);
        $encrypted  = $this->rc4($rc4Key, $paddedUser);

        for ($i = 1; $i <= 19; $i++) {
            $iterKey = '';
            for ($j = 0; $j < 16; $j++) {
                $iterKey .= chr(ord($rc4Key[$j]) ^ $i);
            }
            $encrypted = $this->rc4($iterKey, $encrypted);
        }

        return $encrypted;
    }

    /** Algorithm 2 — Compute 128-bit file encryption key (PDF 1.4 /R 3). */
    protected function computeEncryptionKey(string $userPass, string $oValue, int $permissions, string $fileId): string
    {
        $paddedUser = $this->padPassword($userPass);
        $pBytes     = pack('V', $permissions);
        $hash       = md5($paddedUser . $oValue . $pBytes . $fileId, true);

        for ($i = 0; $i < 50; $i++) {
            $hash = md5(substr($hash, 0, 16), true);
        }

        return substr($hash, 0, 16);
    }

    /** Algorithm 5 — Compute /U value (PDF 1.4 /R 3). */
    protected function computeUserEntry(string $encKey, string $fileId): string
    {
        $hash      = md5(self::PADDING . $fileId, true);
        $encrypted = $this->rc4($encKey, $hash);

        for ($i = 1; $i <= 19; $i++) {
            $iterKey = '';
            for ($j = 0; $j < 16; $j++) {
                $iterKey .= chr(ord($encKey[$j]) ^ $i);
            }
            $encrypted = $this->rc4($iterKey, $encrypted);
        }

        return $encrypted . str_repeat("\x00", 16);
    }

    /** Algorithm 1 — Encrypt an individual PDF object's bytes using object-specific RC4 key. */
    protected function encryptObjectData(string $encKey, int $objId, string $data): string
    {
        $objBytes = pack('V', $objId);
        $objKey   = md5($encKey . substr($objBytes, 0, 3) . "\x00\x00", true);

        return $this->rc4($objKey, $data);
    }

    protected function pdfEncryptedHexString(string $encKey, int $objId, string $plain): string
    {
        return '<' . strtoupper(bin2hex($this->encryptObjectData($encKey, $objId, $plain))) . '>';
    }

    /** Pure PHP RC4 stream cipher (required by PDF 1.4 /V 2 /R 3 Standard Security Handler). */
    protected function rc4(string $key, string $data): string
    {
        $keyLen = strlen($key);
        $s      = range(0, 255);
        $j      = 0;

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $s[$i] + ord($key[$i % $keyLen])) & 0xFF;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
        }

        $i   = 0;
        $j   = 0;
        $out = '';
        $len = strlen($data);

        for ($k = 0; $k < $len; $k++) {
            $i = ($i + 1) & 0xFF;
            $j = ($j + $s[$i]) & 0xFF;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
            $out .= chr(ord($data[$k]) ^ $s[($s[$i] + $s[$j]) & 0xFF]);
        }

        return $out;
    }

    protected function padPassword(string $password): string
    {
        return substr($password . self::PADDING, 0, 32);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    protected function pdfText(float $x, float $y, string $text, float $size, bool $bold, array $rgb): string
    {
        $font = $bold ? '/F2' : '/F1';
        $esc  = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return sprintf(
            "BT %s %.1f Tf %.2f %.2f %.2f rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $esc
        );
    }

    protected function cleanText(string $text): string
    {
        $normalized = str_replace(
            ['₱', '–', '—', '•', '·', '“', '”', '‘', '’'],
            ['PHP ', '-', '-', '*', '-', '"', '"', "'", "'"],
            $text
        );
        $ascii = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $ascii !== false ? $ascii : $normalized) ?? '';

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }

    protected function truncate(string $text, int $max): string
    {
        if (strlen($text) <= $max) {
            return $text;
        }

        return substr($text, 0, max(1, $max - 3)) . '...';
    }

    /**
     * @return array<int, string>
     */
    protected function wrapText(string $text, int $maxChars): array
    {
        if ($text === '') {
            return ['—'];
        }

        return explode("\n", wordwrap($text, $maxChars, "\n", true));
    }
}
