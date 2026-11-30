<?php

namespace App\Services\Pharmacy;

use App\Models\ActivityLog;
use App\Models\FinancialRule;
use App\Models\PharmacyDiscountAdjustment;
use App\Models\PharmacyPosTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyDiscountService
{
    public const DISCOUNT_RATES = [
        'none'              => 0.0000,
        'senior'            => 0.2000,
        'senior_citizen'    => 0.2000,
        'senior_5'          => 0.0500,
        'pwd'               => 0.2000,
        'pwd_5'             => 0.0500,
        'athlete'           => 0.2000,
        'national_athlete'  => 0.2000,
        'solo_parent'       => 0.1000,
        'employee'          => 0.1000,
        'promotional'       => 0.0500,
        'custom_percentage' => 0.0500,
        'custom_amount'     => 0.0000,
    ];

    public const STATUTORY_CATEGORIES = [
        'senior_citizen',
        'senior_5',
        'pwd',
        'pwd_5',
        'solo_parent',
        'national_athlete',
    ];

    public const VAT_EXEMPT_STATUTORY_CATEGORIES = [
        'senior_citizen',
        'pwd',
        'solo_parent',
    ];

    public const INSTITUTIONAL_CATEGORIES = [
        'employee',
        'custom_percentage',
        'custom_amount',
    ];

    public const SOLO_PARENT_MAX_ANNUAL_INCOME = 250000.00;
    public const SOLO_PARENT_MAX_CHILD_AGE     = 6;

    /**
     * Normalize discount type alias to canonical key.
     */
    public function normalizeDiscountType(?string $discountType): string
    {
        $raw = strtolower(trim((string) ($discountType ?: 'none')));

        return match ($raw) {
            'senior'  => 'senior_citizen',
            'athlete' => 'national_athlete',
            ''        => 'none',
            default   => $raw,
        };
    }

    /**
     * Resolve active VAT rate from FinancialRule configuration (defaults to 12% statutory VAT).
     */
    public function getActiveVatRate(): float
    {
        $activeRule = FinancialRule::where('effective_from', '<=', now()->toDateString())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        return ($activeRule && (float) $activeRule->tax_rate > 0)
            ? (float) $activeRule->tax_rate
            : 0.1200;
    }

    /**
     * Calculate VAT components for a given VAT-inclusive amount.
     *
     * @return array{
     *   gross_amount: float,
     *   vat_exclusive_amount: float,
     *   vatable_sales: float,
     *   vat_exempt_sales: float,
     *   vat_component: float,
     *   vat_amount: float,
     *   vat_rate: float,
     *   is_vat_exempt: bool
     * }
     */
    public function calculateVat(float $grossAmount, bool $isVatExempt = false, ?float $vatRate = null): array
    {
        $grossAmount = round(max(0.0, $grossAmount), 2);
        $rate        = $vatRate !== null && $vatRate > 0 ? $vatRate : $this->getActiveVatRate();

        if ($grossAmount <= 0.0) {
            return [
                'gross_amount'         => 0.00,
                'vat_exclusive_amount' => 0.00,
                'vatable_sales'        => 0.00,
                'vat_exempt_sales'     => 0.00,
                'vat_component'        => 0.00,
                'vat_amount'           => 0.00,
                'vat_rate'             => $rate,
                'is_vat_exempt'        => $isVatExempt,
            ];
        }

        $vatExclusive = round($grossAmount / (1 + $rate), 2);
        $vatComponent = round($grossAmount - $vatExclusive, 2);

        if ($isVatExempt) {
            return [
                'gross_amount'         => $grossAmount,
                'vat_exclusive_amount' => $vatExclusive,
                'vatable_sales'        => 0.00,
                'vat_exempt_sales'     => $vatExclusive,
                'vat_component'        => $vatComponent,
                'vat_amount'           => 0.00,
                'vat_rate'             => $rate,
                'is_vat_exempt'        => true,
            ];
        }

        return [
            'gross_amount'         => $grossAmount,
            'vat_exclusive_amount' => $vatExclusive,
            'vatable_sales'        => $vatExclusive,
            'vat_exempt_sales'     => 0.00,
            'vat_component'        => $vatComponent,
            'vat_amount'           => $vatComponent,
            'vat_rate'             => $rate,
            'is_vat_exempt'        => false,
        ];
    }

    /**
     * A. Senior Citizen (RA 9994 & DOH AO 2010-0032):
     * - 20% statutory discount on VAT-exclusive base
     * - 12% VAT exemption on qualified medicine purchases (VAT = 0.00)
     */
    public function calculateSeniorCitizenDiscount(
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        ?float $vatRate = null
    ): array {
        return $this->computeStatutoryVatExemptDiscount(
            'senior_citizen',
            0.2000,
            $eligibleGross,
            $ineligibleGross,
            $vatRate
        );
    }

    /**
     * B. Person With Disability / PWD (RA 10754 & DOH AO 2017-0008):
     * - 20% statutory discount on VAT-exclusive base
     * - 12% VAT exemption on qualified medicine purchases (VAT = 0.00)
     */
    public function calculatePwdDiscount(
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        ?float $vatRate = null
    ): array {
        return $this->computeStatutoryVatExemptDiscount(
            'pwd',
            0.2000,
            $eligibleGross,
            $ineligibleGross,
            $vatRate
        );
    }

    /**
     * C. Solo Parent (RA 11861 Sec. 15(b) & Revised IRR):
     * - 10% statutory discount on VAT-exclusive base
     * - 12% VAT exemption on qualified prescribed pediatric medicines/supplements for child <= 6 yrs
     */
    public function calculateSoloParentDiscount(
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        ?float $vatRate = null
    ): array {
        return $this->computeStatutoryVatExemptDiscount(
            'solo_parent',
            0.1000,
            $eligibleGross,
            $ineligibleGross,
            $vatRate
        );
    }

    /**
     * D. National Athlete / Coach (RA 10699 & BIR RR No. 13-2020):
     * - 20% statutory medicine discount
     * - Separate from Senior/PWD: Does NOT automatically grant VAT exemption (remains VATable)
     */
    public function calculateNationalAthleteDiscount(
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        ?float $vatRate = null
    ): array {
        $eligibleGross   = round(max(0.0, $eligibleGross), 2);
        $ineligibleGross = round(max(0.0, $ineligibleGross), 2);
        $totalGross      = round($eligibleGross + $ineligibleGross, 2);
        $rate            = $vatRate !== null && $vatRate > 0 ? $vatRate : $this->getActiveVatRate();
        $discountRate    = 0.2000;

        $discountAmount  = round($eligibleGross * $discountRate, 2);
        $eligibleNet     = round(max(0.0, $eligibleGross - $discountAmount), 2);
        $netAmount       = round($eligibleNet + $ineligibleGross, 2);

        $vatableSales    = $netAmount > 0 ? round($netAmount / (1 + $rate), 2) : 0.00;
        $vatAmount       = round($netAmount - $vatableSales, 2);

        return [
            'gross_amount'         => $totalGross,
            'eligible_gross'       => $eligibleGross,
            'ineligible_gross'     => $ineligibleGross,
            'discount_type'        => 'national_athlete',
            'discount_rate'        => $discountRate,
            'discount_amount'      => $discountAmount,
            'vat_exclusive_amount' => $vatableSales,
            'vatable_sales'        => $vatableSales,
            'vat_exempt_sales'     => 0.00,
            'vat_component'        => $vatAmount,
            'vat_rate'             => $rate,
            'vat_amount'           => $vatAmount,
            'net_amount'           => $netAmount,
            'is_vat_exempt'        => false,
            'tax_treatment_note'   => 'RA 10699 / BIR RR 13-2020: 20% statutory discount applied; sale remains VATable (not VAT-exempt).',
        ];
    }

    /**
     * E1. Institutional & Special Non-Exempt Discounts (Employee, Custom %, Custom Amount, 5% Special):
     * - Never grants statutory VAT exemption.
     */
    public function calculateInstitutionalDiscount(
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        string $type = 'employee',
        ?float $customRatePercent = null,
        ?float $customAmount = null,
        ?float $vatRate = null
    ): array {
        $eligibleGross   = round(max(0.0, $eligibleGross), 2);
        $ineligibleGross = round(max(0.0, $ineligibleGross), 2);
        $totalGross      = round($eligibleGross + $ineligibleGross, 2);
        $rate            = $vatRate !== null && $vatRate > 0 ? $vatRate : $this->getActiveVatRate();
        $normalizedType  = $this->normalizeDiscountType($type);

        $discountRate = self::DISCOUNT_RATES[$normalizedType] ?? 0.0000;
        if ($normalizedType === 'custom_percentage' && $customRatePercent !== null) {
            $discountRate = round(max(0.0, min(100.0, $customRatePercent)) / 100, 4);
        }

        if ($normalizedType === 'custom_amount' && $customAmount !== null) {
            $discountAmount = min($eligibleGross, round(max(0.0, $customAmount), 2));
            $discountRate   = $eligibleGross > 0 ? round($discountAmount / $eligibleGross, 4) : 0.0000;
        } else {
            $discountAmount = min($eligibleGross, round($eligibleGross * $discountRate, 2));
        }

        $eligibleNet  = round(max(0.0, $eligibleGross - $discountAmount), 2);
        $netAmount    = round($eligibleNet + $ineligibleGross, 2);
        $vatableSales = $netAmount > 0 ? round($netAmount / (1 + $rate), 2) : 0.00;
        $vatAmount    = round($netAmount - $vatableSales, 2);

        return [
            'gross_amount'         => $totalGross,
            'eligible_gross'       => $eligibleGross,
            'ineligible_gross'     => $ineligibleGross,
            'discount_type'        => $normalizedType,
            'discount_rate'        => $discountRate,
            'discount_amount'      => $discountAmount,
            'vat_exclusive_amount' => $vatableSales,
            'vatable_sales'        => $vatableSales,
            'vat_exempt_sales'     => 0.00,
            'vat_component'        => $vatAmount,
            'vat_rate'             => $rate,
            'vat_amount'           => $vatAmount,
            'net_amount'           => $netAmount,
            'is_vat_exempt'        => false,
        ];
    }

    /**
     * E2. Promotional Discount:
     * - Separate from statutory discounts; never grants VAT exemption.
     */
    public function calculatePromotionalDiscount(
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        ?float $promoRatePercent = null,
        ?float $vatRate = null
    ): array {
        $eligibleGross   = round(max(0.0, $eligibleGross), 2);
        $ineligibleGross = round(max(0.0, $ineligibleGross), 2);
        $totalGross      = round($eligibleGross + $ineligibleGross, 2);
        $rate            = $vatRate !== null && $vatRate > 0 ? $vatRate : $this->getActiveVatRate();

        $discountRate = $promoRatePercent !== null
            ? round(max(0.0, min(100.0, $promoRatePercent)) / 100, 4)
            : self::DISCOUNT_RATES['promotional'];

        $discountAmount = min($eligibleGross, round($eligibleGross * $discountRate, 2));
        $eligibleNet    = round(max(0.0, $eligibleGross - $discountAmount), 2);
        $netAmount      = round($eligibleNet + $ineligibleGross, 2);
        $vatableSales   = $netAmount > 0 ? round($netAmount / (1 + $rate), 2) : 0.00;
        $vatAmount      = round($netAmount - $vatableSales, 2);

        return [
            'gross_amount'         => $totalGross,
            'eligible_gross'       => $eligibleGross,
            'ineligible_gross'     => $ineligibleGross,
            'discount_type'        => 'promotional',
            'discount_rate'        => $discountRate,
            'discount_amount'      => $discountAmount,
            'vat_exclusive_amount' => $vatableSales,
            'vatable_sales'        => $vatableSales,
            'vat_exempt_sales'     => 0.00,
            'vat_component'        => $vatAmount,
            'vat_rate'             => $rate,
            'vat_amount'           => $vatAmount,
            'net_amount'           => $netAmount,
            'is_vat_exempt'        => false,
        ];
    }

    /**
     * Shared helper for VAT-exempt statutory categories (Senior Citizen 20%, PWD 20%, Solo Parent 10%).
     * Handles both 100% eligible purchases and mixed eligible/ineligible purchases.
     */
    protected function computeStatutoryVatExemptDiscount(
        string $canonicalType,
        float $discountRate,
        float $eligibleGross,
        float $ineligibleGross = 0.0,
        ?float $vatRate = null
    ): array {
        $eligibleGross   = round(max(0.0, $eligibleGross), 2);
        $ineligibleGross = round(max(0.0, $ineligibleGross), 2);
        $totalGross      = round($eligibleGross + $ineligibleGross, 2);
        $rate            = $vatRate !== null && $vatRate > 0 ? $vatRate : $this->getActiveVatRate();

        // 1. VAT-exclusive base for qualified medicines
        $vatExemptSales  = $eligibleGross > 0 ? round($eligibleGross / (1 + $rate), 2) : 0.00;
        $vatRemoved      = round($eligibleGross - $vatExemptSales, 2);

        // 2. Statutory discount against the VAT-exclusive base
        $discountAmount  = round($vatExemptSales * $discountRate, 2);
        $exemptNet       = round(max(0.0, $vatExemptSales - $discountAmount), 2);

        // 3. Ineligible items (if any in a mixed transaction) remain VATable at full price
        $vatableSales    = $ineligibleGross > 0 ? round($ineligibleGross / (1 + $rate), 2) : 0.00;
        $vatAmount       = round($ineligibleGross - $vatableSales, 2);

        // 4. Final net payable
        $netAmount       = round($exemptNet + $ineligibleGross, 2);

        return [
            'gross_amount'         => $totalGross,
            'eligible_gross'       => $eligibleGross,
            'ineligible_gross'     => $ineligibleGross,
            'discount_type'        => $canonicalType,
            'discount_rate'        => $discountRate,
            'discount_amount'      => $discountAmount,
            'vat_exclusive_amount' => $vatExemptSales,
            'vatable_sales'        => $vatableSales,
            'vat_exempt_sales'     => $vatExemptSales,
            'vat_component'        => $vatRemoved,
            'vat_rate'             => $rate,
            'vat_amount'           => $vatAmount,
            'net_amount'           => $netAmount,
            'is_vat_exempt'        => $eligibleGross > 0 && $ineligibleGross <= 0.0,
        ];
    }

    /**
     * Master calculation entry point dispatching to the appropriate category-specific calculation method.
     * Always preserves original gross amount (`subtotal`).
     */
    public function calculateBreakdown(
        float $grossSubtotal,
        string $discountType = 'none',
        ?float $customRatePercent = null,
        ?float $customAmount = null,
        ?float $vatRateOverride = null,
        float $ineligibleGross = 0.0
    ): array {
        $grossSubtotal   = round(max(0.0, $grossSubtotal), 2);
        $ineligibleGross = round(max(0.0, min($grossSubtotal, $ineligibleGross)), 2);
        $eligibleGross   = round(max(0.0, $grossSubtotal - $ineligibleGross), 2);
        $normalizedType  = $this->normalizeDiscountType($discountType);
        $vatRate         = $vatRateOverride !== null && $vatRateOverride > 0 ? $vatRateOverride : $this->getActiveVatRate();

        // If no discount is applied, do NOT apply 12% VAT
        if ($normalizedType === 'none') {
            return [
                'gross_amount'         => $grossSubtotal,
                'eligible_gross'       => $eligibleGross,
                'ineligible_gross'     => $ineligibleGross,
                'discount_type'        => 'none',
                'discount_rate'        => 0.0000,
                'discount_amount'      => 0.00,
                'vat_exclusive_amount' => 0.00,
                'vatable_sales'        => 0.00,
                'vat_exempt_sales'     => 0.00,
                'vat_component'        => 0.00,
                'vat_rate'             => 0.00,
                'vat_amount'           => 0.00,
                'net_amount'           => $grossSubtotal,
                'is_vat_exempt'        => false,
            ];
        }

        return match ($normalizedType) {
            'senior_citizen'   => $this->calculateSeniorCitizenDiscount($eligibleGross, $ineligibleGross, $vatRate),
            'pwd'              => $this->calculatePwdDiscount($eligibleGross, $ineligibleGross, $vatRate),
            'solo_parent'      => $this->calculateSoloParentDiscount($eligibleGross, $ineligibleGross, $vatRate),
            'national_athlete' => $this->calculateNationalAthleteDiscount($eligibleGross, $ineligibleGross, $vatRate),
            'promotional'      => $this->calculatePromotionalDiscount($eligibleGross, $ineligibleGross, $customRatePercent, $vatRate),
            default            => $this->calculateInstitutionalDiscount(
                $eligibleGross,
                $ineligibleGross,
                $normalizedType,
                $customRatePercent,
                $customAmount,
                $vatRate
            ),
        };
    }

    /**
     * Calculate final transaction totals at the individual item level.
     * Supports mixed transactions containing both eligible and non-eligible items,
     * preserves original unit prices and original gross amounts, and prevents double discounts.
     *
     * @param iterable<int, array<string, mixed>|object> $items
     * @param array<string, mixed> $options
     */
    public function calculateTransactionTotals(
        iterable $items,
        string $discountType = 'none',
        array $options = []
    ): array {
        $normalizedType    = $this->normalizeDiscountType($discountType);
        $vatRate           = isset($options['vat_rate']) && (float) $options['vat_rate'] > 0
            ? (float) $options['vat_rate']
            : $this->getActiveVatRate();
        $customRatePercent = isset($options['custom_discount_rate']) ? (float) $options['custom_discount_rate'] : null;
        $customAmount      = isset($options['custom_discount_amount']) ? (float) $options['custom_discount_amount'] : null;

        // Validate combination rules before computing item totals
        $this->validateDiscountCombination($normalizedType, $options);

        $itemBreakdowns     = [];
        $totalGross         = 0.00;
        $eligibleGross      = 0.00;
        $ineligibleGross    = 0.00;
        $totalVatableSales  = 0.00;
        $totalVatExempt     = 0.00;
        $totalVatComponent  = 0.00;
        $totalVatAmount     = 0.00;
        $totalDiscount      = 0.00;
        $totalNet           = 0.00;
        $eligibleItemCount  = 0;
        $totalItemCount     = 0;

        $rawItems = [];
        foreach ($items as $item) {
            $arr = is_array($item) ? $item : (method_exists($item, 'toArray') ? $item->toArray() : (array) $item);

            // Prevent multiple statutory discounts on a single medicine item
            if (! empty($arr['applied_discounts']) && is_array($arr['applied_discounts']) && count($arr['applied_discounts']) > 1) {
                throw ValidationException::withMessages([
                    'items' => 'Multiple discounts cannot be stacked on the same medicine item.',
                ]);
            }
            if (! empty($arr['already_discounted']) && $normalizedType !== 'none') {
                throw ValidationException::withMessages([
                    'items' => sprintf(
                        'Medicine [%s] already has a discount applied and cannot receive a second discount.',
                        $arr['medication_name'] ?? 'Item'
                    ),
                ]);
            }

            $qty       = max(0, (int) ($arr['quantity'] ?? 0));
            $unitPrice = round(max(0.0, (float) ($arr['unit_price'] ?? 0.0)), 2);
            $lineGross = isset($arr['line_subtotal'])
                ? round(max(0.0, (float) $arr['line_subtotal']), 2)
                : round($qty * $unitPrice, 2);

            $isEligible = true;
            if (array_key_exists('is_discount_eligible', $arr)) {
                $isEligible = (bool) $arr['is_discount_eligible'];
            } elseif (array_key_exists('is_eligible', $arr)) {
                $isEligible = (bool) $arr['is_eligible'];
            }

            // Solo Parent RA 11861 item-level check: non-prescribed / non-pediatric items are ineligible
            if ($normalizedType === 'solo_parent') {
                if (array_key_exists('is_prescribed', $arr) && ! $arr['is_prescribed']) {
                    $isEligible = false;
                }
                if (array_key_exists('is_pediatric_eligible', $arr) && ! $arr['is_pediatric_eligible']) {
                    $isEligible = false;
                }
            }

            $rawItems[] = [
                'raw'         => $arr,
                'quantity'    => $qty,
                'unit_price'  => $unitPrice,
                'line_gross'  => $lineGross,
                'is_eligible' => $isEligible,
            ];

            $totalGross = round($totalGross + $lineGross, 2);
            if ($isEligible) {
                $eligibleGross = round($eligibleGross + $lineGross, 2);
                if ($lineGross > 0) {
                    $eligibleItemCount++;
                }
            } else {
                $ineligibleGross = round($ineligibleGross + $lineGross, 2);
            }
            if ($lineGross > 0) {
                $totalItemCount++;
            }
        }

        if ($normalizedType !== 'none' && $totalItemCount > 0 && $eligibleItemCount === 0) {
            throw ValidationException::withMessages([
                'discount_type' => 'None of the medication items in this transaction are eligible for the requested discount benefit.',
            ]);
        }

        if ($normalizedType === 'none') {
            foreach ($rawItems as $idx => $entry) {
                $lineGross = $entry['line_gross'];
                $itemBreakdowns[$idx] = array_merge($entry['raw'], [
                    'original_unit_price' => $entry['unit_price'],
                    'quantity'            => $entry['quantity'],
                    'gross_amount'        => $lineGross,
                    'is_eligible'         => $entry['is_eligible'],
                    'discount_type'       => 'none',
                    'discount_rate'       => 0.0000,
                    'discount_amount'     => 0.00,
                    'vatable_sales'       => 0.00,
                    'vat_exempt_sales'    => 0.00,
                    'vat_component'       => 0.00,
                    'vat_rate'            => 0.00,
                    'vat_amount'          => 0.00,
                    'net_amount'          => $lineGross,
                ]);
            }

            return [
                'gross_amount'         => $totalGross,
                'eligible_gross'       => $eligibleGross,
                'ineligible_gross'     => $ineligibleGross,
                'discount_type'        => 'none',
                'discount_rate'        => 0.0000,
                'discount_amount'      => 0.00,
                'vat_exclusive_amount' => 0.00,
                'vatable_sales'        => 0.00,
                'vat_exempt_sales'     => 0.00,
                'vat_component'        => 0.00,
                'vat_rate'             => 0.00,
                'vat_amount'           => 0.00,
                'net_amount'           => $totalGross,
                'is_vat_exempt'        => false,
                'items'                => $itemBreakdowns,
            ];
        }

        $remainingCustomAmount = ($normalizedType === 'custom_amount' && $customAmount !== null)
            ? min($eligibleGross, round(max(0.0, $customAmount), 2))
            : 0.00;

        foreach ($rawItems as $idx => $entry) {
            $lineGross = $entry['line_gross'];
            if (! $entry['is_eligible']) {
                $vatable = round($lineGross / (1 + $vatRate), 2);
                $vatAmt  = round($lineGross - $vatable, 2);
                $lineCalc = [
                    'discount_type'    => 'none',
                    'discount_rate'    => 0.0000,
                    'discount_amount'  => 0.00,
                    'vatable_sales'    => $vatable,
                    'vat_exempt_sales' => 0.00,
                    'vat_component'    => $vatAmt,
                    'vat_amount'       => $vatAmt,
                    'net_amount'       => $lineGross,
                ];
            } elseif ($normalizedType === 'custom_amount') {
                $alloc = ($eligibleGross > 0)
                    ? min($remainingCustomAmount, round($customAmount * ($lineGross / $eligibleGross), 2))
                    : 0.00;
                $remainingCustomAmount = round(max(0.0, $remainingCustomAmount - $alloc), 2);
                $lineCalc = $this->calculateInstitutionalDiscount($lineGross, 0.0, 'custom_amount', null, $alloc, $vatRate);
            } else {
                $lineCalc = $this->calculateBreakdown($lineGross, $normalizedType, $customRatePercent, null, $vatRate);
            }

            $itemBreakdowns[$idx] = array_merge($entry['raw'], [
                'original_unit_price' => $entry['unit_price'],
                'quantity'            => $entry['quantity'],
                'gross_amount'        => $lineGross,
                'is_eligible'         => $entry['is_eligible'],
                'discount_type'       => $lineCalc['discount_type'],
                'discount_rate'       => $lineCalc['discount_rate'],
                'discount_amount'     => $lineCalc['discount_amount'],
                'vatable_sales'       => $lineCalc['vatable_sales'],
                'vat_exempt_sales'    => $lineCalc['vat_exempt_sales'],
                'vat_component'       => $lineCalc['vat_component'] ?? 0.00,
                'vat_amount'          => $lineCalc['vat_amount'],
                'net_amount'          => $lineCalc['net_amount'],
            ]);

            $totalVatableSales = round($totalVatableSales + $lineCalc['vatable_sales'], 2);
            $totalVatExempt    = round($totalVatExempt + $lineCalc['vat_exempt_sales'], 2);
            $totalVatComponent = round($totalVatComponent + ($lineCalc['vat_component'] ?? 0.00), 2);
            $totalVatAmount    = round($totalVatAmount + $lineCalc['vat_amount'], 2);
            $totalDiscount     = round($totalDiscount + $lineCalc['discount_amount'], 2);
            $totalNet          = round($totalNet + $lineCalc['net_amount'], 2);
        }

        $effectiveRate = self::DISCOUNT_RATES[$normalizedType] ?? 0.0000;
        if ($normalizedType === 'custom_percentage' && $customRatePercent !== null) {
            $effectiveRate = round(max(0.0, min(100.0, $customRatePercent)) / 100, 4);
        } elseif ($normalizedType === 'custom_amount' && $eligibleGross > 0) {
            $effectiveRate = round($totalDiscount / $eligibleGross, 4);
        }

        return [
            'gross_amount'         => $totalGross,
            'eligible_gross'       => $eligibleGross,
            'ineligible_gross'     => $ineligibleGross,
            'discount_type'        => $normalizedType,
            'discount_rate'        => $effectiveRate,
            'discount_amount'      => $totalDiscount,
            'vat_exclusive_amount' => round($totalVatableSales + $totalVatExempt, 2),
            'vatable_sales'        => $totalVatableSales,
            'vat_exempt_sales'     => $totalVatExempt,
            'vat_component'        => $totalVatComponent,
            'vat_rate'             => $vatRate,
            'vat_amount'           => $totalVatAmount,
            'net_amount'           => max(0.00, $totalNet),
            'is_vat_exempt'        => in_array($normalizedType, self::VAT_EXEMPT_STATUTORY_CATEGORIES, true) && $eligibleGross > 0 && $ineligibleGross <= 0.0,
            'items'                => $itemBreakdowns,
        ];
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // ELIGIBILITY & DUPLICATE / COMBINATION VALIDATION METHODS
    // ═══════════════════════════════════════════════════════════════════════════

    /**
     * Validate Senior Citizen (RA 9994) eligibility and supporting documentation.
     */
    public function validateSeniorCitizenEligibility(array $context = []): void
    {
        $this->validateCommonStatutoryRules('Senior Citizen (RA 9994)', $context);

        if (isset($context['patient_age']) && $context['patient_age'] !== null && (int) $context['patient_age'] < 60) {
            throw ValidationException::withMessages([
                'discount_type' => 'Senior Citizen statutory discount under RA 9994 requires the beneficiary to be at least 60 years of age.',
            ]);
        }
    }

    /**
     * Validate PWD (RA 10754) eligibility and supporting documentation.
     */
    public function validatePwdEligibility(array $context = []): void
    {
        $this->validateCommonStatutoryRules('Person With Disability / PWD (RA 10754)', $context);
    }

    /**
     * Validate Solo Parent (RA 11861) eligibility and supporting documentation:
     * - Valid Solo Parent Identification Card (SPIC)
     * - Solo Parent Booklet
     * - Annual income < ₱250,000
     * - Child aged 0 to 6 years (birth until six years of age)
     * - Duly prescribed medicine, vaccine, or covered medical supplement for the child
     */
    public function validateSoloParentEligibility(array $context = []): void
    {
        $this->validateCommonStatutoryRules('Solo Parent (RA 11861)', $context);

        if (array_key_exists('has_solo_parent_booklet', $context) && ! filter_var($context['has_solo_parent_booklet'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_reference' => 'Solo Parent benefit under RA 11861 requires both a valid Solo Parent Identification Card (SPIC) and a Solo Parent Booklet.',
            ]);
        }

        if (isset($context['annual_income']) && $context['annual_income'] !== null && $context['annual_income'] !== '') {
            if ((float) $context['annual_income'] >= self::SOLO_PARENT_MAX_ANNUAL_INCOME) {
                throw ValidationException::withMessages([
                    'discount_type' => 'Solo Parent 10% discount and VAT exemption under RA 11861 applies only to solo parents earning less than ₱250,000.00 annually.',
                ]);
            }
        }

        if (array_key_exists('meets_income_threshold', $context) && ! filter_var($context['meets_income_threshold'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_type' => 'Solo Parent must meet the statutory income threshold (< ₱250,000 annually) under RA 11861.',
            ]);
        }

        if (isset($context['child_age_years']) && $context['child_age_years'] !== null && $context['child_age_years'] !== '') {
            $childAge = (float) $context['child_age_years'];
            if ($childAge < 0 || $childAge > self::SOLO_PARENT_MAX_CHILD_AGE) {
                throw ValidationException::withMessages([
                    'discount_type' => 'Solo Parent medicine discount under RA 11861 applies only to children from birth until six (6) years of age.',
                ]);
            }
        }

        if (! empty($context['child_dob'])) {
            try {
                $dob = Carbon::parse($context['child_dob']);
                if ($dob->diffInYears(now()) > self::SOLO_PARENT_MAX_CHILD_AGE) {
                    throw ValidationException::withMessages([
                        'discount_type' => 'Solo Parent medicine discount under RA 11861 applies only to children from birth until six (6) years of age.',
                    ]);
                }
            } catch (ValidationException $ve) {
                throw $ve;
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'discount_reference' => 'Invalid child date of birth provided for Solo Parent eligibility verification.',
                ]);
            }
        }

        if (array_key_exists('requires_prescription_verified', $context) && ! filter_var($context['requires_prescription_verified'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_type' => 'Solo Parent discount under RA 11861 applies only to duly prescribed medicines, vaccines, and covered medical supplements for the qualified child.',
            ]);
        }
    }

    /**
     * Validate National Athlete / Coach (RA 10699) eligibility and registration.
     */
    public function validateNationalAthleteEligibility(array $context = []): void
    {
        $this->validateCommonStatutoryRules('National Athlete / Coach (RA 10699)', $context);

        if (array_key_exists('is_active_registration', $context) && ! filter_var($context['is_active_registration'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_reference' => 'National Athlete discount under RA 10699 requires verified current registration as a national athlete or coach.',
            ]);
        }
    }

    /**
     * Common statutory documentation, validity, expiry, and beneficiary verification rules.
     */
    protected function validateCommonStatutoryRules(string $categoryLabel, array $context = []): void
    {
        $ref = trim((string) ($context['discount_reference'] ?? ''));
        if ($ref === '' || strlen($ref) < 3) {
            throw ValidationException::withMessages([
                'discount_reference' => "A valid statutory identification or reference number is required for {$categoryLabel}.",
            ]);
        }

        if (array_key_exists('is_valid_document', $context) && ! filter_var($context['is_valid_document'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_reference' => "Supporting identification document for {$categoryLabel} was marked invalid or unverified.",
            ]);
        }

        $expiryDate = $context['id_expiry_date'] ?? ($context['document_expiry_date'] ?? null);
        if (! empty($expiryDate)) {
            $expTs = strtotime((string) $expiryDate);
            $todayTs = strtotime(date('Y-m-d'));
            if ($expTs === false || $expTs < $todayTs) {
                throw ValidationException::withMessages([
                    'discount_reference' => "Supporting identification document for {$categoryLabel} is expired ({$expiryDate}) and cannot be accepted.",
                ]);
            }
        }

        if (array_key_exists('for_exclusive_beneficiary_use', $context) && ! filter_var($context['for_exclusive_beneficiary_use'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_type' => "{$categoryLabel} privileges apply only to medicines purchased for the exclusive use and benefit of the qualified beneficiary.",
            ]);
        }

        if (
            ! empty($context['patient_id'])
            && ! empty($context['beneficiary_patient_id'])
            && (int) $context['patient_id'] !== (int) $context['beneficiary_patient_id']
        ) {
            throw ValidationException::withMessages([
                'discount_type' => "{$categoryLabel} cannot be applied because the medicines are purchased for someone other than the qualified beneficiary.",
            ]);
        }
    }

    /**
     * Prevent double statutory discounts (e.g., Senior Citizen + PWD on the same purchase)
     * and prevent stacking promotional discounts with statutory discounts.
     */
    public function validateDiscountCombination(string $primaryType, array $context = []): void
    {
        $normalizedPrimary = $this->normalizeDiscountType($primaryType);
        if ($normalizedPrimary === 'none') {
            return;
        }

        $secondaryRaw  = $context['secondary_discount_type'] ?? ($context['additional_discount_type'] ?? null);
        $secondaryType = $this->normalizeDiscountType($secondaryRaw);

        if ($secondaryType !== 'none') {
            if (
                in_array($normalizedPrimary, self::STATUTORY_CATEGORIES, true)
                && in_array($secondaryType, self::STATUTORY_CATEGORIES, true)
            ) {
                throw ValidationException::withMessages([
                    'discount_type' => 'Double statutory discounts are prohibited by law. A patient cannot claim both Senior Citizen and PWD (or multiple statutory) privileges on the same purchase.',
                ]);
            }

            if (
                (in_array($normalizedPrimary, self::STATUTORY_CATEGORIES, true) && $secondaryType === 'promotional')
                || ($normalizedPrimary === 'promotional' && in_array($secondaryType, self::STATUTORY_CATEGORIES, true))
            ) {
                throw ValidationException::withMessages([
                    'discount_type' => 'Promotional discounts cannot be combined or stacked with statutory discounts on the same purchase. Only the single higher or chosen benefit may be applied.',
                ]);
            }

            throw ValidationException::withMessages([
                'discount_type' => 'Stacking multiple discount categories on the same purchase is not permitted.',
            ]);
        }

        if (! empty($context['combine_promotional']) && in_array($normalizedPrimary, self::STATUTORY_CATEGORIES, true)) {
            throw ValidationException::withMessages([
                'discount_type' => 'Promotional and statutory discounts cannot be combined on the same purchase.',
            ]);
        }

        if (! empty($context['applied_discounts']) && is_array($context['applied_discounts']) && count($context['applied_discounts']) > 1) {
            throw ValidationException::withMessages([
                'discount_type' => 'Multiple discount categories cannot be applied simultaneously to the same purchase.',
            ]);
        }
    }

    /**
     * Validate category-specific eligibility and combinations.
     */
    public function validateEligibilityForCategory(string $discountType, array $context = []): void
    {
        $normalizedType = $this->normalizeDiscountType($discountType);
        if ($normalizedType === 'none') {
            return;
        }

        $this->validateDiscountCombination($normalizedType, $context);

        if (array_key_exists('is_medicine_eligible', $context) && ! filter_var($context['is_medicine_eligible'], FILTER_VALIDATE_BOOLEAN)) {
            throw ValidationException::withMessages([
                'discount_type' => 'The selected medicine is not eligible for the requested statutory discount benefit.',
            ]);
        }

        match ($normalizedType) {
            'senior_citizen', 'senior_5' => $this->validateSeniorCitizenEligibility($context),
            'pwd', 'pwd_5'               => $this->validatePwdEligibility($context),
            'solo_parent'                => $this->validateSoloParentEligibility($context),
            'national_athlete'           => $this->validateNationalAthleteEligibility($context),
            default                      => null,
        };
    }

    /**
     * Apply or adjust a discount on an eligible non-finalized transaction with full audit logging.
     *
     * @param array<string, mixed> $eligibilityContext
     * @throws ValidationException
     */
    public function applyOrAdjustDiscount(
        PharmacyPosTransaction $transaction,
        User $actor,
        string $newDiscountType,
        ?string $discountReference = null,
        ?string $reason = null,
        ?float $customRatePercent = null,
        ?float $customAmount = null,
        array $eligibilityContext = []
    ): PharmacyDiscountAdjustment {
        if (! $actor->hasRole('pharmacist') || (! $actor->hasPermission('pms.discounts.manage') && ! $actor->hasPermission('pms.pos.discount'))) {
            abort(403, 'Only authorized pharmacy personnel with discount privileges can apply or adjust transaction discounts.');
        }

        // Prevent altering voided/refunded/cancelled transactions
        if (
            in_array($transaction->status, [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED], true)
            || $transaction->resolved_charge_status === PharmacyPosTransaction::CHARGE_CANCELLED
        ) {
            throw ValidationException::withMessages([
                'discount_type' => "Transaction [{$transaction->transaction_no}] is {$transaction->status} and cannot have its discount modified.",
            ]);
        }

        // Finalized transactions cannot be edited
        if (
            $transaction->is_finalized
            || in_array($transaction->resolved_payment_status, [PharmacyPosTransaction::PAY_PAID, PharmacyPosTransaction::PAY_POSTED_ACCOUNT], true)
            || in_array($transaction->resolved_charge_status, [PharmacyPosTransaction::CHARGE_POSTED, PharmacyPosTransaction::CHARGE_PAID], true)
        ) {
            throw ValidationException::withMessages([
                'discount_type' => "Finalized transaction [{$transaction->transaction_no}] cannot be altered. Only pending or unfinalized transactions may have discounts adjusted.",
            ]);
        }

        $normalizedNewType = $this->normalizeDiscountType($newDiscountType);
        $currentType       = $this->normalizeDiscountType($transaction->discount_type);

        if (
            in_array($normalizedNewType, ['custom_percentage', 'custom_amount'], true)
            && ! $actor->hasPermission('pms.discounts.custom_override')
        ) {
            throw ValidationException::withMessages([
                'discount_type' => 'Unauthorized custom discount override. Adjusting a transaction to a custom discount rate or amount requires pms.discounts.custom_override permission.',
            ]);
        }

        $derivedAge = $eligibilityContext['patient_age'] ?? null;
        if ($transaction->patient_id) {
            $transaction->loadMissing('patient');
            if ($transaction->patient && $transaction->patient->date_of_birth) {
                $derivedAge = $transaction->patient->date_of_birth->age;
            }
        }

        $mergedContext = array_merge($eligibilityContext, [
            'discount_reference' => $discountReference ?: $transaction->discount_reference,
            'patient_id'         => $transaction->patient_id,
            'patient_age'        => $derivedAge,
        ]);

        if ($normalizedNewType !== 'none') {
            $this->validateEligibilityForCategory($normalizedNewType, $mergedContext);
        }

        $ineligibleGross = isset($eligibilityContext['ineligible_gross'])
            ? (float) $eligibilityContext['ineligible_gross']
            : 0.00;

        if (! empty($eligibilityContext['items']) && is_iterable($eligibilityContext['items'])) {
            $breakdown = $this->calculateTransactionTotals(
                $eligibilityContext['items'],
                $normalizedNewType,
                array_merge($mergedContext, [
                    'vat_rate'               => (float) ($transaction->vat_rate ?: $this->getActiveVatRate()),
                    'custom_discount_rate'   => $customRatePercent,
                    'custom_discount_amount' => $customAmount,
                ])
            );
        } else {
            if ($normalizedNewType !== 'none' && $ineligibleGross >= (float) $transaction->subtotal && (float) $transaction->subtotal > 0) {
                throw ValidationException::withMessages([
                    'discount_type' => 'None of the medication items in this transaction are eligible for the requested statutory discount.',
                ]);
            }

            $breakdown = $this->calculateBreakdown(
                (float) $transaction->subtotal,
                $normalizedNewType,
                $customRatePercent,
                $customAmount,
                (float) ($transaction->vat_rate ?: $this->getActiveVatRate()),
                $ineligibleGross
            );
        }

        // Prevent duplicate application of the same discount
        if (
            $currentType === $breakdown['discount_type']
            && abs((float) $transaction->discount_amount - $breakdown['discount_amount']) < 0.01
            && $breakdown['discount_type'] !== 'none'
        ) {
            throw ValidationException::withMessages([
                'discount_type' => "Duplicate discount application prevented: [{$breakdown['discount_type']}] is already active on transaction [{$transaction->transaction_no}].",
            ]);
        }

        $sanitizedRef = $discountReference !== null
            ? substr(trim(strip_tags($discountReference)), 0, 128)
            : $transaction->discount_reference;

        return DB::transaction(function () use ($transaction, $actor, $breakdown, $sanitizedRef, $reason, $currentType) {
            $lockedTxn = PharmacyPosTransaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            $prevDiscountType   = $currentType;
            $prevDiscountRate   = (float) $lockedTxn->discount_rate;
            $prevDiscountAmount = (float) $lockedTxn->discount_amount;
            $prevNetAmount      = (float) $lockedTxn->grand_total;
            $grossAmount        = (float) $lockedTxn->subtotal; // Always preserve original gross amount

            $actionType = ($breakdown['discount_type'] === 'none')
                ? PharmacyDiscountAdjustment::ACTION_REVERSED
                : (($prevDiscountType === 'none' || $prevDiscountAmount <= 0)
                    ? PharmacyDiscountAdjustment::ACTION_APPLIED
                    : PharmacyDiscountAdjustment::ACTION_ADJUSTED);

            $approvalStatus = ($breakdown['discount_type'] === 'none') ? 'Reversed' : 'Adjusted';

            $lockedTxn->update([
                'discount_type'            => $breakdown['discount_type'],
                'discount_rate'            => $breakdown['discount_rate'],
                'discount_amount'          => $breakdown['discount_amount'],
                'discount_reference'       => $sanitizedRef,
                'discount_authorized_by'   => $actor->id,
                'discount_approval_status' => $approvalStatus,
                'vatable_sales'            => $breakdown['vatable_sales'],
                'vat_exempt_sales'         => $breakdown['vat_exempt_sales'],
                'vat_amount'               => $breakdown['vat_amount'],
                'grand_total'              => $breakdown['net_amount'],
            ]);

            $seq = PharmacyDiscountAdjustment::count() + 1;
            do {
                $adjNo = 'DSC-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyDiscountAdjustment::where('adjustment_no', $adjNo)->exists());

            $adjustment = PharmacyDiscountAdjustment::create([
                'adjustment_no'               => $adjNo,
                'pharmacy_pos_transaction_id' => $lockedTxn->id,
                'patient_id'                  => $lockedTxn->patient_id,
                'action_type'                 => $actionType,
                'previous_discount_type'      => $prevDiscountType,
                'new_discount_type'           => $breakdown['discount_type'],
                'previous_discount_rate'      => $prevDiscountRate,
                'new_discount_rate'           => $breakdown['discount_rate'],
                'gross_amount'                => $grossAmount,
                'vatable_sales'               => $breakdown['vatable_sales'],
                'vat_exempt_sales'            => $breakdown['vat_exempt_sales'],
                'vat_amount'                  => $breakdown['vat_amount'],
                'previous_discount_amount'    => $prevDiscountAmount,
                'new_discount_amount'         => $breakdown['discount_amount'],
                'previous_net_amount'         => $prevNetAmount,
                'new_net_amount'              => $breakdown['net_amount'],
                'discount_reference'          => $sanitizedRef,
                'approval_status'             => 'Approved',
                'reason'                      => $reason ?: 'Authorized pharmacy discount adjustment.',
                'applied_by'                  => $actor->id,
                'authorized_by'               => $actor->id,
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Pharmacy Discount Adjusted',
                'module'        => 'Pharmacy',
                'description'   => sprintf(
                    'Discount on transaction [%s] changed from %s (₱%s) to %s (₱%s). Gross: ₱%s, New Net: ₱%s. Reason: %s',
                    $lockedTxn->transaction_no,
                    $prevDiscountType,
                    number_format($prevDiscountAmount, 2),
                    $breakdown['discount_type'],
                    number_format($breakdown['discount_amount'], 2),
                    number_format($grossAmount, 2),
                    number_format($breakdown['net_amount'], 2),
                    $reason ?: 'Authorized adjustment'
                ),
                'loggable_type' => PharmacyPosTransaction::class,
                'loggable_id'   => $lockedTxn->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $adjustment;
        });
    }
}
