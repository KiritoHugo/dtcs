<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\LabTestReferenceRange;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Lab Test Catalog & Reference Ranges.
 * Service prices are displayed read-only to laboratory staff — pricing remains
 * under centralized DTCS pricing administration.
 */
class LabTestCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $query = LabTest::with(['category', 'activeReferenceRanges', 'thresholdsApprovedBy']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('specimen_type', 'like', "%{$search}%")
                  ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('lab_test_category_id', $categoryId);
        }

        if ($availability = $request->input('availability')) {
            $query->where('availability_status', $availability);
        }

        $tests      = $query->orderBy('lab_test_category_id')->orderBy('name')->paginate(15)->withQueryString();
        $categories = LabTestCategory::where('is_active', true)->orderBy('name')->get();

        $summary = [
            'total_tests'        => LabTest::count(),
            'available_tests'    => LabTest::where('is_active', true)->where('availability_status', LabTest::AVAILABILITY_AVAILABLE)->count(),
            'with_ranges'        => LabTest::whereHas('activeReferenceRanges')->count(),
            'with_critical_lims' => LabTest::whereNotNull('critical_thresholds_approved_at')->count(),
        ];

        return view('lab.catalog.index', compact('tests', 'categories', 'summary'));
    }

    public function show(LabTest $labTest): View
    {
        $labTest->load(['category', 'referenceRanges.approvedBy', 'thresholdsApprovedBy']);

        $ageGroups            = LabTestReferenceRange::AGE_GROUPS;
        $sexOptions           = LabTestReferenceRange::SEX_OPTIONS;
        $availabilityStatuses = LabTest::AVAILABILITY_STATUSES;

        /** @var User|null $user */
        $user = Auth::user();
        $canManageTechnical = $user && ($user->hasRole('super_admin') || ($user->hasRole('med-tech') && ($user->hasPermission('lis.catalog.manage') || $user->hasPermission('lis.specimens.process'))));
        $canApproveRanges   = $user && ($user->hasRole('super_admin') || $user->hasPermission('lis.catalog.approve_ranges') || $user->hasPermission('lis.results.verify'));

        return view('lab.catalog.show', compact(
            'labTest',
            'ageGroups',
            'sexOptions',
            'availabilityStatuses',
            'canManageTechnical',
            'canApproveRanges'
        ));
    }

    /**
     * Update technical test configuration ONLY (specimen type, container, unit, method, TAT, availability).
     * Strictly forbids modifying service price from LIS.
     */
    public function updateTechnical(Request $request, LabTest $labTest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! ($user->hasRole('super_admin') || ($user->hasRole('med-tech') && ($user->hasPermission('lis.catalog.manage') || $user->hasPermission('lis.specimens.process')))),
            403,
            'Only authorized laboratory personnel may update technical test configurations.'
        );

        // Explicitly block any attempt by laboratory staff to alter service prices via this endpoint
        if ($request->has('price') && ! $user->hasRole('super_admin')) {
            abort(403, 'Service prices are read-only for laboratory staff and must be managed through central DTCS pricing administration.');
        }

        $validated = $request->validate([
            'specimen_type'               => ['nullable', 'string', 'max:100'],
            'required_container'          => ['nullable', 'string', 'max:120'],
            'unit'                        => ['nullable', 'string', 'max:50'],
            'method'                      => ['nullable', 'string', 'max:120'],
            'expected_turnaround_minutes' => ['nullable', 'integer', 'min:5', 'max:43200'],
            'availability_status'         => ['required', 'string', Rule::in(LabTest::AVAILABILITY_STATUSES)],
        ]);

        // Never mass-assign price here
        $labTest->update($validated);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Lab Test Technical Config Updated',
            'module'        => 'Laboratory',
            'description'   => "Technical configuration updated for [{$labTest->code}] {$labTest->name} (Availability: {$labTest->availability_status}).",
            'loggable_type' => LabTest::class,
            'loggable_id'   => $labTest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Technical configuration updated for {$labTest->name}.");
    }

    /**
     * Add a new versioned reference range for a laboratory test (age group, sex, unit, method, effective date).
     */
    public function storeReferenceRange(Request $request, LabTest $labTest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! ($user->hasRole('super_admin') || $user->hasPermission('lis.catalog.approve_ranges') || $user->hasPermission('lis.results.verify')),
            403,
            'Only qualified laboratory authorities may configure and approve reference ranges.'
        );

        $validated = $request->validate([
            'age_group'          => ['required', 'string', 'max:60'],
            'age_min_years'      => ['nullable', 'integer', 'min:0', 'max:130'],
            'age_max_years'      => ['nullable', 'integer', 'min:0', 'max:130', 'gte:age_min_years'],
            'sex'                => ['required', 'string', Rule::in(LabTestReferenceRange::SEX_OPTIONS)],
            'population_label'   => ['nullable', 'string', 'max:100'],
            'range_low'          => ['nullable', 'numeric'],
            'range_high'         => ['nullable', 'numeric'],
            'range_text'         => ['required', 'string', 'max:150'],
            'unit'               => ['nullable', 'string', 'max:50'],
            'method_or_analyzer' => ['nullable', 'string', 'max:120'],
            'effective_date'     => ['required', 'date'],
            'notes'              => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($labTest, $validated, $user) {
            $latestVersion = (int) $labTest->referenceRanges()
                ->where('age_group', $validated['age_group'])
                ->where('sex', $validated['sex'])
                ->max('version');

            // Supersede older active ranges for the exact same population segment
            $labTest->referenceRanges()
                ->where('age_group', $validated['age_group'])
                ->where('sex', $validated['sex'])
                ->where('is_active', true)
                ->update(['is_active' => false]);

            LabTestReferenceRange::create([
                'lab_test_id'        => $labTest->id,
                'age_group'          => $validated['age_group'],
                'age_min_years'      => $validated['age_min_years'] ?? null,
                'age_max_years'      => $validated['age_max_years'] ?? null,
                'sex'                => $validated['sex'],
                'population_label'   => $validated['population_label'] ?? null,
                'range_low'          => $validated['range_low'] ?? null,
                'range_high'         => $validated['range_high'] ?? null,
                'range_text'         => $validated['range_text'],
                'unit'               => $validated['unit'] ?? $labTest->unit,
                'method_or_analyzer' => $validated['method_or_analyzer'] ?? $labTest->method,
                'version'            => $latestVersion + 1,
                'effective_date'     => $validated['effective_date'],
                'is_active'          => true,
                'approved_by'        => $user->id,
                'approved_at'        => now(),
                'notes'              => $validated['notes'] ?? null,
            ]);
        });

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Lab Reference Range Approved',
            'module'        => 'Laboratory',
            'description'   => "Versioned reference range ({$validated['age_group']} / {$validated['sex']}: {$validated['range_text']}) approved for [{$labTest->code}] {$labTest->name}.",
            'loggable_type' => LabTest::class,
            'loggable_id'   => $labTest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Approved reference range added for {$labTest->name}.");
    }

    /**
     * Configure and approve critical value thresholds for a test.
     */
    public function updateCriticalThresholds(Request $request, LabTest $labTest): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! ($user->hasRole('super_admin') || $user->hasPermission('lis.catalog.approve_ranges') || $user->hasPermission('lis.results.verify')),
            403,
            'Only qualified laboratory authorities may approve critical value thresholds.'
        );

        $validated = $request->validate([
            'critical_low'             => ['nullable', 'numeric'],
            'critical_high'            => ['nullable', 'numeric'],
            'critical_threshold_notes' => ['nullable', 'string', 'max:255'],
        ]);

        if (
            isset($validated['critical_low'], $validated['critical_high'])
            && (float) $validated['critical_low'] >= (float) $validated['critical_high']
        ) {
            return back()->withErrors(['critical_low' => 'Critical Low threshold must be strictly less than Critical High threshold.'])->withInput();
        }

        $hasAny = ($validated['critical_low'] ?? null) !== null || ($validated['critical_high'] ?? null) !== null;

        $labTest->update([
            'critical_low'                    => $validated['critical_low'] ?? null,
            'critical_high'                   => $validated['critical_high'] ?? null,
            'critical_threshold_notes'        => $validated['critical_threshold_notes'] ?? null,
            'critical_thresholds_approved_by' => $hasAny ? $user->id : null,
            'critical_thresholds_approved_at' => $hasAny ? now() : null,
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Lab Critical Thresholds Updated',
            'module'        => 'Laboratory',
            'description'   => "Approved critical thresholds updated for [{$labTest->code}] {$labTest->name} (Low: " . ($labTest->critical_low ?? 'None') . ', High: ' . ($labTest->critical_high ?? 'None') . ').',
            'loggable_type' => LabTest::class,
            'loggable_id'   => $labTest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Approved critical thresholds updated for {$labTest->name}.");
    }
}
