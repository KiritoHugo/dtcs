<?php

namespace App\Models;

use App\Traits\HasStatusBadge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lab result encoded by a medical technologist.
 */
class LabResult extends Model
{
    use HasStatusBadge;

    protected $fillable = [
        'lab_request_item_id',
        'technologist_id',
        'result_value',
        'remarks',
        'status',
        'validated_by',
        'released_by',
        'validated_at',
        'released_at',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
        'released_at'  => 'datetime',
    ];

    public function requestItem(): BelongsTo
    {
        return $this->belongsTo(LabRequestItem::class, 'lab_request_item_id');
    }

    public function technologist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technologist_id');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function criticalAlerts(): HasMany
    {
        return $this->hasMany(LabCriticalAlert::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(LabResultCorrection::class)->orderByDesc('corrected_at')->orderByDesc('id');
    }

    public function isCorrected(): bool
    {
        return $this->relationLoaded('corrections')
            ? $this->corrections->isNotEmpty()
            : $this->corrections()->exists();
    }

    /**
     * Test-specific presentation of this result, driven entirely by the Test Catalog configuration.
     *
     *  - quantitative: numeric value, separate catalog unit, reference range with unit, and safe High/Low/Critical/Normal flag
     *  - qualitative : approved value only (never a quantitative unit)
     *  - textual     : descriptive finding only (never a numeric unit)
     *
     * Legacy / non-conforming stored values (e.g. text recorded on a quantitative test) are shown verbatim
     * WITHOUT a unit and flagged via `format_valid = false` and `flag = 'Review Required'` so they can be
     * reviewed and corrected through the authorized correction workflow. Stored data is never altered.
     *
     * @return array{
     *     format: string,
     *     format_label: string,
     *     value: ?string,
     *     unit: ?string,
     *     unit_display: string,
     *     reference_range: ?string,
     *     display: string,
     *     format_valid: bool,
     *     format_issue: ?string,
     *     flag: ?string,
     *     flag_code: ?string,
     *     flag_badge_class: ?string,
     *     is_abnormal: bool
     * }
     */
    public function presentation(): array
    {
        $item = $this->relationLoaded('requestItem')
            ? $this->requestItem
            : $this->requestItem()->with(['labTest.activeReferenceRanges', 'labRequest.patient'])->first();
        $test = $item?->labTest;

        $raw    = trim((string) ($this->result_value ?? ''));
        $value  = $raw !== '' ? $raw : null;
        $format = $test?->result_format ?? LabTest::RESULT_FORMAT_TEXTUAL;

        // Resolve authoritative reference range (prefer active versioned range if available, else catalog normal_range)
        $matchedRefRange = $this->resolveActiveReferenceRange($test, $item?->labRequest?->patient);
        $range           = trim((string) ($matchedRefRange?->range_text ?: $test?->normal_range ?: '')) ?: null;

        $unit           = null;
        $unitDisplay    = '—';
        $formatValid    = true;
        $issue          = null;
        $display        = $value ?? '—';
        $flag           = null;
        $flagCode       = null;
        $flagBadgeClass = null;
        $isAbnormal     = false;

        if ($test && $value !== null) {
            if ($format === LabTest::RESULT_FORMAT_QUANTITATIVE) {
                if (preg_match(LabTest::NUMERIC_RESULT_PATTERN, $value)) {
                    $unit        = $test->getCatalogUnit();
                    $unitDisplay = $unit ?? '—';
                    $display     = trim($value . ' ' . ($unit ?? ''));

                    // Evaluate High / Low / Critical / Normal ONLY for valid numeric results against configured thresholds/ranges
                    [$flag, $flagCode, $flagBadgeClass, $isAbnormal] = $this->evaluateNumericFlag(
                        (float) $value,
                        $test,
                        $matchedRefRange,
                        $range
                    );
                } else {
                    $formatValid    = false;
                    $unit           = null;
                    $unitDisplay    = 'Not applied';
                    $issue          = 'Recorded result is not a valid numeric value for this quantitative test. Authorized correction is required.';
                    $flag           = 'Review Required';
                    $flagCode       = 'review_required';
                    $flagBadgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                }
            } elseif ($format === LabTest::RESULT_FORMAT_QUALITATIVE) {
                $matched = null;
                foreach ($test->getApprovedQualitativeValues() as $opt) {
                    if (strcasecmp($opt, $value) === 0) {
                        $matched = $opt;
                        break;
                    }
                }
                if ($matched !== null) {
                    $display = $matched;
                } else {
                    $formatValid    = false;
                    $issue          = 'Recorded result is not one of the approved qualitative values configured for this test. Authorized correction is required.';
                    $flag           = 'Review Required';
                    $flagCode       = 'review_required';
                    $flagBadgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                }
            }
        }

        // Reference range: append the catalog unit only for quantitative tests (never for qualitative / textual)
        if ($range !== null && $format === LabTest::RESULT_FORMAT_QUANTITATIVE) {
            $catalogUnit = $test?->getCatalogUnit();
            if ($catalogUnit && stripos($range, $catalogUnit) === false) {
                $range .= ' ' . $catalogUnit;
            }
        }

        return [
            'format'           => $format,
            'format_label'     => match ($format) {
                LabTest::RESULT_FORMAT_QUANTITATIVE => 'Quantitative',
                LabTest::RESULT_FORMAT_QUALITATIVE  => 'Qualitative',
                default                             => 'Textual',
            },
            'value'            => $value,
            'unit'             => $unit,
            'unit_display'     => $unitDisplay,
            'reference_range'  => $range,
            'display'          => $display,
            'format_valid'     => $formatValid,
            'format_issue'     => $issue,
            'flag'             => $flag,
            'flag_code'        => $flagCode,
            'flag_badge_class' => $flagBadgeClass,
            'is_abnormal'      => $isAbnormal,
        ];
    }

    /**
     * Find the most specific active versioned reference range matching the patient's sex/age, if configured.
     */
    protected function resolveActiveReferenceRange(?LabTest $test, ?Patient $patient): ?LabTestReferenceRange
    {
        if (! $test) {
            return null;
        }

        $ranges = $test->relationLoaded('activeReferenceRanges')
            ? $test->activeReferenceRanges
            : $test->activeReferenceRanges()->get();

        if ($ranges->isEmpty()) {
            return null;
        }

        $sex = $patient?->gender ? ucfirst(strtolower(trim((string) $patient->gender))) : null;
        $age = $patient?->date_of_birth ? $patient->date_of_birth->age : null;

        $matching = $ranges->filter(function (LabTestReferenceRange $rr) use ($sex, $age) {
            $sexOk = $rr->sex === 'All' || ($sex !== null && strcasecmp($rr->sex, $sex) === 0);
            $ageOk = true;
            if ($age !== null) {
                if ($rr->age_min_years !== null && $age < $rr->age_min_years) {
                    $ageOk = false;
                }
                if ($rr->age_max_years !== null && $age > $rr->age_max_years) {
                    $ageOk = false;
                }
            }

            return $sexOk && $ageOk;
        });

        // Prefer sex-specific or age-bounded range over generic "All" when multiple match
        return $matching->sortByDesc(function (LabTestReferenceRange $rr) {
            $score = 0;
            if ($rr->sex !== 'All') {
                $score += 2;
            }
            if ($rr->age_min_years !== null || $rr->age_max_years !== null) {
                $score += 1;
            }

            return $score;
        })->first();
    }

    /**
     * Safely evaluate a valid numeric value against approved critical thresholds and configured reference bounds.
     * Returns [flagLabel, flagCode, badgeClass, isAbnormal]. Never fabricates bounds.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: bool}
     */
    protected function evaluateNumericFlag(
        float $num,
        LabTest $test,
        ?LabTestReferenceRange $activeRange,
        ?string $rangeText
    ): array {
        // 1. Approved critical thresholds take highest clinical priority
        if ($test->hasApprovedCriticalThresholds()) {
            if ($test->critical_high !== null && $num >= (float) $test->critical_high) {
                return ['Critical High', 'critical_high', 'bg-danger-subtle text-danger border border-danger-subtle', true];
            }
            if ($test->critical_low !== null && $num <= (float) $test->critical_low) {
                return ['Critical Low', 'critical_low', 'bg-danger-subtle text-danger border border-danger-subtle', true];
            }
        }

        // 2. Explicit numeric bounds on an active versioned reference range
        if ($activeRange && ($activeRange->range_low !== null || $activeRange->range_high !== null)) {
            if ($activeRange->range_low !== null && $num < (float) $activeRange->range_low) {
                return ['Low', 'low', 'bg-danger-subtle text-danger border border-danger-subtle', true];
            }
            if ($activeRange->range_high !== null && $num > (float) $activeRange->range_high) {
                return ['High', 'high', 'bg-danger-subtle text-danger border border-danger-subtle', true];
            }

            return ['Normal', 'normal', 'bg-light text-secondary border', false];
        }

        // 3. Unambiguous numeric range expression in catalog normal_range (e.g. "7–20", "0.7-1.2", "<200", ">40")
        if ($rangeText !== null) {
            $clean = trim($rangeText);

            // Interval: "low - high" or "low – high" (with optional trailing unit text)
            if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[-–—]\s*(-?\d+(?:\.\d+)?)/u', $clean, $m)) {
                $low  = (float) $m[1];
                $high = (float) $m[2];
                if ($low <= $high) {
                    if ($num < $low) {
                        return ['Low', 'low', 'bg-danger-subtle text-danger border border-danger-subtle', true];
                    }
                    if ($num > $high) {
                        return ['High', 'high', 'bg-danger-subtle text-danger border border-danger-subtle', true];
                    }

                    return ['Normal', 'normal', 'bg-light text-secondary border', false];
                }
            }

            // Upper-bounded: "< 200" or "<= 200" / "≤ 200"
            if (preg_match('/^\s*(<=|≤|<)\s*(-?\d+(?:\.\d+)?)/u', $clean, $m)) {
                $bound = (float) $m[2];
                $isHigh = ($m[1] === '<') ? ($num >= $bound) : ($num > $bound);

                return $isHigh
                    ? ['High', 'high', 'bg-danger-subtle text-danger border border-danger-subtle', true]
                    : ['Normal', 'normal', 'bg-light text-secondary border', false];
            }

            // Lower-bounded: "> 40" or ">= 40" / "≥ 40"
            if (preg_match('/^\s*(>=|≥|>)\s*(-?\d+(?:\.\d+)?)/u', $clean, $m)) {
                $bound = (float) $m[2];
                $isLow = ($m[1] === '>') ? ($num <= $bound) : ($num < $bound);

                return $isLow
                    ? ['Low', 'low', 'bg-danger-subtle text-danger border border-danger-subtle', true]
                    : ['Normal', 'normal', 'bg-light text-secondary border', false];
            }
        }

        return [null, null, null, false];
    }
}
