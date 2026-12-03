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
        $query = LabTest::with(['category', 'activeReferenceRanges', 'thresholdsApprovedBy', 'panelComponents']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('specimen_type', 'like', "%{$search}%")
                  ->orWhere('required_container', 'like', "%{$search}%")
                  ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('lab_test_category_id', $categoryId);
        }

        if ($availability = $request->input('availability')) {
            $query->where('availability_status', $availability);
        }

        if ($configStatus = $request->input('config_status')) {
            if ($configStatus === 'incomplete') {
                $query->where('is_panel', false)->where(function ($q) {
                    $q->whereNull('specimen_type')
                      ->orWhere('specimen_type', '')
                      ->orWhereNull('required_container')
                      ->orWhere('required_container', '');
                });
            } elseif ($configStatus === 'complete') {
                $query->where(function ($q) {
                    $q->where('is_panel', true)
                      ->orWhere(function ($sub) {
                          $sub->whereNotNull('specimen_type')
                              ->where('specimen_type', '!=', '')
                              ->whereNotNull('required_container')
                              ->where('required_container', '!=', '');
                      });
                });
            }
        }

        $tests      = $query->orderBy('lab_test_category_id')->orderBy('name')->paginate(15)->withQueryString();
        $categories = LabTestCategory::where('is_active', true)->orderBy('name')->get();

        $activeOrderable = LabTest::with('panelComponents')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('availability_status')
                  ->orWhere('availability_status', '!=', LabTest::AVAILABILITY_UNAVAILABLE);
            })
            ->get();

        $summary = [
            'total_tests'        => LabTest::count(),
            'available_tests'    => LabTest::where('is_active', true)->where('availability_status', LabTest::AVAILABILITY_AVAILABLE)->count(),
            'with_ranges'        => LabTest::whereHas('activeReferenceRanges')->count(),
            'with_critical_lims' => LabTest::whereNotNull('critical_thresholds_approved_at')->count(),
            'incomplete_config'  => $activeOrderable->filter(fn (LabTest $t) => ! $t->hasCompleteSpecimenConfig())->count(),
        ];

        return view('lab.catalog.index', compact('tests', 'categories', 'summary'));
    }

    public function show(LabTest $labTest): View
    {
        $labTest->load(['category', 'referenceRanges.approvedBy', 'thresholdsApprovedBy', 'panelComponents.category']);

        $ageGroups            = LabTestReferenceRange::AGE_GROUPS;
        $sexOptions           = LabTestReferenceRange::SEX_OPTIONS;
        $availabilityStatuses = LabTest::AVAILABILITY_STATUSES;

        $specimenTypeOptions = $this->buildCanonicalOptions(
            LabTest::STANDARD_SPECIMEN_TYPES,
            LabTest::whereNotNull('specimen_type')->where('specimen_type', '!=', '')->distinct()->pluck('specimen_type')->all()
        );
        $containerOptions = $this->buildCanonicalOptions(
            LabTest::STANDARD_CONTAINERS,
            LabTest::whereNotNull('required_container')->where('required_container', '!=', '')->distinct()->pluck('required_container')->all()
        );

        /** @var User|null $user */
        $user = Auth::user();
        $canManageTechnical = $user && ($user->hasRole('super_admin') || ($user->hasRole('med-tech') && ($user->hasPermission('lis.catalog.manage') || $user->hasPermission('lis.specimens.process'))));
        $canApproveRanges   = $user && ($user->hasRole('super_admin') || $user->hasPermission('lis.catalog.approve_ranges') || $user->hasPermission('lis.results.verify'));

        return view('lab.catalog.show', compact(
            'labTest',
            'ageGroups',
            'sexOptions',
            'availabilityStatuses',
            'specimenTypeOptions',
            'containerOptions',
            'canManageTechnical',
            'canApproveRanges'
        ));
    }

    /**
     * Update technical test configuration ONLY (specimen type, container, unit, method, TAT, availability).
     * Strictly forbids modifying service price from LIS and prevents saving incomplete specimen
     * configurations for active, orderable non-panel tests.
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

        // Resolve custom dropdown inputs cleanly before validation
        $rawSpecimenType = $request->input('specimen_type') === '__custom__'
            ? trim((string) $request->input('specimen_type_custom', ''))
            : trim((string) $request->input('specimen_type', ''));
        $rawContainer = $request->input('required_container') === '__custom__'
            ? trim((string) $request->input('required_container_custom', ''))
            : trim((string) $request->input('required_container', ''));

        $request->merge([
            'specimen_type'      => $rawSpecimenType !== '' ? $rawSpecimenType : null,
            'required_container' => $rawContainer !== '' ? $rawContainer : null,
        ]);

        $validated = $request->validate([
            'specimen_type'               => ['nullable', 'string', 'max:100'],
            'required_container'          => ['nullable', 'string', 'max:120'],
            'min_specimen_volume'         => ['nullable', 'string', 'max:50'],
            'collection_instructions'     => ['nullable', 'string', 'max:1000'],
            'fasting_required'            => ['nullable', 'boolean'],
            'handling_instructions'       => ['nullable', 'string', 'max:255'],
            'result_type'                 => ['nullable', 'string', Rule::in(LabTest::RESULT_TYPES)],
            'qualitative_options_text'    => ['nullable', 'string', 'max:500'],
            'allow_specimen_sharing'      => ['nullable', 'boolean'],
            'unit'                        => ['nullable', 'string', 'max:50'],
            'method'                      => ['nullable', 'string', 'max:120'],
            'expected_turnaround_minutes' => ['nullable', 'integer', 'min:5', 'max:43200'],
            'availability_status'         => ['required', 'string', Rule::in(LabTest::AVAILABILITY_STATUSES)],
        ]);

        // Parse approved qualitative options when provided via comma-separated field or array
        $effectiveResultType = $validated['result_type'] ?? $labTest->result_type ?? 'Numeric';
        if ($request->has('qualitative_options_text') || $request->has('qualitative_options')) {
            $rawList = is_array($request->input('qualitative_options'))
                ? $request->input('qualitative_options')
                : explode(',', (string) $request->input('qualitative_options_text', ''));
            $cleanedOptions = [];
            foreach ($rawList as $opt) {
                $trimmed = trim((string) $opt);
                if ($trimmed !== '' && ! in_array(strtolower($trimmed), array_map('strtolower', $cleanedOptions), true)) {
                    $cleanedOptions[] = $trimmed;
                }
            }
            $validated['qualitative_options'] = ! empty($cleanedOptions) ? $cleanedOptions : null;
        }
        unset($validated['qualitative_options_text']);

        // Canonicalize against existing catalog values and standard constants (prevents case/whitespace duplicates)
        $existingTypes = LabTest::whereNotNull('specimen_type')->where('specimen_type', '!=', '')->distinct()->pluck('specimen_type')->all();
        $existingContainers = LabTest::whereNotNull('required_container')->where('required_container', '!=', '')->distinct()->pluck('required_container')->all();

        $validated['specimen_type']      = $this->canonicalizeOption($validated['specimen_type'] ?? null, LabTest::STANDARD_SPECIMEN_TYPES, $existingTypes);
        $validated['required_container'] = $this->canonicalizeOption($validated['required_container'] ?? null, LabTest::STANDARD_CONTAINERS, $existingContainers);

        // Active, orderable non-panel tests MUST have complete, valid specimen type and collection container
        $isActiveOrderable = $labTest->is_active
            && ($validated['availability_status'] ?? LabTest::AVAILABILITY_AVAILABLE) !== LabTest::AVAILABILITY_UNAVAILABLE
            && ! $labTest->is_panel;

        if ($isActiveOrderable) {
            $errors = [];
            $normType = strtolower(trim((string) ($validated['specimen_type'] ?? '')));
            $normCont = strtolower(trim((string) ($validated['required_container'] ?? '')));

            if ($normType === '' || in_array($normType, LabTest::INVALID_SPECIMEN_PLACEHOLDERS, true)) {
                $errors['specimen_type'] = 'A valid Specimen Type is required for active, orderable laboratory tests.';
            }
            if ($normCont === '' || in_array($normCont, LabTest::INVALID_SPECIMEN_PLACEHOLDERS, true)) {
                $errors['required_container'] = 'A valid Collection Container is required for active, orderable laboratory tests.';
            }
            if ($effectiveResultType === 'Qualitative') {
                $resultingOptions = array_key_exists('qualitative_options', $validated)
                    ? ($validated['qualitative_options'] ?? [])
                    : $labTest->getApprovedQualitativeValues();
                if (empty($resultingOptions)) {
                    $errors['qualitative_options_text'] = 'Please enter at least one approved qualitative value (e.g. Positive, Negative).';
                }
            }

            if (! empty($errors)) {
                return back()->withErrors($errors)->withInput();
            }
        }

        if ($request->has('fasting_required')) {
            $validated['fasting_required'] = (bool) $validated['fasting_required'];
        }
        if ($request->has('allow_specimen_sharing')) {
            $validated['allow_specimen_sharing'] = (bool) $validated['allow_specimen_sharing'];
        }

        // Never mass-assign price here
        $labTest->update($validated);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Lab Test Technical Config Updated',
            'module'        => 'Laboratory',
            'description'   => "Technical configuration updated for [{$labTest->code}] {$labTest->name} (Specimen: " . ($labTest->specimen_type ?: 'Unset') . ' / ' . ($labTest->required_container ?: 'Unset') . "; Availability: {$labTest->availability_status}).",
            'loggable_type' => LabTest::class,
            'loggable_id'   => $labTest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Technical configuration updated for {$labTest->name}.");
    }

    /**
     * Build a deduplicated, canonical option list merging standard clinical entries with existing catalog entries.
     *
     * @param  array<int, string>  $standards
     * @param  array<int, string>  $existing
     * @return array<int, string>
     */
    protected function buildCanonicalOptions(array $standards, array $existing): array
    {
        $map = [];
        foreach (array_merge($standards, $existing) as $val) {
            $trimmed = trim((string) $val);
            $key     = strtolower($trimmed);
            if ($trimmed === '' || in_array($key, LabTest::INVALID_SPECIMEN_PLACEHOLDERS, true)) {
                continue;
            }
            if (! isset($map[$key])) {
                $map[$key] = $trimmed;
            }
        }

        return array_values($map);
    }

    /**
     * Match a user-provided value against standard/existing catalog entries case-insensitively
     * to prevent duplicate specimen type or container strings.
     *
     * @param  array<int, string>  $standards
     * @param  array<int, string>  $existing
     */
    protected function canonicalizeOption(?string $value, array $standards, array $existing): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            return null;
        }

        $needle = strtolower($trimmed);
        foreach ($this->buildCanonicalOptions($standards, $existing) as $canonical) {
            if (strtolower($canonical) === $needle) {
                return $canonical;
            }
        }

        return $trimmed;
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
