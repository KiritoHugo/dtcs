<?php

namespace App\Services\Pharmacy\DTOs;

use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyOrderRequestItem;
use App\Models\PharmacySupplyCatalogMapping;
use Illuminate\Support\Facades\Schema;

/**
 * Maps a persisted PMS `PharmacyOrderRequest` and its line items into the
 * confirmed `POST /requisitions` JSON request contract.
 *
 * Confirmed contract keys:
 *   Header: pms_request_id, external_reference, requesting_department,
 *           request_date (YYYY-MM-DD), priority, purpose, remarks
 *   Items:  medicine_code, product_name, form_strength, stock_at_request,
 *           quantity_requested, quantity_fulfilled, unit, specifications
 *
 * Mapping rules:
 * - Never hardcodes example values; reads strictly from persisted PMS rows.
 * - Preserves nullable values (`remarks`, `medicine_code`, `form_strength`, `specifications`).
 * - Resolves explicit active `PharmacySupplyCatalogMapping` (`receiver_sku`) when configured,
 *   otherwise sends the persisted PMS `medicine_code` (or `null` for unmapped manual items).
 */
class SupplyRequestOutboundPayload
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        protected array $payload
    ) {}

    public static function fromOrder(PharmacyOrderRequest $order): self
    {
        $order->loadMissing(['items']);

        $mappingsByProductId = collect();
        $mappingsByCode      = collect();

        if (Schema::hasTable('pharmacy_supply_catalog_mappings')) {
            $productIds = $order->items->pluck('pharmacy_product_id')->filter()->unique()->values()->all();
            $medCodes   = $order->items->pluck('medicine_code')->filter()->unique()->values()->all();

            if (! empty($productIds) || ! empty($medCodes)) {
                $mappings = PharmacySupplyCatalogMapping::query()
                    ->where('is_active', true)
                    ->where(function ($q) use ($productIds, $medCodes) {
                        if (! empty($productIds)) {
                            $q->orWhereIn('pharmacy_product_id', $productIds);
                        }
                        if (! empty($medCodes)) {
                            $q->orWhereIn('pms_medicine_code', $medCodes);
                        }
                    })
                    ->get();

                $mappingsByProductId = $mappings->keyBy('pharmacy_product_id');
                $mappingsByCode      = $mappings->keyBy(fn (PharmacySupplyCatalogMapping $m) => strtoupper(trim($m->pms_medicine_code)));
            }
        }

        $items = $order->items->map(function (PharmacyOrderRequestItem $item) use ($mappingsByProductId, $mappingsByCode) {
            $rawCode = $item->medicine_code !== null ? trim((string) $item->medicine_code) : '';
            $mapping = null;

            if ($item->pharmacy_product_id && $mappingsByProductId->has($item->pharmacy_product_id)) {
                $mapping = $mappingsByProductId->get($item->pharmacy_product_id);
            } elseif ($rawCode !== '' && $mappingsByCode->has(strtoupper($rawCode))) {
                $mapping = $mappingsByCode->get(strtoupper($rawCode));
            }

            $resolvedMedicineCode = $mapping
                ? trim((string) $mapping->receiver_sku)
                : ($rawCode !== '' ? $rawCode : null);

            $formParts = array_values(array_filter([
                $item->dosage_form !== null ? trim((string) $item->dosage_form) : '',
                $item->strength !== null ? trim((string) $item->strength) : '',
            ], fn (string $v) => $v !== ''));

            $formStrength = ! empty($formParts) ? implode(' ', $formParts) : null;
            $specs        = $item->specifications !== null && trim((string) $item->specifications) !== ''
                ? trim((string) $item->specifications)
                : null;

            return [
                'medicine_code'      => $resolvedMedicineCode,
                'product_name'       => trim((string) $item->product_name),
                'form_strength'      => $formStrength,
                'stock_at_request'   => (int) $item->current_stock,
                'quantity_requested' => (int) $item->quantity_requested,
                'quantity_fulfilled' => (int) $item->quantity_fulfilled,
                'unit'               => trim((string) $item->unit),
                'specifications'     => $specs,
            ];
        })->values()->all();

        $remarks = $order->remarks !== null && trim((string) $order->remarks) !== ''
            ? trim((string) $order->remarks)
            : null;

        return new self([
            'pms_request_id'        => (int) $order->id,
            'external_reference'    => (string) $order->order_reference,
            'requesting_department' => trim((string) $order->requesting_department),
            'request_date'          => ($order->request_date ?: $order->created_at ?: now())->format('Y-m-d'),
            'priority'              => trim((string) ($order->priority ?: PharmacyOrderRequest::PRIORITY_NORMAL)),
            'purpose'               => trim((string) $order->reason),
            'remarks'               => $remarks,
            'items'                 => $items,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->payload;
    }
}
