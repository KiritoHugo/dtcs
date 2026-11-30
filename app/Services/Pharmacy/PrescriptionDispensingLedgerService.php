<?php

namespace App\Services\Pharmacy;

use App\Models\DispensingRecord;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyPosTransactionItem;
use App\Models\PrescriptionItem;
use Illuminate\Support\Facades\Schema;

/**
 * Shared service unifying prescription item consumed and remaining quantity calculations
 * across POS Dispensing, Inpatient Medication Charges, and Clinical Dispensing workflows.
 */
class PrescriptionDispensingLedgerService
{
    /**
     * Calculate the total quantity consumed across clinical dispensing and direct POS dispensing
     * without double-counting the same dispensing event.
     *
     * When $forBillingOrPos is true, also includes un-dispensed active Inpatient Medication Charges (`INP-*`)
     * so duplicate billing/POS dispensing cannot exceed authorized quantities.
     */
    public function getConsumedQuantity(PrescriptionItem $item, bool $forBillingOrPos = false): int
    {
        $clinicalDispensed = (int) DispensingRecord::where('prescription_item_id', $item->id)->sum('quantity_dispensed');

        if (! Schema::hasTable('pharmacy_pos_transaction_items')) {
            return $clinicalDispensed;
        }

        // Direct POS transactions ('POS-*', 'OUT-*', 'WAL-*', or POS-originated 'INP-*' on POS-TERM-01)
        // that did NOT already create a linked DispensingRecord
        // (prevents double-counting when POS records physical dispensing directly into dispensing_records)
        $hasPosLinkColumn = Schema::hasColumn('dispensing_records', 'pharmacy_pos_transaction_id');
        $posDirectDispensed = (int) PharmacyPosTransactionItem::where('prescription_item_id', $item->id)
            ->whereHas('transaction', function ($q) use ($hasPosLinkColumn) {
                $q->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                  ->where(function ($origin) {
                      $origin->where('terminal_id', 'POS-TERM-01')
                             ->orWhere(function ($legacy) {
                                 $legacy->where(function ($nt) {
                                     $nt->whereNull('terminal_id')
                                        ->orWhere('terminal_id', '!=', 'PMS-INP-01');
                                 })->where('transaction_no', 'not like', 'INP-%');
                             });
                  })
                  ->where(function ($sq) {
                      $sq->whereNull('charge_status')
                         ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                  });

                if ($hasPosLinkColumn) {
                    $q->whereDoesntHave('dispensingRecords');
                }
            })->sum('quantity');

        $totalDispensed = $clinicalDispensed + $posDirectDispensed;

        if (! $forBillingOrPos) {
            return $totalDispensed;
        }

        // Active Inpatient Medication Charges ('INP-*' from PMS-INP-01 / non-POS) that may precede or follow clinical dispensing
        $inpCharged = (int) PharmacyPosTransactionItem::where('prescription_item_id', $item->id)
            ->whereHas('transaction', function ($q) {
                $q->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                  ->where('transaction_no', 'like', 'INP-%')
                  ->where(function ($origin) {
                      $origin->whereNull('terminal_id')
                             ->orWhere('terminal_id', '!=', 'POS-TERM-01');
                  })
                  ->where(function ($sq) {
                      $sq->whereNull('charge_status')
                         ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                  });
            })->sum('quantity');

        // An INP-* charge for a prescription item reconciles with its clinical dispensing record,
        // so take max($clinicalDispensed, $inpCharged) + $posDirectDispensed.
        return max($clinicalDispensed, $inpCharged) + $posDirectDispensed;
    }

    /**
     * Calculate remaining authorized quantity for a PrescriptionItem.
     */
    public function getRemainingAuthorizedQuantity(PrescriptionItem $item, bool $forBillingOrPos = false): int
    {
        $consumed = $this->getConsumedQuantity($item, $forBillingOrPos);

        return max(0, (int) $item->quantity - $consumed);
    }

    /**
     * Determine the net physical stock quantity to deduct from `pharmacy_inventory_batches`
     * so that a prescription item that was already billed/deducted in POS/Inpatient Charge is not
     * double-deducted during Clinical Dispensing (and vice versa).
     */
    public function resolveNetPhysicalDeduction(
        ?int $prescriptionItemId,
        ?int $prescriptionId,
        string $medicationName,
        int $requestedQty,
        string $workflow
    ): int {
        if ($requestedQty <= 0) {
            return 0;
        }

        if (! $prescriptionItemId && ! $prescriptionId) {
            return $requestedQty;
        }

        $clinicalTotal = 0;
        if (Schema::hasTable('dispensing_records')) {
            if ($prescriptionItemId) {
                $clinicalTotal = (int) DispensingRecord::where('prescription_item_id', $prescriptionItemId)->sum('quantity_dispensed');
            } elseif ($prescriptionId) {
                $clinicalTotal = (int) DispensingRecord::whereHas('prescriptionItem', function ($q) use ($prescriptionId, $medicationName) {
                    $q->where('prescription_id', $prescriptionId)
                      ->where('medication_name', $medicationName);
                })->sum('quantity_dispensed');
            }
        }

        $posDeductedTotal = 0;
        if (Schema::hasTable('pharmacy_pos_transaction_items')) {
            $posQuery = PharmacyPosTransactionItem::query()
                ->whereHas('transaction', function ($q) use ($prescriptionId) {
                    $q->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                      ->where(function ($sq) {
                          $sq->whereNull('charge_status')
                             ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                      })
                      ->where(function ($dq) {
                          $dq->whereNull('dispensing_status_snapshot')
                             ->orWhere('dispensing_status_snapshot', '!=', 'Pending Dispensing');
                      });

                    if ($prescriptionId) {
                        $q->where('prescription_id', $prescriptionId);
                    }
                });

            if ($prescriptionItemId) {
                $posQuery->where('prescription_item_id', $prescriptionItemId);
            } else {
                $posQuery->where('medication_name', $medicationName);
            }

            $posDeductedTotal = (int) $posQuery->sum('quantity');
        }

        if ($workflow === 'clinical_dispense') {
            // How much of this new clinical dispense is not already covered by prior POS/Inpatient physical deduction?
            $newClinicalCumulative = $clinicalTotal + $requestedQty;
            $uncovered = $newClinicalCumulative - max($clinicalTotal, $posDeductedTotal);
            return max(0, $uncovered);
        }

        // workflow === 'pos_or_inpatient_charge'
        $newPosCumulative = $posDeductedTotal + $requestedQty;
        $uncovered = $newPosCumulative - max($posDeductedTotal, $clinicalTotal);

        return max(0, $uncovered);
    }
}

