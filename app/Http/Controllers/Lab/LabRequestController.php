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
use App\Services\Billing\DiagnosticBillingBoundaryService;
use App\Services\Lab\SpecimenWorkflowService;
use App\Services\NotificationService;
use App\Services\Pricing\DiagnosticPricingService;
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
        protected SpecimenWorkflowService $specimenService,
        protected DiagnosticPricingService $pricingService,
        protected DiagnosticBillingBoundaryService $billingBoundary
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
        $statuses         = ['Pending', 'Accepted', 'In Progress', 'Partially Completed', 'Completed', 'Cancelled'];
        $priorities       = ['Routine', 'Urgent', 'STAT', 'Emergency'];
        $specimenStatuses = LabSpecimen::STATUSES;

        return view('lab.requests.index', compact('labRequests', 'statuses', 'priorities', 'specimenStatuses'));
    }

    public function create(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('doctor') || $user?->hasPermission('lis.requests.create')), 403, 'Only authorized physicians can create laboratory requests.');

        $patients = Patient::orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'patient_no', 'first_name', 'last_name', 'gender', 'date_of_birth', 'patient_type']);

        $labTests = LabTest::with(['category', 'panelComponents.category'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('availability_status')
                  ->orWhere('availability_status', '!=', LabTest::AVAILABILITY_UNAVAILABLE);
            })
            ->orderBy('name')
            ->get();

        $submissionToken = (string) \Illuminate\Support\Str::uuid();

        $patientsPayload = $patients->map(fn (Patient $p) => [
            'id'           => $p->id,
            'patient_no'   => $p->patient_no,
            'first_name'   => $p->first_name,
            'last_name'    => $p->last_name,
            'full_name'    => $p->full_name,
            'display_name' => "{$p->last_name}, {$p->first_name}",
            'gender'       => $p->gender ? ucfirst($p->gender) : null,
            'age'          => $p->age,
            'patient_type' => $p->patient_type,
        ])->values()->all();

        $serializeTest = function (LabTest $t): array {
            $hasType = $t->hasValidSpecimenType();
            $hasContainer = $t->hasValidRequiredContainer();
            $missingFields = $t->getMissingSpecimenFields();

            return [
                'id'                           => $t->id,
                'name'                         => $t->name,
                'code'                         => $t->code,
                'category_name'                => $t->category?->name ?? 'Uncategorized',
                'specimen_type'                => $hasType ? trim((string) $t->specimen_type) : null,
                'required_container'           => $hasContainer ? trim((string) $t->required_container) : null,
                'min_specimen_volume'          => $t->min_specimen_volume ? trim((string) $t->min_specimen_volume) : null,
                'fasting_required'             => (bool) $t->fasting_required,
                'handling_instructions'        => $t->handling_instructions ? trim((string) $t->handling_instructions) : null,
                'allow_specimen_sharing'       => $t->allow_specimen_sharing !== false,
                'compatibility_key'            => $t->getSpecimenCompatibilityKey(),
                'has_valid_specimen_type'      => $hasType,
                'has_valid_required_container' => $hasContainer,
                'has_complete_specimen_config' => $hasType && $hasContainer,
                'missing_specimen_fields'      => $missingFields,
                'price'                        => round((float) ($t->price ?? 0), 2),
                'stat_surcharge'               => round((float) ($t->stat_surcharge ?? 0), 2),
                'emergency_surcharge'          => round((float) ($t->emergency_surcharge ?? 0), 2),
            ];
        };

        $testCatalogPayload = $labTests->map(function (LabTest $t) use ($serializeTest) {
            $entry = $serializeTest($t);
            $entry['is_panel'] = (bool) $t->is_panel;
            $entry['panel_components'] = ($t->is_panel && $t->panelComponents->isNotEmpty())
                ? $t->panelComponents->map($serializeTest)->values()->all()
                : [];
            if ($t->is_panel) {
                $entry['has_complete_specimen_config'] = $t->hasCompleteSpecimenConfig();
            }

            return $entry;
        })->keyBy('id')->all();

        $groupedTests = $labTests->groupBy(fn (LabTest $t) => $t->category?->name ?? 'Uncategorized')->sortKeys();

        return view('lab.requests.create', compact(
            'patients',
            'labTests',
            'groupedTests',
            'patientsPayload',
            'testCatalogPayload',
            'submissionToken'
        ));
    }

    public function store(StoreLabRequestRequest $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(! ($user?->hasRole('doctor') || $user?->hasPermission('lis.requests.create')), 403, 'Only authorized physicians can create laboratory requests.');

        // Idempotency guard: prevent duplicate requests/specimens from repeated Submit clicks
        $submissionToken = trim((string) $request->input('_submission_token', ''));
        if ($submissionToken !== '') {
            $processedTokens = (array) $request->session()->get('lab_request_submitted_tokens', []);
            if (isset($processedTokens[$submissionToken])) {
                $existingId = (int) $processedTokens[$submissionToken];
                if ($existing = LabRequest::find($existingId)) {
                    $target = $request->input('redirect_to') === 'show'
                        ? route('lab.requests.show', $existing)
                        : route('lab.requests.index');

                    return redirect($target)
                        ->with('success', "Laboratory request {$existing->request_no} was already submitted.");
                }
            }
        }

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

            // Expand any selected Laboratory Panels/Profiles into their individual component tests (deduplicated)
            $expandedTests = $this->expandSelectedTests($request->tests);

            // Specimen requirements are strictly derived from the Test Catalog (never arbitrary manual override)
            $types = $expandedTests->pluck('specimen_type')
                ->map(fn ($t) => trim((string) $t))
                ->filter(fn ($t) => $t !== '' && strcasecmp($t, 'Multiple Specimens') !== 0 && strcasecmp($t, 'Not specified') !== 0)
                ->unique()
                ->values()
                ->all();
            $derivedSpecimenSummary = ! empty($types)
                ? (count($types) === 1 ? $types[0] : implode(', ', array_slice($types, 0, 3)) . (count($types) > 3 ? ' +' . (count($types) - 3) . ' more' : ''))
                : 'Not specified';

            $labRequest = LabRequest::create([
                'request_no'     => $requestNo,
                'patient_id'     => $request->patient_id,
                'doctor_id'      => Auth::id(),
                'priority'       => $request->priority,
                'specimen_type'  => $derivedSpecimenSummary,
                'clinical_notes' => $request->clinical_notes,
                'status'         => 'Pending',
                'requested_at'   => now(),
            ]);

            $this->pricingService->snapshotLabRequestItems($labRequest, $expandedTests);
            $this->billingBoundary->registerLabRequestCharge($labRequest, Auth::id());

            // Initialize unique Specimen IDs grouped by Test Catalog compatibility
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
            if ($submissionToken !== '') {
                $processedTokens = (array) $request->session()->get('lab_request_submitted_tokens', []);
                $processedTokens[$submissionToken] = $createdRequest->id;
                if (count($processedTokens) > 20) {
                    $processedTokens = array_slice($processedTokens, -20, null, true);
                }
                $request->session()->put('lab_request_submitted_tokens', $processedTokens);
            }

            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => 'Lab Request Created',
                'module'        => 'Laboratory',
                'description'   => "Lab request [{$createdRequest->request_no}] created for patient with " . $createdRequest->specimens()->count() . ' Specimen ID(s).',
                'loggable_type' => LabRequest::class,
                'loggable_id'   => $createdRequest->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);
        }

        if ($createdRequest && $request->input('redirect_to') === 'show') {
            return redirect()->route('lab.requests.show', $createdRequest)
                             ->with('success', "Laboratory request {$createdRequest->request_no} submitted successfully with generated Specimen ID(s).");
        }

        return redirect()->route('lab.requests.index')
                         ->with('success', 'Laboratory request created successfully with generated Specimen ID(s).');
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
            'items.currentSpecimenAssignment.specimen',
            'items.specimenAssignments.specimen',
            'specimens.requestItem.labTest.category',
            'specimens.requestItem.result',
            'specimens.currentRequestedTests.labTest.category',
            'specimens.currentRequestedTests.result',
            'specimens.requestedTests.labTest.category',
            'specimens.testAssignments',
            'specimens.currentTestAssignments',
            'specimens.receivedBy',
            'specimens.acceptedBy',
            'specimens.rejectedBy',
            'specimens.latestInspection',
            'specimens.replacedSpecimen',
            'specimens.replacements'
        );

        // Deduplicate strictly by actual specimen primary key (`lab_specimens.id`) and item primary key
        // so duplicate joins or pivot rows can NEVER produce duplicate specimen groups, actions, or test rows.
        $itemsById            = $labRequest->items->unique('id')->keyBy('id');
        $assignedItemIds      = [];
        $activeGroupsById     = [];
        $historicalById       = [];

        foreach ($labRequest->specimens->unique('id') as $sp) {
            if ($sp->status === LabSpecimen::STATUS_REJECTED || $sp->isSuperseded()) {
                $historicalById[$sp->id] = $sp;
                continue;
            }

            if (isset($activeGroupsById[$sp->id])) {
                continue;
            }

            $groupItems   = collect();
            $pivotItemIds = $sp->currentRequestedTests->unique('id')->pluck('id')->all();

            if (! empty($pivotItemIds)) {
                foreach ($pivotItemIds as $itemId) {
                    if ($itemsById->has($itemId) && ! isset($assignedItemIds[$itemId])) {
                        $groupItems->push($itemsById->get($itemId));
                        $assignedItemIds[$itemId] = true;
                    }
                }
            } elseif ($sp->lab_request_item_id && $itemsById->has($sp->lab_request_item_id) && ! isset($assignedItemIds[$sp->lab_request_item_id])) {
                $groupItems->push($itemsById->get($sp->lab_request_item_id));
                $assignedItemIds[$sp->lab_request_item_id] = true;
            }

            $activeGroupsById[$sp->id] = [
                'specimen' => $sp,
                'items'    => $groupItems,
            ];
        }

        $activeSpecimenGroups = collect($activeGroupsById);
        $historicalSpecimens  = collect($historicalById);

        // Tests without any active specimen assignment (shown cleanly in Awaiting Specimen Assignment subgroup)
        $unassignedItems = $itemsById->values()
            ->filter(fn (LabRequestItem $it) => ! isset($assignedItemIds[$it->id]))
            ->values();

        $collectionSources = LabSpecimen::COLLECTION_SOURCES;

        return view('lab.requests.show', compact(
            'labRequest',
            'collectionSources',
            'activeSpecimenGroups',
            'unassignedItems',
            'historicalSpecimens'
        ));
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
            $expandedTests = $this->expandSelectedTests($request->tests);

            // Specimen requirements are strictly derived from the authoritative Test Catalog
            $types = $expandedTests->pluck('specimen_type')
                ->map(fn ($t) => trim((string) $t))
                ->filter(fn ($t) => $t !== '' && strcasecmp($t, 'Multiple Specimens') !== 0 && strcasecmp($t, 'Not specified') !== 0)
                ->unique()
                ->values()
                ->all();
            $derivedSpecimenSummary = ! empty($types)
                ? (count($types) === 1 ? $types[0] : implode(', ', array_slice($types, 0, 3)) . (count($types) > 3 ? ' +' . (count($types) - 3) . ' more' : ''))
                : 'Not specified';

            $labRequest->update([
                'priority'       => $request->priority,
                'specimen_type'  => $derivedSpecimenSummary,
                'clinical_notes' => $request->clinical_notes,
            ]);

            $labRequest->specimens()->where('status', LabSpecimen::STATUS_AWAITING)->delete();
            $labRequest->items()->delete();
            $this->pricingService->snapshotLabRequestItems($labRequest, $expandedTests);
            $this->billingBoundary->registerLabRequestCharge($labRequest, Auth::id());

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
                ->whereIn('status', ['Pending', 'Awaiting Specimen'])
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
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin'])) {
            abort_if($labRequest->doctor_id !== $user->id, 403, 'Unauthorized access to another physician\'s laboratory report.');
        }

        $labRequest->load([
            'patient',
            'doctor',
            'specimens',
            'items.labTest.category',
            'items.labTest.activeReferenceRanges',
            'items.result.technologist',
            'items.result.validatedBy',
            'items.result.releasedBy',
        ]);

        return view('lab.requests.print', compact('labRequest'));
    }

    /**
     * Expand selected LabTest IDs so any Panel/Profile (`is_panel = true`) is expanded into its
     * individual component tests from `lab_test_panel_items`, deduplicated cleanly.
     *
     * @param  array<int, mixed>  $selectedIds
     * @return \Illuminate\Support\Collection<int, LabTest>
     */
    protected function expandSelectedTests(array $selectedIds): \Illuminate\Support\Collection
    {
        $selectedTests = LabTest::with('panelComponents')
            ->whereIn('id', $selectedIds)
            ->get()
            ->keyBy('id');

        $expanded = collect();
        $seen     = [];

        foreach ($selectedIds as $rawId) {
            $test = $selectedTests->get((int) $rawId);
            if (! $test) {
                continue;
            }

            if ($test->is_panel && $test->panelComponents->isNotEmpty()) {
                foreach ($test->panelComponents as $component) {
                    if (! isset($seen[$component->id])) {
                        $seen[$component->id] = true;
                        $expanded->push($component);
                    }
                }
            } elseif (! isset($seen[$test->id])) {
                $seen[$test->id] = true;
                $expanded->push($test);
            }
        }

        return $expanded;
    }
}
