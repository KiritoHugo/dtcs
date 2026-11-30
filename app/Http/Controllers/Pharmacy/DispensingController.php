<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDispensingRecordRequest;
use App\Models\ActivityLog;
use App\Models\DispensingRecord;
use App\Models\PharmacyInventoryBatch;
use App\Models\PharmacyPosTransaction;
use App\Models\PharmacyStockMovement;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use App\Services\Pharmacy\DatabaseMedicationStockProvider;
use App\Services\Pharmacy\PrescriptionDispensingLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * DispensingController — manages medication dispensing workflow by pharmacists.
 */
class DispensingController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider,
        protected PrescriptionDispensingLedgerService $dispensingLedger
    ) {}

    /**
     * Phase 7 (F-07): Enforce controller-level role and record-level authorization on Dispensing routes.
     */
    protected function authorizeDispensingView(?DispensingRecord $dispensing = null): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasAnyRole(['super_admin', 'admin', 'pharmacist', 'doctor']),
            403,
            'Unauthorized access to pharmacy dispensing records.'
        );

        if ($user->hasRole('doctor') && ! $user->hasAnyRole(['super_admin', 'admin', 'pharmacist'])) {
            if ($dispensing) {
                $dispensing->loadMissing('prescriptionItem.prescription.patient');
                $rx = $dispensing->prescriptionItem?->prescription;
                $isPrescribingDoctor = $rx && (int) $rx->doctor_id === (int) $user->id;
                $isAuthorizedPatient = $rx?->patient && $rx->patient->isAuthorizedForDoctor($user);

                abort_if(
                    ! $isPrescribingDoctor && ! $isAuthorizedPatient,
                    403,
                    'You are not authorized to view dispensing records for a patient outside your clinical care.'
                );
            }
        }

        return $user;
    }

    public function index(Request $request): View
    {
        $user = $this->authorizeDispensingView();

        $query = DispensingRecord::with([
            'prescriptionItem.prescription.patient',
            'prescriptionItem.prescription.doctor',
            'pharmacist'
        ]);

        if ($user->hasRole('doctor') && ! $user->hasAnyRole(['super_admin', 'admin', 'pharmacist'])) {
            $query->whereHas('prescriptionItem.prescription', function ($pq) use ($user) {
                $pq->where('doctor_id', $user->id);
            });
        }

        if ($search = trim($request->input('search') ?? '')) {
            $query->where(function ($q) use ($search) {
                // Search by Dispensing Record ID (e.g., #DSP-00001, DSP-00001, or numeric ID)
                if (preg_match('/^#?DSP-(\d+)$/i', $search, $matches)) {
                    $q->where('id', (int) $matches[1]);
                } elseif (is_numeric($search)) {
                    $q->where('id', (int) $search);
                }

                $q->orWhereHas('prescriptionItem.prescription', fn($p) => $p->where('prescription_no', 'like', "%{$search}%"))
                  ->orWhereHas('prescriptionItem.prescription.patient', function ($pt) use ($search) {
                      $pt->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('patient_no', 'like', "%{$search}%")
                         ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%");
                  })
                  ->orWhereHas('prescriptionItem', fn($item) => $item->where('medication_name', 'like', "%{$search}%"))
                  ->orWhere('lot_number', 'like', "%{$search}%");
            });
        }

        if ($dateFrom = trim((string) $request->input('date_from', ''))) {
            $query->whereDate('dispensed_at', '>=', $dateFrom);
        }

        if ($dateTo = trim((string) $request->input('date_to', ''))) {
            $query->whereDate('dispensed_at', '<=', $dateTo);
        }

        $records = $query->latest('dispensed_at')->paginate(15)->withQueryString();

        $today = now()->toDateString();
        $stats = [
            'dispensed_today'   => DispensingRecord::whereDate('dispensed_at', $today)->count(),
            'dispensed_month'   => DispensingRecord::whereMonth('dispensed_at', now()->month)
                                                    ->whereYear('dispensed_at', now()->year)->count(),
            'ready_to_dispense' => Prescription::where('status', Prescription::STATUS_PENDING)
                                                  ->whereHas('items', fn($q) => $q->where('status', 'Pending'))
                                                  ->count(),
            'total_dispensings' => DispensingRecord::count(),
        ];

        return view('pharmacy.dispensing.index', compact('records', 'stats'));
    }

    public function create(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('pharmacist'), 403, 'Only pharmacists can dispense medications.');

        // Pending prescriptions that still have unfulfilled items (direct Doctor -> Pharmacy workflow)
        $prescriptions = Prescription::where('status', Prescription::STATUS_PENDING)
            ->whereHas('items', fn($q) => $q->where('status', 'Pending'))
            ->with(['patient', 'doctor', 'items' => fn($q) => $q->where('status', 'Pending')])
            ->orderBy('created_at', 'desc')
            ->get();

        $selectedPrescription = null;
        if ($rxId = $request->input('rx')) {
            $selectedPrescription = Prescription::with(['patient', 'doctor', 'items.dispensingRecords'])->find($rxId);
        }

        $selectedItem = null;
        if ($itemId = $request->input('item')) {
            $selectedItem = PrescriptionItem::with('prescription.patient', 'dispensingRecords')->find($itemId);
            if ($selectedItem && ! $selectedPrescription) {
                $selectedPrescription = $selectedItem->prescription->load(['patient', 'doctor', 'items.dispensingRecords']);
            }
        }

        // Retrieve stock provider integration data for all prescription items
        $stockDataMap = [];
        if ($selectedPrescription) {
            foreach ($selectedPrescription->items as $item) {
                $stockDataMap[$item->id] = $this->stockProvider->getMedicationStock($item);
            }
        }

        return view('pharmacy.dispensing.create', compact('prescriptions', 'selectedPrescription', 'selectedItem', 'stockDataMap'));
    }

    public function store(StoreDispensingRecordRequest $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('pharmacist'), 403, 'Only pharmacists can dispense medications.');

        // 1. Gather selected item payloads
        $selectedPayloads = [];

        if ($itemsPayload = $request->input('items')) {
            foreach ($itemsPayload as $key => $itemData) {
                if (is_array($itemData)) {
                    // Allow partial batch dispensing: skip items explicitly set to 0
                    if (array_key_exists('quantity_dispensed', $itemData) && $itemData['quantity_dispensed'] !== null && $itemData['quantity_dispensed'] !== '' && (int) $itemData['quantity_dispensed'] <= 0) {
                        continue;
                    }
                    $itemId = !empty($itemData['id'])
                        ? $itemData['id']
                        : (!empty($itemData['prescription_item_id']) ? $itemData['prescription_item_id'] : (is_numeric($key) && (int) $key > 0 ? $key : null));
                    if ($itemId) {
                        $selectedPayloads[$itemId] = [
                            'id'                 => $itemId,
                            'quantity_dispensed' => $itemData['quantity_dispensed'] ?? null,
                            'lot_number'         => $itemData['lot_number'] ?? null,
                            'expiry_date'        => $itemData['expiry_date'] ?? null,
                            'notes'              => $itemData['notes'] ?? null,
                        ];
                    }
                }
            }
        } elseif ($itemIds = $request->input('prescription_item_ids')) {
            foreach ((array)$itemIds as $id) {
                $selectedPayloads[$id] = [
                    'id'                 => $id,
                    'quantity_dispensed' => null,
                    'lot_number'         => null,
                    'expiry_date'        => null,
                    'notes'              => null,
                ];
            }
        } elseif ($singleId = $request->input('prescription_item_id')) {
            $selectedPayloads[$singleId] = [
                'id'                 => $singleId,
                'quantity_dispensed' => $request->input('quantity_dispensed'),
                'lot_number'         => $request->input('lot_number'),
                'expiry_date'        => $request->input('expiry_date'),
                'notes'              => $request->input('notes'),
            ];
        }

        if (empty($selectedPayloads) && ! $request->has('items') && $rxId = $request->input('prescription_id')) {
            $rxCheck = Prescription::find($rxId);
            if ($rxCheck && $rxCheck->status !== Prescription::STATUS_PENDING) {
                $errMsg = $rxCheck->status === Prescription::STATUS_DISPENSED
                    ? "Prescription [{$rxCheck->prescription_no}] has already been fully dispensed."
                    : "Prescription [{$rxCheck->prescription_no}] is currently {$rxCheck->status} and cannot be dispensed.";
                return back()->with('error', $errMsg)->withInput();
            }

            $pendingItems = PrescriptionItem::where('prescription_id', $rxId)
                ->where('status', 'Pending')
                ->get();

            if ($pendingItems->isEmpty()) {
                return back()->with('error', 'All prescribed medications for this prescription have already been dispensed.')
                             ->withInput();
            }

            foreach ($pendingItems as $pItem) {
                $selectedPayloads[$pItem->id] = [
                    'id'                 => $pItem->id,
                    'quantity_dispensed' => null,
                    'lot_number'         => null,
                    'expiry_date'        => null,
                    'notes'              => null,
                ];
            }
        }

        if (empty($selectedPayloads)) {
            return back()->with('error', 'Please enter a dispensing quantity of at least 1 for at least one medication item.')
                         ->withInput();
        }

        // 2. Fetch and validate items
        /** @var \Illuminate\Database\Eloquent\Collection<int, PrescriptionItem> $items */
        $items = PrescriptionItem::with(['prescription.patient', 'dispensingRecords'])
            ->whereIn('id', array_keys($selectedPayloads))
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'The selected prescription items could not be found.')
                         ->withInput();
        }

        // Verify all items belong to the same prescription
        $prescriptionIds = $items->pluck('prescription_id')->unique();
        if ($prescriptionIds->count() > 1) {
            return back()->with('error', 'All items in a batch dispensing request must belong to the same prescription.')
                         ->withInput();
        }

        // Verify prescription validation & items status
        /** @var PrescriptionItem $firstItem */
        $firstItem = $items->first();
        $prescription = $firstItem->prescription;

        // Verify prescription status is eligible (must be Pending in the simplified Doctor -> Pharmacy workflow)
        if ($prescription->status !== Prescription::STATUS_PENDING) {
            $errMsg = $prescription->status === Prescription::STATUS_DISPENSED
                ? "Prescription [{$prescription->prescription_no}] has already been fully dispensed."
                : "Prescription [{$prescription->prescription_no}] is currently {$prescription->status}. Only Pending prescriptions can be dispensed.";
            return back()->with('error', $errMsg)->withInput();
        }

        if ($prescription->isOnDispensingHold()) {
            $holdMsg = "Dispensing for prescription [{$prescription->prescription_no}] is currently on pharmacy safety hold"
                . ($prescription->dispensing_hold_reason ? " ({$prescription->dispensing_hold_reason})" : '')
                . '. Release the hold before dispensing.';
            return back()->with('error', $holdMsg)->withInput();
        }

        // Verify no items are already fully dispensed
        $alreadyDispensed = $items->filter(fn(PrescriptionItem $i) => $i->status === 'Dispensed' || $i->remaining_quantity <= 0);
        if ($alreadyDispensed->isNotEmpty()) {
            $names = $alreadyDispensed->pluck('medication_name')->implode(', ');
            return back()->with('error', "The following medication(s) have already been dispensed: {$names}.")
                         ->withInput();
        }

        // Verify quantities, lot numbers, and expiry dates per item via MedicationStockProviderInterface
        $todayStr = date('Y-m-d');
        /** @var PrescriptionItem $item */
        foreach ($items as $item) {
            $payload = $selectedPayloads[$item->id] ?? [];
            $remainingAuthorizedQty = $item->remaining_quantity;

            $requestedQty = !empty($payload['quantity_dispensed'])
                ? (int) $payload['quantity_dispensed']
                : (int) $request->input('quantity_dispensed', $remainingAuthorizedQty);

            if ($requestedQty > $remainingAuthorizedQty) {
                return back()->with('error', "Dispensing quantity for {$item->medication_name} ({$requestedQty}) exceeds remaining authorized quantity ({$remainingAuthorizedQty}).")
                             ->withInput();
            }

            // Query stock availability & batch data from inventory stock provider
            $stockData = $this->stockProvider->getMedicationStock($item);

            if (! $stockData->isAvailable) {
                $errDetail = $stockData->errorMessage ?: 'Inventory stock data unavailable.';
                return back()->with('error', "Stock information unavailable for medication [{$item->medication_name}]: {$errDetail}")
                             ->withInput();
            }

            if (! $stockData->hasSufficientStock($requestedQty)) {
                return back()->with('error', "Insufficient stock for medication [{$item->medication_name}]. Prescribed: {$requestedQty} units, Available in Stock: {$stockData->availableQuantity} units.")
                             ->withInput();
            }

            $lot = !empty($payload['lot_number']) ? $payload['lot_number'] : (!empty($request->input('lot_number')) ? $request->input('lot_number') : $stockData->lotNumber);
            $exp = !empty($payload['expiry_date']) ? $payload['expiry_date'] : (!empty($request->input('expiry_date')) ? $request->input('expiry_date') : $stockData->expiryDate);

            if (empty($lot)) {
                return back()->with('error', "Lot / Batch number is missing for medication [{$item->medication_name}].")
                             ->withInput();
            }

            if (empty($exp) || strtotime($exp) <= strtotime($todayStr) || ! $stockData->isUnexpired()) {
                return back()->with('error', "Medication [{$item->medication_name}] stock batch is expired or has an invalid expiry date ({$exp}).")
                             ->withInput();
            }

            $selectedPayloads[$item->id]['resolved_lot'] = $lot;
            $selectedPayloads[$item->id]['resolved_exp'] = $exp;
            $selectedPayloads[$item->id]['resolved_qty'] = $requestedQty;
        }

        // 3. Process dispensing batch inside a DB Transaction with atomic row locking (Phase 2 / F-02 & Phase 6 / F-06)
        try {
            $firstRecord = DB::transaction(function () use ($items, $selectedPayloads, $request, $prescription) {
                $createdRecords = [];
                $itemIds = $items->pluck('id')->sort()->values()->all();
                $lockedItems = PrescriptionItem::whereIn('id', $itemIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $usePersistentBatches = ($this->stockProvider instanceof DatabaseMedicationStockProvider)
                    && Schema::hasTable('pharmacy_inventory_batches')
                    && PharmacyInventoryBatch::count() > 0;

                /** @var PrescriptionItem $item */
                foreach ($items as $item) {
                    /** @var PrescriptionItem $lockedItem */
                    $lockedItem = $lockedItems->get($item->id) ?? $item;
                    $payload = $selectedPayloads[$item->id] ?? [];

                    $alreadyConsumedQty = $this->dispensingLedger->getConsumedQuantity($lockedItem, false);
                    $remainingAuthorized = max(0, (int) $lockedItem->quantity - $alreadyConsumedQty);

                    $qty  = $payload['resolved_qty'] ?? (!empty($payload['quantity_dispensed']) ? (int)$payload['quantity_dispensed'] : (int)$request->input('quantity_dispensed', $remainingAuthorized));
                    $lot  = $payload['resolved_lot'] ?? (!empty($payload['lot_number']) ? $payload['lot_number'] : $request->input('lot_number'));
                    $exp  = $payload['resolved_exp'] ?? (!empty($payload['expiry_date']) ? $payload['expiry_date'] : $request->input('expiry_date'));
                    $note = !empty($payload['notes']) ? $payload['notes'] : $request->input('notes');

                    if ($qty > $remainingAuthorized) {
                        throw ValidationException::withMessages([
                            'items' => "Dispensing quantity for {$lockedItem->medication_name} ({$qty}) exceeds remaining authorized quantity ({$remainingAuthorized}).",
                        ]);
                    }

                    // Determine net physical stock to deduct (preventing double deduction if already deducted by an active POS/Inpatient charge)
                    $netPhysicalDeduct = $this->dispensingLedger->resolveNetPhysicalDeduction(
                        $lockedItem->id,
                        $prescription->id,
                        $lockedItem->medication_name,
                        $qty,
                        'clinical_dispense'
                    );

                    $deductionResult = null;
                    if ($usePersistentBatches && $netPhysicalDeduct > 0) {
                        $deductionResult = $this->stockProvider->lockAndDeductStock(
                            codeOrName: $lockedItem->medication_name,
                            quantityToDeduct: $netPhysicalDeduct,
                            movementType: PharmacyStockMovement::TYPE_CLINICAL_DISPENSING,
                            referenceType: DispensingRecord::class,
                            referenceId: null,
                            referenceNo: $prescription->prescription_no,
                            performedBy: Auth::id(),
                            reason: "Clinical dispensing for Prescription [{$prescription->prescription_no}]."
                        );
                        if (empty($payload['lot_number']) && empty($request->input('lot_number')) && ! empty($deductionResult['primary_lot'])) {
                            $lot = $deductionResult['primary_lot'];
                        }
                        if (empty($payload['expiry_date']) && empty($request->input('expiry_date')) && ! empty($deductionResult['primary_expiry'])) {
                            $exp = $deductionResult['primary_expiry'];
                        }
                    }

                    // Create dispensing record
                    $dispensing = DispensingRecord::create([
                        'prescription_item_id' => $lockedItem->id,
                        'pharmacist_id'        => Auth::id(),
                        'quantity_dispensed'   => $qty,
                        'lot_number'           => $lot,
                        'expiry_date'          => $exp,
                        'notes'                => $note,
                        'dispensed_at'         => now(),
                    ]);

                    if (! empty($deductionResult['movements'])) {
                        foreach ($deductionResult['movements'] as $mov) {
                            $mov->update(['reference_id' => $dispensing->id]);
                        }
                    }

                    // Mark item as Dispensed only when cumulative consumed quantity meets or exceeds authorized quantity
                    if (($alreadyConsumedQty + $qty) >= (int) $lockedItem->quantity) {
                        $lockedItem->update(['status' => 'Dispensed']);
                    }

                    // Audit log entry per item
                    ActivityLog::create([
                        'user_id'       => Auth::id(),
                        'action'        => 'Medication Dispensed',
                        'module'        => 'Pharmacy',
                        'description'   => "Dispensed [{$lockedItem->medication_name}] (Qty: {$qty}, Lot: {$lot}) for Prescription [{$prescription->prescription_no}].",
                        'loggable_type' => DispensingRecord::class,
                        'loggable_id'   => $dispensing->id,
                        'ip_address'    => request()->ip(),
                        'logged_at'     => now(),
                    ]);

                    $createdRecords[] = $dispensing;
                }

                // 4. Recalculate parent prescription status:
                // Remains Pending while any prescribed quantities remain unfulfilled; transitions to Dispensed once all items are fulfilled.
                $pendingItemsCount = $prescription->items()->where('status', 'Pending')->count();
                $newStatus = ($pendingItemsCount === 0) ? Prescription::STATUS_DISPENSED : Prescription::STATUS_PENDING;
                $rxUpdate = ['status' => $newStatus];
                if ($request->boolean('safety_checks_confirmed') && ! $prescription->verified_at) {
                    $rxUpdate['verified_by'] = Auth::id();
                    $rxUpdate['verified_at'] = now();
                }
                $prescription->update($rxUpdate);

                // Automatically complete any Paid Outpatient POS transactions linked to this prescription
                // once clinical medication dispensing has succeeded.
                $dispSnapshot = ($newStatus === Prescription::STATUS_DISPENSED) ? 'Dispensed' : 'Partially Dispensed';
                $linkedOutpatientTxns = PharmacyPosTransaction::where('prescription_id', $prescription->id)
                    ->where('patient_type', 'Outpatient')
                    ->where('payment_status', PharmacyPosTransaction::PAY_PAID)
                    ->whereNull('status')
                    ->lockForUpdate()
                    ->get();

                foreach ($linkedOutpatientTxns as $posTxn) {
                    $posTxn->syncAutomaticCompletion($dispSnapshot);
                }

                return reset($createdRecords);
            });
        } catch (ValidationException $e) {
            $firstErr = collect($e->errors())->flatten()->first() ?: 'Dispensing validation failed.';
            return back()->withErrors($e->errors())->with('error', $firstErr)->withInput();
        }

        $count = count($items);
        $message = $count === 1
            ? 'Medication dispensed successfully and inventory batch logged.'
            : "Successfully batch-dispensed {$count} medications for Prescription #{$prescription->prescription_no}.";

        if ($count === 1 && $firstRecord) {
            return redirect()->route('pharmacy.dispensing.show', $firstRecord)
                             ->with('success', $message);
        }

        return redirect()->route('pharmacy.prescriptions.show', $prescription)
                         ->with('success', $message);
    }

    public function show(DispensingRecord $dispensing): View
    {
        $this->authorizeDispensingView($dispensing);

        $dispensing->load([
            'prescriptionItem.prescription.patient',
            'prescriptionItem.prescription.doctor',
            'pharmacist'
        ]);

        return view('pharmacy.dispensing.show', compact('dispensing'));
    }

    // Immutable records
    public function edit(DispensingRecord $dispensing): View { abort(403, 'Dispensing records cannot be edited once recorded.'); }
    public function update(Request $request, DispensingRecord $dispensing): RedirectResponse { abort(403); }
    public function destroy(DispensingRecord $dispensing): RedirectResponse { abort(403); }

    /** Print-friendly view for dispensing record. */
    public function print(DispensingRecord $dispensing): View
    {
        $this->authorizeDispensingView($dispensing);

        $dispensing->load([
            'prescriptionItem.prescription.patient',
            'prescriptionItem.prescription.doctor',
            'pharmacist'
        ]);

        return view('pharmacy.dispensing.print', compact('dispensing'));
    }
}
