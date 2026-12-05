<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CatalogItemState;
use App\Models\CatalogService;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\ServicePriceChangeRequest;
use App\Models\ServicePricingHistory;
use App\Models\User;
use App\Services\Pricing\DiagnosticPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Operational administration of LIS Test Catalog, RIS Procedure Catalog, standard prices,
 * Stat/Emergency surcharges, effective dates, price change requests, and pricing history.
 *
 * Authority: Admin (via explicit lis.pricing.* / ris.pricing.* permissions).
 * Super Admin is NOT granted operational pricing write authority by default.
 */
class DiagnosticCatalogPricingController extends Controller
{
    public const RIS_MODALITIES = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];

    public function __construct(
        protected DiagnosticPricingService $pricingService
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $canViewAny = $user && (
            $user->hasPermission('lis.pricing.manage')
            || $user->hasPermission('ris.pricing.manage')
            || $user->hasPermission('lis.pricing.view')
            || $user->hasPermission('ris.pricing.view')
            || $user->hasPermission('lis.pricing.history.view')
            || $user->hasPermission('ris.pricing.history.view')
        );
        abort_if(! $canViewAny, 403, 'Unauthorized access to Diagnostic Catalog & Pricing Management.');

        $tab = $request->query('tab', 'laboratory');
        if (! in_array($tab, ['laboratory', 'radiology', 'requests', 'history'], true)) {
            $tab = 'laboratory';
        }

        // 1. LIS Test Catalog
        $labQuery = LabTest::with('category');
        if ($tab === 'laboratory' && $request->filled('search')) {
            $term = '%' . trim((string) $request->query('search')) . '%';
            $labQuery->where(fn ($q) => $q->where('code', 'like', $term)->orWhere('name', 'like', $term));
        }
        if ($tab === 'laboratory' && $request->filled('category_id')) {
            $labQuery->where('lab_test_category_id', $request->query('category_id'));
        }
        if ($tab === 'laboratory' && $request->filled('status')) {
            $labQuery->where('is_active', $request->query('status') === 'active');
        }
        $labTests = $labQuery->orderBy('code')->paginate(15, ['*'], 'lab_page')->withQueryString();
        $labCategories = LabTestCategory::orderBy('name')->get();
        $labSideStates = CatalogItemState::where('entity_type', 'lab_test')
            ->whereIn('entity_id', $labTests->pluck('id')->all())
            ->get()
            ->keyBy('entity_id');

        // 2. RIS Procedure Catalog (catalog_services where module = 'RIS')
        $risQuery = CatalogService::where('module', 'RIS')->with(['createdBy', 'updatedBy']);
        if ($tab === 'radiology' && $request->filled('search')) {
            $term = '%' . trim((string) $request->query('search')) . '%';
            $risQuery->where(fn ($q) => $q->where('code', 'like', $term)
                ->orWhere('name', 'like', $term)
                ->orWhere('category', 'like', $term));
        }
        if ($tab === 'radiology' && $request->filled('modality')) {
            $risQuery->where('modality', $request->query('modality'));
        }
        if ($tab === 'radiology' && $request->filled('status')) {
            $risQuery->where('status', $request->query('status'));
        }
        $risProcedures = $risQuery->orderBy('code')->paginate(15, ['*'], 'ris_page')->withQueryString();

        // 3. Price Change Requests (Department Head -> Admin)
        $reqQuery = ServicePriceChangeRequest::with(['requestedBy', 'reviewedBy'])->latest();
        if ($tab === 'requests' && $request->filled('status')) {
            $reqQuery->where('status', $request->query('status'));
        }
        $changeRequests = $reqQuery->paginate(15, ['*'], 'req_page')->withQueryString();

        // 4. Pricing History Audit Trail (append-only)
        $histQuery = ServicePricingHistory::with(['changedBy', 'approvedBy'])->latest('id');
        if ($tab === 'history' && $request->filled('service_type')) {
            $histQuery->where('service_type', $request->query('service_type'));
        }
        if ($tab === 'history' && $request->filled('search')) {
            $term = '%' . trim((string) $request->query('search')) . '%';
            $histQuery->where(fn ($q) => $q->where('service_code', 'like', $term)
                ->orWhere('service_name', 'like', $term)
                ->orWhere('reason', 'like', $term));
        }
        $pricingHistories = $histQuery->paginate(20, ['*'], 'hist_page')->withQueryString();

        $summary = [
            'lis_active'       => LabTest::where('is_active', true)->count(),
            'lis_total'        => LabTest::count(),
            'ris_active'       => CatalogService::where('module', 'RIS')->where('status', 'active')->count(),
            'ris_total'        => CatalogService::where('module', 'RIS')->count(),
            'pending_requests' => ServicePriceChangeRequest::where('status', ServicePriceChangeRequest::STATUS_PENDING)->count(),
            'history_entries'  => ServicePricingHistory::count(),
        ];

        $canManageLisPricing = $user->hasPermission('lis.pricing.manage');
        $canManageRisPricing = $user->hasPermission('ris.pricing.manage');
        $canManageLisCatalog = $user->hasPermission('lis.catalog.manage') && $canManageLisPricing;
        $canManageRisCatalog = $user->hasPermission('ris.catalog.manage') && $canManageRisPricing;
        $canViewHistory      = $user->hasPermission('lis.pricing.history.view') || $user->hasPermission('ris.pricing.history.view');
        $modalities          = self::RIS_MODALITIES;

        return view('admin.pricing.index', compact(
            'tab',
            'labTests',
            'labCategories',
            'labSideStates',
            'risProcedures',
            'changeRequests',
            'pricingHistories',
            'summary',
            'canManageLisPricing',
            'canManageRisPricing',
            'canManageLisCatalog',
            'canManageRisCatalog',
            'canViewHistory',
            'modalities'
        ));
    }

    public function storeLabTest(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasPermission('lis.catalog.manage') || ! $user->hasPermission('lis.pricing.manage'),
            403,
            'Unauthorized. Requires lis.catalog.manage and lis.pricing.manage permissions.'
        );

        $validated = $request->validate([
            'code'                 => ['required', 'string', 'max:30', 'unique:lab_tests,code', 'regex:/^[A-Z0-9\-_]+$/i'],
            'name'                 => ['required', 'string', 'max:255'],
            'lab_test_category_id' => ['required', 'integer', 'exists:lab_test_categories,id'],
            'specimen_type'        => ['nullable', 'string', 'max:100'],
            'required_container'   => ['nullable', 'string', 'max:120'],
            'price'                => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'stat_surcharge'       => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'emergency_surcharge'  => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'price_effective_date' => ['required', 'date'],
            'status'               => ['required', Rule::in(['active', 'inactive'])],
            'reason'               => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $test = $this->pricingService->createLabTest($validated, $user, $validated['reason']);

        return redirect()->route('admin.pricing.diagnostics.index', ['tab' => 'laboratory'])
            ->with('success', "Laboratory test [{$test->code}] {$test->name} created with standard price ₱" . number_format((float) $test->price, 2) . '.');
    }

    public function updateLabTest(Request $request, LabTest $labTest): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasPermission('lis.pricing.manage'),
            403,
            'Unauthorized. Requires lis.pricing.manage permission.'
        );

        $validated = $request->validate([
            'name'                 => ['sometimes', 'required', 'string', 'max:255'],
            'lab_test_category_id' => ['sometimes', 'required', 'integer', 'exists:lab_test_categories,id'],
            'specimen_type'        => ['nullable', 'string', 'max:100'],
            'price'                => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'stat_surcharge'       => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'emergency_surcharge'  => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'price_effective_date' => ['required', 'date'],
            'status'               => ['required', Rule::in(['active', 'inactive', 'retired'])],
            'reason'               => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $state = CatalogItemState::where('entity_type', 'lab_test')->where('entity_id', $labTest->id)->first();
        if ($state && $state->status === 'retired') {
            return back()->with('error', 'Retired laboratory tests cannot be reactivated or modified.');
        }

        $payload = [
            'price'                => round((float) $validated['price'], 2),
            'stat_surcharge'       => round((float) ($validated['stat_surcharge'] ?? 0), 2),
            'emergency_surcharge'  => round((float) ($validated['emergency_surcharge'] ?? 0), 2),
            'price_effective_date' => $validated['price_effective_date'],
            'status'               => $validated['status'],
        ];

        if ($user->hasPermission('lis.catalog.manage')) {
            foreach (['name', 'lab_test_category_id', 'specimen_type'] as $metaField) {
                if (array_key_exists($metaField, $validated)) {
                    $payload[$metaField] = $validated[$metaField];
                }
            }
        }

        $updated = $this->pricingService->updateLabTestPricing($labTest, $payload, $user, $validated['reason']);

        return redirect()->route('admin.pricing.diagnostics.index', ['tab' => 'laboratory'])
            ->with('success', "LIS pricing updated for [{$updated->code}] {$updated->name} (₱" . number_format((float) $updated->price, 2) . ').');
    }

    public function storeRisProcedure(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasPermission('ris.catalog.manage') || ! $user->hasPermission('ris.pricing.manage'),
            403,
            'Unauthorized. Requires ris.catalog.manage and ris.pricing.manage permissions.'
        );

        $validated = $request->validate([
            'code'                => ['required', 'string', 'max:30', 'unique:catalog_services,code', 'regex:/^[A-Z0-9\-_]+$/i'],
            'name'                => ['required', 'string', 'max:255'],
            'category'            => ['required', 'string', 'max:100'],
            'modality'            => ['required', 'string', Rule::in(self::RIS_MODALITIES)],
            'default_body_part'   => ['nullable', 'string', 'max:150'],
            'covered_regions'     => ['nullable', 'string', 'max:255'],
            'preparation_notes'   => ['nullable', 'string', 'max:1000'],
            'base_price'          => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stat_surcharge'      => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'emergency_surcharge' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'effective_from'      => ['required', 'date'],
            'status'              => ['required', Rule::in(['active', 'inactive'])],
            'reason'              => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $proc = $this->pricingService->createRisProcedure($validated, $user, $validated['reason']);

        return redirect()->route('admin.pricing.diagnostics.index', ['tab' => 'radiology'])
            ->with('success', "RIS procedure [{$proc->code}] {$proc->name} created with standard price ₱" . number_format((float) $proc->base_price, 2) . '.');
    }

    public function updateRisProcedure(Request $request, CatalogService $service): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasPermission('ris.pricing.manage'),
            403,
            'Unauthorized. Requires ris.pricing.manage permission.'
        );
        abort_if($service->module !== 'RIS', 404, 'Radiology procedure not found.');

        if ($service->status === 'retired') {
            return back()->with('error', 'Retired radiology procedures cannot be modified or reactivated.');
        }

        $validated = $request->validate([
            'name'                => ['sometimes', 'required', 'string', 'max:255'],
            'category'            => ['sometimes', 'required', 'string', 'max:100'],
            'modality'            => ['sometimes', 'required', 'string', Rule::in(self::RIS_MODALITIES)],
            'default_body_part'   => ['nullable', 'string', 'max:150'],
            'covered_regions'     => ['nullable', 'string', 'max:255'],
            'preparation_notes'   => ['nullable', 'string', 'max:1000'],
            'base_price'          => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stat_surcharge'      => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'emergency_surcharge' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'effective_from'      => ['required', 'date'],
            'status'              => ['required', Rule::in(['active', 'inactive', 'retired'])],
            'reason'              => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $payload = [
            'base_price'          => round((float) $validated['base_price'], 2),
            'stat_surcharge'      => round((float) ($validated['stat_surcharge'] ?? 0), 2),
            'emergency_surcharge' => round((float) ($validated['emergency_surcharge'] ?? 0), 2),
            'effective_from'      => $validated['effective_from'],
            'status'              => $validated['status'],
        ];

        if ($user->hasPermission('ris.catalog.manage')) {
            foreach (['name', 'category', 'modality', 'default_body_part', 'covered_regions', 'preparation_notes'] as $metaField) {
                if (array_key_exists($metaField, $validated)) {
                    $payload[$metaField] = $validated[$metaField];
                }
            }
        }

        $updated = $this->pricingService->updateRisProcedurePricing($service, $payload, $user, $validated['reason']);

        return redirect()->route('admin.pricing.diagnostics.index', ['tab' => 'radiology'])
            ->with('success', "RIS pricing updated for [{$updated->code}] {$updated->name} (₱" . number_format((float) $updated->base_price, 2) . ').');
    }

    /**
     * Submit a price change proposal (Department Heads / users with *.pricing.change_request).
     * Never directly modifies live catalog prices.
     */
    public function submitChangeRequest(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'module'                       => ['required', Rule::in(['LIS', 'RIS'])],
            'service_id'                   => ['required', 'integer'],
            'proposed_price'               => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'proposed_stat_surcharge'      => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'proposed_emergency_surcharge' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'proposed_effective_date'      => ['required', 'date'],
            'reason'                       => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $requiredPerm = $validated['module'] === 'LIS' ? 'lis.pricing.change_request' : 'ris.pricing.change_request';
        abort_if(! $user || ! $user->hasPermission($requiredPerm), 403, "Unauthorized. Requires [{$requiredPerm}] permission.");

        if ($validated['module'] === 'LIS') {
            $svc = LabTest::findOrFail($validated['service_id']);
            $serviceType = ServicePricingHistory::TYPE_LAB_TEST;
            $code = $svc->code;
            $name = $svc->name;
            $currentPrice = (float) ($svc->price ?? 0);
            $currentStat = (float) ($svc->stat_surcharge ?? 0);
            $currentEmergency = (float) ($svc->emergency_surcharge ?? 0);
        } else {
            $svc = CatalogService::where('module', 'RIS')->findOrFail($validated['service_id']);
            $serviceType = ServicePricingHistory::TYPE_RIS_PROCEDURE;
            $code = $svc->code;
            $name = $svc->name;
            $currentPrice = (float) ($svc->base_price ?? 0);
            $currentStat = (float) ($svc->stat_surcharge ?? 0);
            $currentEmergency = (float) ($svc->emergency_surcharge ?? 0);
        }

        $proposal = ServicePriceChangeRequest::create([
            'module'                       => $validated['module'],
            'service_type'                 => $serviceType,
            'service_id'                   => $svc->id,
            'service_code'                 => $code,
            'service_name'                 => $name,
            'current_price'                => round($currentPrice, 2),
            'proposed_price'               => round((float) $validated['proposed_price'], 2),
            'current_stat_surcharge'       => round($currentStat, 2),
            'proposed_stat_surcharge'      => round((float) ($validated['proposed_stat_surcharge'] ?? $currentStat), 2),
            'current_emergency_surcharge'  => round($currentEmergency, 2),
            'proposed_emergency_surcharge' => round((float) ($validated['proposed_emergency_surcharge'] ?? $currentEmergency), 2),
            'proposed_effective_date'      => $validated['proposed_effective_date'],
            'reason'                       => $validated['reason'],
            'status'                       => ServicePriceChangeRequest::STATUS_PENDING,
            'requested_by'                 => $user->id,
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Price Change Request Submitted',
            'module'        => $validated['module'] === 'LIS' ? 'Laboratory' : 'Radiology',
            'description'   => sprintf('Price change request #%d submitted for [%s: %s] (₱%s -> ₱%s). Reason: %s', $proposal->id, $code, $name, number_format($currentPrice, 2), number_format((float) $proposal->proposed_price, 2), $validated['reason']),
            'loggable_type' => ServicePriceChangeRequest::class,
            'loggable_id'   => $proposal->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Price change request #{$proposal->id} for [{$code}] submitted to Admin for review.");
    }

    public function approveChangeRequest(Request $request, ServicePriceChangeRequest $changeRequest): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $requiredPerm = $changeRequest->module === 'LIS' ? 'lis.pricing.manage' : 'ris.pricing.manage';
        abort_if(! $user || ! $user->hasPermission($requiredPerm), 403, "Unauthorized. Requires [{$requiredPerm}] permission to approve and publish pricing.");

        if ($changeRequest->status !== ServicePriceChangeRequest::STATUS_PENDING) {
            return back()->with('error', 'Only pending price change requests can be approved.');
        }

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->pricingService->approvePriceChangeRequest($changeRequest, $user, $validated['review_notes'] ?? null);

        return redirect()->route('admin.pricing.diagnostics.index', ['tab' => 'requests'])
            ->with('success', "Price change request #{$changeRequest->id} [{$changeRequest->service_code}] approved and published.");
    }

    public function rejectChangeRequest(Request $request, ServicePriceChangeRequest $changeRequest): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $requiredPerm = $changeRequest->module === 'LIS' ? 'lis.pricing.manage' : 'ris.pricing.manage';
        abort_if(! $user || ! $user->hasPermission($requiredPerm), 403, "Unauthorized. Requires [{$requiredPerm}] permission to reject pricing requests.");

        if ($changeRequest->status !== ServicePriceChangeRequest::STATUS_PENDING) {
            return back()->with('error', 'Only pending price change requests can be rejected.');
        }

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $changeRequest->update([
            'status'       => ServicePriceChangeRequest::STATUS_REJECTED,
            'reviewed_by'  => $user->id,
            'reviewed_at'  => now(),
            'review_notes' => $validated['review_notes'],
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Price Change Request Rejected',
            'module'        => $changeRequest->module === 'LIS' ? 'Laboratory' : 'Radiology',
            'description'   => sprintf('Admin rejected price change request #%d for [%s]. Notes: %s', $changeRequest->id, $changeRequest->service_code, $validated['review_notes']),
            'loggable_type' => ServicePriceChangeRequest::class,
            'loggable_id'   => $changeRequest->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('admin.pricing.diagnostics.index', ['tab' => 'requests'])
            ->with('success', "Price change request #{$changeRequest->id} rejected.");
    }
}
