<?php

namespace App\Services\Pharmacy;

use App\Models\PharmacyOrderRequest;

/**
 * Generates a standards-compliant multi-page PDF 1.4 document for a Pharmacy Order Request
 * without requiring external third-party Composer binaries.
 * Remediates F-13: Supports multi-page pagination with repeated headers, table columns,
 * page numbers ("Page X of Y"), and complete item rendering without truncation.
 */
class PharmacyOrderPdfGenerator
{
    public const ITEMS_PER_PAGE = 20;

    public function generate(PharmacyOrderRequest $order): string
    {
        $order->loadMissing(['items', 'requestedByUser', 'approvedByUser', 'fulfilledByUser']);

        $allItems   = $order->items->values();
        $itemChunks = $allItems->chunk(self::ITEMS_PER_PAGE);
        if ($itemChunks->isEmpty()) {
            $itemChunks = collect([collect()]);
        }

        $totalPages  = $itemChunks->count();
        $reqBy       = $order->requestedByUser?->name ?: 'Authorized Pharmacist';
        $reqDate     = $order->request_date ? $order->request_date->format('Y-m-d H:i') : now()->format('Y-m-d H:i');
        $pageStreams = [];

        foreach ($itemChunks->values() as $pageIdx => $pageItems) {
            $pageNum    = $pageIdx + 1;
            $isLastPage = ($pageNum === $totalPages);
            $lines      = [];

            // Repeated Document Header & Branding on every page
            $lines[] = ['bold' => true,  'size' => 14, 'y' => 790, 'x' => 45,  'text' => 'DTCS HOSPITAL INFORMATION MANAGEMENT SYSTEM'];
            $lines[] = ['bold' => true,  'size' => 10, 'y' => 790, 'x' => 475, 'text' => "Page {$pageNum} of {$totalPages}"];
            $lines[] = ['bold' => true,  'size' => 11, 'y' => 773, 'x' => 45,  'text' => 'PHARMACY DEPARTMENT (PMS) - SUBSYSTEM ORDER REQUEST'];
            $lines[] = ['bold' => false, 'size' => 8,  'y' => 759, 'x' => 45,  'text' => 'DOCUMENT COPY ONLY - NOT PROOF OF DESTINATION SUBSYSTEM RECEIPT OR APPROVAL'];

            $lines[] = ['bold' => true,  'size' => 10, 'y' => 732, 'x' => 45,  'text' => 'Order Reference: ' . $order->order_reference];
            $lines[] = ['bold' => true,  'size' => 10, 'y' => 732, 'x' => 330, 'text' => 'Order Status: ' . $order->status];
            $lines[] = ['bold' => false, 'size' => 9,  'y' => 716, 'x' => 45,  'text' => 'Requesting Department: ' . $order->requesting_department];
            $lines[] = ['bold' => false, 'size' => 9,  'y' => 716, 'x' => 330, 'text' => 'Request Date: ' . $reqDate];
            $lines[] = ['bold' => false, 'size' => 9,  'y' => 700, 'x' => 45,  'text' => 'Destination Subsystem: ' . $order->destination_subsystem];
            $lines[] = ['bold' => false, 'size' => 9,  'y' => 700, 'x' => 330, 'text' => 'Requested By: ' . $reqBy];
            $lines[] = ['bold' => false, 'size' => 9,  'y' => 684, 'x' => 45,  'text' => 'Integration Status: ' . ($order->integration_status ?: 'Pending Subsystem Integration')];

            // Repeated Product Table Header on every page
            $lines[] = ['bold' => true, 'size' => 9, 'y' => 654, 'x' => 45,  'text' => 'CODE'];
            $lines[] = ['bold' => true, 'size' => 9, 'y' => 654, 'x' => 115, 'text' => 'REQUESTED PRODUCT / SUPPLY DESCRIPTION'];
            $lines[] = ['bold' => true, 'size' => 9, 'y' => 654, 'x' => 375, 'text' => 'UNIT'];
            $lines[] = ['bold' => true, 'size' => 9, 'y' => 654, 'x' => 445, 'text' => 'REQUESTED QTY'];

            $y = 634;
            foreach ($pageItems as $idx => $item) {
                $globalIdx = ($pageIdx * self::ITEMS_PER_PAGE) + $idx + 1;
                $code = $item->medicine_code ?: ('ITEM-' . $globalIdx);
                $desc = trim($item->product_name . ' ' . ($item->strength ?: '') . ' ' . ($item->dosage_form ?: ''));
                $unit = $item->unit ?: 'unit';
                $qty  = (string) $item->quantity_requested;

                $lines[] = ['bold' => false, 'size' => 9, 'y' => $y, 'x' => 45,  'text' => substr($code, 0, 14)];
                $lines[] = ['bold' => false, 'size' => 9, 'y' => $y, 'x' => 115, 'text' => substr($desc, 0, 52)];
                $lines[] = ['bold' => false, 'size' => 9, 'y' => $y, 'x' => 375, 'text' => substr($unit, 0, 12)];
                $lines[] = ['bold' => true,  'size' => 9, 'y' => $y, 'x' => 445, 'text' => $qty];
                $y -= 18;
            }

            if ($isLastPage) {
                $y -= 10;
                $lines[] = ['bold' => true,  'size' => 9, 'y' => $y, 'x' => 45, 'text' => 'Total Requested Items: ' . $allItems->count() . ' | Total Units Requested: ' . $order->total_requested_quantity];

                $y -= 22;
                $lines[] = ['bold' => true,  'size' => 9, 'y' => $y, 'x' => 45, 'text' => 'Reason for Request:'];
                $y -= 14;
                $lines[] = ['bold' => false, 'size' => 9, 'y' => $y, 'x' => 45, 'text' => substr((string) $order->reason, 0, 105)];

                $sigY = min($y - 32, 165);
                $lines[] = ['bold' => true,  'size' => 9, 'y' => $sigY,      'x' => 45,  'text' => 'Prepared By (Pharmacy Department):'];
                $lines[] = ['bold' => false, 'size' => 9, 'y' => $sigY - 15, 'x' => 45,  'text' => $reqBy . ' (' . $reqDate . ')'];

                $lines[] = ['bold' => true,  'size' => 9, 'y' => $sigY,      'x' => 310, 'text' => 'Approval / Receiving Section:'];
                $lines[] = ['bold' => false, 'size' => 9, 'y' => $sigY - 15, 'x' => 310, 'text' => 'Approved By: ' . ($order->approved_by_name ?: 'Pending Approval')];
                $lines[] = ['bold' => false, 'size' => 9, 'y' => $sigY - 30, 'x' => 310, 'text' => 'Fulfilled / Received By: ' . ($order->fulfilled_by_name ?: 'Pending Fulfillment')];
            } else {
                $lines[] = ['bold' => false, 'size' => 8, 'y' => 60, 'x' => 45, 'text' => "Continued on Page " . ($pageNum + 1) . " of {$totalPages}..."];
            }

            $lines[] = ['bold' => false, 'size' => 8, 'y' => 40, 'x' => 45,  'text' => 'Order Ref: ' . $order->order_reference . ' | DTCS HIMS Pharmacy Management System'];
            $lines[] = ['bold' => false, 'size' => 8, 'y' => 40, 'x' => 475, 'text' => "Page {$pageNum} of {$totalPages}"];

            $stream = "0.85 w\n40 750 515 0.5 re S\n40 666 515 0.5 re S\n40 646 515 0.5 re S\n";
            foreach ($lines as $line) {
                $font = $line['bold'] ? '/F2' : '/F1';
                $size = (int) $line['size'];
                $x    = (int) $line['x'];
                $ly   = (int) $line['y'];
                $txt  = $this->escapePdfText($line['text']);
                $stream .= "BT {$font} {$size} Tf {$x} {$ly} Td ({$txt}) Tj ET\n";
            }

            $pageStreams[] = $stream;
        }

        // Build multi-page PDF object graph:
        // Object 1: Catalog
        // Object 2: Pages root
        // Object 3: Helvetica font
        // Object 4: Helvetica-Bold font
        // Objects 5..: Page + Content pairs
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageObjectIds = [];
        $nextObjId     = 5;

        foreach ($pageStreams as $stream) {
            $pageObjId    = $nextObjId++;
            $contentObjId = $nextObjId++;

            $pageObjectIds[] = "{$pageObjId} 0 R";
            $objects[$pageObjId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentObjId} 0 R >>";
            $objects[$contentObjId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }

        $kidsStr = implode(' ', $pageObjectIds);
        $objects[2] = "<< /Type /Pages /Kids [{$kidsStr}] /Count " . count($pageObjectIds) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    protected function escapePdfText(string $text): string
    {
        $clean = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }
}
