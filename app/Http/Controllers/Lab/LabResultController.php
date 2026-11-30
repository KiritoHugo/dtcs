<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabResultRequest;
use App\Models\ActivityLog;
use App\Models\LabRequestItem;
use App\Models\LabResult;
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

        // Only list test items whose specimen has been accepted and is eligible for testing
        $pendingItems = LabRequestItem::whereDoesntHave('result')
            ->with('labRequest.patient', 'labRequest.specimens', 'labTest', 'specimens')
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

        $labResult->load('requestItem.labTest.category', 'requestItem.labRequest.patient', 'technologist', 'validatedBy', 'releasedBy', 'criticalAlerts');

        return view('lab.results.show', compact('labResult'));
    }

    public function edit(LabResult $labResult): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can edit laboratory results.');
        abort_if($labResult->status === 'Released', 403, 'Released results cannot be edited.');

        return view('lab.results.edit', compact('labResult'));
    }

    public function update(StoreLabResultRequest $request, LabResult $labResult): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.enter')), 403, 'Only authorized laboratory personnel can edit laboratory results.');
        abort_if($labResult->status === 'Released', 403, 'Released results cannot be edited.');

        DB::transaction(function () use ($request, $labResult, $user) {
            $labResult->update([
                'result_value' => $request->result_value,
                'remarks'      => $request->remarks,
                'status'       => 'Encoded',
            ]);

            $this->criticalAlertService->evaluateResult($labResult->fresh(), $user);
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Result Updated',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Lab result #{$labResult->id} updated.",
            'loggable_type' => LabResult::class,
            'loggable_id'   => $labResult->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('lab.results.show', $labResult)
                         ->with('success', 'Result updated successfully.');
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

            // Check if all items have released results -> update request status
            $labRequest = $labResult->requestItem->labRequest;
            $allReleased = $labRequest->items()
                ->whereDoesntHave('result', fn ($q) => $q->where('status', 'Released'))
                ->doesntExist();

            if ($allReleased) {
                $labRequest->update(['status' => 'Completed', 'completed_at' => now()]);
            }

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
        $labRequest->load('patient', 'doctor', 'items.labTest.category', 'items.result.technologist');

        return view('lab.requests.print', compact('labRequest'));
    }
}
