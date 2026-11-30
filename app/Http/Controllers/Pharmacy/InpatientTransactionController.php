<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyPosTransactionItem;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockMovement;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\DatabaseMedicationStockProvider;
use App\Services\Pharmacy\DTOs\MedicationStockData;
use App\Services\Pharmacy\InpatientBillingForwardingService;
use App\Services\Pharmacy\PharmacyDiscountService;
use App\Services\Pharmacy\PrescriptionDispensingLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InpatientTransactionController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider,
        protected PharmacyDiscountService $discountService,
        protected InpatientBillingForwardingService $billingForwardingService,
        protected PrescriptionDispensingLedgerService $dispensingLedger
    ) {}

    protected function authorizeAccess(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasRole('pharmacist') || ! $user->hasPermission('pms.sales.view'),
            403,
            'Only authorized pharmacy personnel can access Inpatient Transactions.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeAccess();

        $baseQuery = PharmacyPosTransaction::where('patient_type', 'Inpatient');

        $query = (clone $baseQuery)->with([
            'patient',
            'prescription.doctor',
            'prescription.items.dispensingRecords.pharmacist',
            'pharmacist',
            'discountAuthorizedBy',
            'postedByUser',
            'items.prescriptionItem.dispensingRecords.pharmacist',
            'billingForwarding',
        ]);

        // Search by patient name, MRN, admission number, transaction number, or medication
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_no', 'like', "%{$search}%")
                  ->orWhere('admission_no', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('ward_room', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pt) use ($search) {
                      $pt->where('patient_no', 'like', "%{$search}%")
                         ->orWhere('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('ward', 'like', "%{$search}%")
                         ->orWhere('bed_number', 'like', "%{$search}%")
                         ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%");
                  })
                  ->orWhereHas('items', function ($it) use ($search) {
                      $it->where('medication_name', 'like', "%{$search}%")
                         ->orWhere('medicine_code', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('transacted_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('transacted_at', '<=', $dateTo);
        }

        // Filter by ward or room
        if ($ward = trim((string) $request->input('ward_room', ''))) {
            $query->where(function ($wq) use ($ward) {
                $wq->where('ward_room', 'like', "%{$ward}%")
                   ->orWhereHas('patient', fn ($pt) => $pt->where('ward', 'like', "%{$ward}%")->orWhere('bed_number', 'like', "%{$ward}%"));
            });
        }

        // Filter by charge status (aligned with resolved_charge_status)
        if ($chargeStatus = trim((string) $request->input('charge_status', ''))) {
            if ($chargeStatus === PharmacyPosTransaction::CHARGE_CANCELLED) {
                $query->where(function ($cq) {
                    $cq->where('charge_status', PharmacyPosTransaction::CHARGE_CANCELLED)
                       ->orWhereIn('status', [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED]);
                });
            } elseif ($chargeStatus === PharmacyPosTransaction::CHARGE_PENDING) {
                $query->whereNotIn('status', [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED])
                      ->where(function ($cq) {
                          $cq->where('charge_status', PharmacyPosTransaction::CHARGE_PENDING)
                             ->orWhere(function ($nq) {
                                 $nq->whereNull('charge_status')
                                    ->where('payment_method', 'Hospital Billing');
                             });
                      });
            } elseif ($chargeStatus === PharmacyPosTransaction::CHARGE_PAID) {
                $query->whereNotIn('status', [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED])
                      ->where(function ($cq) {
                          $cq->where('charge_status', PharmacyPosTransaction::CHARGE_PAID)
                             ->orWhere(function ($nq) {
                                 $nq->whereNull('charge_status')
                                    ->where('payment_method', '!=', 'Hospital Billing');
                             });
                      });
            } else {
                $query->whereNotIn('status', [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED])
                      ->where('charge_status', $chargeStatus);
            }
        }

        // Filter by billing forwarding status
        if ($forwardingStatus = $request->input('billing_forwarding_status')) {
            $query->where(function ($fq) use ($forwardingStatus) {
                $fq->where('billing_forwarding_status', $forwardingStatus)
                   ->orWhereHas('billingForwarding', fn ($bf) => $bf->where('status', $forwardingStatus));
            });
        }

        // Filter by dispensing status
        if ($dispensingStatus = $request->input('dispensing_status')) {
            if ($dispensingStatus === 'Dispensed') {
                $query->where(function ($dq) {
                    $dq->where('dispensing_status_snapshot', 'Dispensed')
                       ->orWhereHas('prescription', fn ($p) => $p->where('status', 'Dispensed'));
                });
            } elseif ($dispensingStatus === 'Partially Dispensed') {
                $query->where(function ($dq) {
                    $dq->where('dispensing_status_snapshot', 'Partially Dispensed')
                       ->orWhereHas('prescription', fn ($p) => $p->where('status', Prescription::STATUS_PENDING)
                           ->whereHas('items.dispensingRecords'));
                });
            } elseif ($dispensingStatus === 'Pending Dispensing') {
                $query->where(function ($dq) {
                    $dq->where('dispensing_status_snapshot', 'Pending Dispensing')
                       ->orWhereHas('prescription', fn ($p) => $p->where('status', Prescription::STATUS_PENDING));
                });
            }
        }

        $transactions = $query->orderByDesc('transacted_at')->orderByDesc('id')->paginate(10)->withQueryString();

        // Dashboard Summary Cards for Inpatient Transactions
        $activeInpatient = (clone $baseQuery)
            ->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
            ->where(function ($q) {
                $q->whereNull('charge_status')
                  ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
            });

        $stats = [
            'total_transactions' => (clone $baseQuery)->count(),
            'total_charges'      => (float) (clone $activeInpatient)->sum('grand_total'),
            'total_discounts'    => (float) (clone $activeInpatient)->sum('discount_amount'),
            'pending_charges'    => (clone $baseQuery)->where('charge_status', PharmacyPosTransaction::CHARGE_PENDING)->count(),
            'posted_charges'     => (clone $baseQuery)->whereIn('charge_status', [
                PharmacyPosTransaction::CHARGE_POSTED,
                PharmacyPosTransaction::CHARGE_PAID,
            ])->count(),
        ];

        // Available wards for filter dropdown
        $wards = Patient::where('patient_type', 'Inpatient')
            ->whereNotNull('ward')
            ->distinct()
            ->pluck('ward')
            ->filter()
            ->values();

        // Admitted inpatients & verified inpatient prescriptions for recording new medication charges
        $inpatients = Patient::where('patient_type', 'Inpatient')
            ->orderBy('last_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name', 'ward', 'bed_number']);

        $inpatientPrescriptions = Prescription::with(['patient', 'doctor', 'items'])
            ->whereHas('patient', fn ($q) => $q->where('patient_type', 'Inpatient'))
            ->whereIn('status', Prescription::OPERATIONAL_STATUSES)
            ->latest()
            ->take(40)
            ->get();

        $catalog = collect($this->stockProvider->getAllMedicationStock())
            ->filter(fn (MedicationStockData $m) => $m->isAvailable && $m->availableQuantity > 0 && $m->isUnexpired())
            ->values();

        return view('pharmacy.transactions.inpatient', compact(
            'transactions',
            'stats',
            'wards',
            'inpatients',
            'inpatientPrescriptions',
            'catalog'
        ));
    }

    public function show(PharmacyPosTransaction $transaction): View
    {
        $this->authorizeAccess();
        abort_if($transaction->resolved_patient_type !== 'Inpatient', 404, 'Transaction is not an inpatient record.');

        $transaction->load([
            'items.prescriptionItem.dispensingRecords.pharmacist',
            'patient',
            'prescription.doctor',
            'prescription.items.dispensingRecords.pharmacist',
            'pharmacist',
            'discountAuthorizedBy',
            'postedByUser',
            'voidedByUser',
            'discountAdjustments.appliedByUser',
        ]);

        return view('pharmacy.sales.show', compact('transaction'));
    }

    /**
     * Record an Inpatient Medication Charge (associated with an admitted inpatient's hospital account).
     * Does not automatically classify as a cash sale; defaults to 'Pending Charge' or 'Posted to Patient Account'.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeAccess();
        abort_if(! $user->hasPermission('pms.charges.manage'), 403, 'You do not have permission to record inpatient medication charges.');

        $validated = $request->validate([
            'patient_id'                     => 'required|exists:patients,id',
            'prescription_id'                => 'nullable|exists:prescriptions,id',
            'admission_no'                   => 'nullable|string|max:64',
            'ward_room'                      => 'nullable|string|max:128',
            'charge_status'                  => 'required|in:Pending Charge,Posted to Patient Account,Paid,Partially Paid,Unpaid',
            'dispensing_status'              => 'nullable|in:Pending Dispensing,Dispensed,Charge-Specific Release,Dispensed (Direct Release)',
            'discount_type'                  => 'nullable|in:none,senior,senior_citizen,senior_5,pwd,pwd_5,athlete,national_athlete,solo_parent,employee,promotional,custom_percentage,custom_amount',
            'discount_reference'             => 'nullable|string|max:128',
            'custom_discount_rate'           => 'nullable|numeric|min:0|max:100',
            'custom_discount_amount'         => 'nullable|numeric|min:0',
            'id_expiry_date'                 => 'nullable|date',
            'document_expiry_date'           => 'nullable|date',
            'is_valid_document'              => 'nullable|boolean',
            'for_exclusive_beneficiary_use'  => 'nullable|boolean',
            'beneficiary_patient_id'         => 'nullable|integer',
            'patient_age'                    => 'nullable|integer|min:0|max:130',
            'has_solo_parent_booklet'        => 'nullable|boolean',
            'annual_income'                  => 'nullable|numeric|min:0',
            'meets_income_threshold'         => 'nullable|boolean',
            'child_age_years'                => 'nullable|numeric|min:0',
            'child_dob'                      => 'nullable|date',
            'requires_prescription_verified' => 'nullable|boolean',
            'is_active_registration'         => 'nullable|boolean',
            'is_medicine_eligible'           => 'nullable|boolean',
            'secondary_discount_type'        => 'nullable|string|max:64',
            'combine_promotional'            => 'nullable|boolean',
            'applied_discounts'              => 'nullable|array',
            'idempotency_key'                => 'nullable|string|max:128',
            'notes'                          => 'nullable|string|max:500',
            'items'                          => 'required|array|min:1',
            'items.*.medication_name'        => 'required|string|max:255',
            'items.*.medicine_code'          => 'nullable|string|max:64',
            'items.*.quantity'               => 'required|integer|min:1',
            'items.*.prescription_item_id'   => 'nullable|exists:prescription_items,id',
            'items.*.is_discount_eligible'   => 'nullable|boolean',
            'items.*.is_eligible'            => 'nullable|boolean',
        ]);

        $idempotencyKey = $validated['idempotency_key'] ?? null;
        if ($idempotencyKey && PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
            return back()->with('error', 'Duplicate inpatient charge submission detected.');
        }

        $patient = Patient::findOrFail($validated['patient_id']);

        // Phase 4 (F-04): Authoritatively verify that the patient is currently admitted before recording an inpatient charge
        $admissionContext = $patient->resolveAdmissionContext();
        if (! $admissionContext['is_admitted']) {
            return back()
                ->withErrors(['patient_id' => "Patient [{$patient->full_name}] is not currently admitted ({$admissionContext['status']}) and cannot be charged via Inpatient Transactions. Discharged or outpatient purchases must proceed through direct-payment POS."])
                ->with('error', "Patient [{$patient->full_name}] is not currently admitted.")
                ->withInput();
        }

        // Phase 4 (F-04): Active inpatients cannot pay directly in PMS; reject Paid / Partially Paid charge_status
        if (in_array($validated['charge_status'], ['Paid', 'Partially Paid'], true)) {
            return back()
                ->withErrors(['charge_status' => 'Active inpatient transactions cannot collect payment or be marked as Paid in PMS. Charges must be forwarded to Hospital Billing.'])
                ->with('error', 'Active inpatient transactions cannot be marked as Paid in PMS.')
                ->withInput();
        }

        $prescription = ! empty($validated['prescription_id'])
            ? Prescription::with(['patient', 'items'])->findOrFail($validated['prescription_id'])
            : null;

        if ($prescription) {
            if ((int) $prescription->patient_id !== (int) $patient->id) {
                return back()
                    ->withErrors(['prescription_id' => 'The selected prescription does not belong to the selected inpatient.'])
                    ->with('error', 'The selected prescription does not belong to the selected inpatient.')
                    ->withInput();
            }

            if ($prescription->isException()) {
                return back()
                    ->withErrors(['prescription_id' => "Prescription [{$prescription->prescription_no}] is {$prescription->status} and cannot be charged."])
                    ->with('error', "Prescription [{$prescription->prescription_no}] is {$prescription->status}.")
                    ->withInput();
            }

            $existingActive = PharmacyPosTransaction::where('prescription_id', $prescription->id)
                ->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                ->where(function ($q) {
                    $q->whereNull('charge_status')
                      ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                })
                ->exists();

            if ($existingActive) {
                return back()->with('error', "Prescription [{$prescription->prescription_no}] already has an active medication charge recorded.")->withInput();
            }
        }

        $stockCatalog      = collect($this->stockProvider->getAllMedicationStock());
        $todayTs           = strtotime(date('Y-m-d'));
        $resolvedLines     = [];
        $cartQtyByCode     = [];
        $cartQtyByRxItemId = [];

        foreach ($validated['items'] as $itemInput) {
            $reqName = trim($itemInput['medication_name']);
            $reqCode = trim($itemInput['medicine_code'] ?? '');
            $reqQty  = (int) $itemInput['quantity'];

            /** @var MedicationStockData|null $matchedStock */
            $matchedStock = null;
            if ($reqCode !== '') {
                $matchedStock = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->code, $reqCode) === 0);
            }
            if (! $matchedStock) {
                $matchedStock = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->medicationName, $reqName) === 0 || stripos($s->medicationName, $reqName) !== false);
            }

            if (! $matchedStock) {
                return back()->with('error', "Medicine [{$reqName}] is not found in the active pharmacy catalog.")->withInput();
            }
            if (! $matchedStock->isAvailable || $matchedStock->availableQuantity <= 0) {
                return back()->with('error', "Medicine [{$matchedStock->medicationName}] is currently Out of Stock.")->withInput();
            }
            $expTs = ! empty($matchedStock->expiryDate) ? strtotime($matchedStock->expiryDate) : null;
            if (! $expTs || $expTs <= $todayTs || ! $matchedStock->isUnexpired()) {
                return back()->with('error', "Medicine [{$matchedStock->medicationName}] batch ({$matchedStock->lotNumber}) is expired.")->withInput();
            }

            $normCode = strtolower($matchedStock->code ?: $matchedStock->medicationName);
            $cartQtyByCode[$normCode] = ($cartQtyByCode[$normCode] ?? 0) + $reqQty;

            if ($cartQtyByCode[$normCode] > $matchedStock->availableQuantity) {
                return back()->with('error', "Requested quantity ({$cartQtyByCode[$normCode]}) for [{$matchedStock->medicationName}] exceeds available stock ({$matchedStock->availableQuantity}).")->withInput();
            }

            // Phase 13 (Low): Resolve authoritative selling price & prescription flags from PharmacyProduct catalog
            $catalogProduct = null;
            if (Schema::hasTable('pharmacy_products')) {
                $catalogProduct = PharmacyProduct::where('sku', $matchedStock->code)
                    ->orWhere('medication_name', $matchedStock->medicationName)
                    ->first();
            }

            $unitPrice    = $catalogProduct ? $catalogProduct->getActiveSellingPrice() : round((float) $matchedStock->unitPrice, 2);
            $lineSubtotal = round($unitPrice * $reqQty, 2);

            $requiresPrescription = $catalogProduct
                ? (bool) $catalogProduct->requires_prescription
                : (bool) $matchedStock->requiresPrescription;

            $rxItemId = $itemInput['prescription_item_id'] ?? null;
            $matchedRxItem = null;
            if ($rxItemId) {
                $matchedRxItem = $prescription
                    ? $prescription->items->firstWhere('id', (int) $rxItemId)
                    : PrescriptionItem::with('prescription')->find((int) $rxItemId);
                if (! $prescription && $matchedRxItem?->prescription) {
                    $prescription = $matchedRxItem->prescription;
                }
            } elseif ($prescription) {
                $matchedRxItem = $prescription->items->first(function ($pi) use ($matchedStock, $reqName) {
                    return strcasecmp($pi->medication_name, $matchedStock->medicationName) === 0
                        || strcasecmp($pi->medication_name, $reqName) === 0
                        || (! empty($matchedStock->genericName) && stripos($pi->medication_name, $matchedStock->genericName) !== false);
                });
                $rxItemId = $matchedRxItem?->id;
            }

            if ($matchedRxItem) {
                $cartQtyByRxItemId[$matchedRxItem->id] = ($cartQtyByRxItemId[$matchedRxItem->id] ?? 0) + $reqQty;
                // Check active POS/Inpatient charges for this item against authorized quantity
                $alreadyCharged = (int) PharmacyPosTransactionItem::where('prescription_item_id', $matchedRxItem->id)
                    ->whereHas('transaction', function ($q) {
                        $q->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                          ->where(function ($sq) {
                              $sq->whereNull('charge_status')
                                 ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                          });
                    })->sum('quantity');

                $remainingChargeable = max(0, (int) $matchedRxItem->quantity - $alreadyCharged);
                if ($cartQtyByRxItemId[$matchedRxItem->id] > $remainingChargeable) {
                    return back()
                        ->withErrors(['items' => "Quantity ({$cartQtyByRxItemId[$matchedRxItem->id]}) exceeds remaining authorized prescription quantity ({$remainingChargeable})."])
                        ->with('error', "Quantity ({$cartQtyByRxItemId[$matchedRxItem->id]}) exceeds remaining authorized prescription quantity ({$remainingChargeable}).")
                        ->withInput();
                }
            }

            $isEligible = $catalogProduct ? (bool) ($catalogProduct->is_discount_eligible ?? true) : true;
            if (array_key_exists('is_discount_eligible', $itemInput)) {
                $isEligible = (bool) $itemInput['is_discount_eligible'];
            } elseif (array_key_exists('is_eligible', $itemInput)) {
                $isEligible = (bool) $itemInput['is_eligible'];
            }

            $resolvedLines[] = [
                'prescription_item_id'   => $rxItemId,
                'pharmacy_product_id'    => $catalogProduct?->id ?? $matchedStock->productId,
                'medicine_code'          => $matchedStock->code ?: 'MED',
                'medication_name'        => $matchedStock->medicationName,
                'generic_name'           => $matchedStock->genericName ?: $matchedStock->medicationName,
                'brand_name'             => $matchedStock->brandName ?: 'Generic',
                'category'               => $matchedStock->category ?: 'Default',
                'strength'               => $matchedStock->strength ?: '',
                'dosage_form'            => $matchedStock->dosageForm ?: 'Tablet',
                'unit'                   => $matchedStock->unit ?: 'unit',
                'lot_number'             => $matchedStock->lotNumber,
                'expiry_date'            => $matchedStock->expiryDate,
                'quantity'               => $reqQty,
                'unit_price'             => $unitPrice,
                'original_selling_price' => $unitPrice,
                'line_subtotal'          => $lineSubtotal,
                'is_discount_eligible'   => $isEligible,
                'requires_prescription'  => $requiresPrescription,
            ];
        }

        $discountType = $this->discountService->normalizeDiscountType($validated['discount_type'] ?? 'none');
        if ($discountType !== 'none' && ! $user->hasPermission('pms.pos.discount') && ! $user->hasPermission('pms.discounts.manage')) {
            abort(403, 'You do not have permission to apply discounts.');
        }

        $rawCustomRateInput   = $validated['custom_discount_rate'] ?? null;
        $rawCustomAmountInput = $validated['custom_discount_amount'] ?? null;

        $parsedCustomRate   = ($rawCustomRateInput !== null && $rawCustomRateInput !== '')
            ? round((float) $rawCustomRateInput, 4)
            : 0.0;
        $parsedCustomAmount = ($rawCustomAmountInput !== null && $rawCustomAmountInput !== '')
            ? round((float) $rawCustomAmountInput, 2)
            : 0.0;

        $isCustomDiscountType     = in_array($discountType, ['custom_percentage', 'custom_amount'], true);
        $hasNonZeroCustomValues   = $parsedCustomRate > 0.0 || $parsedCustomAmount > 0.0;
        $hasCustomDiscountPayload = $isCustomDiscountType || $hasNonZeroCustomValues;

        if ($hasCustomDiscountPayload) {
            if (! $user->hasPermission('pms.discounts.custom_override')) {
                throw ValidationException::withMessages([
                    'discount_type' => 'Unauthorized custom discount override. Ordinary cashier requests cannot apply custom discount rates or amounts without authorized override permission (pms.discounts.custom_override).',
                ]);
            }
            if (! $isCustomDiscountType) {
                throw ValidationException::withMessages([
                    'discount_type' => 'Custom discount rate or amount cannot be combined with a non-custom discount type.',
                ]);
            }
            if ($discountType === 'custom_percentage' && ($parsedCustomRate <= 0.0 || $parsedCustomRate > 100.0)) {
                throw ValidationException::withMessages([
                    'custom_discount_rate' => 'Custom discount percentage must be greater than 0% and not exceed 100%.',
                ]);
            }
            if ($discountType === 'custom_amount' && $parsedCustomAmount <= 0.0) {
                throw ValidationException::withMessages([
                    'custom_discount_amount' => 'Custom discount amount must be greater than ₱0.00.',
                ]);
            }
        }

        $resolvedAge = $validated['patient_age'] ?? null;
        if ($patient->date_of_birth) {
            $resolvedAge = $patient->date_of_birth->age;
        }

        $eligibilityContext = array_merge($validated, [
            'patient_id'  => $patient->id,
            'patient_age' => $resolvedAge,
        ]);
        if ($discountType !== 'none') {
            $this->discountService->validateEligibilityForCategory($discountType, $eligibilityContext);
        }

        $grossSubtotalCheck = round((float) collect($resolvedLines)->sum('line_subtotal'), 2);
        if ($discountType === 'custom_amount' && $parsedCustomAmount > $grossSubtotalCheck) {
            throw ValidationException::withMessages([
                'custom_discount_amount' => sprintf(
                    'Custom discount amount (₱%s) cannot exceed the transaction subtotal (₱%s).',
                    number_format($parsedCustomAmount, 2),
                    number_format($grossSubtotalCheck, 2)
                ),
            ]);
        }

        $breakdown = $this->discountService->calculateTransactionTotals(
            $resolvedLines,
            $discountType,
            array_merge($eligibilityContext, [
                'custom_discount_rate'   => ($discountType === 'custom_percentage' && $parsedCustomRate > 0.0) ? $parsedCustomRate : null,
                'custom_discount_amount' => ($discountType === 'custom_amount' && $parsedCustomAmount > 0.0) ? $parsedCustomAmount : null,
            ])
        );

        $chargeStatus  = $validated['charge_status'];
        $paymentMethod = 'Hospital Billing';
        $paymentStatus = PharmacyPosTransaction::PAY_UNPAID;
        $isFinalized   = ($chargeStatus === 'Posted to Patient Account');

        $dispensingSnapshot = $validated['dispensing_status'] ?? null;
        if (! $dispensingSnapshot && $prescription && $prescription->status === 'Dispensed') {
            $dispensingSnapshot = 'Dispensed';
        }

        $admId     = $admissionContext['admission_id'];
        $admNo     = ($validated['admission_no'] ?? null) ?: ($admissionContext['admission_no'] ?: ('ADM-' . date('Y') . '-' . str_pad((string) $patient->id, 4, '0', STR_PAD_LEFT)));
        $wardParts = array_filter([$patient->ward, $patient->bed_number]);
        $wardRoom  = ($validated['ward_room'] ?? null) ?: ($admissionContext['ward_room'] ?: (! empty($wardParts) ? implode(' / ', $wardParts) : 'Inpatient General Ward'));

        $transaction = DB::transaction(function () use (
            $validated,
            $patient,
            $prescription,
            $user,
            $breakdown,
            $chargeStatus,
            $paymentStatus,
            $paymentMethod,
            $isFinalized,
            $dispensingSnapshot,
            $admId,
            $admNo,
            $wardRoom,
            $idempotencyKey,
            $resolvedLines
        ) {
            $seq = PharmacyPosTransaction::count() + 1;
            do {
                $txnNo = 'INP-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyPosTransaction::where('transaction_no', $txnNo)->exists());

            $usePersistentBatches = ($this->stockProvider instanceof DatabaseMedicationStockProvider)
                && Schema::hasTable('pharmacy_inventory_batches')
                && PharmacyInventoryBatch::count() > 0;

            $deductionResults = [];
            if ($dispensingSnapshot !== 'Pending Dispensing') {
                foreach ($resolvedLines as $idx => $line) {
                    $dispQty  = (int) $line['quantity'];
                    $rxItemId = ! empty($line['prescription_item_id']) ? (int) $line['prescription_item_id'] : null;

                    $netPhysicalQty = $this->dispensingLedger->resolveNetPhysicalDeduction(
                        $rxItemId,
                        $prescription?->id,
                        $line['medication_name'],
                        $dispQty,
                        'pos_or_inpatient_charge'
                    );

                    if ($usePersistentBatches) {
                        $deductionResults[$idx] = $this->stockProvider->lockAndDeductStock(
                            codeOrName: $line['medicine_code'] ?: $line['medication_name'],
                            quantityToDeduct: $netPhysicalQty,
                            movementType: PharmacyStockMovement::TYPE_POS_DISPENSING,
                            referenceType: PharmacyPosTransaction::class,
                            referenceId: null,
                            referenceNo: $txnNo,
                            performedBy: $user->id,
                            reason: "Inpatient Medication Charge [{$txnNo}] ({$chargeStatus})."
                        );
                    }
                }
            }

            $txn = PharmacyPosTransaction::create([
                'transaction_no'             => $txnNo,
                'sale_type'                  => $prescription ? 'prescription' : 'walk_in',
                'patient_type'               => 'Inpatient',
                'prescription_id'            => $prescription?->id,
                'patient_id'                 => $patient->id,
                'patient_admission_id'       => $admId,
                'admission_no'               => $admNo,
                'ward_room'                  => $wardRoom,
                'admission_status_snapshot'  => 'Admitted',
                'customer_name'              => $patient->full_name,
                'pharmacist_id'              => $user->id,
                'terminal_id'                => 'PMS-INP-01',
                'store_code'                 => 'DTCS-PHARM-MAIN',
                'subtotal'                   => $breakdown['gross_amount'],
                'discount_type'              => $breakdown['discount_type'],
                'discount_rate'              => $breakdown['discount_rate'],
                'discount_amount'            => $breakdown['discount_amount'],
                'discount_reference'         => $validated['discount_reference'] ?? null,
                'discount_authorized_by'     => $breakdown['discount_type'] !== 'none' ? $user->id : null,
                'discount_approval_status'   => 'Approved',
                'vatable_sales'              => $breakdown['vatable_sales'],
                'vat_exempt_sales'           => $breakdown['vat_exempt_sales'],
                'vat_rate'                   => $breakdown['vat_rate'],
                'vat_amount'                 => $breakdown['vat_amount'],
                'grand_total'                => $breakdown['net_amount'],
                'payment_method'             => $paymentMethod,
                'amount_tendered'            => 0.00,
                'change_amount'              => 0.00,
                'payment_status'             => $paymentStatus,
                'charge_status'              => $chargeStatus,
                'receipt_type'               => 'INPATIENT CHARGE',
                'dispensing_status_snapshot' => $dispensingSnapshot,
                'status'                     => PharmacyPosTransaction::STATUS_COMPLETED,
                'is_finalized'               => $isFinalized,
                'posted_by'                  => $chargeStatus === 'Posted to Patient Account' ? $user->id : null,
                'posted_at'                  => $chargeStatus === 'Posted to Patient Account' ? now() : null,
                'idempotency_key'            => $idempotencyKey,
                'notes'                      => $validated['notes'] ?? 'Inpatient pharmacy medication charge pending external hospital account reconciliation.',
                'transacted_at'              => now(),
            ]);

            foreach ($resolvedLines as $idx => $line) {
                if (isset($deductionResults[$idx])) {
                    $line['lot_number']  = $deductionResults[$idx]['primary_lot'] ?: $line['lot_number'];
                    $line['expiry_date'] = $deductionResults[$idx]['primary_expiry'] ?: $line['expiry_date'];
                }

                PharmacyPosTransactionItem::create(array_merge($line, [
                    'pharmacy_pos_transaction_id' => $txn->id,
                ]));

                if (! empty($deductionResults[$idx]['movements'])) {
                    foreach ($deductionResults[$idx]['movements'] as $mov) {
                        $mov->update(['reference_id' => $txn->id]);
                    }
                }
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Inpatient Medication Charge Recorded',
                'module'        => 'Pharmacy',
                'description'   => sprintf(
                    'Inpatient Medication Charge [%s] recorded for %s (%s) — Net: ₱%s, Charge Status: %s, Payment Status: %s.',
                    $txn->transaction_no,
                    $patient->full_name,
                    $admNo,
                    number_format((float) $txn->grand_total, 2),
                    $chargeStatus,
                    $paymentStatus
                ),
                'loggable_type' => PharmacyPosTransaction::class,
                'loggable_id'   => $txn->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $txn;
        });

        if (in_array($chargeStatus, ['Pending Charge', 'Posted to Patient Account', 'Unpaid'], true)) {
            $this->billingForwardingService->forwardTransaction($transaction, $user->id);
        }

        return redirect()->route('pharmacy.transactions.inpatient')
            ->with('success', "Inpatient Medication Charge {$transaction->transaction_no} ({$chargeStatus}) recorded successfully.");
    }

    /**
     * Transition the charge classification of an Inpatient Medication Transaction.
     * Separates financial charge reversal from medication dispensing cancellation and physical stock return.
     */
    public function updateChargeStatus(Request $request, PharmacyPosTransaction $transaction): RedirectResponse
    {
        $user = $this->authorizeAccess();
        abort_if(! $user->hasPermission('pms.charges.manage'), 403, 'You do not have permission to modify inpatient medication charges.');
        abort_if($transaction->resolved_patient_type !== 'Inpatient', 404);

        $validated = $request->validate([
            'charge_status'            => 'required|in:Pending Charge,Posted to Patient Account,Paid,Partially Paid,Unpaid,Cancelled / Reversed',
            'reason'                   => 'nullable|string|max:500',
            'physical_return_verified' => 'nullable|boolean',
            'return_quantity'          => 'nullable|integer|min:1',
        ]);

        $newChargeStatus  = $validated['charge_status'];
        $prevChargeStatus = $transaction->resolved_charge_status;

        // 1. Prevent cancelling or modifying an already cancelled/voided/refunded charge (prevents duplicate stock restoration)
        if (
            in_array($transaction->status, [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED], true)
            || $prevChargeStatus === PharmacyPosTransaction::CHARGE_CANCELLED
        ) {
            return back()
                ->withErrors(['charge_status' => "Transaction [{$transaction->transaction_no}] is already {$prevChargeStatus} and cannot be modified or cancelled again."])
                ->with('error', "Transaction [{$transaction->transaction_no}] is already {$prevChargeStatus} and cannot be modified.");
        }

        // 2. Require reason when cancelling/reversing
        if ($newChargeStatus === PharmacyPosTransaction::CHARGE_CANCELLED && empty(trim((string) ($validated['reason'] ?? '')))) {
            return back()->withErrors(['reason' => 'A valid reason is required when cancelling or reversing an inpatient medication charge.']);
        }

        // 3. Prevent duplicate Paid transitions
        if (
            $newChargeStatus === PharmacyPosTransaction::CHARGE_PAID
            && ($prevChargeStatus === PharmacyPosTransaction::CHARGE_PAID || $transaction->resolved_payment_status === PharmacyPosTransaction::PAY_PAID)
        ) {
            return back()
                ->withErrors(['charge_status' => "Transaction [{$transaction->transaction_no}] is already marked as Paid. Duplicate payment updates are not permitted."])
                ->with('error', "Transaction [{$transaction->transaction_no}] is already marked as Paid.");
        }

        // 4. Prevent downgrading a finalized/posted/paid charge back to Pending Charge or Unpaid
        if (
            ($transaction->is_finalized || in_array($prevChargeStatus, [PharmacyPosTransaction::CHARGE_POSTED, PharmacyPosTransaction::CHARGE_PAID], true))
            && in_array($newChargeStatus, [PharmacyPosTransaction::CHARGE_PENDING, PharmacyPosTransaction::CHARGE_UNPAID], true)
        ) {
            return back()
                ->withErrors(['charge_status' => "Finalized inpatient transaction [{$transaction->transaction_no}] ({$prevChargeStatus}) cannot be downgraded to [{$newChargeStatus}]."])
                ->with('error', "Finalized inpatient transaction [{$transaction->transaction_no}] cannot be downgraded.");
        }

        DB::transaction(function () use ($transaction, $user, $newChargeStatus, $prevChargeStatus, $validated) {
            $lockedTxn = PharmacyPosTransaction::with(['items.prescriptionItem.dispensingRecords', 'prescription'])
                ->where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $isCancelled = ($newChargeStatus === PharmacyPosTransaction::CHARGE_CANCELLED);
            $isFinalized = in_array($newChargeStatus, [
                PharmacyPosTransaction::CHARGE_POSTED,
                PharmacyPosTransaction::CHARGE_PAID,
                PharmacyPosTransaction::CHARGE_CANCELLED,
            ], true);

            // Keep payment_status separate from charge_status:
            // Posting an inpatient charge ('Posted to Patient Account') does NOT mean it is Paid ('Unpaid').
            $newPaymentStatus = match ($newChargeStatus) {
                PharmacyPosTransaction::CHARGE_PAID      => PharmacyPosTransaction::PAY_PAID,
                PharmacyPosTransaction::CHARGE_PARTIAL   => PharmacyPosTransaction::PAY_PARTIALLY_PAID,
                PharmacyPosTransaction::CHARGE_CANCELLED => PharmacyPosTransaction::STATUS_VOIDED,
                default                                  => PharmacyPosTransaction::PAY_UNPAID,
            };

            $updateData = [
                'charge_status'  => $newChargeStatus,
                'payment_status' => $newPaymentStatus,
                'is_finalized'   => $isFinalized,
            ];

            if ($newChargeStatus === PharmacyPosTransaction::CHARGE_POSTED && ! $lockedTxn->posted_at) {
                $updateData['posted_by'] = $user->id;
                $updateData['posted_at'] = now();
            }

            if ($isCancelled) {
                // Determine physical dispensing / stock state BEFORE updating status to Voided
                $wasBillingOnlyNoDeduction = ($lockedTxn->dispensing_status_snapshot === 'Pending Dispensing');
                $hasDispensingRecords = $lockedTxn->items->contains(function ($item) {
                    return $item->prescriptionItem && $item->prescriptionItem->dispensingRecords->isNotEmpty();
                });
                $wasAlreadyDispensed = ($lockedTxn->dispensing_status_snapshot === 'Dispensed')
                    || ($lockedTxn->prescription && $lockedTxn->prescription->status === 'Dispensed')
                    || $hasDispensingRecords;

                $physicalReturnVerified = filter_var($validated['physical_return_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $updateData['status']      = PharmacyPosTransaction::STATUS_VOIDED;
                $updateData['voided_by']   = $user->id;
                $updateData['voided_at']   = now();
                $updateData['void_reason'] = $validated['reason'] ?? 'Inpatient charge reversed by authorized pharmacist.';

                if ($wasBillingOnlyNoDeduction && ! $wasAlreadyDispensed) {
                    // Scenario 4: Inpatient charge cancelled before dispensing (no stock deduction occurred -> no stock restoration)
                    $updateData['dispensing_status_snapshot'] = 'Pending Dispensing';
                } elseif ($wasAlreadyDispensed) {
                    // Scenario 5: Inpatient charge cancelled AFTER dispensing -> Do NOT restore physical stock automatically!
                    // Keep snapshot as 'Dispensed' so applyLiveDeductions() preserves the physical deduction.
                    $updateData['dispensing_status_snapshot'] = 'Dispensed';

                    // Only restore physical stock if an explicit, verified Physical Medication Return was authorized
                    if ($physicalReturnVerified && method_exists($this->stockProvider, 'recordStockAdjustment')) {
                        foreach ($lockedTxn->items as $item) {
                            $retQty = isset($validated['return_quantity'])
                                ? min((int) $item->quantity, max(1, (int) $validated['return_quantity']))
                                : (int) $item->quantity;

                            $this->stockProvider->recordStockAdjustment(
                                $item->medication_name,
                                $retQty,
                                'Physical Medication Return',
                                $item->medicine_code,
                                $item->lot_number,
                                $item->expiry_date ? $item->expiry_date->format('Y-m-d') : null,
                                "Verified physical medication return for cancelled inpatient charge [{$lockedTxn->transaction_no}]: " . ($validated['reason'] ?? ''),
                                $user->id
                            );
                        }
                    }
                } else {
                    // Scenario 6 & 8: Charge cancelled after a charge-specific deduction (not dispensed via DispensingRecord).
                    // Restore only that charge-specific deduction and record the stock movement history in pharmacy_stock_movements & pharmacy_stock_adjustments.
                    $updateData['dispensing_status_snapshot'] = 'Cancelled / Reversed';

                    if (
                        $this->stockProvider instanceof DatabaseMedicationStockProvider
                        && Schema::hasTable('pharmacy_inventory_batches')
                        && PharmacyInventoryBatch::count() > 0
                    ) {
                        foreach ($lockedTxn->items as $item) {
                            $this->stockProvider->restoreBatchStock(
                                codeOrName: $item->medicine_code ?: $item->medication_name,
                                quantityToRestore: (int) $item->quantity,
                                adjustmentType: 'Charge Cancellation Restoration',
                                lotNumber: $item->lot_number,
                                referenceNo: $lockedTxn->transaction_no,
                                performedBy: $user->id,
                                reason: "Charge-specific stock deduction restored on cancellation of [{$lockedTxn->transaction_no}]: " . ($validated['reason'] ?? '')
                            );
                        }
                    } elseif (method_exists($this->stockProvider, 'recordStockAdjustment')) {
                        $catalogBeforeCancel = collect($this->stockProvider->getAllMedicationStock());
                        foreach ($lockedTxn->items as $item) {
                            $currStock = $catalogBeforeCancel->first(function (MedicationStockData $s) use ($item) {
                                return (! empty($item->medicine_code) && strcasecmp($s->code, $item->medicine_code) === 0)
                                    || strcasecmp($s->medicationName, $item->medication_name) === 0;
                            });
                            $prevQty = $currStock ? $currStock->availableQuantity : 0;
                            $delta   = (int) $item->quantity;

                            $seq = \App\Models\PharmacyStockAdjustment::count() + 1;
                            do {
                                $adjNo = 'ADJ-' . date('Ym') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                                $seq++;
                            } while (\App\Models\PharmacyStockAdjustment::where('adjustment_no', $adjNo)->exists());

                            \App\Models\PharmacyStockAdjustment::create([
                                'adjustment_no'     => $adjNo,
                                'medicine_code'     => $item->medicine_code ?: 'MED',
                                'medication_name'   => $item->medication_name,
                                'lot_number'        => $item->lot_number,
                                'expiry_date'       => $item->expiry_date,
                                'adjustment_type'   => 'Charge Cancellation Restoration',
                                'quantity_delta'    => $delta,
                                'previous_quantity' => $prevQty,
                                'new_quantity'      => $prevQty + $delta,
                                'reason'            => "Charge-specific stock deduction restored on cancellation of [{$lockedTxn->transaction_no}]: " . ($validated['reason'] ?? ''),
                                'adjusted_by'       => $user->id,
                                'adjusted_at'       => now(),
                            ]);
                        }
                    }
                }
            } elseif (! empty($validated['reason'])) {
                $updateData['notes'] = trim(($lockedTxn->notes ? $lockedTxn->notes . ' | ' : '') . $validated['reason']);
            }

            $lockedTxn->update($updateData);

            // Phase 5 (F-05): Cancel or initiate credit reversal on associated Inpatient Billing Forwarding record
            if ($isCancelled) {
                $this->billingForwardingService->cancelOrReverseForwarding(
                    $lockedTxn,
                    $user->id,
                    $validated['reason'] ?? 'Inpatient charge reversed by authorized pharmacist.'
                );
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => 'Inpatient Charge Status Updated',
                'module'        => 'Pharmacy',
                'description'   => sprintf(
                    'Inpatient transaction [%s] charge status changed from [%s] to [%s] (Payment Status: %s).%s',
                    $lockedTxn->transaction_no,
                    $prevChargeStatus,
                    $newChargeStatus,
                    $newPaymentStatus,
                    ! empty($validated['reason']) ? ' Reason: ' . $validated['reason'] : ''
                ),
                'loggable_type' => PharmacyPosTransaction::class,
                'loggable_id'   => $lockedTxn->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        });

        return back()->with('success', "Inpatient charge {$transaction->transaction_no} updated to [{$newChargeStatus}].");
    }
}
