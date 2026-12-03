<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LabRequest;
use App\Models\LabSpecimen;
use App\Models\User;
use App\Services\Lab\SpecimenWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LabSpecimenController extends Controller
{
    public function __construct(
        protected SpecimenWorkflowService $specimenService
    ) {}

    public function index(Request $request): View
    {
        $query = LabSpecimen::with([
            'labRequest.doctor',
            'requestItem.labTest',
            'currentRequestedTests.labTest',
            'requestedTests.labTest',
            'patient',
            'receivedBy',
            'acceptedBy',
            'rejectedBy',
            'replacedSpecimen',
            'replacements',
        ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('specimen_no', 'like', "%{$search}%")
                  ->orWhere('specimen_type', 'like', "%{$search}%")
                  ->orWhereHas('labRequest', fn ($r) => $r->where('request_no', 'like', "%{$search}%"))
                  ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('patient_no', 'like', "%{$search}%"))
                  ->orWhereHas('requestItem.labTest', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('requestedTests.labTest', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($acceptance = $request->input('acceptance_status')) {
            $query->where('acceptance_status', $acceptance);
        }

        if ($source = $request->input('collection_source')) {
            $query->where('collection_source', $source);
        }

        $specimens = $query->latest()->paginate(15)->withQueryString();

        $summary = [
            'awaiting'   => LabSpecimen::where('status', LabSpecimen::STATUS_AWAITING)->count(),
            'received'   => LabSpecimen::whereIn('status', [LabSpecimen::STATUS_RECEIVED, LabSpecimen::STATUS_UNDER_INSPECTION])->count(),
            'accepted'   => LabSpecimen::where('status', LabSpecimen::STATUS_ACCEPTED)->count(),
            'processing' => LabSpecimen::where('status', LabSpecimen::STATUS_PROCESSING)->count(),
            'rejected'   => LabSpecimen::where('status', LabSpecimen::STATUS_REJECTED)->count(),
            'completed'  => LabSpecimen::where('status', LabSpecimen::STATUS_COMPLETED)->count(),
        ];

        $openRequests = LabRequest::with('patient', 'items.labTest')
            ->whereIn('status', ['Pending', 'Accepted', 'In Progress', 'Partially Completed'])
            ->latest()
            ->take(50)
            ->get();

        $statuses          = LabSpecimen::STATUSES;
        $collectionSources = LabSpecimen::COLLECTION_SOURCES;

        // Optional Specimen ID lookup preview
        $matchedSpecimen = null;
        $lookupError     = null;

        if ($request->filled('specimen_id')) {
            try {
                $matchedSpecimen = $this->specimenService->lookupBySpecimenId(
                    (string) $request->input('specimen_id'),
                    $request->filled('expected_lab_request_id') ? (int) $request->input('expected_lab_request_id') : null,
                    $request->filled('expected_patient_id') ? (int) $request->input('expected_patient_id') : null
                );
            } catch (ValidationException $e) {
                $lookupError = collect($e->errors())->flatten()->first();
            }
        }

        return view('lab.specimens.index', compact(
            'specimens',
            'summary',
            'openRequests',
            'statuses',
            'collectionSources',
            'matchedSpecimen',
            'lookupError'
        ));
    }

    public function show(LabSpecimen $specimen): View
    {
        $specimen->load([
            'labRequest.doctor',
            'labRequest.patient',
            'labRequest.items.labTest',
            'labRequest.specimens.currentRequestedTests.labTest',
            'labRequest.specimens.requestItem.labTest',
            'labRequest.specimens.replacedSpecimen',
            'labRequest.specimens.replacements',
            'requestItem.labTest.category',
            'requestItem.result',
            'currentRequestedTests.labTest.category',
            'currentRequestedTests.result',
            'requestedTests.labTest',
            'testAssignments.requestedTest.labTest',
            'testAssignments.assignedBy',
            'patient',
            'receivedBy',
            'acceptedBy',
            'rejectedBy',
            'processingStartedBy',
            'replacedSpecimen',
            'replacements.receivedBy',
            'latestInspection',
            'inspections.inspector',
            'statusHistories.changedBy',
        ]);

        $collectionSources = LabSpecimen::COLLECTION_SOURCES;

        return view('lab.specimens.show', compact(
            'specimen',
            'collectionSources'
        ));
    }

    /**
     * Specimen ID lookup endpoint (JSON for Lab Requests Identify Specimen modal or redirect fallback).
     * Searches across all laboratory requests strictly by official Specimen ID (`specimen_no`).
     * Logs specimen identification audit entry without fabricating receipt or inspection records.
     */
    public function identify(Request $request): JsonResponse|RedirectResponse
    {
        $specimenId        = strtoupper(trim((string) $request->input('specimen_id', '')));
        $expectedRequestId = $request->filled('expected_lab_request_id') ? (int) $request->input('expected_lab_request_id') : null;
        $expectedPatientId = $request->filled('expected_patient_id') ? (int) $request->input('expected_patient_id') : null;

        if ($specimenId === '') {
            $message = 'Please enter a Specimen ID (e.g., SPEC-2026-00006).';
            if ($request->expectsJson()) {
                return response()->json(['found' => false, 'message' => $message], 422);
            }

            return redirect()->route('lab.requests.index')->withErrors(['specimen_id' => $message]);
        }

        $specimen = LabSpecimen::with([
            'patient',
            'labRequest.doctor',
            'labRequest.patient',
            'labRequest.specimens',
            'currentRequestedTests.labTest',
            'currentRequestedTests.result',
            'requestedTests.labTest',
            'requestItem.labTest',
            'requestItem.result',
            'testAssignments',
            'currentTestAssignments',
            'receivedBy',
            'replacedSpecimen',
            'replacements',
        ])->where('specimen_no', $specimenId)->first();

        if (! $specimen) {
            $message = "Specimen ID [{$specimenId}] was not found. Verify the Specimen ID and try again.";
            if ($request->expectsJson()) {
                return response()->json(['found' => false, 'message' => $message], 422);
            }

            return redirect()->route('lab.requests.index')->withErrors(['specimen_id' => $message]);
        }

        // Record Specimen Identification audit entry ONLY (never fabricates receipt or inspection events)
        if ($userId = Auth::id()) {
            ActivityLog::create([
                'user_id'       => $userId,
                'action'        => 'Lab Specimen Identified',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$specimen->specimen_no}] identified via Specimen ID lookup for request [{$specimen->labRequest?->request_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => $request->ip(),
                'logged_at'     => now(),
            ]);
        }

        $isRejected   = $specimen->status === LabSpecimen::STATUS_REJECTED || $specimen->acceptance_status === LabSpecimen::ACCEPTANCE_REJECTED;
        $isSuperseded = $specimen->isSuperseded();
        $replacement  = $specimen->replacements->sortByDesc('id')->first();

        $mismatch        = false;
        $mismatchMessage = null;
        if ($expectedRequestId !== null && (int) $specimen->lab_request_id !== $expectedRequestId) {
            $mismatch        = true;
            $mismatchMessage = sprintf(
                'Request mismatch: Specimen %s belongs to request %s (%s), not the currently open request. Resolve mismatch before testing.',
                $specimen->specimen_no,
                $specimen->labRequest?->request_no ?? 'Unknown',
                $specimen->patient?->full_name ?? 'Unknown Patient'
            );
        } elseif ($expectedPatientId !== null && (int) $specimen->patient_id !== $expectedPatientId) {
            $mismatch        = true;
            $mismatchMessage = sprintf(
                'Patient mismatch: Specimen %s belongs to %s (%s), not the expected patient. Resolve mismatch before testing.',
                $specimen->specimen_no,
                $specimen->patient?->full_name ?? 'Unknown Patient',
                $specimen->patient?->patient_no ?? 'N/A'
            );
        }

        $canProceed = ! $isRejected
            && ! $isSuperseded
            && ! $mismatch
            && $specimen->canProceedDirectlyToTesting()
            && $specimen->labRequest
            && ! in_array($specimen->labRequest->status, ['Cancelled', 'Completed'], true);

        $testItems = $specimen->effectiveRequestedTests()->map(fn ($item) => [
            'id'         => $item->id,
            'name'       => $item->labTest?->name ?? 'Lab Test',
            'status'     => $item->display_status,
            'has_result' => (bool) $item->result,
            'encode_url' => route('lab.results.create', ['item_id' => $item->id]),
        ])->values()->all();

        if ($request->expectsJson()) {
            return response()->json([
                'found'                   => true,
                'mismatch'                => $mismatch,
                'mismatch_message'        => $mismatchMessage,
                'id'                      => $specimen->id,
                'specimen_no'             => $specimen->specimen_no,
                'status'                  => $specimen->status,
                'is_rejected'             => $isRejected,
                'is_superseded'           => $isSuperseded,
                'rejection_reason'        => $specimen->rejection_reason,
                'replacement_specimen_no' => $replacement?->specimen_no,
                'specimen_type'           => $specimen->display_specimen_type,
                'container_type'          => $specimen->display_container_type,
                'collection_source'       => $specimen->collection_source,
                'collected_at'            => $specimen->collected_at?->format('M d, Y H:i'),
                'received_at'             => $specimen->received_at?->format('M d, Y H:i'),
                'received_by_name'        => $specimen->receivedBy?->name,
                'patient_id'              => $specimen->patient_id,
                'patient_name'            => $specimen->patient?->full_name,
                'patient_no'              => $specimen->patient?->patient_no,
                'request_no'              => $specimen->labRequest?->request_no,
                'lab_request_id'          => $specimen->lab_request_id,
                'request_url'             => $specimen->labRequest ? route('lab.requests.show', $specimen->labRequest) : null,
                'proceed_url'             => $canProceed ? route('lab.specimens.proceed', $specimen) : null,
                'associated_tests'        => $specimen->associated_tests_summary,
                'associated_test_items'   => $testItems,
                'can_proceed_to_testing'  => $canProceed,
                'is_processing'           => $specimen->status === LabSpecimen::STATUS_PROCESSING,
                'is_completed'            => $specimen->status === LabSpecimen::STATUS_COMPLETED,
                'show_url'                => route('lab.specimens.show', $specimen),
            ]);
        }

        if ($mismatch) {
            return redirect()->route('lab.requests.index')->withErrors(['specimen_id' => $mismatchMessage]);
        }

        return $specimen->labRequest
            ? redirect()->route('lab.requests.show', $specimen->labRequest)
            : redirect()->route('lab.specimens.show', $specimen);
    }

    /**
     * Direct Proceed to Testing action for an eligible specimen from Lab Requests.
     * Does NOT require a separate receiving/inspection stage and does NOT fabricate receipt/acceptance records.
     */
    public function proceedToTesting(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'expected_lab_request_id' => ['nullable', 'integer', 'exists:lab_requests,id'],
            'expected_patient_id'     => ['nullable', 'integer', 'exists:patients,id'],
            'notes'                   => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->specimenService->proceedDirectlyToTesting($specimen, $user, $validated);

        return redirect()
            ->route('lab.requests.show', $updated->lab_request_id)
            ->with('success', "Specimen {$updated->specimen_no} proceeded to Testing. You may now encode results for {$updated->associated_tests_summary}.");
    }

    /** Register a physical specimen arrival directly against an existing Lab Request. */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'lab_request_id'      => ['required', 'integer', 'exists:lab_requests,id'],
            'lab_request_item_id' => ['nullable', 'integer', 'exists:lab_request_items,id'],
            'specimen_type'       => ['nullable', 'string', 'max:100'],
            'container_type'      => ['nullable', 'string', 'max:120'],
            'collection_source'   => ['required', 'string', Rule::in(LabSpecimen::COLLECTION_SOURCES)],
            'collected_at'        => ['nullable', 'date'],
            'collected_by_name'   => ['nullable', 'string', 'max:120'],
            'notes'               => ['nullable', 'string', 'max:1000'],
        ]);

        $labRequest = LabRequest::findOrFail($validated['lab_request_id']);
        abort_if(in_array($labRequest->status, ['Cancelled', 'Completed'], true), 422, 'Cannot register a specimen for a completed or cancelled request.');

        $specimen = $this->specimenService->registerNewArrivalForRequest($labRequest, $validated, $user);

        return redirect()
            ->route('lab.specimens.show', $specimen)
            ->with('success', "Specimen {$specimen->specimen_no} marked as Received ({$specimen->collection_source}). Proceed with specimen inspection.");
    }

    /** Record physical arrival of an existing Awaiting Specimen record. */
    public function receive(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'specimen_type'     => ['nullable', 'string', 'max:100'],
            'container_type'    => ['nullable', 'string', 'max:120'],
            'collection_source' => ['required', 'string', Rule::in(LabSpecimen::COLLECTION_SOURCES)],
            'collected_at'      => ['nullable', 'date'],
            'collected_by_name' => ['nullable', 'string', 'max:120'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ]);

        $this->specimenService->receiveSpecimen($specimen, $validated, $user);

        return back()->with('success', "Specimen {$specimen->specimen_no} marked as Received. Inspection and acceptance are pending.");
    }

    /** Record specimen inspection checklist and optional accept/reject decision. */
    public function inspect(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'patient_identity_verified' => ['nullable', 'boolean'],
            'specimen_type_verified'    => ['nullable', 'boolean'],
            'labeling_verified'         => ['nullable', 'boolean'],
            'container_suitable'        => ['nullable', 'boolean'],
            'quantity_sufficient'       => ['nullable', 'boolean'],
            'condition_acceptable'      => ['nullable', 'boolean'],
            'issues_noted'              => ['nullable', 'string', 'max:1000'],
            'decision'                  => ['required', 'string', Rule::in([
                LabSpecimen::ACCEPTANCE_PENDING,
                LabSpecimen::ACCEPTANCE_ACCEPTED,
                LabSpecimen::ACCEPTANCE_REJECTED,
            ])],
            'rejection_reason'          => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->specimenService->inspectSpecimen($specimen, $validated, $user);

        return back()->with('success', "Inspection recorded for {$updated->specimen_no}. Current status: {$updated->status}.");
    }

    /** Accept a received or inspected specimen for laboratory testing. */
    public function accept(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->specimenService->acceptSpecimen($specimen, $user, $validated['notes'] ?? null);

        return back()->with('success', "Specimen {$specimen->specimen_no} accepted and eligible for laboratory testing.");
    }

    /** Reject a specimen with a mandatory clinical reason. */
    public function reject(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->specimenService->rejectSpecimen($specimen, $user, $validated['rejection_reason']);

        return back()->with('success', "Specimen {$specimen->specimen_no} rejected. Original record preserved; you may register a replacement specimen.");
    }

    /** Register a recollection/replacement specimen linked to a rejected specimen. */
    public function recollect(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'specimen_type'     => ['nullable', 'string', 'max:100'],
            'container_type'    => ['nullable', 'string', 'max:120'],
            'collection_source' => ['nullable', 'string', Rule::in(LabSpecimen::COLLECTION_SOURCES)],
            'collected_at'      => ['nullable', 'date'],
            'collected_by_name' => ['nullable', 'string', 'max:120'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ]);

        $replacement = $this->specimenService->registerReplacement($specimen, $validated, $user);

        return redirect()
            ->route('lab.specimens.show', $replacement)
            ->with('success', "Replacement specimen {$replacement->specimen_no} registered for request {$specimen->labRequest?->request_no}.");
    }

    /** Mark an Accepted specimen as Processing. */
    public function startProcessing(Request $request, LabSpecimen $specimen): RedirectResponse
    {
        $user = $this->authorizeSpecimenAction();

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->specimenService->startProcessing($specimen, $user, $validated['notes'] ?? null);

        return back()->with('success', "Specimen {$specimen->specimen_no} is now Processing.");
    }

    protected function authorizeSpecimenAction(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasRole('med-tech') || ! ($user->hasPermission('lis.specimens.manage') || $user->hasPermission('lis.specimens.process')),
            403,
            'Only authorized laboratory personnel can receive, inspect, accept, reject, or process specimens.'
        );

        return $user;
    }
}
