<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectLabResultRequest;
use App\Http\Requests\StoreLabResultRequest;
use App\Models\ActivityLog;
use App\Models\LabRequestItem;
use App\Models\LabResult;
use App\Models\LabResultCorrection;
use App\Models\User;
use App\Services\Lab\CriticalAlertService;
use App\Services\Lab\SpecimenWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * LabResultController — Encodes, validates, and releases lab results.
 * Integrated with Specimen Acceptance gating and Critical Value Alerts.
 */
class LabResultController extends Controller
{
    public function __construct(
        protected SpecimenWorkflowService $specimenService,
        protected CriticalAlertService $criticalAlertService
    ) {}

    public function index(Request $request): View
    {
        $query = LabResult::with('requestItem.labTest', 'requestItem.labRequest.patient', 'technologist', 'criticalAlerts');

        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->hasRole('doctor') && ! $currentUser->hasAnyRole(['admin', 'super_admin'])) {
            $query->where('status', 'Released')
                  ->whereHas('requestItem.labRequest', function ($q) use ($currentUser) {
                      $q->where('doctor_id', $currentUser->id);
                  });
        } elseif ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $labResults = $query->latest()->paginate(15)->withQueryString();
        $statuses   = ['Pending', 'Encoded', 'Validated', 'Released'];

        return view('lab.results.index', compact('labResults', 'statuses'));
    }

    public function create(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can encode laboratory results.');

        // Only list test items whose current specimen has been accepted and is eligible for testing
        $pendingItems = LabRequestItem::whereDoesntHave('result')
            ->with('labRequest.patient', 'labRequest.specimens', 'labTest', 'specimens', 'currentSpecimenAssignment.specimen')
            ->get()
            ->filter(fn (LabRequestItem $item) => $item->isEligibleForTesting())
            ->values();

        return view('lab.results.create', compact('pendingItems'));
    }

    public function store(StoreLabResultRequest $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can encode laboratory results.');

        $request->validate([
            'lab_request_item_id' => ['required', 'integer', 'exists:lab_request_items,id'],
        ]);

        $item = LabRequestItem::with('labRequest.specimens', 'specimens', 'labTest', 'result')
            ->findOrFail($request->lab_request_item_id);

        if ($item->result) {
            return back()->withErrors(['lab_request_item_id' => 'A result has already been encoded for this laboratory test.'])->withInput();
        }

        if (! $item->isEligibleForTesting()) {
            return back()
                ->withErrors(['lab_request_item_id' => 'Testing cannot begin until the required specimen for this test is physically received, inspected, and accepted.'])
                ->withInput();
        }

        $alert = null;
        $labResult = DB::transaction(function () use ($request, $item, $user, &$alert) {
            $result = LabResult::create([
                'lab_request_item_id' => $item->id,
                'technologist_id'     => Auth::id(),
                'result_value'        => $request->result_value,
                'remarks'             => $request->remarks,
                'status'              => 'Encoded',
            ]);

            $item->update(['status' => 'Completed']);

            $alert = $this->criticalAlertService->evaluateResult($result, $user);

            return $result;
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Encoded',
            'module'        => 'Laboratory',
            'severity'      => $alert ? ActivityLog::SEVERITY_WARNING : ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Lab result #{$labResult->id} encoded for request item #{$item->id}." . ($alert ? " Critical Alert [{$alert->alert_no}] triggered." : ''),
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        $msg = 'Lab result encoded successfully.';
        if ($alert) {
            $msg .= " Critical Alert {$alert->alert_no} ({$alert->alert_level}) was triggered and queued for verification and physician notification.";
        }

        return redirect()->route('lab.results.index')->with('success', $msg);
    }

    public function show(LabResult $labResult): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->hasRole('doctor') && ! $currentUser->hasAnyRole(['admin', 'super_admin'])) {
            $labRequest = $labResult->requestItem?->labRequest;
            abort_if(! $labRequest || $labRequest->doctor_id !== $currentUser->id, 403, 'Unauthorized access to another physician\'s patient results.');
            abort_if($labResult->status !== 'Released', 403, 'Laboratory result has not been released yet.');
        }

        $labResult->load([
            'requestItem.labTest.category',
            'requestItem.labTest.activeReferenceRanges',
            'requestItem.currentSpecimenAssignment.specimen',
            'requestItem.specimens',
            'requestItem.labRequest.patient',
            'requestItem.labRequest.doctor',
            'requestItem.labRequest.specimens',
            'requestItem.labRequest.items.labTest.category',
            'requestItem.labRequest.items.labTest.activeReferenceRanges',
            'requestItem.labRequest.items.result.technologist',
            'requestItem.labRequest.items.result.validatedBy',
            'requestItem.labRequest.items.result.releasedBy',
            'requestItem.labRequest.items.result.criticalAlerts',
            'requestItem.labRequest.items.result.corrections',
            'technologist',
            'validatedBy',
            'releasedBy',
            'criticalAlerts',
            'corrections.correctedBy',
            'corrections.originalValidatedBy',
            'corrections.originalReleasedBy',
        ]);

        $isDoctorOnly = $currentUser
            && $currentUser->hasRole('doctor')
            && ! $currentUser->hasAnyRole(['med-tech', 'admin', 'super_admin']);

        $labRequest = $labResult->requestItem?->labRequest;
        $specimen   = $labResult->requestItem?->currentSpecimen();

        // Build rows for the clinical results table (one row per test on this request that has a visible result)
        $reportRows = collect();
        if ($labRequest) {
            foreach ($labRequest->items->unique('id') as $reqItem) {
                $res = $reqItem->result;
                if (! $res) {
                    continue;
                }
                if ($isDoctorOnly && $res->status !== 'Released') {
                    continue;
                }
                $res->setRelation('requestItem', $reqItem);
                $reportRows->push([
                    'item'         => $reqItem,
                    'result'       => $res,
                    'presentation' => $res->presentation(),
                    'is_current'   => $res->id === $labResult->id,
                ]);
            }
        }

        if ($reportRows->isEmpty()) {
            $reportRows->push([
                'item'         => $labResult->requestItem,
                'result'       => $labResult,
                'presentation' => $labResult->presentation(),
                'is_current'   => true,
            ]);
        }

        $presentation = $labResult->presentation();
        $canCorrect   = $labResult->status === 'Released'
            && $currentUser
            && $currentUser->hasRole('med-tech')
            && $currentUser->hasPermission('lis.results.correct');

        return view('lab.results.show', compact(
            'labResult',
            'labRequest',
            'specimen',
            'presentation',
            'reportRows',
            'canCorrect'
        ));
    }

    public function edit(LabResult $labResult): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can edit laboratory results.');
        abort_if($labResult->status === 'Released', 403, 'Released results cannot be edited. Use the authorized correction workflow instead.');

        $labResult->load('requestItem.labTest');

        return view('lab.results.edit', compact('labResult'));
    }

    public function update(StoreLabResultRequest $request, LabResult $labResult): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can edit laboratory results.');
        abort_if($labResult->status === 'Released', 403, 'Released results cannot be edited. Use the authorized correction workflow instead.');

        $wasValidated = $labResult->status === 'Validated';

        DB::transaction(function () use ($request, $labResult, $user) {
            // Re-encoding invalidates any prior validation: clear stale attribution rather than keep a
            // "Validated By" that no longer applies to the edited value.
            $labResult->update([
                'result_value' => $request->result_value,
                'remarks'      => $request->remarks,
                'status'       => 'Encoded',
                'validated_by' => null,
                'validated_at' => null,
            ]);

            $this->criticalAlertService->evaluateResult($labResult->fresh(), $user);
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Updated',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Lab result #{$labResult->id} updated." . ($wasValidated ? ' Prior validation was cleared; the result must be validated again before release.' : ''),
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('lab.results.show', $labResult)
                         ->with('success', 'Result updated successfully.');
    }

    /**
     * Authorized correction of a RELEASED result. Never overwrites silently:
     * the original value and its validation/release attribution are preserved in `lab_result_corrections`,
     * together with the corrected value, a mandatory reason, the correcting user, and a timestamp.
     */
    public function correct(CorrectLabResultRequest $request, LabResult $labResult): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.correct')), 403, 'Only authorized laboratory personnel can correct released laboratory results.');
        abort_if($labResult->status !== 'Released', 403, 'Only released results use the correction workflow. Unreleased results can be edited directly.');

        $newValue   = (string) $request->result_value;
        $newRemarks = $request->filled('remarks') ? trim((string) $request->remarks) : $labResult->remarks;

        if ($newValue === (string) $labResult->result_value && (string) $newRemarks === (string) $labResult->remarks) {
            return back()->withErrors(['result_value' => 'The corrected result is identical to the current released result. Nothing to correct.'])->withInput();
        }

        $originalValue = $labResult->result_value;

        $correction = DB::transaction(function () use ($labResult, $user, $request, $newValue, $newRemarks) {
            $locked = LabResult::whereKey($labResult->id)->lockForUpdate()->firstOrFail();

            $record = LabResultCorrection::create([
                'lab_result_id'         => $locked->id,
                'original_value'        => $locked->result_value,
                'original_remarks'      => $locked->remarks,
                'original_status'       => $locked->status,
                'original_validated_by' => $locked->validated_by,
                'original_validated_at' => $locked->validated_at,
                'original_released_by'  => $locked->released_by,
                'original_released_at'  => $locked->released_at,
                'corrected_value'       => $newValue,
                'corrected_remarks'     => $newRemarks,
                'reason'                => trim((string) $request->correction_reason),
                'corrected_by'          => $user->id,
                'corrected_at'          => now(),
            ]);

            // Original validation / release attribution is intentionally left untouched (never fabricated or replaced);
            // the correction record carries the corrector and timestamp.
            $locked->update([
                'result_value' => $newValue,
                'remarks'      => $newRemarks,
            ]);

            $this->criticalAlertService->evaluateResult($locked->fresh(), $user);

            $labRequest = $locked->requestItem?->labRequest;
            if ($labRequest?->doctor_id) {
                \App\Services\NotificationService::notifyUser(
                    $labRequest->doctor_id,
                    'lab_result',
                    'Laboratory Result Corrected',
                    "A released laboratory result for Request {$labRequest->request_no} was corrected. Please review the updated result.",
                    'lis',
                    route('lab.results.show', $locked),
                    'urgent'
                );
            }

            return $record;
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Corrected',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => sprintf(
                'Released lab result #%d corrected (correction #%d). Original: "%s" → Corrected: "%s". Reason: %s',
                $labResult->id,
                $correction->id,
                (string) $originalValue,
                $newValue,
                $correction->reason
            ),
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('lab.results.show', $labResult)
                         ->with('success', 'Released result corrected. The original result and correction history have been preserved.');
    }

    public function destroy(LabResult $labResult): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can delete laboratory results.');
        abort_if($labResult->status !== 'Encoded', 403, 'Only encoded results can be deleted.');

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Deleted',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Lab result #{$labResult->id} deleted.",
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        $labResult->delete();

        return redirect()->route('lab.results.index')
                         ->with('success', 'Result deleted.');
    }

    /** Validate (approve) a lab result before release. */
    public function validate(LabResult $labResult): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.verify')), 403, 'Only authorized personnel with verification authority can validate laboratory results.');
        abort_if($labResult->status !== 'Encoded', 403, 'Only encoded results can be validated.');

        if ($blocked = $this->blockNonConformingResult($labResult)) {
            return $blocked;
        }

        DB::transaction(function () use ($labResult, $user) {
            $labResult->update([
                'status'       => 'Validated',
                'validated_by' => Auth::id(),
                'validated_at' => now(),
            ]);

            $this->criticalAlertService->syncVerificationFromResult($labResult, $user);
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Validated',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Lab result #{$labResult->id} validated and approved for release.",
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Result validated successfully.');
    }

    /** Release the validated result to the ordering doctor. */
    public function release(LabResult $labResult): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.release')), 403, 'Only authorized personnel with release authority can release laboratory results.');
        abort_if($labResult->status !== 'Validated', 403, 'Only validated results can be released.');

        if ($blocked = $this->blockNonConformingResult($labResult)) {
            return $blocked;
        }

        DB::transaction(function () use ($labResult, $user) {
            $labResult->update([
                'status'      => 'Released',
                'released_by' => Auth::id(),
                'released_at' => now(),
            ]);

            $item = $labResult->requestItem;
            if ($item) {
                $this->specimenService->markCompletedForItem($item, $user);
            }

            // Synchronize overall request status (Partially Completed vs Completed)
            $labRequest = $labResult->requestItem->labRequest;
            $labRequest->syncOverallStatus();

            if ($labRequest->doctor_id) {
                \App\Services\NotificationService::notifyUser(
                    $labRequest->doctor_id,
                    'lab_result',
                    'Laboratory Result Released',
                    "Lab result for Request {$labRequest->request_no} is now available.",
                    'lis',
                    route('lab.results.show', $labResult),
                    'urgent'
                );
            }
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Released',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Lab result #{$labResult->id} released to ordering physician.",
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Result released successfully.');
    }

    /**
     * Prevent validation/release of a stored value that does not conform to the Test Catalog result format
     * (e.g. text recorded on a quantitative test). The result must be edited first.
     */
    protected function blockNonConformingResult(LabResult $labResult): ?RedirectResponse
    {
        $labResult->loadMissing('requestItem.labTest');
        $presentation = $labResult->presentation();

        if (! $presentation['format_valid']) {
            return back()->withErrors([
                'result_value' => ($labResult->requestItem?->labTest?->name ?? 'This test') . ': ' . $presentation['format_issue'] . ' Edit the result to a value that matches the Test Catalog format before validation or release.',
            ]);
        }

        return null;
    }

    /** Print-friendly view for individual lab result. */
    public function print(LabResult $labResult): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->hasRole('doctor') && ! $currentUser->hasAnyRole(['admin', 'super_admin'])) {
            $labRequest = $labResult->requestItem?->labRequest;
            abort_if(! $labRequest || $labRequest->doctor_id !== $currentUser->id, 403, 'Unauthorized access.');
            abort_if($labResult->status !== 'Released', 403, 'Laboratory result has not been released yet.');
        }

        $labRequest = $labResult->requestItem->labRequest;
        $labRequest->load([
            'patient',
            'doctor',
            'specimens',
            'items.labTest.category',
            'items.labTest.activeReferenceRanges',
            'items.currentSpecimenAssignment.specimen',
            'items.result.technologist',
            'items.result.validatedBy',
            'items.result.releasedBy',
        ]);

        return view('lab.requests.print', compact('labRequest'));
    }
}
