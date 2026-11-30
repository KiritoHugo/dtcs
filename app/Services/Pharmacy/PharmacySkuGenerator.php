<?php

namespace App\Services\Pharmacy;

use App\Models\PharmacyProduct;
use Illuminate\Support\Facades\DB;

class PharmacySkuGenerator
{
    /**
     * Centralized dosage form abbreviation mapping.
     *
     * @var array<string, string>
     */
    public const DOSAGE_FORM_MAP = [
        'tablet' => 'TAB',
        'tablets' => 'TAB',
        'tab' => 'TAB',
        'capsule' => 'CAP',
        'capsules' => 'CAP',
        'cap' => 'CAP',
        'syrup' => 'SYR',
        'syr' => 'SYR',
        'suspension' => 'SUSP',
        'susp' => 'SUSP',
        'syrup / suspension' => 'SYR',
        'injection' => 'INJ',
        'inj' => 'INJ',
        'vial' => 'VIAL',
        'ampoule' => 'AMP',
        'ampul' => 'AMP',
        'amp' => 'AMP',
        'vial / ampoule' => 'VIAL',
        'cream' => 'CRM',
        'crm' => 'CRM',
        'ointment' => 'OINT',
        'oint' => 'OINT',
        'ointment / cream' => 'OINT',
        'drops' => 'DROP',
        'drop' => 'DROP',
        'inhaler' => 'INH',
        'inh' => 'INH',
        'nebule' => 'NEB',
        'neb' => 'NEB',
        'inhaler / nebule' => 'INH',
        'sachet' => 'SACH',
        'sach' => 'SACH',
        'solution' => 'SOL',
        'suppository' => 'SUPP',
        'patch' => 'PTCH',
        'powder' => 'PWD',
        'gel' => 'GEL',
        'spray' => 'SPR',
        'lotion' => 'LOT',
        'other' => 'OTH',
    ];

    /**
     * Generate the standardized base SKU:
     * MED-{MEDICINE}-{STRENGTH}{FORM}-{PACKSIZE}
     */
    public static function generate(
        ?string $genericName,
        ?string $strength,
        ?string $dosageForm,
        string|int|null $packSize = '1'
    ): string {
        $medCode = self::abbreviateMedicine($genericName);
        $strengthCode = self::normalizeStrength($strength);
        $formCode = self::abbreviateDosageForm($dosageForm);
        $packCode = self::normalizePackSize($packSize);

        return sprintf('MED-%s-%s%s-%s', $medCode, $strengthCode, $formCode, $packCode);
    }

    /**
     * Abbreviate generic medicine name into a 4-character uppercase code.
     * E.g., Amoxicillin -> AMOX, Paracetamol -> PARA, Cetirizine -> CETI.
     */
    public static function abbreviateMedicine(?string $genericName): string
    {
        $cleaned = trim((string) $genericName);
        if ($cleaned === '') {
            return 'GENX';
        }

        // Remove parenthetical descriptions first, e.g., "Paracetamol (Acetaminophen)" -> "Paracetamol"
        $withoutParens = trim((string) preg_replace('/\([^)]*\)/', ' ', $cleaned));
        if ($withoutParens !== '') {
            $cleaned = $withoutParens;
        }

        // Split by whitespace to extract the primary generic medicine word
        $tokens = preg_split('/\s+/', $cleaned) ?: [];
        $firstTokenAlpha = isset($tokens[0])
            ? (string) preg_replace('/[^A-Za-z0-9]/', '', $tokens[0])
            : '';

        if (strlen($firstTokenAlpha) >= 4) {
            return strtoupper(substr($firstTokenAlpha, 0, 4));
        }

        // Fallback: combine alphanumeric characters from full generic name
        $allAlpha = (string) preg_replace('/[^A-Za-z0-9]/', '', $cleaned);
        if ($allAlpha === '') {
            return 'GENX';
        }

        return strtoupper(substr($allAlpha, 0, 4));
    }

    /**
     * Normalize medicine strength:
     * - "500 mg" -> "500"
     * - "10 mg" -> "10"
     * - "1 g" -> "1G"
     * - "250 mg/5 mL" -> "250MG5ML"
     * - "100 mg/mL" -> "100MGML"
     */
    public static function normalizeStrength(?string $strength): string
    {
        $trimmed = trim((string) $strength);
        if ($trimmed === '') {
            return 'NA';
        }

        // Simple integer or decimal milligram value (e.g., "500 mg", "500mg", "10 mg", "200")
        if (preg_match('/^(\d+)\s*(?:mg)?$/i', $trimmed, $matches)) {
            return $matches[1];
        }

        // Compound or non-mg strengths (e.g., "1 g" -> "1G", "250 mg/5 mL" -> "250MG5ML", "100 mg/mL" -> "100MGML")
        $normalized = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($trimmed));

        return $normalized !== '' ? $normalized : 'NA';
    }

    /**
     * Abbreviate dosage form using the centralized mapping.
     */
    public static function abbreviateDosageForm(?string $dosageForm): string
    {
        $trimmed = strtolower(trim((string) $dosageForm));
        if ($trimmed === '') {
            return 'TAB';
        }

        // Normalize internal spacing around slashes
        $normalizedKey = (string) preg_replace('/\s*\/\s*/', ' / ', (string) preg_replace('/\s+/', ' ', $trimmed));

        if (isset(self::DOSAGE_FORM_MAP[$normalizedKey])) {
            return self::DOSAGE_FORM_MAP[$normalizedKey];
        }

        // Check partial keyword matches in priority order
        foreach (self::DOSAGE_FORM_MAP as $keyword => $abbr) {
            if (!str_contains($keyword, '/') && strlen($keyword) >= 4 && str_contains($normalizedKey, $keyword)) {
                return $abbr;
            }
        }

        $fallback = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($trimmed));

        return $fallback !== '' ? substr($fallback, 0, 4) : 'OTH';
    }

    /**
     * Normalize packaging / pack size:
     * - "100", "100s", "Pack of 100" -> "100"
     * - "Blister of 10", "10 Tablets" -> "10"
     * - "60 mL", "Bottle of 60 mL" -> "60ML"
     * - Blank / null -> "1"
     */
    public static function normalizePackSize(string|int|null $packSize): string
    {
        $trimmed = trim((string) ($packSize ?? ''));
        if ($trimmed === '') {
            return '1';
        }

        if (preg_match(
            '/^(?:pack\s+of|blister\s+of|box\s+of|bottle\s+of|strip\s+of|sachet\s+of)?\s*(\d+)\s*(?:s|pcs?|pieces?|tabs?|tablets?|caps?|capsules?|units?|vials?|ampoules?|nebules?|sachets?|blisters?|bottles?|drops?|inhalers?)?$/i',
            $trimmed,
            $matches
        )) {
            $num = (int) $matches[1];
            return $num > 0 ? (string) $num : '1';
        }

        // Volume or custom pack descriptor, e.g. "Bottle of 60 mL" -> "60ML"
        $strippedPrefix = (string) preg_replace('/^(?:pack|blister|box|bottle|vial|ampoule|sachet|strip)\s+of\s+/i', '', $trimmed);
        $alnum = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($strippedPrefix));

        return $alnum !== '' ? $alnum : '1';
    }

    /**
     * Check if a given SKU string matches the legacy or custom non-standardized override,
     * or if it matches the standardized MED-{MEDICINE}-{STRENGTH}{FORM}-{PACKSIZE} pattern.
     */
    public static function isStandardizedFormat(?string $sku): bool
    {
        $trimmed = strtoupper(trim((string) $sku));
        return (bool) preg_match('/^MED-[A-Z0-9]{2,8}-[A-Z0-9]+-[A-Z0-9]+(?:-[A-Z0-9]+)?$/', $trimmed);
    }

    /**
     * Generate a unique standardized SKU in the database for a distinct medicine record.
     * Used when two distinct generic medicines or distinct branded entries share the same
     * 4-letter prefix + strength + form + pack size.
     */
    public static function generateUnique(
        ?string $genericName,
        ?string $strength,
        ?string $dosageForm,
        string|int|null $packSize = '1',
        ?int $ignoreProductId = null,
        bool $lockForUpdate = false
    ): string {
        $baseSku = self::generate($genericName, $strength, $dosageForm, $packSize);

        if (!self::skuExists($baseSku, $ignoreProductId, $lockForUpdate)) {
            return $baseSku;
        }

        // Disambiguate with sequential numeric suffix (-2, -3, ...) while keeping standardized root
        $suffix = 2;
        while ($suffix <= 999) {
            $candidate = sprintf('%s-%d', $baseSku, $suffix);
            if (!self::skuExists($candidate, $ignoreProductId, $lockForUpdate)) {
                return $candidate;
            }
            $suffix++;
        }

        return sprintf('%s-%d', $baseSku, random_int(1000, 9999));
    }

    /**
     * Check whether a SKU already exists in pharmacy_products.
     */
    public static function skuExists(string $sku, ?int $ignoreProductId = null, bool $lockForUpdate = false): bool
    {
        $query = PharmacyProduct::query()
            ->whereRaw('UPPER(sku) = ?', [strtoupper(trim($sku))]);

        if ($ignoreProductId !== null) {
            $query->where('id', '!=', $ignoreProductId);
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    /**
     * Safely backfill missing SKUs only for products whose SKU is null or empty.
     * Existing valid SKUs are never overwritten so historical transaction and stock
     * movement references remain intact.
     *
     * @return int Number of products backfilled
     */
    public static function backfillMissingSkus(): int
    {
        return DB::transaction(function (): int {
            $missingProducts = PharmacyProduct::query()
                ->where(function ($query): void {
                    $query->whereNull('sku')
                        ->orWhereRaw("TRIM(sku) = ''");
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $updatedCount = 0;

            foreach ($missingProducts as $product) {
                $sku = self::generateUnique(
                    $product->generic_name ?: $product->name,
                    $product->strength,
                    $product->dosage_form,
                    $product->pack_size ?: '1',
                    $product->id,
                    true
                );

                $product->sku = $sku;
                $product->save();
                $updatedCount++;
            }

            return $updatedCount;
        });
    }
}
