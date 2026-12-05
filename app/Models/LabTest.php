<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Individual laboratory test (e.g. CBC, Blood Glucose).
 */
class LabTest extends Model
{
    public const AVAILABILITY_AVAILABLE   = 'Available';
    public const AVAILABILITY_UNAVAILABLE = 'Temporarily Unavailable';
    public const AVAILABILITY_OUTSOURCED  = 'Outsourced';

    public const AVAILABILITY_STATUSES = [
        self::AVAILABILITY_AVAILABLE,
        self::AVAILABILITY_UNAVAILABLE,
        self::AVAILABILITY_OUTSOURCED,
    ];

    protected $fillable = [
        'lab_test_category_id',
        'name',
        'code',
        'normal_range',
        'unit',
        'method',
        'specimen_type',
        'required_container',
        'min_specimen_volume',
        'collection_instructions',
        'fasting_required',
        'handling_instructions',
        'result_type',
        'qualitative_options',
        'allow_specimen_sharing',
        'is_panel',
        'expected_turnaround_minutes',
        'price',
        'stat_surcharge',
        'emergency_surcharge',
        'price_effective_date',
        'is_active',
        'availability_status',
        'critical_low',
        'critical_high',
        'critical_threshold_notes',
        'critical_thresholds_approved_by',
        'critical_thresholds_approved_at',
    ];

    protected $casts = [
        'price'                           => 'decimal:2',
        'stat_surcharge'                  => 'decimal:2',
        'emergency_surcharge'             => 'decimal:2',
        'price_effective_date'            => 'date',
        'is_active'                       => 'boolean',
        'fasting_required'                => 'boolean',
        'allow_specimen_sharing'          => 'boolean',
        'is_panel'                        => 'boolean',
        'expected_turnaround_minutes'     => 'integer',
        'qualitative_options'             => 'array',
        'critical_low'                    => 'decimal:4',
        'critical_high'                   => 'decimal:4',
        'critical_thresholds_approved_at' => 'datetime',
    ];

    public const RESULT_TYPES = [
        'Numeric',
        'Qualitative',
        'Semi-Quantitative',
        'Text / Narrative',
    ];

    public const RESULT_FORMAT_QUANTITATIVE = 'quantitative';
    public const RESULT_FORMAT_QUALITATIVE  = 'qualitative';
    public const RESULT_FORMAT_TEXTUAL      = 'textual';

    /** Strict plain-decimal pattern for quantitative results (e.g. 12, 7.91, -0.5). */
    public const NUMERIC_RESULT_PATTERN = '/^-?\d+(\.\d+)?$/';

    public const STANDARD_SPECIMEN_TYPES = [
        'Whole Blood (EDTA)',
        'Whole Blood (3.8% Sodium Citrate)',
        'Serum',
        'Citrated Plasma',
        'Plasma (Heparin)',
        'Plasma (NaF/K-Oxalate)',
        'Urine (Midstream)',
        'Urine (Midstream Clean-Catch)',
        'Urine (Random)',
        'Urine (24-Hour)',
        'Stool',
        'Sputum',
        'Saliva',
        'Swab',
        'Cerebrospinal Fluid (CSF)',
        'Body Fluid',
    ];

    public const STANDARD_CONTAINERS = [
        'Lavender-top EDTA Tube',
        'Gold-top SST Tube',
        'Red-top Plain Tube',
        'Light Blue-top Sodium Citrate Tube (3.2%)',
        'Black-top Sodium Citrate ESR Tube',
        'Green-top Lithium Heparin Tube',
        'Gray-top NaF/K-Oxalate Tube',
        'Clean Urine Container',
        'Sterile Urine Cup',
        '24-Hour Urine Collection Container',
        'Sterile Stool Container',
        'Sterile Sputum Container',
        'Blood Culture Bottle Set',
        'Salivette Swab Tube',
        'Sterile Transport Swab',
        'Sterile Screw-Cap Tube',
    ];

    public const INVALID_SPECIMEN_PLACEHOLDERS = [
        'not specified',
        'multiple specimens',
        'standard',
        'n/a',
        'na',
        'none',
        'unknown',
        'per component test',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(LabTestCategory::class, 'lab_test_category_id');
    }

    public function requestItems(): HasMany
    {
        return $this->hasMany(LabRequestItem::class);
    }

    public function referenceRanges(): HasMany
    {
        return $this->hasMany(LabTestReferenceRange::class)->orderByDesc('version')->orderByDesc('effective_date');
    }

    public function activeReferenceRanges(): HasMany
    {
        return $this->hasMany(LabTestReferenceRange::class)->where('is_active', true)->orderBy('age_group')->orderBy('sex');
    }

    public function thresholdsApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'critical_thresholds_approved_by');
    }

    public function criticalAlerts(): HasMany
    {
        return $this->hasMany(LabCriticalAlert::class);
    }

    /**
     * Component tests when this LabTest entry represents a Laboratory Panel / Profile.
     */
    public function panelComponents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'lab_test_panel_items', 'panel_test_id', 'component_test_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('lab_test_panel_items.sort_order')
            ->orderBy('lab_tests.name');
    }

    /**
     * Whether this test has a valid, non-placeholder specimen type configured.
     */
    public function hasValidSpecimenType(): bool
    {
        $val = strtolower(trim((string) ($this->specimen_type ?? '')));

        return $val !== '' && ! in_array($val, self::INVALID_SPECIMEN_PLACEHOLDERS, true);
    }

    /**
     * Whether this test has a valid, non-placeholder collection container configured.
     */
    public function hasValidRequiredContainer(): bool
    {
        $val = strtolower(trim((string) ($this->required_container ?? '')));

        return $val !== '' && ! in_array($val, self::INVALID_SPECIMEN_PLACEHOLDERS, true);
    }

    /**
     * List of missing mandatory specimen configuration fields for this test.
     *
     * @return array<int, string>
     */
    public function getMissingSpecimenFields(): array
    {
        $missing = [];
        if (! $this->hasValidSpecimenType()) {
            $missing[] = 'Specimen Type';
        }
        if (! $this->hasValidRequiredContainer()) {
            $missing[] = 'Collection Container';
        }

        return $missing;
    }

    /**
     * Whether this test (or all component tests if this is a panel) has complete specimen configuration.
     */
    public function hasCompleteSpecimenConfig(): bool
    {
        if ($this->is_panel) {
            $components = $this->relationLoaded('panelComponents')
                ? $this->panelComponents
                : $this->panelComponents()->get();

            if ($components->isEmpty()) {
                return false;
            }

            foreach ($components as $component) {
                if (! $component->hasValidSpecimenType() || ! $component->hasValidRequiredContainer()) {
                    return false;
                }
            }

            return true;
        }

        return $this->hasValidSpecimenType() && $this->hasValidRequiredContainer();
    }

    /**
     * Compute a catalog-driven specimen compatibility signature.
     * Two tests may share a single specimen container ONLY when:
     *  - both allow specimen sharing (`allow_specimen_sharing === true`),
     *  - both have a valid specimen_type AND required_container configured,
     *  - normalized specimen_type matches,
     *  - normalized required_container matches,
     *  - fasting_required matches, and
     *  - normalized handling_instructions match.
     *
     * Returns null when the test MUST receive its own dedicated specimen container.
     */
    public function getSpecimenCompatibilityKey(?string $fallbackSpecimenType = null): ?string
    {
        if ($this->allow_specimen_sharing === false) {
            return null;
        }

        $type = strtolower(trim((string) ($this->specimen_type ?: $fallbackSpecimenType ?: '')));
        if ($type === '' || in_array($type, self::INVALID_SPECIMEN_PLACEHOLDERS, true)) {
            return null;
        }

        $container = strtolower(trim((string) ($this->required_container ?? '')));
        if ($container === '' || in_array($container, self::INVALID_SPECIMEN_PLACEHOLDERS, true)) {
            return null;
        }

        $fasting  = $this->fasting_required ? 'fasting' : 'non-fasting';
        $handling = strtolower(trim((string) ($this->handling_instructions ?? '')));

        return implode('|', [$type, $container, $fasting, $handling]);
    }

    /**
     * Result reporting format derived from the Test Catalog `result_type`:
     *  - Numeric                          => quantitative (numeric value + catalog unit + reference range)
     *  - Qualitative                      => qualitative  (approved catalog values only, never a unit)
     *  - Semi-Quantitative / Text / Narr. => textual      (descriptive finding, never a numeric unit)
     */
    public function getResultFormatAttribute(): string
    {
        return match ($this->result_type ?: 'Numeric') {
            'Numeric'     => self::RESULT_FORMAT_QUANTITATIVE,
            'Qualitative' => self::RESULT_FORMAT_QUALITATIVE,
            default       => self::RESULT_FORMAT_TEXTUAL,
        };
    }

    public function isQuantitativeResult(): bool
    {
        return $this->result_format === self::RESULT_FORMAT_QUANTITATIVE;
    }

    public function isQualitativeResult(): bool
    {
        return $this->result_format === self::RESULT_FORMAT_QUALITATIVE;
    }

    public function isTextualResult(): bool
    {
        return $this->result_format === self::RESULT_FORMAT_TEXTUAL;
    }

    /**
     * Approved qualitative values configured in the Test Catalog (trimmed, de-duplicated, order preserved).
     *
     * @return array<int, string>
     */
    public function getApprovedQualitativeValues(): array
    {
        $out = [];
        foreach ((array) ($this->qualitative_options ?? []) as $opt) {
            $clean = trim((string) $opt);
            if ($clean !== '' && ! in_array(strtolower($clean), array_map('strtolower', $out), true)) {
                $out[] = $clean;
            }
        }

        return $out;
    }

    /** Authoritative unit from the Test Catalog (null when none is configured). */
    public function getCatalogUnit(): ?string
    {
        $unit = trim((string) ($this->unit ?? ''));

        return $unit !== '' ? $unit : null;
    }

    /**
     * Validate & normalize a submitted result value strictly against this test's configured result format.
     *
     * @return array{0: ?string, 1: ?string}  [normalizedValue, errorMessage]
     */
    public function validateResultValue(?string $raw): array
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return [null, 'A result value is required.'];
        }

        if ($this->isQuantitativeResult()) {
            if (! preg_match(self::NUMERIC_RESULT_PATTERN, $value)) {
                return [null, sprintf(
                    '%s is a quantitative test and requires a numeric result (e.g. 12 or 7.9)%s. Qualitative or free-text values such as "%s" are not accepted.',
                    $this->name,
                    $this->getCatalogUnit() ? ' — enter the number only; the unit (' . $this->getCatalogUnit() . ') is applied automatically from the Test Catalog' : '',
                    mb_strimwidth($value, 0, 40, '…')
                )];
            }
            if (strlen($value) > 30) {
                return [null, 'The numeric result is too long (maximum 30 characters).'];
            }

            return [$value, null];
        }

        if ($this->isQualitativeResult()) {
            $approved = $this->getApprovedQualitativeValues();
            if (empty($approved)) {
                return [null, sprintf(
                    'Approved qualitative values are not configured in the Test Catalog for %s. Please ask Laboratory to configure them before encoding.',
                    $this->name
                )];
            }
            foreach ($approved as $opt) {
                if (strcasecmp($opt, $value) === 0) {
                    return [$opt, null];
                }
            }

            return [null, sprintf('"%s" is not an approved result for %s. Allowed values: %s.', mb_strimwidth($value, 0, 40, '…'), $this->name, implode(', ', $approved))];
        }

        // Textual / Semi-Quantitative
        if (mb_strlen($value) > 255) {
            return [null, 'The descriptive result may not exceed 255 characters.'];
        }

        return [$value, null];
    }

    public function hasApprovedCriticalThresholds(): bool
    {
        return $this->critical_thresholds_approved_at !== null
            && ($this->critical_low !== null || $this->critical_high !== null);
    }

    public function getTurnaroundDisplayAttribute(): string
    {
        if (! $this->expected_turnaround_minutes) {
            return '—';
        }
        $mins = (int) $this->expected_turnaround_minutes;
        if ($mins < 60) {
            return "{$mins} mins";
        }
        $hours = intdiv($mins, 60);
        $rem   = $mins % 60;

        return $rem > 0 ? "{$hours}h {$rem}m" : ($hours === 1 ? '1 hour' : "{$hours} hours");
    }
}
