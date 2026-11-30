<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePrescriptionRequest;
use App\Models\ActivityLog;
use App\Models\DispensingRecord;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * PrescriptionController — manages the direct Doctor -> Pharmacy (Pending) -> Dispensing (Dispensed) workflow.
 */
class PrescriptionController extends Controller
{
    public function __construct(
        protected MedicationStockProviderInterface $stockProvider
    ) {}

    public function index(Request $request): View
    {
        $baseQuery = Prescription::query();

        /** @var User|null $user */
        $user = Auth::user();
        if ($user?->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'pharmacist'])) {
            $baseQuery->where('doctor_id', Auth::id());
        }

        // Simplified operational counts (Pending + Dispensed) with exception records tracked separately
        $counts = [
            'all'        => (clone $baseQuery)->whereIn('status', Prescription::OPERATIONAL_STATUSES)->count(),
            'pending'    => (clone $baseQuery)->where('status', Prescription::STATUS_PENDING)->count(),
            'dispensed'  => (clone $baseQuery)->where('status', Prescription::STATUS_DISPENSED)->count(),
            'exceptions' => (clone $baseQuery)->whereIn('status', Prescription::EXCEPTION_STATUSES)->count(),
        ];

        $query = (clone $baseQuery)->with([
            'patient',
            'doctor',
            'items.dispensingRecords',
            'verifiedBy',
            'rejectedBy',
            'dispensingHoldBy',
            'clarificationRequestedBy',
        ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('prescription_no', 'like', "%{$search}%")
                  ->orWhere('diagnosis', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($p) use ($search) {
                      $p->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) like ?", ["%{$search}%"])
                        ->orWhereRaw("CONCAT(last_name, ', ', first_name) like ?", ["%{$search}%"])
                        ->orWhere('patient_no', 'like', "%{$search}%")
                        ->orWhere('ward', 'like', "%{$search}%")
                        ->orWhere('bed_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('items', fn($i) => $i->where('medication_name', 'like', "%{$search}%"));
            });
        }

        if ($patientType = $request->input('patient_type')) {
            if (in_array($patientType, ['Inpatient', 'Outpatient'], true)) {
                $query->whereHas('patient', fn($p) => $p->where('patient_type', $patientType));
            }
        }

        $explicitStatus = $request->input('status');
        $queue          = $request->input('queue');

        if ($explicitStatus && in_array($explicitStatus, array_merge(Prescription::OPERATIONAL_STATUSES, Prescription::EXCEPTION_STATUSES), true)) {
            $query->where('status', $explicitStatus);
        } elseif ($queue === 'pending') {
            $query->where('status', Prescription::STATUS_PENDING);
        } elseif ($queue === 'dispensed') {
            $query->where('status', Prescription::STATUS_DISPENSED);
        } elseif ($queue === 'exceptions') {
            $query->whereIn('status', Prescription::EXCEPTION_STATUSES);
        } else {
            // Operational default (All Prescriptions tab): keep exception records separate from operational tabs
            $query->whereIn('status', Prescription::OPERATIONAL_STATUSES);
        }

        $prescriptions     = $query->latest()->paginate(15)->withQueryString();
        $statuses          = Prescription::OPERATIONAL_STATUSES;
        $exceptionStatuses = Prescription::EXCEPTION_STATUSES;

        // Recent dispensing history for quick reference on the Prescription Management workspace
        $recentDispensings = DispensingRecord::with(['prescriptionItem.prescription.patient', 'pharmacist'])
            ->when(
                $user?->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'pharmacist']),
                fn($q) => $q->whereHas('prescriptionItem.prescription', fn($pq) => $pq->where('doctor_id', Auth::id()))
            )
            ->latest('dispensed_at')
            ->take(8)
            ->get();

        return view('pharmacy.prescriptions.index', compact(
            'prescriptions',
            'statuses',
            'exceptionStatuses',
            'counts',
            'recentDispensings'
        ));
    }

    public function create(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can create prescriptions.');
        $patients = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name', 'patient_type', 'ward', 'bed_number']);

        return view('pharmacy.prescriptions.create', compact('patients'));
    }

    public function store(StorePrescriptionRequest $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can create prescriptions.');

        $prescription = DB::transaction(function () use ($request) {
            $seq = Prescription::count() + 1;
            do {
                $rxNo = 'RX-' . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (Prescription::where('prescription_no', $rxNo)->exists());

            $rx = Prescription::create([
                'prescription_no' => $rxNo,
                'patient_id'      => $request->patient_id,
                'doctor_id'       => Auth::id(),
                'diagnosis'       => $request->diagnosis,
                'notes'           => $request->notes,
                'status'          => Prescription::STATUS_PENDING,
                'prescribed_at'   => now(),
            ]);

            foreach ($request->items as $item) {
                PrescriptionItem::create(array_merge($item, [
                    'prescription_id' => $rx->id,
                    'status'          => 'Pending',
                ]));
            }

            return $rx;
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Prescription Submitted to Pharmacy',
            'module'        => 'Pharmacy',
            'description'   => "Prescription [{$prescription->prescription_no}] was submitted directly to Pharmacy (Pending).",
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('pharmacy.prescriptions.index')
                         ->with('success', "Prescription {$prescription->prescription_no} submitted directly to Pharmacy.");
    }

    public function show(Prescription $prescription): View
    {
        $this->authorizePrescriptionView($prescription);

        $prescription->load([
            'patient',
            'doctor',
            'items.dispensingRecords.pharmacist',
            'items.dispensingRecords.posTransaction',
            'verifiedBy',
            'rejectedBy',
            'dispensingHoldBy',
            'clarificationRequestedBy',
            'posTransactions.pharmacist',
        ]);

        $stockDataMap = [];
        foreach ($prescription->items as $item) {
            $stockDataMap[$item->id] = $this->stockProvider->getMedicationStock($item);
        }

        return view('pharmacy.prescriptions.show', compact('prescription', 'stockDataMap'));
    }

    public function edit(Prescription $prescription): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can edit prescriptions.');
        abort_if((int) $prescription->doctor_id !== (int) Auth::id(), 403, 'You can only edit your own prescriptions.');
        abort_if(! in_array($prescription->status, [Prescription::STATUS_PENDING, Prescription::STATUS_RETURNED], true), 403, 'Only pending or returned prescriptions can be edited.');

        $hasDispensedItems = DispensingRecord::whereIn('prescription_item_id', $prescription->items()->pluck('id'))->exists();
        abort_if($hasDispensedItems, 403, 'Prescriptions that already have dispensed medications cannot be edited.');

        $patients = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name']);

        return view('pharmacy.prescriptions.edit', compact('prescription', 'patients'));
    }

    public function update(StorePrescriptionRequest $request, Prescription $prescription): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can edit prescriptions.');
        abort_if((int) $prescription->doctor_id !== (int) Auth::id(), 403, 'You can only edit your own prescriptions.');
        abort_if(! in_array($prescription->status, [Prescription::STATUS_PENDING, Prescription::STATUS_RETURNED], true), 403, 'Only pending or returned prescriptions can be edited.');

        $hasDispensedItems = DispensingRecord::whereIn('prescription_item_id', $prescription->items()->pluck('id'))->exists();
        abort_if($hasDispensedItems, 403, 'Prescriptions that already have dispensed medications cannot be modified.');

        DB::transaction(function () use ($request, $prescription) {
            $updatePayload = [
                'diagnosis'        => $request->diagnosis,
                'notes'            => $request->notes,
                'status'           => Prescription::STATUS_PENDING,
                'rejection_reason' => null,
                'rejected_by'      => null,
                'rejected_at'      => null,
            ];

            if (Schema::hasColumn('prescriptions', 'dispensing_hold')) {
                $updatePayload['dispensing_hold'] = false;
            }
            if (Schema::hasColumn('prescriptions', 'clarification_requested') && $prescription->clarification_requested) {
                $updatePayload['clarification_requested']   = false;
                $updatePayload['clarification_resolved_at'] = now();
            }

            $prescription->update($updatePayload);

            $prescription->items()->delete();
            foreach ($request->items as $item) {
                PrescriptionItem::create(array_merge($item, [
                    'prescription_id' => $prescription->id,
                    'status'          => 'Pending',
                ]));
            }
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Prescription Updated',
            'module'        => 'Pharmacy',
            'description'   => "Prescription [{$prescription->prescription_no}] was updated and resubmitted to Pharmacy (Pending).",
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('pharmacy.prescriptions.show', $prescription)
                         ->with('success', 'Prescription updated and submitted to Pharmacy.');
    }

    public function destroy(Prescription $prescription): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can cancel prescriptions.');
        abort_if((int) $prescription->doctor_id !== (int) Auth::id(), 403, 'You can only cancel your own prescriptions.');
        abort_if(! in_array($prescription->status, [Prescription::STATUS_PENDING, Prescription::STATUS_RETURNED], true), 403, 'Only pending or returned prescriptions can be cancelled.');

        $hasDispensedItems = DispensingRecord::whereIn('prescription_item_id', $prescription->items()->pluck('id'))->exists();
        abort_if($hasDispensedItems, 403, 'Prescriptions with dispensed medications cannot be cancelled.');

        $prescription->update(['status' => Prescription::STATUS_CANCELLED]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Prescription Cancelled',
            'module'        => 'Pharmacy',
            'description'   => "Prescription [{$prescription->prescription_no}] was cancelled by prescribing physician.",
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('pharmacy.prescriptions.index')
                         ->with('success', 'Prescription cancelled.');
    }

    /**
     * Record pharmacist clinical review notes (optional legacy endpoint retained for route/permission compatibility).
     * Does NOT create a separate 'Verified' status; prescriptions stay Pending until dispensed.
     */
    public function verify(Request $request, Prescription $prescription): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('pharmacist'), 403, 'Only pharmacists can perform prescription safety review.');
        abort_if($prescription->status !== Prescription::STATUS_PENDING, 403, 'Only pending prescriptions can be reviewed.');

        $validated = $request->validate([
            'verification_notes' => 'nullable|string|max:1000',
        ]);

        $prescription->update([
            'verified_by'        => Auth::id(),
            'verified_at'        => now(),
            'verification_notes' => $validated['verification_notes'] ?? $prescription->verification_notes,
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Prescription Safety Review Recorded',
            'module'        => 'Pharmacy',
            'description'   => "Pharmacist recorded clinical safety review notes for Prescription [{$prescription->prescription_no}].",
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Clinical safety review recorded. Prescription is ready for dispensing.');
    }

    /**
     * Pharmacist places dispensing on hold due to a safety concern without cancelling or altering the doctor's prescription.
     */
    public function holdDispensing(Request $request, Prescription $prescription): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user?->hasRole('pharmacist') || (! $user->hasPermission('pms.dispense') && ! $user->hasPermission('pms.prescriptions.verify')),
            403,
            'Only authorized pharmacists can place prescription dispensing on hold.'
        );
        abort_if($prescription->status !== Prescription::STATUS_PENDING, 403, 'Only pending prescriptions can be placed on dispensing hold.');

        $validated = $request->validate([
            'hold_reason' => 'required|string|min:3|max:1000',
        ], [
            'hold_reason.required' => 'Please provide a clinical safety reason for placing dispensing on hold.',
        ]);

        $prescription->update([
            'dispensing_hold'        => true,
            'dispensing_hold_reason' => trim($validated['hold_reason']),
            'dispensing_hold_by'     => $user->id,
            'dispensing_hold_at'     => now(),
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Prescription Dispensing Placed on Hold',
            'module'        => 'Pharmacy',
            'description'   => "Pharmacist placed dispensing on hold for Prescription [{$prescription->prescription_no}] without altering the doctor's order. Reason: {$validated['hold_reason']}",
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Dispensing placed on safety hold. The original prescription remains intact and Pending.');
    }

    /**
     * Pharmacist releases an active dispensing hold once the safety concern has been resolved.
     */
    public function releaseHold(Request $request, Prescription $prescription): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user?->hasRole('pharmacist') || (! $user->hasPermission('pms.dispense') && ! $user->hasPermission('pms.prescriptions.verify')),
            403,
            'Only authorized pharmacists can release a dispensing hold.'
        );
        abort_if($prescription->status !== Prescription::STATUS_PENDING, 403, 'Only pending prescriptions can have a dispensing hold released.');
        abort_if(! $prescription->isOnDispensingHold(), 403, 'This prescription is not currently on dispensing hold.');

        $validated = $request->validate([
            'release_notes' => 'nullable|string|max:1000',
        ]);

        $updatePayload = [
            'dispensing_hold' => false,
        ];
        if ($prescription->hasOpenClarificationRequest()) {
            $updatePayload['clarification_requested']   = false;
            $updatePayload['clarification_resolved_at'] = now();
        }
        $prescription->update($updatePayload);

        $noteSuffix = ! empty(trim((string) ($validated['release_notes'] ?? '')))
            ? ' Resolution notes: ' . trim((string) $validated['release_notes'])
            : '';

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Prescription Dispensing Hold Released',
            'module'        => 'Pharmacy',
            'description'   => "Pharmacist released dispensing hold for Prescription [{$prescription->prescription_no}].{$noteSuffix}",
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Dispensing hold released. Prescription is ready for dispensing.');
    }

    /**
     * Pharmacist requests clarification from the prescribing doctor with mandatory reason.
     * Does NOT cancel, delete, or alter the original doctor's prescription.
     */
    public function requestClarification(Request $request, Prescription $prescription): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user?->hasRole('pharmacist') || (! $user->hasPermission('pms.dispense') && ! $user->hasPermission('pms.prescriptions.verify')),
            403,
            'Only authorized pharmacists can request doctor clarification.'
        );
        abort_if($prescription->status !== Prescription::STATUS_PENDING, 403, 'Clarification can only be requested for pending prescriptions.');

        $validated = $request->validate([
            'clarification_reason' => 'required|string|min:3|max:1000',
            'place_on_hold'        => 'nullable|boolean',
        ], [
            'clarification_reason.required' => 'Please provide a reason for requesting clarification from the prescribing doctor.',
        ]);

        $reason      = trim($validated['clarification_reason']);
        $placeOnHold = $request->has('place_on_hold')
            ? filter_var($request->input('place_on_hold'), FILTER_VALIDATE_BOOLEAN)
            : true;

        $updatePayload = [
            'clarification_requested'    => true,
            'clarification_reason'       => $reason,
            'clarification_requested_by' => $user->id,
            'clarification_requested_at' => now(),
            'clarification_resolved_at'  => null,
        ];

        if ($placeOnHold) {
            $updatePayload['dispensing_hold']        = true;
            $updatePayload['dispensing_hold_reason'] = $reason;
            $updatePayload['dispensing_hold_by']     = $user->id;
            $updatePayload['dispensing_hold_at']     = now();
        }

        $prescription->update($updatePayload);

        if ($prescription->doctor_id && Schema::hasTable('notifications')) {
            Notification::create([
                'user_id'    => $prescription->doctor_id,
                'type'       => 'prescription_clarification',
                'title'      => "Pharmacy Clarification Requested — {$prescription->prescription_no}",
                'message'    => "Pharmacist {$user->name} requested clarification on {$prescription->prescription_no}: {$reason}",
                'module'     => 'Pharmacy',
                'target_url' => route('pharmacy.prescriptions.show', $prescription),
                'priority'   => 'normal',
                'is_read'    => false,
            ]);
        }

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Prescription Clarification Requested',
            'module'        => 'Pharmacy',
            'description'   => sprintf(
                'Pharmacist requested clarification from prescribing doctor for Prescription [%s]%s. Reason: %s',
                $prescription->prescription_no,
                $placeOnHold ? ' (dispensing placed on hold)' : '',
                $reason
            ),
            'loggable_type' => Prescription::class,
            'loggable_id'   => $prescription->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Clarification request sent to the prescribing doctor. The original prescription remains intact.');
    }

    /**
     * Pharmacy staff are strictly prohibited from rejecting, cancelling, or altering a doctor's prescription.
     * Retained endpoint returns 403 to prevent unauthorized cancellation/modification via direct requests.
     */
    public function reject(Request $request, Prescription $prescription): RedirectResponse
    {
        abort(
            403,
            "Pharmacy staff cannot cancel, reject, or modify a doctor's prescription. Place dispensing on hold or request clarification from the prescribing doctor instead."
        );
    }

    /** Print-friendly view for prescription (Rx). */
    public function print(Prescription $prescription): View
    {
        $this->authorizePrescriptionView($prescription);

        $prescription->load('patient', 'doctor', 'items');

        return view('pharmacy.prescriptions.print', compact('prescription'));
    }

    protected function authorizePrescriptionView(Prescription $prescription): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        if ($user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'pharmacist'])) {
            $isPrescribingDoctor = (int) $prescription->doctor_id === (int) $user->id;
            $isAuthorizedPatient = $prescription->patient && $prescription->patient->isAuthorizedForDoctor($user);

            abort_if(! $isPrescribingDoctor && ! $isAuthorizedPatient, 403, 'You are not authorized to view this prescription.');
        }
    }
}
