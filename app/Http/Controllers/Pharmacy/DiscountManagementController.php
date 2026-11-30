<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyDiscountAdjustment;
use App\Models\PharmacyPosTransaction;
use App\Models\User;
use App\Services\Pharmacy\PharmacyDiscountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DiscountManagementController extends Controller
{
    public function __construct(
        protected PharmacyDiscountService $discountService
    ) {}

    protected function authorizeView(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasRole('pharmacist') || ! $user->hasPermission('pms.sales.view'),
            403,
            'Only authorized pharmacy personnel can access Discount Management.'
        );

        return $user;
    }

    protected function authorizeManage(): User
    {
        $user = $this->authorizeView();
        abort_if(
            ! $user->hasPermission('pms.discounts.manage') && ! $user->hasPermission('pms.pos.discount'),
            403,
            'You do not have permission to apply or adjust pharmacy discounts.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeView();

        $scope = $request->input('scope', 'discounted'); // 'discounted' or 'all'

        $query = PharmacyPosTransaction::with([
            'patient',
            'pharmacist',
            'discountAuthorizedBy',
            'discountAdjustments.appliedByUser',
            'items',
        ]);

        if ($scope !== 'all') {
            $query->where(function ($q) {
                $q->where(function ($sq) {
                    $sq->whereNotNull('discount_type')
                       ->where('discount_type', '!=', 'none')
                       ->where('discount_amount', '>', 0);
                })->orWhereHas('discountAdjustments');
            });
        }

        // Search by transaction number, patient name, MRN, or discount reference ID
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_no', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('discount_reference', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pt) use ($search) {
                      $pt->where('patient_no', 'like', "%{$search}%")
                         ->orWhere('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%");
                  });
            });
        }

        // Filter by discount category / type
        if ($discountType = $request->input('discount_type')) {
            if ($discountType === 'senior_group') {
                $query->whereIn('discount_type', ['senior', 'senior_citizen', 'senior_5']);
            } elseif ($discountType === 'pwd_group') {
                $query->whereIn('discount_type', ['pwd', 'pwd_5']);
            } elseif ($discountType === 'other_group') {
                $query->whereIn('discount_type', ['solo_parent', 'athlete', 'national_athlete', 'employee', 'promotional', 'custom_percentage', 'custom_amount']);
            } else {
                $query->where('discount_type', $discountType);
            }
        }

        // Filter by patient type
        if ($patientType = $request->input('patient_type')) {
            if (in_array($patientType, ['Outpatient', 'Inpatient'], true)) {
                $query->where('patient_type', $patientType);
            }
        }

        // Filter by date range
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('transacted_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('transacted_at', '<=', $dateTo);
        }

        $transactions = $query->orderByDesc('transacted_at')->orderByDesc('id')->paginate(15)->withQueryString();

        // Summary KPIs across active discounted transactions
        $activeDiscounted = PharmacyPosTransaction::where('status', PharmacyPosTransaction::STATUS_COMPLETED)
            ->where(function ($q) {
                $q->whereNull('charge_status')
                  ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
            })
            ->where('discount_type', '!=', 'none')
            ->where('discount_amount', '>', 0);

        $stats = [
            'discounted_count' => (clone $activeDiscounted)->count(),
            'total_discounts'  => (float) (clone $activeDiscounted)->sum('discount_amount'),
            'senior_discounts' => (float) (clone $activeDiscounted)->whereIn('discount_type', ['senior', 'senior_citizen', 'senior_5'])->sum('discount_amount'),
            'pwd_discounts'    => (float) (clone $activeDiscounted)->whereIn('discount_type', ['pwd', 'pwd_5'])->sum('discount_amount'),
            'other_discounts'  => (float) (clone $activeDiscounted)->whereNotIn('discount_type', ['none', 'senior', 'senior_citizen', 'senior_5', 'pwd', 'pwd_5'])->sum('discount_amount'),
        ];

        // Eligible non-finalized transactions for applying/adjusting discounts
        $eligibleTransactions = PharmacyPosTransaction::with('patient')
            ->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
            ->where('is_finalized', false)
            ->whereNotIn('payment_status', [PharmacyPosTransaction::PAY_PAID, PharmacyPosTransaction::PAY_POSTED_ACCOUNT])
            ->orderByDesc('transacted_at')
            ->take(50)
            ->get();

        // Recent discount audit adjustments ledger
        $auditAdjustments = PharmacyDiscountAdjustment::with([
            'transaction.patient',
            'appliedByUser',
            'authorizedByUser',
        ])->latest()->take(25)->get();

        $vatRate = $this->discountService->getActiveVatRate();

        return view('pharmacy.discounts.index', compact(
            'transactions',
            'stats',
            'eligibleTransactions',
            'auditAdjustments',
            'vatRate',
            'scope'
        ));
    }

    public function show(PharmacyPosTransaction $transaction): View
    {
        $this->authorizeView();

        $transaction->load([
            'items',
            'patient',
            'prescription.doctor',
            'pharmacist',
            'discountAuthorizedBy',
            'discountAdjustments.appliedByUser',
            'discountAdjustments.authorizedByUser',
        ]);

        return view('pharmacy.discounts.show', compact('transaction'));
    }

    /**
     * Apply or adjust a discount on an eligible non-finalized transaction.
     */
    public function adjust(Request $request, PharmacyPosTransaction $transaction): RedirectResponse
    {
        $user = $this->authorizeManage();

        $validated = $request->validate([
            'discount_type'                  => 'required|in:none,senior,senior_citizen,senior_5,pwd,pwd_5,athlete,national_athlete,solo_parent,employee,promotional,custom_percentage,custom_amount',
            'discount_reference'             => 'nullable|string|max:128',
            'custom_discount_rate'           => 'nullable|numeric|min:0|max:100',
            'custom_discount_amount'         => 'nullable|numeric|min:0',
            'reason'                         => 'required|string|min:3|max:500',
            'id_expiry_date'                 => 'nullable|date',
            'document_expiry_date'           => 'nullable|date',
            'is_valid_document'              => 'nullable|boolean',
            'for_exclusive_beneficiary_use'  => 'nullable|boolean',
            'beneficiary_patient_id'         => 'nullable|integer',
            'patient_age'                    => 'nullable|integer|min:0|max:130',
            'has_solo_parent_booklet'        => 'nullable|boolean',
            'annual_income'                  => 'nullable|numeric|min:0',
            'meets_income_threshold'         => 'nullable|boolean',
            'child_age_years'                => 'nullable|numeric|min:0',
            'child_dob'                      => 'nullable|date',
            'requires_prescription_verified' => 'nullable|boolean',
            'is_active_registration'         => 'nullable|boolean',
            'is_medicine_eligible'           => 'nullable|boolean',
            'secondary_discount_type'        => 'nullable|string|max:64',
            'combine_promotional'            => 'nullable|boolean',
            'applied_discounts'              => 'nullable|array',
            'ineligible_gross'               => 'nullable|numeric|min:0',
            'items'                          => 'nullable|array',
        ], [
            'reason.required' => 'Please provide an explanation or authorization reason for this discount adjustment.',
        ]);

        $eligibilityContext = array_intersect_key($validated, array_flip([
            'id_expiry_date',
            'document_expiry_date',
            'is_valid_document',
            'for_exclusive_beneficiary_use',
            'beneficiary_patient_id',
            'patient_age',
            'has_solo_parent_booklet',
            'annual_income',
            'meets_income_threshold',
            'child_age_years',
            'child_dob',
            'requires_prescription_verified',
            'is_active_registration',
            'is_medicine_eligible',
            'secondary_discount_type',
            'combine_promotional',
            'applied_discounts',
            'ineligible_gross',
            'items',
        ]));

        if (! isset($eligibilityContext['requires_prescription_verified']) && $validated['discount_type'] === 'solo_parent' && $transaction->prescription_id) {
            $eligibilityContext['requires_prescription_verified'] = true;
        }

        $adjustment = $this->discountService->applyOrAdjustDiscount(
            $transaction,
            $user,
            $validated['discount_type'],
            $validated['discount_reference'] ?? null,
            $validated['reason'],
            isset($validated['custom_discount_rate']) ? (float) $validated['custom_discount_rate'] : null,
            isset($validated['custom_discount_amount']) ? (float) $validated['custom_discount_amount'] : null,
            $eligibilityContext
        );

        return back()->with('success', "Discount adjustment [{$adjustment->adjustment_no}] applied to transaction {$transaction->transaction_no}.");
    }

    /**
     * Update approval / verification status of a discount record without altering finalized amounts.
     */
    public function updateApproval(Request $request, PharmacyPosTransaction $transaction): RedirectResponse
    {
        $user = $this->authorizeManage();

        $validated = $request->validate([
            'approval_status'    => 'required|in:Approved,Pending Review,Verified',
            'discount_reference' => 'nullable|string|max:128',
            'notes'              => 'nullable|string|max:500',
        ]);

        $transaction->update([
            'discount_approval_status' => $validated['approval_status'],
            'discount_reference'       => ($validated['discount_reference'] ?? null) ?: $transaction->discount_reference,
            'discount_authorized_by'   => $user->id,
        ]);

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Discount Approval Updated',
            'module'        => 'Pharmacy',
            'description'   => "Discount approval status for transaction [{$transaction->transaction_no}] updated to [{$validated['approval_status']}].",
            'loggable_type' => PharmacyPosTransaction::class,
            'loggable_id'   => $transaction->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Discount approval status for {$transaction->transaction_no} updated to {$validated['approval_status']}.");
    }
}
