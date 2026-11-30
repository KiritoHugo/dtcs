<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabRequestRequest;
use App\Models\ActivityLog;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabSpecimen;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\User;
use App\Services\Lab\SpecimenWorkflowService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * LabRequestController — Manages laboratory request lifecycle.
 * Doctors create requests; Medical Technologists receive, inspect, accept specimens, and process them.
 */
class LabRequestController extends Controller
{
    public function __construct(
        protected SpecimenWorkflowService $specimenService
    ) {}

    public function index(Request $request): View
    {
        $query = LabRequest::with('patient', 'doctor', 'items.labTest', 'specimens');

        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->hasRole('doctor')) {
            $query->where('doctor_id', $currentUser->id);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('request_no', 'like', "%{$search}%")
                  ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        if ($specimenStatus = $request->input('specimen_status')) {
            if ($specimenStatus === LabSpecimen::STATUS_AWAITING) {
                $query->where(function ($q) {
                    $q->whereHas('specimens', fn ($s) => $s->where('status', LabSpecimen::STATUS_AWAITING))
                      ->orWhere(function ($legacy) {
                          $legacy->whereDoesntHave('specimens')
                                 ->where('status', 'Pending')
                                 ->whereNull('received_at');
                      });
                });
            } else {
                $query->whereHas('specimens', fn ($s) => $s->where('status', $specimenStatus));
            }
        }

        $labRequests      = $query->latest()->paginate(15)->withQueryString();
        $statuses         = ['Pending', 'In Progress', 'Completed', 'Cancelled'];
        $priorities       = ['Routine', 'Urgent', 'STAT'];
        $specimenStatuses = LabSpecimen::STATUSES;

        return view('lab.requests.index', compact('labRequests', 'statuses', 'priorities', 'specimenStatuses'));
    }

    public function create(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('doctor') || $user?->hasPermission('lis.requests.create')), 403, 'Only authorized physicians can create laboratory requests.');

        $patients = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name']);
        $labTests = LabTest::with('category')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('availability_status')
                  ->orWhere('availability_status', '!=', LabTest::AVAILABILITY_UNAVAILABLE);
            })
            ->orderBy('name')
            ->get();

        return view('lab.requests.create', compact('patients', 'labTests'));
    }

    public function store(StoreLabRequestRequest $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('doctor') || $user?->hasPermission('lis.requests.create')), 403, 'Only authorized physicians can create laboratory requests.');

        $createdRequest = null;

        DB::transaction(function () use ($request, $user, &$createdRequest) {
            $year   = date('Y');
            $prefix = "LR-{$year}-";
            $latest = LabRequest::where('request_no', 'like', $prefix . '%')->orderByDesc('id')->value('request_no');
            $next   = ($latest && preg_match('/(\d+)$/', $latest, $m)) ? ((int) $m[1]) + 1 : (LabRequest::count() + 1);
            do {
                $requestNo = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                $next++;
            } while (LabRequest::where('request_no', $requestNo)->exists());

            $labRequest = LabRequest::create([
                'request_no'     => $requestNo,
                'patient_id'     => $request->patient_id,
                'doctor_id'      => Auth::id(),
                'priority'       => $request->priority,
                'specimen_type'  => $request->specimen_type,
                'clinical_notes' => $request->clinical_notes,
                'status'         => 'Pending',
                'requested_at'   => now(),
            ]);

            $testsById = LabTest::whereIn('id', $request->tests)->get()->keyBy('id');

            foreach ($request->tests as $testId) {
                $test = $testsById->get((int) $testId);
                LabRequestItem::create([
                    'lab_request_id' => $labRequest->id,
                    'lab_test_id'    => $testId,
                    'status'         => 'Pending',
                    'price_snapshot' => $test?->price,
                ]);
            }

            // Initialize unified Awaiting Specimen tracking record(s)
            $this->specimenService->initializeSpecimensForRequest($labRequest, $user);

            $doctorName = $request->user()?->name ?? 'Doctor';
            NotificationService::notifyRole(
                'med-tech',
                'lab_request',
                'New Laboratory Request',
                "New request {$labRequest->request_no} submitted by Dr. {$doctorName} (Awaiting Specimen).",
                'lis',
                route('lab.requests.show', $labRequest),
                $request->priority === 'STAT' ? 'critical' : ($request->priority === 'Urgent' ? 'urgent' : 'normal')
            );

            $createdRequest = $labRequest;
        });

        if ($createdRequest) {
            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => 'Lab Request Created',
                'module'        => 'Laboratory',
                'description'   => "Lab request [{$createdRequest->request_no}] created for patient (Awaiting Specimen).",
                'loggable_type' => LabRequest::class,
                'loggable_id'   => $createdRequest->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        }

        return redirect()->route('lab.requests.index')
                         ->with('success', 'Laboratory request created successfully (Awaiting Specimen).');
    }

    public function show(LabRequest $labRequest): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin'])) {
            abort_if($labRequest->doctor_id !== $user->id, 403, 'Unauthorized access to another physician\'s laboratory request.');
        }

        $labRequest->load(
            'patient',
            'doctor',
            'items.labTest.category',
            'items.result.technologist',
            'items.specimens',
            'specimens.requestItem.labTest',
            'specimens.receivedBy',
            'specimens.acceptedBy',
            'specimens.rejectedBy',
            'specimens.latestInspection',
            'specimens.replacedSpecimen'
        );

        $collectionSources = LabSpecimen::COLLECTION_SOURCES;

        return view('lab.requests.show', compact('labRequest', 'collectionSources'));
    }

    public function edit(LabRequest $labRequest): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can edit lab requests.');
        abort_if($labRequest->doctor_id !== Auth::id(), 403, 'You can only edit your own lab requests.');
        abort_if($labRequest->status !== 'Pending', 403, 'Only pending requests can be edited.');

        $patients = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name']);
        $labTests = LabTest::with('category')->where('is_active', true)->orderBy('name')->get();

        return view('lab.requests.edit', compact('labRequest', 'patients', 'labTests'));
    }

    public function update(StoreLabRequestRequest $request, LabRequest $labRequest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can update lab requests.');
        abort_if($labRequest->doctor_id !== Auth::id(), 403, 'You can only update your own lab requests.');
        abort_if($labRequest->status !== 'Pending', 403, 'Only pending requests can be edited.');

        DB::transaction(function () use ($request, $labRequest, $user) {
            $labRequest->update([
                'priority'       => $request->priority,
                'specimen_type'  => $request->specimen_type,
                'clinical_notes' => $request->clinical_notes,
            ]);

            $testsById = LabTest::whereIn('id', $request->tests)->get()->keyBy('id');

            $labRequest->specimens()->where('status', LabSpecimen::STATUS_AWAITING)->delete();
            $labRequest->items()->delete();
            foreach ($request->tests as $testId) {
                $test = $testsById->get((int) $testId);
                LabRequestItem::create([
                    'lab_request_id' => $labRequest->id,
                    'lab_test_id'    => $testId,
                    'status'         => 'Pending',
                    'price_snapshot' => $test?->price,
                ]);
            }

            $this->specimenService->initializeSpecimensForRequest($labRequest->fresh('items.labTest'), $user);
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Request Updated',
            'module'        => 'Laboratory',
            'description'   => "Lab request [{$labRequest->request_no}] was updated.",
            'loggable_type' => LabRequest::class,
            'loggable_id'   => $labRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('lab.requests.show', $labRequest)
                         ->with('success', 'Lab request updated successfully.');
    }

    public function destroy(LabRequest $labRequest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! $user?->hasRole('doctor'), 403, 'Only physicians can cancel lab requests.');
        abort_if($labRequest->doctor_id !== Auth::id(), 403, 'You can only cancel your own lab requests.');
        abort_if($labRequest->status !== 'Pending', 403, 'Only pending requests can be cancelled.');

        $labRequest->update(['status' => 'Cancelled']);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Request Cancelled',
            'module'        => 'Laboratory',
            'description'   => "Lab request [{$labRequest->request_no}] was cancelled.",
            'loggable_type' => LabRequest::class,
            'loggable_id'   => $labRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('lab.requests.index')
                         ->with('success', 'Lab request cancelled.');
    }

    /**
     * Legacy quick-receive endpoint (preserved for backward compatibility).
     * Updates request and syncs any awaiting specimen records cleanly.
     */
    public function receive(Request $request, LabRequest $labRequest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.specimens.process')), 403, 'Only authorized laboratory personnel can process specimens.');
        abort_if($labRequest->status !== 'Pending', 400, 'Only pending laboratory requests can be marked as received.');

        $specimenNotes = $request->input('specimen_notes');
        $collectionSource = $request->input('collection_source', LabSpecimen::SOURCE_HOSPITAL);
        if (! in_array($collectionSource, LabSpecimen::COLLECTION_SOURCES, true)) {
            $collectionSource = LabSpecimen::SOURCE_HOSPITAL;
        }

        DB::transaction(function () use ($labRequest, $specimenNotes, $collectionSource, $user) {
            $updateData = [
                'status'      => 'In Progress',
                'received_at' => now(),
            ];

            if ($specimenNotes) {
                $existing = $labRequest->clinical_notes ? $labRequest->clinical_notes . "\n" : '';
                $updateData['clinical_notes'] = $existing . "[Specimen Received Note by {$user->name}: " . trim($specimenNotes) . "]";
            }

            $labRequest->update($updateData);

            $labRequest->items()
                ->where('status', 'Pending')
                ->update(['status' => 'In Progress']);

            // Keep any linked Awaiting Specimen records synchronized (marked Received, awaiting inspection)
            $awaitingSpecimens = $labRequest->specimens()->where('status', LabSpecimen::STATUS_AWAITING)->get();
            foreach ($awaitingSpecimens as $spec) {
                $this->specimenService->receiveSpecimen($spec, [
                    'collection_source' => $collectionSource,
                    'notes'             => $specimenNotes,
                ], $user);
            }
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Specimen Received',
            'module'        => 'Laboratory',
            'description'   => "Specimen for lab request [{$labRequest->request_no}] was received and marked In Progress.",
            'loggable_type' => LabRequest::class,
            'loggable_id'   => $labRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Request {$labRequest->request_no} marked as received.");
    }

    /** Legacy request-level specimen rejection endpoint (preserved for backward compatibility). */
    public function reject(Request $request, LabRequest $labRequest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.specimens.process')), 403, 'Only authorized laboratory personnel can reject specimens.');
        abort_if(in_array($labRequest->status, ['Completed', 'Cancelled']), 400, 'Completed or cancelled laboratory requests cannot be rejected.');

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $reason = trim($validated['rejection_reason']);

        DB::transaction(function () use ($labRequest, $reason, $user) {
            $existing = $labRequest->clinical_notes ? $labRequest->clinical_notes . "\n" : '';
            $labRequest->update([
                'status'         => 'Cancelled',
                'clinical_notes' => $existing . "[Specimen Rejected by {$user->name}: {$reason}]",
            ]);

            $labRequest->items()->update(['status' => 'Cancelled']);

            $labRequest->specimens()
                ->whereNotIn('status', [LabSpecimen::STATUS_COMPLETED, LabSpecimen::STATUS_REJECTED])
                ->update([
                    'status'            => LabSpecimen::STATUS_REJECTED,
                    'acceptance_status' => LabSpecimen::ACCEPTANCE_REJECTED,
                    'rejected_by'       => $user->id,
                    'rejected_at'       => now(),
                    'rejection_reason'  => $reason,
                ]);
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Lab Specimen Rejected',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Specimen for lab request [{$labRequest->request_no}] was rejected. Reason: {$reason}",
            'loggable_type' => LabRequest::class,
            'loggable_id'   => $labRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Specimen for request {$labRequest->request_no} has been rejected.");
    }

    /** Print-friendly view for lab request report. */
    public function print(LabRequest $labRequest): View
    {
        $labRequest->load('patient', 'doctor', 'items.labTest.category', 'items.result', 'specimens');

        return view('lab.requests.print', compact('labRequest'));
    }
}
