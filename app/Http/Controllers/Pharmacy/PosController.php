<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DispensingRecord;
use App\Models\FinancialRule;
use App\Models\Patient;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyCategory;
use App\Models\PharmacyPosRefund;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyPosTransactionItem;
use App\Models\PharmacyProduct;
use App\Models\PharmacyStockAdjustment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\DatabaseMedicationStockProvider;
use App\Services\Pharmacy\DTOs\MedicationStockData;
use App\Services\Pharmacy\InpatientBillingForwardingService;
use App\Services\Pharmacy\PharmacyDiscountService;
use App\Services\Pharmacy\PrescriptionDispensingLedgerService;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyStockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * PosController — Pharmacist-integrated Point of Sale (POS) controller.
 * Enforces Inpatient vs. Outpatient POS decision logic based on real-time
 * patient admission status, prescription verification, statutory discount
 * eligibility, atomic inventory deduction, and inpatient billing forwarding.
 */
class PosController extends Controller
{
    public const CATEGORIES = [
        'All Items',
        'Default',
        'Best Seller',
        'Others / Special',
        'Vitamins & Supplements',
        'Gastro / Stomach',
        'Allergy',
        'Cough & Cold',
    ];

    public const DISCOUNT_RATES = [
        'none'              => 0.0000,
        'senior'            => 0.2000,
        'senior_citizen'    => 0.2000,
        'senior_5'          => 0.0500,
        'pwd'               => 0.2000,
        'pwd_5'             => 0.0500,
        'athlete'           => 0.2000,
        'national_athlete'  => 0.2000,
        'solo_parent'       => 0.1000,
        'employee'          => 0.1000,
        'promotional'       => 0.0500,
        'custom_percentage' => 0.0500,
        'custom_amount'     => 0.0000,
    ];

    public function __construct(
        protected MedicationStockProviderInterface $stockProvider,
        protected PharmacyDiscountService $discountService,
        protected InpatientBillingForwardingService $billingForwardingService,
        protected PrescriptionDispensingLedgerService $dispensingLedger
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user || ! $user->hasRole('pharmacist'), 403, 'Only authorized pharmacists can access the Pharmacy POS.');

        $rawStock = $this->stockProvider->getAllMedicationStock();
        $todayTs  = strtotime(date('Y-m-d'));
        $expiringThresholdTs = strtotime(date('Y-m-d', strtotime('+90 days')));

        $catalog = collect($rawStock)->map(function (MedicationStockData $item, int $idx) use ($todayTs, $expiringThresholdTs) {
            $qty = (int) $item->availableQuantity;
            $expTs = ! empty($item->expiryDate) ? strtotime($item->expiryDate) : null;
            $isExpired = $qty > 0 && (! $expTs || $expTs <= $todayTs);
            $isExpiringSoon = $qty > 0 && ! $isExpired && $expTs !== null && $expTs <= $expiringThresholdTs;

            if ($isExpired) {
                $stockKey   = 'expired';
                $stockLabel = 'Expired';
                $canSell    = false;
            } elseif ($qty <= 0 || ! $item->isAvailable) {
                $stockKey   = 'out';
                $stockLabel = 'Out of Stock';
                $canSell    = false;
            } elseif ($qty <= $item->reorderLevel) {
                $stockKey   = 'low';
                $stockLabel = 'Low Stock';
                $canSell    = true;
            } else {
                $stockKey   = 'in_stock';
                $stockLabel = 'In Stock';
                $canSell    = true;
            }

            $code = $item->code ?: ('MED-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT));

            return [
                'product_id'            => $item->productId,
                'code'                  => $code,
                'barcode'               => $item->barcode ?: ('4800016000' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)),
                'medication_name'       => $item->medicationName,
                'generic_name'          => $item->genericName ?: $item->medicationName,
                'brand_name'            => $item->brandName ?: 'Generic',
                'category'              => $item->category ?: 'Default',
                'strength'              => $item->strength ?: 'Standard',
                'dosage_form'           => $item->dosageForm ?: 'Tablet',
                'unit'                  => $item->unit ?: 'unit',
                'unit_price'            => round((float) $item->unitPrice, 2),
                'available_quantity'    => $qty,
                'reorder_level'         => $item->reorderLevel ?: 20,
                'lot_number'            => $item->lotNumber,
                'expiry_date'           => $item->expiryDate,
                'stock_status_key'      => $stockKey,
                'stock_status_label'    => $stockLabel,
                'is_expiring_soon'      => $isExpiringSoon,
                'is_expired'            => $isExpired,
                'can_sell'              => $canSell,
                'requires_prescription' => (bool) $item->requiresPrescription,
                'is_discount_eligible'  => (bool) $item->isDiscountEligible,
            ];
        })->values();

        // Filter catalog when server-side query params are passed
        $selectedCategory = $request->input('category', 'All Items');
        $searchQuery      = trim((string) $request->input('search', ''));

        $filteredCatalog = $catalog->filter(function (array $med) use ($selectedCategory, $searchQuery) {
            if ($selectedCategory && $selectedCategory !== 'All Items' && strcasecmp($med['category'], $selectedCategory) !== 0) {
                return false;
            }
            if ($searchQuery !== '') {
                $haystack = strtolower(implode(' ', [
                    $med['code'],
                    $med['barcode'],
                    $med['medication_name'],
                    $med['generic_name'],
                    $med['brand_name'],
                    $med['strength'],
                    $med['dosage_form'],
                    $med['category'],
                ]));
                if (! str_contains($haystack, strtolower($searchQuery))) {
                    return false;
                }
            }
            return true;
        })->values();

        // Active prescriptions eligible for prescription-linked POS billing
        $prescriptions = Prescription::with(['patient', 'doctor', 'items.dispensingRecords'])
            ->whereIn('status', Prescription::OPERATIONAL_STATUSES)
            ->latest()
            ->take(50)
            ->get();

        $linkedPrescription = null;
        if ($rxId = $request->input('prescription_id')) {
            $linkedPrescription = Prescription::with(['patient', 'doctor', 'items.dispensingRecords.posTransaction'])->find($rxId);
        }
        $dispenseFromRx = $request->boolean('dispense')
            && $linkedPrescription !== null
            && $linkedPrescription->isPending();

        // Financial rule (VAT rate & currency)
        $activeRule = FinancialRule::where('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        $vatRate = $activeRule && (float) $activeRule->tax_rate > 0
            ? (float) $activeRule->tax_rate
            : 0.1200;

        // Recent POS transactions for the Orders & Shift modals
        $recentTransactions = PharmacyPosTransaction::with(['patient', 'prescription', 'pharmacist', 'items', 'billingForwarding'])
            ->latest('transacted_at')
            ->take(20)
            ->get();

        $todayStr = now()->toDateString();
        $shiftQuery = PharmacyPosTransaction::where('pharmacist_id', $user->id)
            ->whereDate('transacted_at', $todayStr);

        $shiftStats = [
            'completed_count' => (clone $shiftQuery)->where('status', 'Completed')->count(),
            'voided_count'    => (clone $shiftQuery)->whereIn('status', ['Voided', 'Refunded'])->count(),
            'net_sales'       => (float) (clone $shiftQuery)->where('status', 'Completed')->sum('grand_total'),
            'discounts_given' => (float) (clone $shiftQuery)->where('status', 'Completed')->sum('discount_amount'),
            'vat_collected'   => (float) (clone $shiftQuery)->where('status', 'Completed')->sum('vat_amount'),
        ];

        $patients = Patient::with(['prescriptions' => function ($q) {
                $q->where('status', Prescription::STATUS_PENDING)
                  ->with('items.dispensingRecords')
                  ->latest();
            }])
            ->orderBy('last_name')
            ->get()
            ->map(function (Patient $p) {
                $adm = $p->resolveAdmissionContext();
                $p->setAttribute('resolved_admission_status', $adm['status']);
                $p->setAttribute('resolved_admission_no', $adm['admission_no']);
                $p->setAttribute('resolved_ward_room', $adm['ward_room']);
                $p->setAttribute('is_currently_admitted', $adm['is_admitted']);
                $p->setAttribute('is_discharged_inpatient', $adm['is_discharged']);
                $p->setAttribute('has_historical_admission', $adm['has_historical_admission']);
                return $p;
            });

        // Merge canonical POS categories with active database categories and any active product categories
        $categoryList = collect(self::CATEGORIES);
        $dynamicCategories = collect();
        if (Schema::hasTable('pharmacy_categories')) {
            $dynamicCategories = $dynamicCategories->concat(
                PharmacyCategory::active()->orderBy('name')->pluck('name')
            );
        }
        $dynamicCategories = $dynamicCategories
            ->concat($catalog->pluck('category'))
            ->map(fn ($c) => trim((string) $c))
            ->filter();

        $seenCategories = $categoryList->map(fn ($c) => strtolower($c))->flip()->all();
        foreach ($dynamicCategories->sort(fn ($a, $b) => strcasecmp($a, $b)) as $dynCategory) {
            $lower = strtolower($dynCategory);
            if (! isset($seenCategories[$lower])) {
                $categoryList->push($dynCategory);
                $seenCategories[$lower] = true;
            }
        }

        $categories             = $categoryList->values()->all();
        $idempotencyKey         = (string) Str::uuid();
        $canApplyCustomDiscount = $user->hasPermission('pms.discounts.custom_override');

        return view('pharmacy.pos.index', compact(
            'catalog',
            'filteredCatalog',
            'categories',
            'selectedCategory',
            'searchQuery',
            'prescriptions',
            'linkedPrescription',
            'dispenseFromRx',
            'patients',
            'vatRate',
            'activeRule',
            'recentTransactions',
            'shiftStats',
            'idempotencyKey',
            'canApplyCustomDiscount'
        ));
    }

    /**
     * Process a POS transaction with strict Inpatient vs. Outpatient decision logic,
     * server-side pricing, VAT/discount calculation, prescription validation,
     * atomic stock deduction, and inpatient billing forwarding.
     */
    public function checkout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user || ! $user->hasRole('pharmacist'), 403, 'Only authorized pharmacists can process POS transactions.');

        // Validate discount_type explicitly so invalid discount types return a clean validation error
        $allowedDiscountTypes = array_keys(self::DISCOUNT_RATES);
        $rawDiscountInput = strtolower(trim((string) ($request->input('discount_type') ?? 'none')));
        if ($rawDiscountInput !== '' && ! in_array($rawDiscountInput, $allowedDiscountTypes, true)) {
            throw ValidationException::withMessages([
                'discount_type' => "Invalid or unauthorized discount type [{$rawDiscountInput}] selected.",
            ]);
        }

        $validated = $request->validate([
            'sale_type'                      => 'nullable|in:walk_in,prescription',
            'patient_type'                   => 'nullable|in:Outpatient,Inpatient,outpatient,inpatient',
            'prescription_id'                => 'nullable|exists:prescriptions,id',
            'patient_id'                     => 'nullable|exists:patients,id',
            'customer_name'                  => 'nullable|string|max:255',
            'patient_name'                   => 'nullable|string|max:255',
            'discount_type'                  => 'nullable|string|max:64',
            'custom_discount_rate'           => 'nullable|numeric|min:0|max:100',
            'custom_discount_amount'         => 'nullable|numeric|min:0',
            'discount_reference'             => 'nullable|string|max:128',
            'patient_id_number'              => 'nullable|string|max:128',
            'senior_id'                      => 'nullable|string|max:128',
            'pwd_id'                         => 'nullable|string|max:128',
            'id_number'                      => 'nullable|string|max:128',
            'id_expiry_date'                 => 'nullable|date',
            'document_expiry_date'           => 'nullable|date',
            'is_valid_document'              => 'nullable|boolean',
            'for_exclusive_beneficiary_use'  => 'nullable|boolean',
            'beneficiary_patient_id'         => 'nullable|integer',
            'patient_age'                    => 'nullable|integer|min:0|max:130',
            'secondary_discount_type'        => 'nullable|string|max:64',
            'combine_promotional'            => 'nullable|boolean',
            'applied_discounts'              => 'nullable|array',
            'payment_method'                 => 'nullable|in:Cash,GCash,Card,Hospital Billing,Inpatient Billing',
            'amount_tendered'                => 'nullable|numeric|min:0',
            'payment_reference'              => 'nullable|string|max:128',
            'idempotency_key'                => 'nullable|string|max:128',
            'record_dispensing'              => 'nullable|boolean',
            'notes'                          => 'nullable|string|max:500',
            'items'                          => 'required|array|min:1',
            'items.*.medication_name'        => 'nullable|string|max:255',
            'items.*.medicine_code'          => 'nullable|string|max:64',
            'items.*.product_id'             => 'nullable|integer',
            'items.*.quantity'               => 'nullable|integer|min:1',
            'items.*.quantity_dispensed'     => 'nullable|integer|min:1',
            'items.*.prescription_item_id'   => 'nullable|exists:prescription_items,id',
            'items.*.is_discount_eligible'   => 'nullable|boolean',
            'items.*.is_eligible'            => 'nullable|boolean',
        ], [
            'items.required' => 'Please add at least one medicine to the POS cart before completing the transaction.',
            'items.min'      => 'Please add at least one medicine to the POS cart before completing the transaction.',
        ]);

        $rawDiscount  = $validated['discount_type'] ?? 'none';
        $discountType = $this->discountService->normalizeDiscountType($rawDiscount);

        if ($discountType !== 'none' && ! $user->hasPermission('pms.pos.discount') && ! $user->hasPermission('pms.discounts.manage')) {
            abort(403, 'You do not have permission to apply POS discounts.');
        }

        // Phase 10 (F-10): Prevent ordinary cashiers/pharmacists from bypassing statutory rules via custom discount overrides.
        // Only classify as a custom discount override when a custom discount type is explicitly selected OR a positive
        // custom rate/amount (> 0) is supplied. Zero/empty values must never trigger override authorization.
        $rawCustomRateInput   = $validated['custom_discount_rate'] ?? null;
        $rawCustomAmountInput = $validated['custom_discount_amount'] ?? null;

        $parsedCustomRate   = ($rawCustomRateInput !== null && $rawCustomRateInput !== '')
            ? round((float) $rawCustomRateInput, 4)
            : 0.0;
        $parsedCustomAmount = ($rawCustomAmountInput !== null && $rawCustomAmountInput !== '')
            ? round((float) $rawCustomAmountInput, 2)
            : 0.0;

        $isCustomDiscountType      = in_array($discountType, ['custom_percentage', 'custom_amount'], true);
        $hasNonZeroCustomValues    = $parsedCustomRate > 0.0 || $parsedCustomAmount > 0.0;
        $hasCustomDiscountPayload  = $isCustomDiscountType || $hasNonZeroCustomValues;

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
            if (empty(trim((string) ($validated['discount_reference'] ?? '')))) {
                throw ValidationException::withMessages([
                    'discount_reference' => 'An authorized hospital approval reference is required for custom discount overrides.',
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

        if (in_array($discountType, ['employee', 'promotional'], true)) {
            if (! $user->hasPermission('pms.discounts.institutional') && ! $user->hasPermission('pms.discounts.manage')) {
                throw ValidationException::withMessages([
                    'discount_type' => 'You do not have permission (pms.discounts.institutional) to apply institutional discounts.',
                ]);
            }
        }

        // Prevent duplicate submission via idempotency_key
        $idempotencyKey = $validated['idempotency_key'] ?? null;
        if ($idempotencyKey && PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
            return back()
                ->withErrors(['idempotency_key' => 'Duplicate submission detected. This transaction has already been processed.'])
                ->with('error', 'Duplicate payment submission detected. This transaction has already been processed.');
        }

        // 1. Resolve Prescription (if prescription sale or prescription_id provided)
        $hasRxItemInPayload = collect($validated['items'] ?? [])->contains(fn ($it) => ! empty($it['prescription_item_id']));
        $explicitSaleType   = $validated['sale_type'] ?? null;
        $recordDispensing   = filter_var($validated['record_dispensing'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ((! empty($validated['prescription_id']) || $hasRxItemInPayload) && $explicitSaleType === 'walk_in') {
            return back()
                ->withErrors(['sale_type' => 'Prescription-linked transactions cannot be converted into Walk-in Sales.'])
                ->with('error', 'Prescription-linked transactions cannot be converted into Walk-in Sales.')
                ->withInput();
        }

        $saleType     = (! empty($validated['prescription_id']) || $hasRxItemInPayload)
            ? 'prescription'
            : ($explicitSaleType ?? 'walk_in');
        $prescription = null;
        $patientId    = $validated['patient_id'] ?? null;

        if (empty($validated['prescription_id']) && $hasRxItemInPayload) {
            $firstRxItemId = collect($validated['items'] ?? [])->pluck('prescription_item_id')->filter()->first();
            $firstRxItem   = $firstRxItemId ? PrescriptionItem::find($firstRxItemId) : null;
            if ($firstRxItem) {
                $validated['prescription_id'] = $firstRxItem->prescription_id;
            }
        }

        if (! empty($validated['prescription_id'])) {
            $prescription = Prescription::with(['patient', 'items.dispensingRecords'])->findOrFail($validated['prescription_id']);

            if ($prescription->isException()) {
                return back()
                    ->withErrors(['prescription_id' => "Prescription [{$prescription->prescription_no}] is {$prescription->status} and cannot be dispensed or billed in POS."])
                    ->with('error', "Prescription [{$prescription->prescription_no}] is {$prescription->status} and cannot be billed in POS.")
                    ->withInput();
            }

            if ($prescription->isOnDispensingHold()) {
                $holdMsg = "Dispensing for prescription [{$prescription->prescription_no}] is currently on pharmacy safety hold"
                    . ($prescription->dispensing_hold_reason ? " ({$prescription->dispensing_hold_reason})" : '')
                    . '. Release the hold before dispensing.';
                return back()
                    ->withErrors(['prescription_id' => $holdMsg])
                    ->with('error', $holdMsg)
                    ->withInput();
            }

            if ($recordDispensing) {
                abort_if(! $user->hasPermission('pms.dispense'), 403, 'You do not have permission to dispense prescription medications.');
                if (! $prescription->isPending()) {
                    return back()
                        ->withErrors(['prescription_id' => "Prescription [{$prescription->prescription_no}] is already {$prescription->status} and cannot be dispensed again."])
                        ->with('error', "Prescription [{$prescription->prescription_no}] has already been fully dispensed.")
                        ->withInput();
                }
            }

            if ($patientId && (int) $patientId !== (int) $prescription->patient_id) {
                return back()
                    ->withErrors(['prescription_id' => 'The selected prescription does not belong to the selected patient.'])
                    ->with('error', 'The selected prescription does not belong to the selected patient.')
                    ->withInput();
            }

            $patientId = $prescription->patient_id;
        }

        // 2. Authoritative Patient & Latest Admission Status Decision Logic (Never trust cached/manual status)
        $requestedPatientType = ! empty($validated['patient_type'])
            ? ucfirst(strtolower($validated['patient_type']))
            : null;

        if ($requestedPatientType === 'Inpatient' && empty($patientId)) {
            return back()
                ->withErrors(['patient_id' => 'Please select an existing patient record for an Inpatient transaction.'])
                ->with('error', 'Please select an existing patient record for an Inpatient transaction.')
                ->withInput();
        }

        $patient                 = null;
        $isActiveInpatient       = false;
        $isDischargedInpatient   = false;
        $admissionId             = null;
        $admissionNo             = null;
        $wardRoom                = null;
        $admissionStatusSnapshot = 'Outpatient';
        $resolvedPatientType     = 'Outpatient';
        $customerName            = trim((string) ($validated['customer_name'] ?? $validated['patient_name'] ?? ''));

        if ($patientId) {
            // Query fresh patient and latest admission record from database
            $patient = Patient::query()->findOrFail($patientId);
            $admissionContext = $patient->resolveAdmissionContext();

            if ($customerName === '' || strcasecmp($customerName, 'Walk-In Customer') === 0) {
                $customerName = $patient->full_name;
            }

            if ($admissionContext['is_admitted']) {
                // Active Inpatient: currently ADMITTED per latest admission record
                $isActiveInpatient       = true;
                $resolvedPatientType     = 'Inpatient';
                $admissionStatusSnapshot = 'Admitted';
                $admissionId             = $admissionContext['admission_id'];
                $admissionNo             = $admissionContext['admission_no'];
                $wardRoom                = $admissionContext['ward_room'];
            } elseif ($admissionContext['is_discharged']) {
                // Discharged Inpatient: has historical admission record but is currently DISCHARGED
                // Must be treated as a direct-payment customer for new pharmacy purchases!
                $isDischargedInpatient   = true;
                $resolvedPatientType     = 'Outpatient';
                $admissionStatusSnapshot = 'Discharged';
                $admissionId             = null;
                $admissionNo             = null;
                $wardRoom                = 'Discharged (Direct Payment)';
            } else {
                // Ordinary Outpatient record
                if ($requestedPatientType === 'Inpatient') {
                    return back()
                        ->withErrors(['patient_id' => "Patient [{$patient->full_name}] has no active admission record and cannot be processed as an active inpatient."])
                        ->with('error', "Patient [{$patient->full_name}] is not currently admitted.")
                        ->withInput();
                }
                $resolvedPatientType     = 'Outpatient';
                $admissionStatusSnapshot = 'Outpatient';
            }
        } else {
            if ($customerName === '') {
                $customerName = 'Walk-In Customer';
            }
        }

        // 3. Validate Payment Method vs. Admission Status Decision Logic
        $submittedPaymentMethod = $validated['payment_method'] ?? null;

        if ($isActiveInpatient) {
            // Active Inpatient: NO cash collection, NO card collection, NO payment processing in PMS!
            if (in_array($submittedPaymentMethod, ['Cash', 'Card', 'GCash'], true)) {
                return back()
                    ->withErrors(['payment_method' => 'Active inpatient transactions cannot collect cash or card payment in PMS. Charges must be forwarded to Inpatient Billing.'])
                    ->with('error', 'Active inpatient transactions cannot collect cash or card payment in PMS.')
                    ->withInput();
            }

            $paymentMethod           = 'Hospital Billing';
            $paymentStatus           = PharmacyPosTransaction::PAY_UNPAID;
            $chargeStatus            = PharmacyPosTransaction::CHARGE_PENDING;
            $billingForwardingStatus = PharmacyBillingForwarding::STATUS_PENDING;
            $receiptType             = 'INPATIENT CHARGE';
            $isFinalized             = false;
        } else {
            // Outpatient or Discharged Inpatient: MUST pay directly (Cash / Card / GCash), never Hospital Billing
            if (in_array($submittedPaymentMethod, ['Hospital Billing', 'Inpatient Billing'], true)) {
                $msg = $isDischargedInpatient
                    ? 'Discharged inpatients must pay directly (Cash or Card) for new pharmacy purchases and cannot be forwarded to Inpatient Billing.'
                    : 'Outpatient purchases cannot be charged to Hospital Billing. Please select Cash or Card payment.';

                return back()
                    ->withErrors(['payment_method' => $msg])
                    ->with('error', $msg)
                    ->withInput();
            }

            $paymentMethod           = $submittedPaymentMethod ?: 'Cash';
            $paymentStatus           = PharmacyPosTransaction::PAY_PAID;
            $chargeStatus            = PharmacyPosTransaction::CHARGE_PAID;
            $billingForwardingStatus = 'Not Applicable';
            $receiptType             = 'PAID RECEIPT';
            $isFinalized             = true;
        }

        // 4. Validate Statutory Discount Requirements (Senior Citizen / PWD require patient info & valid ID)
        $discountReference = trim((string) (
            $validated['discount_reference']
            ?? $validated['patient_id_number']
            ?? $validated['senior_id']
            ?? $validated['pwd_id']
            ?? $validated['id_number']
            ?? ''
        ));

        $hasNamedPatientInfo = ($patient !== null)
            || ($customerName !== '' && strcasecmp($customerName, 'Walk-In Customer') !== 0);

        if (in_array($discountType, ['senior_citizen', 'senior_5', 'pwd', 'pwd_5'], true)) {
            $discountErrors = [];
            if (! $hasNamedPatientInfo) {
                $discountErrors['customer_name'] = 'Patient information (full name or registered patient record) is required when applying a Senior Citizen or PWD discount.';
            }

            if ($discountReference === '' || strlen($discountReference) < 3) {
                $discountErrors['discount_reference'] = 'A valid Senior Citizen or PWD identification number is required.';
            }

            if (! empty($discountErrors)) {
                throw ValidationException::withMessages($discountErrors);
            }

            // Phase 10 (F-10): When a registered patient is selected, ALWAYS derive age from stored date_of_birth
            // (never allow a browser-submitted patient_age to override the patient's stored date_of_birth).
            $resolvedAge = $validated['patient_age'] ?? null;
            if ($patient && $patient->date_of_birth) {
                $resolvedAge = $patient->date_of_birth->age;
            }

            $eligibilityContext = array_merge($validated, [
                'discount_reference' => $discountReference,
                'patient_id'         => $patient?->id,
                'patient_age'        => $resolvedAge,
            ]);

            $this->discountService->validateEligibilityForCategory($discountType, $eligibilityContext);
        } elseif ($discountType !== 'none') {
            $eligibilityContext = array_merge($validated, [
                'discount_reference' => $discountReference !== '' ? $discountReference : 'INST-DISC-REF',
                'patient_id'         => $patient?->id,
            ]);
            $this->discountService->validateEligibilityForCategory($discountType, $eligibilityContext);
        }

        // 5. Validate Products, Prescription Requirements, Remaining Authorized Quantities & Stock Availability
        $stockCatalog      = collect($this->stockProvider->getAllMedicationStock());
        $todayTs           = strtotime(date('Y-m-d'));
        $resolvedLines     = [];
        $cartQtyByCode     = [];
        $cartQtyByRxItemId = [];

        foreach ($validated['items'] as $idx => $cartItem) {
            $reqName   = trim((string) ($cartItem['medication_name'] ?? ''));
            $reqCode   = trim((string) ($cartItem['medicine_code'] ?? ''));
            $reqProdId = isset($cartItem['product_id']) ? (int) $cartItem['product_id'] : null;
            $rxItemId  = isset($cartItem['prescription_item_id']) ? (int) $cartItem['prescription_item_id'] : null;

            // Use actual quantity dispensed if provided, otherwise requested quantity
            $reqQty = isset($cartItem['quantity_dispensed'])
                ? (int) $cartItem['quantity_dispensed']
                : (int) ($cartItem['quantity'] ?? 0);

            if ($reqQty < 1) {
                return back()
                    ->withErrors(["items.{$idx}.quantity" => 'Dispensed quantity must be at least 1.'])
                    ->with('error', 'Dispensed quantity must be at least 1.')
                    ->withInput();
            }

            // Resolve from prescription item if medication_name was omitted
            if ($reqName === '' && $rxItemId) {
                $rxItemLookup = PrescriptionItem::find($rxItemId);
                if ($rxItemLookup) {
                    $reqName = $rxItemLookup->medication_name;
                }
            }

            /** @var MedicationStockData|null $matchedStock */
            $matchedStock = null;
            if ($reqCode !== '') {
                $matchedStock = $stockCatalog->first(fn (MedicationStockData $s) => strcasecmp($s->code, $reqCode) === 0);
            }
            if (! $matchedStock && $reqProdId) {
                $matchedStock = $stockCatalog->first(fn (MedicationStockData $s) => (int) $s->productId === $reqProdId);
            }
            if (! $matchedStock && $reqName !== '') {
                $matchedStock = $stockCatalog->first(function (MedicationStockData $s) use ($reqName) {
                    return strcasecmp($s->medicationName, $reqName) === 0
                        || (! empty($s->code) && strcasecmp($s->code, $reqName) === 0)
                        || (! empty($s->genericName) && strcasecmp($s->genericName, $reqName) === 0)
                        || stripos($s->medicationName, $reqName) !== false;
                });
            }

            if (! $matchedStock) {
                return back()
                    ->withErrors(['items' => "Medicine [{$reqName}] is not found in the active pharmacy catalog."])
                    ->with('error', "Medicine [{$reqName}] is not found in the active pharmacy catalog.")
                    ->withInput();
            }

            if (! $matchedStock->isAvailable || $matchedStock->availableQuantity <= 0) {
                return back()
                    ->withErrors(['items' => "Medicine [{$matchedStock->medicationName}] is currently Out of Stock."])
                    ->with('error', "Medicine [{$matchedStock->medicationName}] is currently Out of Stock.")
                    ->withInput();
            }

            $expTs = ! empty($matchedStock->expiryDate) ? strtotime($matchedStock->expiryDate) : null;
            if (! $expTs || $expTs <= $todayTs || ! $matchedStock->isUnexpired()) {
                return back()
                    ->withErrors(['items' => "Medicine [{$matchedStock->medicationName}] batch ({$matchedStock->lotNumber}) is expired and cannot be sold."])
                    ->with('error', "Medicine [{$matchedStock->medicationName}] batch ({$matchedStock->lotNumber}) is expired and cannot be sold.")
                    ->withInput();
            }

            // Sum duplicate cart lines for the same medicine code before checking available stock
            $normCode = strtolower($matchedStock->code ?: $matchedStock->medicationName);
            $cartQtyByCode[$normCode] = ($cartQtyByCode[$normCode] ?? 0) + $reqQty;

            if ($cartQtyByCode[$normCode] > $matchedStock->availableQuantity) {
                return back()
                    ->withErrors(['items' => "Requested quantity ({$cartQtyByCode[$normCode]}) for [{$matchedStock->medicationName}] exceeds available stock ({$matchedStock->availableQuantity})."])
                    ->with('error', "Requested quantity ({$cartQtyByCode[$normCode]}) for [{$matchedStock->medicationName}] exceeds available stock ({$matchedStock->availableQuantity}).")
                    ->withInput();
            }

            // Check catalog product flags directly from DB if available
            $catalogProduct = null;
            if (Schema::hasTable('pharmacy_products')) {
                $catalogProduct = PharmacyProduct::where('sku', $matchedStock->code)
                    ->orWhere('medication_name', $matchedStock->medicationName)
                    ->first();
            }

            $requiresPrescription = $catalogProduct
                ? (bool) $catalogProduct->requires_prescription
                : (bool) $matchedStock->requiresPrescription;

            $isDiscountEligible = array_key_exists('is_discount_eligible', $cartItem)
                ? (bool) $cartItem['is_discount_eligible']
                : (array_key_exists('is_eligible', $cartItem)
                    ? (bool) $cartItem['is_eligible']
                    : ($catalogProduct ? (bool) ($catalogProduct->is_discount_eligible ?? true) : (bool) $matchedStock->isDiscountEligible));

            // Match prescription item if prescription is present
            $matchedRxItem = null;
            if ($rxItemId) {
                $matchedRxItem = $prescription
                    ? $prescription->items->firstWhere('id', $rxItemId)
                    : PrescriptionItem::with('prescription')->find($rxItemId);

                if (! $matchedRxItem) {
                    return back()
                        ->withErrors(['items' => 'Selected prescription item does not match the active prescription.'])
                        ->with('error', 'Selected prescription item does not match the active prescription.')
                        ->withInput();
                }

                if (! $prescription && $matchedRxItem->prescription) {
                    $prescription = $matchedRxItem->prescription;
                }
            } elseif ($prescription) {
                $matchedRxItem = $prescription->items->first(function (PrescriptionItem $pi) use ($matchedStock, $reqName) {
                    return strcasecmp($pi->medication_name, $matchedStock->medicationName) === 0
                        || strcasecmp($pi->medication_name, $reqName) === 0
                        || (! empty($matchedStock->genericName) && stripos($pi->medication_name, $matchedStock->genericName) !== false)
                        || stripos($matchedStock->medicationName, $pi->medication_name) !== false;
                });
            }

            // Phase 6 (F-06): Validate remaining authorized quantity via shared PrescriptionDispensingLedgerService
            // and sum duplicate cart lines referencing the same prescription_item_id
            if ($matchedRxItem) {
                $remainingAuth = $this->dispensingLedger->getRemainingAuthorizedQuantity($matchedRxItem, true);
                $cartQtyByRxItemId[$matchedRxItem->id] = ($cartQtyByRxItemId[$matchedRxItem->id] ?? 0) + $reqQty;

                if ($remainingAuth <= 0) {
                    return back()
                        ->withErrors(['prescription_id' => "Prescription [{$prescription?->prescription_no}] item [{$matchedRxItem->medication_name}] has already been fully dispensed/billed."])
                        ->with('error', "Prescription [{$prescription?->prescription_no}] already has an active completed POS transaction for all authorized quantities.")
                        ->withInput();
                }

                if ($cartQtyByRxItemId[$matchedRxItem->id] > $remainingAuth) {
                    return back()
                        ->withErrors(['items' => "Dispensing quantity ({$cartQtyByRxItemId[$matchedRxItem->id]}) for [{$matchedRxItem->medication_name}] exceeds remaining authorized prescription quantity ({$remainingAuth})."])
                        ->with('error', "Dispensing quantity ({$cartQtyByRxItemId[$matchedRxItem->id]}) for [{$matchedStock->medicationName}] exceeds remaining authorized quantity ({$remainingAuth}).")
                        ->withInput();
                }

                $rxItemId = $matchedRxItem->id;
            }

            // Resolve active product selling price from catalog
            $unitPrice    = $catalogProduct ? $catalogProduct->getActiveSellingPrice() : round((float) $matchedStock->unitPrice, 2);
            $lineSubtotal = round($unitPrice * $reqQty, 2);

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
                'is_discount_eligible'   => $isDiscountEligible,
                'requires_prescription'  => $requiresPrescription,
                '_available_before'      => $matchedStock->availableQuantity,
            ];
        }

        // If a prescription was linked but no items had prescription_item_id, check if the prescription was already billed in full
        if ($prescription && collect($resolvedLines)->whereNotNull('prescription_item_id')->isEmpty()) {
            $existingPaid = PharmacyPosTransaction::where('prescription_id', $prescription->id)
                ->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                ->exists();
            if ($existingPaid) {
                return back()
                    ->withErrors(['prescription_id' => "Prescription [{$prescription->prescription_no}] already has an active completed POS transaction."])
                    ->with('error', "Prescription [{$prescription->prescription_no}] already has an active completed POS transaction. Void or refund the previous transaction first to re-bill.")
                    ->withInput();
            }
        }

        // 6. Server-side VAT & Discount Calculation (Item-Level Eligibility Aware)
        $activeRule = FinancialRule::where('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        $vatRate = $activeRule && (float) $activeRule->tax_rate > 0
            ? (float) $activeRule->tax_rate
            : 0.1200;

        $customRatePercent = ($discountType === 'custom_percentage' && $parsedCustomRate > 0.0) ? $parsedCustomRate : null;
        $customAmount      = ($discountType === 'custom_amount' && $parsedCustomAmount > 0.0) ? $parsedCustomAmount : null;

        $grossSubtotalCheck = round((float) collect($resolvedLines)->sum('line_subtotal'), 2);
        if ($discountType === 'custom_amount' && $customAmount !== null && $customAmount > $grossSubtotalCheck) {
            throw ValidationException::withMessages([
                'custom_discount_amount' => sprintf(
                    'Custom discount amount (₱%s) cannot exceed the transaction subtotal (₱%s).',
                    number_format($customAmount, 2),
                    number_format($grossSubtotalCheck, 2)
                ),
            ]);
        }

        // Check if any item is marked ineligible; if so or if statutory discount is used, compute via PharmacyDiscountService
        $hasIneligibleItems = collect($resolvedLines)->contains(fn (array $l) => ! $l['is_discount_eligible']);

        if ($hasIneligibleItems) {
            $breakdown = $this->discountService->calculateTransactionTotals(
                $resolvedLines,
                $discountType,
                [
                    'vat_rate'               => $vatRate,
                    'custom_discount_rate'   => $customRatePercent,
                    'custom_discount_amount' => $customAmount,
                ]
            );
            $subtotalFloat  = $breakdown['gross_amount'];
            $discountRate   = $breakdown['discount_rate'];
            $discountAmount = $breakdown['discount_amount'];
            $vatableSales   = $breakdown['vatable_sales'];
            $vatExemptSales = $breakdown['vat_exempt_sales'];
            $vatAmount      = $breakdown['vat_amount'];
            $grandTotal     = $breakdown['net_amount'];
        } else {
            $subtotalFloat = round((float) collect($resolvedLines)->sum('line_subtotal'), 2);
            $discountRate  = self::DISCOUNT_RATES[$discountType] ?? 0.0000;
            if ($discountType === 'custom_percentage' && $customRatePercent !== null) {
                $discountRate = round($customRatePercent / 100, 4);
            }

            $isVatExemptDiscount = in_array($discountType, ['senior', 'senior_citizen', 'pwd', 'athlete', 'national_athlete'], true) && ($discountRate >= 0.2000);

            if ($isVatExemptDiscount) {
                $vatExemptSales = round($subtotalFloat / (1 + $vatRate), 2);
                $vatableSales   = 0.00;
                $vatAmount      = 0.00;
                $discountAmount = round($vatExemptSales * $discountRate, 2);
                $grandTotal     = round(max(0, $vatExemptSales - $discountAmount), 2);
            } else {
                if ($discountType === 'custom_amount' && $customAmount !== null) {
                    $discountAmount = min($subtotalFloat, round($customAmount, 2));
                    $discountRate   = $subtotalFloat > 0 ? round($discountAmount / $subtotalFloat, 4) : 0.0000;
                } else {
                    $discountAmount = round($subtotalFloat * $discountRate, 2);
                }
                $netPayable     = round(max(0, $subtotalFloat - $discountAmount), 2);
                if ($discountType !== 'none' && $discountAmount > 0) {
                    $vatableSales   = round($netPayable / (1 + $vatRate), 2);
                    $vatExemptSales = 0.00;
                    $vatAmount      = round($netPayable - $vatableSales, 2);
                } else {
                    $vatableSales   = 0.00;
                    $vatExemptSales = 0.00;
                    $vatAmount      = 0.00;
                }
                $grandTotal     = $netPayable;
            }
        }

        // 7. Payment Tender Validation (Outpatient & Discharged Inpatient only)
        if ($isActiveInpatient) {
            $amountTendered = 0.00;
            $changeAmount   = 0.00;
        } else {
            $amountTendered = isset($validated['amount_tendered']) && $validated['amount_tendered'] !== null
                ? round((float) $validated['amount_tendered'], 2)
                : $grandTotal;

            if ($paymentMethod === 'Cash' && $amountTendered < $grandTotal) {
                return back()
                    ->withErrors(['amount_tendered' => sprintf('Insufficient cash tendered (₱%s) for Grand Total of ₱%s.', number_format($amountTendered, 2), number_format($grandTotal, 2))])
                    ->with('error', sprintf(
                        'Insufficient cash tendered (₱%s) for Grand Total of ₱%s.',
                        number_format($amountTendered, 2),
                        number_format($grandTotal, 2)
                    ))->withInput();
            }

            $changeAmount = max(0.00, round($amountTendered - $grandTotal, 2));
        }

        // 8. Persist Transaction, Items, Stock Movements & Inpatient Billing Forwarding inside DB Transaction
        $transaction = DB::transaction(function () use (
            $validated,
            $saleType,
            $prescription,
            $patient,
            $resolvedPatientType,
            $isActiveInpatient,
            $admissionId,
            $admissionNo,
            $wardRoom,
            $admissionStatusSnapshot,
            $customerName,
            $user,
            $subtotalFloat,
            $discountType,
            $discountRate,
            $discountAmount,
            $discountReference,
            $vatableSales,
            $vatExemptSales,
            $vatRate,
            $vatAmount,
            $grandTotal,
            $paymentMethod,
            $paymentStatus,
            $chargeStatus,
            $billingForwardingStatus,
            $receiptType,
            $isFinalized,
            $amountTendered,
            $changeAmount,
            $idempotencyKey,
            $resolvedLines,
            $recordDispensing,
            $isCustomDiscountType
        ) {
            // 1. Lock catalog product rows in deterministic SKU order for concurrency safety
            if (Schema::hasTable('pharmacy_products')) {
                $codes = array_values(array_unique(array_filter(array_column($resolvedLines, 'medicine_code'))));
                sort($codes);
                if (! empty($codes)) {
                    PharmacyProduct::whereIn('sku', $codes)->orderBy('id')->lockForUpdate()->get();
                }
            }

            if ($idempotencyKey && PharmacyPosTransaction::where('idempotency_key', $idempotencyKey)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'Duplicate transaction submission prevented.',
                ]);
            }

            // 2. Lock PrescriptionItem rows and re-verify remaining authorized quantities under lock (Phase 2 / F-02 & Phase 6 / F-06)
            $rxItemIds = array_values(array_unique(array_filter(array_column($resolvedLines, 'prescription_item_id'))));
            sort($rxItemIds);
            if (! empty($rxItemIds)) {
                $lockedRxItems = PrescriptionItem::whereIn('id', $rxItemIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $reqQtyPerRxItem = [];
                foreach ($resolvedLines as $l) {
                    if (! empty($l['prescription_item_id'])) {
                        $rid = (int) $l['prescription_item_id'];
                        $reqQtyPerRxItem[$rid] = ($reqQtyPerRxItem[$rid] ?? 0) + (int) $l['quantity'];
                    }
                }

                foreach ($reqQtyPerRxItem as $rid => $totalRequestedForRx) {
                    /** @var PrescriptionItem|null $lockedRx */
                    $lockedRx = $lockedRxItems->get($rid);
                    if (! $lockedRx) {
                        throw ValidationException::withMessages(['items' => 'Prescription item not found during atomic verification.']);
                    }
                    $lockedRemainingAuth = $this->dispensingLedger->getRemainingAuthorizedQuantity($lockedRx, true);
                    if ($totalRequestedForRx > $lockedRemainingAuth) {
                        throw ValidationException::withMessages([
                            'items' => "Dispensing quantity ({$totalRequestedForRx}) for [{$lockedRx->medication_name}] exceeds remaining authorized prescription quantity ({$lockedRemainingAuth}).",
                        ]);
                    }
                }
            }

            $txnPrefix = $isActiveInpatient
                ? 'INP'
                : (($patient !== null || $prescription !== null || $saleType === 'prescription') ? 'OUT' : 'WAL');

            $seq = PharmacyPosTransaction::count() + 1;
            do {
                $txnNo = $txnPrefix . '-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyPosTransaction::where('transaction_no', $txnNo)->exists());

            // 3. Pre-calculate net physical stock deductions BEFORE inserting PharmacyPosTransactionItem rows
            //    and atomically lock + deduct from persistent `pharmacy_inventory_batches` (FEFO)
            $usePersistentBatches = ($this->stockProvider instanceof DatabaseMedicationStockProvider)
                && Schema::hasTable('pharmacy_inventory_batches')
                && PharmacyInventoryBatch::count() > 0;

            $deductionResults = [];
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
                        reason: sprintf(
                            'Dispensed via POS Transaction [%s] (%s).',
                            $txnNo,
                            $isActiveInpatient ? 'Inpatient Charge' : 'Outpatient Sale'
                        )
                    );
                }
            }

            // Determine initial dispensing snapshot & automated completion eligibility
            if ($isActiveInpatient) {
                $initialDispensingSnapshot = null;
                $initialTxnStatus          = PharmacyPosTransaction::STATUS_COMPLETED;
                $initialFinalized          = $isFinalized;
            } elseif (! $prescription) {
                // Outpatient Direct / OTC Sale (including physical prescription): paid & directly released
                $initialDispensingSnapshot = 'Dispensed (Direct Release)';
                $initialTxnStatus          = ($paymentStatus === PharmacyPosTransaction::PAY_PAID)
                    ? PharmacyPosTransaction::STATUS_COMPLETED
                    : null;
                $initialFinalized          = ($initialTxnStatus === PharmacyPosTransaction::STATUS_COMPLETED);
            } elseif ($recordDispensing) {
                // Outpatient Prescription Sale with in-POS dispensing: starts Pending Dispensing and auto-completes once DispensingRecords succeed
                $initialDispensingSnapshot = 'Pending Dispensing';
                $initialTxnStatus          = null;
                $initialFinalized          = false;
            } elseif ($prescription->isDispensed() || $prescription->has_partial_dispensing) {
                // Outpatient Prescription Sale where clinical dispensing was already completed prior to POS payment
                $initialDispensingSnapshot = $prescription->isDispensed() ? 'Dispensed' : 'Partially Dispensed';
                $initialTxnStatus          = ($paymentStatus === PharmacyPosTransaction::PAY_PAID)
                    ? PharmacyPosTransaction::STATUS_COMPLETED
                    : null;
                $initialFinalized          = ($initialTxnStatus === PharmacyPosTransaction::STATUS_COMPLETED);
            } else {
                // Outpatient Prescription Sale paid at POS without clinical dispensing yet: must NOT be marked Completed
                $initialDispensingSnapshot = 'Pending Dispensing';
                $initialTxnStatus          = null;
                $initialFinalized          = false;
            }

            $txn = PharmacyPosTransaction::create([
                'transaction_no'            => $txnNo,
                'sale_type'                 => ($prescription || $saleType === 'prescription') ? 'prescription' : 'walk_in',
                'patient_type'              => $resolvedPatientType,
                'prescription_id'           => $prescription?->id,
                'patient_id'                => $patient?->id,
                'patient_admission_id'      => $admissionId,
                'admission_no'              => $admissionNo,
                'ward_room'                 => $wardRoom,
                'admission_status_snapshot' => $admissionStatusSnapshot,
                'customer_name'             => $customerName,
                'pharmacist_id'             => $user->id,
                'terminal_id'               => 'POS-TERM-01',
                'store_code'                => 'DTCS-PHARM-MAIN',
                'subtotal'                  => $subtotalFloat,
                'discount_type'             => $discountType,
                'discount_rate'             => $discountRate,
                'discount_amount'           => $discountAmount,
                'discount_reference'        => $discountReference !== '' ? $discountReference : null,
                'patient_id_number'         => $discountReference !== '' ? $discountReference : null,
                'discount_authorized_by'    => $discountType !== 'none' ? $user->id : null,
                'vatable_sales'             => $vatableSales,
                'vat_exempt_sales'          => $vatExemptSales,
                'vat_rate'                  => ($discountType !== 'none') ? $vatRate : 0.00,
                'vat_amount'                => $vatAmount,
                'grand_total'               => $grandTotal,
                'payment_method'            => $paymentMethod,
                'amount_tendered'           => $amountTendered,
                'change_amount'             => $changeAmount,
                'payment_reference'         => $isActiveInpatient ? null : ($validated['payment_reference'] ?? null),
                'payment_status'            => $paymentStatus,
                'charge_status'             => $chargeStatus,
                'billing_forwarding_status' => $billingForwardingStatus,
                'receipt_type'              => $receiptType,
                'dispensing_status_snapshot'=> $initialDispensingSnapshot,
                'status'                    => $initialTxnStatus,
                'is_finalized'              => $initialFinalized,
                'idempotency_key'           => $idempotencyKey,
                'notes'                     => $validated['notes'] ?? null,
                'transacted_at'             => now(),
            ]);

            foreach ($resolvedLines as $idx => $line) {
                $availBefore = (int) ($line['_available_before'] ?? 0);
                unset($line['_available_before']);

                if (isset($deductionResults[$idx])) {
                    $line['lot_number']  = $deductionResults[$idx]['primary_lot'] ?: $line['lot_number'];
                    $line['expiry_date'] = $deductionResults[$idx]['primary_expiry'] ?: $line['expiry_date'];
                }

                PharmacyPosTransactionItem::create(array_merge($line, [
                    'pharmacy_pos_transaction_id' => $txn->id,
                ]));

                // Record physical dispensing history inside the same atomic transaction when dispensing via POS
                if ($recordDispensing && $prescription && ! empty($line['prescription_item_id'])) {
                    /** @var PrescriptionItem|null $rxItemToDispense */
                    $rxItemToDispense = PrescriptionItem::where('id', (int) $line['prescription_item_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($rxItemToDispense) {
                        $dispensingPayload = [
                            'prescription_item_id' => $rxItemToDispense->id,
                            'pharmacist_id'        => $user->id,
                            'quantity_dispensed'   => (int) $line['quantity'],
                            'lot_number'           => $line['lot_number'] ?: 'POS-BATCH',
                            'expiry_date'          => $line['expiry_date'] ?: now()->addYear()->toDateString(),
                            'notes'                => trim(implode(' | ', array_filter([
                                "Dispensed via POS [{$txn->transaction_no}]",
                                $validated['notes'] ?? null,
                            ]))),
                            'dispensed_at'         => now(),
                        ];

                        if (Schema::hasColumn('dispensing_records', 'pharmacy_pos_transaction_id')) {
                            $dispensingPayload['pharmacy_pos_transaction_id'] = $txn->id;
                        }

                        $dispRecord = DispensingRecord::create($dispensingPayload);

                        $totalConsumedAfter = $this->dispensingLedger->getConsumedQuantity($rxItemToDispense, false);
                        if ($totalConsumedAfter >= (int) $rxItemToDispense->quantity) {
                            $rxItemToDispense->update(['status' => 'Dispensed']);
                        }

                        ActivityLog::create([
                            'user_id'       => $user->id,
                            'action'        => 'Medication Dispensed via POS',
                            'module'        => 'Pharmacy',
                            'description'   => "Dispensed [{$rxItemToDispense->medication_name}] (Qty: {$line['quantity']}, Lot: {$dispensingPayload['lot_number']}) via POS [{$txn->transaction_no}] for Prescription [{$prescription->prescription_no}].",
                            'loggable_type' => DispensingRecord::class,
                            'loggable_id'   => $dispRecord->id,
                            'ip_address'    => request()->ip(),
                            'logged_at'     => now(),
                        ]);
                    }
                }

                // Backfill reference_id on created movements
                if (! empty($deductionResults[$idx]['movements'])) {
                    foreach ($deductionResults[$idx]['movements'] as $mov) {
                        $mov->update(['reference_id' => $txn->id]);
                    }
                } elseif (! $usePersistentBatches && Schema::hasTable('pharmacy_stock_adjustments')) {
                    $adjSeq = PharmacyStockAdjustment::count() + 1;
                    do {
                        $adjNo = 'ADJ-' . date('Ym') . '-' . str_pad((string) $adjSeq, 4, '0', STR_PAD_LEFT);
                        $adjSeq++;
                    } while (PharmacyStockAdjustment::where('adjustment_no', $adjNo)->exists());

                    $dispQty = (int) $line['quantity'];
                    PharmacyStockAdjustment::create([
                        'adjustment_no'     => $adjNo,
                        'medicine_code'     => $line['medicine_code'],
                        'medication_name'   => $line['medication_name'],
                        'lot_number'        => $line['lot_number'],
                        'expiry_date'       => $line['expiry_date'],
                        'adjustment_type'   => 'POS Dispensing / Sale',
                        'quantity_delta'    => -$dispQty,
                        'previous_quantity' => $availBefore,
                        'new_quantity'      => max(0, $availBefore - $dispQty),
                        'reason'            => sprintf(
                            'Dispensed via POS Transaction [%s] (%s).',
                            $txn->transaction_no,
                            $isActiveInpatient ? 'Inpatient Charge' : 'Outpatient Sale'
                        ),
                        'adjusted_by'       => $user->id,
                        'adjusted_at'       => now(),
                    ]);
                }
            }

            // Recalculate prescription status when physical dispensing was recorded via POS:
            // Keep Pending if any quantities remain; mark Dispensed only when all prescribed quantities are fulfilled.
            if ($recordDispensing && $prescription) {
                $pendingItemsCount = $prescription->items()->where('status', 'Pending')->count();
                $newRxStatus       = ($pendingItemsCount === 0) ? Prescription::STATUS_DISPENSED : Prescription::STATUS_PENDING;
                $rxUpdates         = ['status' => $newRxStatus];
                if (! $prescription->verified_at) {
                    $rxUpdates['verified_by'] = $user->id;
                    $rxUpdates['verified_at'] = now();
                }
                $prescription->update($rxUpdates);

                $dispSnapshot = ($newRxStatus === Prescription::STATUS_DISPENSED)
                    ? 'Dispensed'
                    : 'Partially Dispensed';

                if (Schema::hasColumn('pharmacy_pos_transactions', 'dispensing_status_snapshot')) {
                    $txn->dispensing_status_snapshot = $dispSnapshot;
                }

                // Automatically complete transaction once both payment and dispensing succeed
                $txn->syncAutomaticCompletion($dispSnapshot);
            }

            if ($isCustomDiscountType) {
                ActivityLog::create([
                    'user_id'       => $user->id,
                    'action'        => 'Custom Discount Override Applied',
                    'module'        => 'Pharmacy',
                    'description'   => sprintf(
                        'Authorized custom discount override (%s, ref: %s, discount: ₱%s) applied on POS Transaction [%s].',
                        $discountType,
                        $discountReference,
                        number_format((float) $txn->discount_amount, 2),
                        $txn->transaction_no
                    ),
                    'loggable_type' => PharmacyPosTransaction::class,
                    'loggable_id'   => $txn->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);
            }

            ActivityLog::create([
                'user_id'       => $user->id,
                'action'        => $isActiveInpatient ? 'POS Inpatient Charge Recorded' : 'POS Sale Completed',
                'module'        => 'Pharmacy',
                'description'   => sprintf(
                    'POS Transaction [%s] (%s / %s) recorded for ₱%s via %s.%s',
                    $txn->transaction_no,
                    $txn->patient_type,
                    $txn->sale_type,
                    number_format((float) $txn->grand_total, 2),
                    $txn->payment_method,
                    $prescription ? " Linked to Rx [{$prescription->prescription_no}]." : ''
                ),
                'loggable_type' => PharmacyPosTransaction::class,
                'loggable_id'   => $txn->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $txn;
        });

        // 9. For Active Inpatient transactions, create & dispatch Inpatient Billing Forwarding record
        if ($isActiveInpatient) {
            $forwarding = $this->billingForwardingService->forwardTransaction($transaction, $user->id);

            return redirect()->route('pharmacy.pos.receipt', $transaction)
                ->with('success', "Inpatient Charge {$transaction->transaction_no} recorded and queued for Inpatient Billing ({$forwarding->status}).");
        }

        return redirect()->route('pharmacy.pos.receipt', $transaction)
                         ->with('success', "POS Transaction {$transaction->transaction_no} completed successfully.");
    }

    /**
     * Display printable POS receipt (supports both INPATIENT CHARGE and PAID Outpatient receipts).
     */
    public function receipt(PharmacyPosTransaction $transaction): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin']), 403);

        $transaction->load([
            'items',
            'patient',
            'prescription.doctor',
            'pharmacist',
            'discountAuthorizedBy',
            'voidedByUser',
            'refundedByUser',
            'refunds.processedByUser',
            'billingForwarding',
        ]);

        return view('pharmacy.pos.receipt', compact('transaction'));
    }

    /**
     * Void or Refund a Completed POS transaction with strict three-status lifecycle enforcement,
     * mandatory audit reasons, financial refund records, concurrency protection, and inventory reconciliation.
     * Completed financial transactions are never deleted, and original doctor prescriptions are never altered.
     */
    public function voidOrRefund(Request $request, PharmacyPosTransaction $transaction): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user || ! $user->hasRole('pharmacist') || ! $user->hasPermission('pms.pos.refund_void'), 403, 'You do not have permission to void or refund POS transactions.');

        $validated = $request->validate([
            'action'          => 'required|in:Voided,Refunded,partial_refund',
            'void_reason'     => 'nullable|string|max:500',
            'refund_reason'   => 'nullable|string|max:500',
            'refund_type'     => 'nullable|in:full,partial',
            'refund_amount'   => 'nullable|numeric|gt:0',
            'idempotency_key' => 'nullable|string|max:128',
        ]);

        $action = $validated['action'];
        $isVoidAction = ($action === PharmacyPosTransaction::STATUS_VOIDED);
        $reason = trim((string) ($isVoidAction
            ? ($validated['void_reason'] ?? '')
            : ($validated['refund_reason'] ?? $validated['void_reason'] ?? '')));

        if (strlen($reason) < 3) {
            $field = $isVoidAction ? 'void_reason' : ($request->has('refund_reason') ? 'refund_reason' : 'void_reason');
            $msg = $isVoidAction
                ? 'A mandatory void reason (at least 3 characters) is required to void a POS transaction.'
                : 'A mandatory refund reason (at least 3 characters) is required to process a refund.';
            throw ValidationException::withMessages([$field => $msg]);
        }

        // Fast-fail terminal state checks with descriptive messages
        if ($transaction->status === PharmacyPosTransaction::STATUS_VOIDED) {
            $msg = $isVoidAction
                ? "Transaction [{$transaction->transaction_no}] is already Voided. Duplicate void operations are not permitted."
                : "Transaction [{$transaction->transaction_no}] is Voided and cannot be refunded.";
            return back()->withErrors(['action' => $msg])->with('error', $msg);
        }

        if ($transaction->status === PharmacyPosTransaction::STATUS_REFUNDED) {
            $msg = $isVoidAction
                ? "Transaction [{$transaction->transaction_no}] is already Refunded and cannot be voided."
                : "Transaction [{$transaction->transaction_no}] has already been fully refunded. Duplicate refunds are not permitted.";
            return back()->withErrors(['action' => $msg])->with('error', $msg);
        }

        if ($transaction->status !== PharmacyPosTransaction::STATUS_COMPLETED) {
            $msg = $isVoidAction
                ? "Only Completed transactions can be voided. Transaction [{$transaction->transaction_no}] is not Completed."
                : "Only Completed transactions are eligible for refund processing. Transaction [{$transaction->transaction_no}] is not Completed.";
            return back()->withErrors(['action' => $msg])->with('error', $msg);
        }

        $resultMessage = '';

        DB::transaction(function () use ($transaction, $user, $action, $isVoidAction, $reason, $validated, &$resultMessage) {
            $lockedTxn = PharmacyPosTransaction::with(['items.prescriptionItem.dispensingRecords', 'billingForwarding', 'refunds'])
                ->where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTxn->status === PharmacyPosTransaction::STATUS_VOIDED) {
                throw ValidationException::withMessages([
                    'action' => $isVoidAction
                        ? "Transaction [{$lockedTxn->transaction_no}] is already Voided."
                        : "Voided transaction [{$lockedTxn->transaction_no}] cannot be refunded.",
                ]);
            }

            if ($lockedTxn->status === PharmacyPosTransaction::STATUS_REFUNDED) {
                throw ValidationException::withMessages([
                    'action' => "Transaction [{$lockedTxn->transaction_no}] is already Refunded and cannot be modified again.",
                ]);
            }

            if ($lockedTxn->status !== PharmacyPosTransaction::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'action' => "Only Completed transactions are eligible for void or refund processing.",
                ]);
            }

            if ($isVoidAction) {
                // Prevent voiding if a partial/full financial refund has already been processed
                if (Schema::hasTable('pharmacy_pos_refunds')
                    && PharmacyPosRefund::where('pharmacy_pos_transaction_id', $lockedTxn->id)
                        ->where('status', PharmacyPosRefund::STATUS_PROCESSED)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'action' => "Transaction [{$lockedTxn->transaction_no}] already has a processed financial refund and cannot be voided.",
                    ]);
                }

                $lockedTxn->update([
                    'status'      => PharmacyPosTransaction::STATUS_VOIDED,
                    'voided_by'   => $user->id,
                    'voided_at'   => now(),
                    'void_reason' => $reason,
                ]);

                // Cancel or initiate credit reversal on associated Inpatient Billing Forwarding record
                if ($lockedTxn->billingForwarding || $lockedTxn->isInpatientCharge()) {
                    $this->billingForwardingService->cancelOrReverseForwarding(
                        $lockedTxn,
                        $user->id,
                        $reason
                    );
                }

                // Restore physical batch stock for voided POS items (unless clinically dispensed separately)
                $this->restoreInventoryForInvalidatedTransaction($lockedTxn, 'Voided', $user->id, $reason);

                // NOTE: Original doctor Prescription is NEVER cancelled, deleted, or modified on pharmacy void.
                ActivityLog::create([
                    'user_id'       => $user->id,
                    'action'        => 'POS Transaction Voided',
                    'module'        => 'Pharmacy',
                    'description'   => "POS Transaction [{$lockedTxn->transaction_no}] (₱" . number_format((float) $lockedTxn->grand_total, 2) . ") voided. Reason: {$reason}",
                    'loggable_type' => PharmacyPosTransaction::class,
                    'loggable_id'   => $lockedTxn->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => now(),
                ]);

                $resultMessage = "Transaction {$lockedTxn->transaction_no} has been marked as Voided.";
                return;
            }

            // ── REFUND PROCESSING (Full vs Partial Refund) ──
            $refundIdempotency = $validated['idempotency_key'] ?? null;
            if ($refundIdempotency && Schema::hasTable('pharmacy_pos_refunds')
                && PharmacyPosRefund::where('idempotency_key', $refundIdempotency)->lockForUpdate()->exists()
            ) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'Duplicate refund request detected. This refund has already been processed.',
                ]);
            }

            $grandTotal = round((float) $lockedTxn->grand_total, 2);
            $alreadyRefunded = $lockedTxn->total_refunded_amount;
            $remainingRefundable = max(0.00, round($grandTotal - $alreadyRefunded, 2));

            if ($grandTotal > 0 && $remainingRefundable <= 0.00) {
                throw ValidationException::withMessages([
                    'refund_amount' => "Transaction [{$lockedTxn->transaction_no}] has no remaining refundable balance.",
                ]);
            }

            $explicitPartial = ($action === 'partial_refund') || (($validated['refund_type'] ?? null) === PharmacyPosRefund::TYPE_PARTIAL);
            $requestedAmount = isset($validated['refund_amount']) && $validated['refund_amount'] !== null
                ? round((float) $validated['refund_amount'], 2)
                : $remainingRefundable;

            if ($grandTotal > 0 && $requestedAmount <= 0.00) {
                throw ValidationException::withMessages([
                    'refund_amount' => 'Refund amount must be greater than ₱0.00.',
                ]);
            }

            if ($grandTotal > 0 && $requestedAmount > $remainingRefundable) {
                throw ValidationException::withMessages([
                    'refund_amount' => sprintf(
                        'Refund amount (₱%s) exceeds the remaining refundable balance (₱%s).',
                        number_format($requestedAmount, 2),
                        number_format($remainingRefundable, 2)
                    ),
                ]);
            }

            if ($explicitPartial && $grandTotal > 0 && $requestedAmount >= $remainingRefundable) {
                throw ValidationException::withMessages([
                    'refund_amount' => 'A partial refund must be less than the remaining refundable amount. Use Full Refund to refund the entire balance.',
                ]);
            }

            $totalRefundedAfter = round($alreadyRefunded + $requestedAmount, 2);
            $isFullRefund = (! $explicitPartial) && ($grandTotal <= 0.00 || $totalRefundedAfter >= $grandTotal);
            $refundType = $isFullRefund ? PharmacyPosRefund::TYPE_FULL : PharmacyPosRefund::TYPE_PARTIAL;
            $now = now();

            // 1. Create immutable financial refund record BEFORE updating transaction status
            $refundRecord = null;
            if (Schema::hasTable('pharmacy_pos_refunds')) {
                $refSeq = PharmacyPosRefund::count() + 1;
                do {
                    $refundNo = 'REF-' . date('Ymd') . '-' . str_pad((string) $refSeq, 4, '0', STR_PAD_LEFT);
                    $refSeq++;
                } while (PharmacyPosRefund::where('refund_no', $refundNo)->exists());

                $refundRecord = PharmacyPosRefund::create([
                    'refund_no'                   => $refundNo,
                    'pharmacy_pos_transaction_id' => $lockedTxn->id,
                    'refund_type'                 => $refundType,
                    'refund_amount'               => $requestedAmount,
                    'refund_reason'               => $reason,
                    'status'                      => PharmacyPosRefund::STATUS_PROCESSED,
                    'processed_by'                => $user->id,
                    'processed_at'                => $now,
                    'idempotency_key'             => $refundIdempotency,
                ]);
            }

            // 2. Update Transaction Status ONLY on successfully processed full refund.
            //    Partial refunds preserve Transaction Status = Completed.
            if ($isFullRefund) {
                $updateData = [
                    'status'      => PharmacyPosTransaction::STATUS_REFUNDED,
                    'voided_by'   => $user->id,
                    'voided_at'   => $now,
                    'void_reason' => $reason,
                ];
                if (Schema::hasColumn('pharmacy_pos_transactions', 'refund_amount')) {
                    $updateData['refund_amount'] = $totalRefundedAfter;
                    $updateData['refund_type']   = PharmacyPosRefund::TYPE_FULL;
                    $updateData['refund_reason'] = $reason;
                    $updateData['refunded_by']   = $user->id;
                    $updateData['refunded_at']   = $now;
                }

                $lockedTxn->update($updateData);

                if ($lockedTxn->billingForwarding || $lockedTxn->isInpatientCharge()) {
                    $this->billingForwardingService->cancelOrReverseForwarding(
                        $lockedTxn,
                        $user->id,
                        $reason
                    );
                }

                $this->restoreInventoryForInvalidatedTransaction($lockedTxn, 'Refunded', $user->id, $reason);

                ActivityLog::create([
                    'user_id'       => $user->id,
                    'action'        => 'POS Transaction Refunded',
                    'module'        => 'Pharmacy',
                    'description'   => sprintf(
                        'Full refund [%s] of ₱%s processed for POS Transaction [%s]. Reason: %s',
                        $refundRecord?->refund_no ?? 'FULL',
                        number_format($requestedAmount, 2),
                        $lockedTxn->transaction_no,
                        $reason
                    ),
                    'loggable_type' => PharmacyPosTransaction::class,
                    'loggable_id'   => $lockedTxn->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => $now,
                ]);

                $resultMessage = sprintf(
                    'Full refund of ₱%s processed. Transaction %s has been marked as Refunded.',
                    number_format($requestedAmount, 2),
                    $lockedTxn->transaction_no
                );
            } else {
                // Partial refund: record financial refund details, keep Transaction Status = Completed
                if (Schema::hasColumn('pharmacy_pos_transactions', 'refund_amount')) {
                    $lockedTxn->update([
                        'refund_amount' => $totalRefundedAfter,
                        'refund_type'   => PharmacyPosRefund::TYPE_PARTIAL,
                        'refund_reason' => $reason,
                        'refunded_by'   => $user->id,
                        'refunded_at'   => $now,
                    ]);
                }

                ActivityLog::create([
                    'user_id'       => $user->id,
                    'action'        => 'POS Partial Refund Processed',
                    'module'        => 'Pharmacy',
                    'description'   => sprintf(
                        'Partial refund [%s] of ₱%s processed for POS Transaction [%s] (Status remains Completed). Reason: %s',
                        $refundRecord?->refund_no ?? 'PARTIAL',
                        number_format($requestedAmount, 2),
                        $lockedTxn->transaction_no,
                        $reason
                    ),
                    'loggable_type' => PharmacyPosTransaction::class,
                    'loggable_id'   => $lockedTxn->id,
                    'ip_address'    => request()->ip(),
                    'logged_at'     => $now,
                ]);

                $resultMessage = sprintf(
                    'Partial refund of ₱%s recorded for Transaction %s. Transaction Status remains Completed until fully refunded.',
                    number_format($requestedAmount, 2),
                    $lockedTxn->transaction_no
                );
            }
        });

        return back()->with('success', $resultMessage);
    }

    /**
     * Restore physical batch inventory for Voided or Fully Refunded POS transactions
     * (unless clinical dispensing was logged separately outside POS).
     */
    protected function restoreInventoryForInvalidatedTransaction(
        PharmacyPosTransaction $lockedTxn,
        string $targetStatus,
        int $performedBy,
        string $reason
    ): void {
        if (
            $this->stockProvider instanceof DatabaseMedicationStockProvider
            && Schema::hasTable('pharmacy_inventory_batches')
            && PharmacyInventoryBatch::count() > 0
            && $lockedTxn->dispensing_status_snapshot !== 'Pending Dispensing'
        ) {
            foreach ($lockedTxn->items as $item) {
                $hasSeparateClinicalDispense = $item->prescriptionItem
                    && $item->prescriptionItem->dispensingRecords->isNotEmpty();

                if (! $hasSeparateClinicalDispense) {
                    $this->stockProvider->restoreBatchStock(
                        codeOrName: $item->medicine_code ?: $item->medication_name,
                        quantityToRestore: (int) $item->quantity,
                        adjustmentType: "POS {$targetStatus} Restoration",
                        lotNumber: $item->lot_number,
                        referenceNo: $lockedTxn->transaction_no,
                        performedBy: $performedBy,
                        reason: "Stock restored on POS {$targetStatus} [{$lockedTxn->transaction_no}]: {$reason}"
                    );
                }
            }
        }
    }
}
