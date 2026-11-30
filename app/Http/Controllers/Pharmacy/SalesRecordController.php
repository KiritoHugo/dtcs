<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyPosTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesRecordController extends Controller
{
    protected function authorizeAccess(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasRole('pharmacist') || ! $user->hasPermission('pms.sales.view'),
            403,
            'Only authorized pharmacy personnel can access Pharmacy Sales Records.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeAccess();

        $query = PharmacyPosTransaction::with([
            'patient',
            'prescription.doctor',
            'prescription.items.dispensingRecords.pharmacist',
            'pharmacist',
            'discountAuthorizedBy',
            'items.prescriptionItem.dispensingRecords.pharmacist',
            'discountAdjustments.appliedByUser',
            'billingForwarding',
        ]);

        // Search by transaction number, patient name, MRN, or medication
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_no', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('admission_no', 'like', "%{$search}%")
                  ->orWhere('discount_reference', 'like', "%{$search}%")
                  ->orWhere('payment_reference', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pt) use ($search) {
                      $pt->where('patient_no', 'like', "%{$search}%")
                         ->orWhere('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%");
                  })
                  ->orWhereHas('items', function ($it) use ($search) {
                      $it->where('medication_name', 'like', "%{$search}%")
                         ->orWhere('medicine_code', 'like', "%{$search}%");
                  });
            });
        }

        // Explicit filter by Transaction Reference
        if ($txnRef = trim((string) ($request->input('transaction_reference') ?? $request->input('transaction_no') ?? ''))) {
            $query->where('transaction_no', 'like', "%{$txnRef}%");
        }

        // Explicit filter by Patient ID or Patient query
        if ($patientId = $request->input('patient_id')) {
            $query->where('patient_id', (int) $patientId);
        } elseif ($patientFilter = trim((string) $request->input('patient', ''))) {
            if (is_numeric($patientFilter)) {
                $query->where('patient_id', (int) $patientFilter);
            } else {
                $query->where(function ($pq) use ($patientFilter) {
                    $pq->where('customer_name', 'like', "%{$patientFilter}%")
                       ->orWhereHas('patient', function ($pt) use ($patientFilter) {
                           $pt->where('patient_no', 'like', "%{$patientFilter}%")
                              ->orWhere('first_name', 'like', "%{$patientFilter}%")
                              ->orWhere('last_name', 'like', "%{$patientFilter}%")
                              ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$patientFilter}%");
                       });
                });
            }
        }

        // Filter by patient type (Outpatient / Inpatient)
        if ($patientType = $request->input('patient_type')) {
            if (in_array($patientType, ['Outpatient', 'Inpatient'], true)) {
                $query->where('patient_type', $patientType);
            }
        }

        // Filter by transaction / sale type
        $txnType = $request->input('transaction_type') ?: $request->input('sale_type');
        if ($txnType) {
            if (in_array($txnType, ['prescription', 'walk_in'], true)) {
                $query->where('sale_type', $txnType);
            } elseif ($txnType === 'Inpatient Medication Charge') {
                $query->where('patient_type', 'Inpatient')->whereIn('payment_method', ['Hospital Billing', 'Inpatient Billing']);
            } elseif ($txnType === 'Prescription Sale') {
                $query->where('sale_type', 'prescription');
            } elseif (in_array($txnType, ['Walk-In / OTC Sale', 'Walk-in / OTC Sale'], true)) {
                $query->where('sale_type', 'walk_in');
            }
        }

        // Filter by Payment Status (strictly separate from Billing Forwarding Status)
        if ($paymentStatus = $request->input('payment_status')) {
            if ($paymentStatus === PharmacyPosTransaction::PAY_UNPAID) {
                $query->where(function ($pq) {
                    $pq->whereIn('payment_status', [
                        PharmacyPosTransaction::PAY_UNPAID,
                        PharmacyPosTransaction::PAY_PENDING_CHARGE,
                        PharmacyPosTransaction::PAY_POSTED_ACCOUNT,
                    ]);
                });
            } else {
                $query->where('payment_status', $paymentStatus);
            }
        }

        // Filter by Billing Forwarding Status (separate process from Payment Status)
        if ($forwardingStatus = $request->input('billing_forwarding_status')) {
            if ($forwardingStatus === 'Not Applicable') {
                $query->where('patient_type', 'Outpatient');
            } else {
                $query->where(function ($fq) use ($forwardingStatus) {
                    $fq->where('billing_forwarding_status', $forwardingStatus)
                       ->orWhereHas('billingForwarding', fn ($bf) => $bf->where('status', $forwardingStatus));
                });
            }
        }

        // Filter by transaction status (Completed / Voided / Refunded)
        if ($status = $request->input('status')) {
            if (in_array($status, ['Completed', 'Voided', 'Refunded'], true)) {
                $query->where('status', $status);
            }
        }

        // Filter by date or date range
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('transacted_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('transacted_at', '<=', $dateTo);
        }

        // Sorting
        $allowedSorts = ['transacted_at', 'transaction_no', 'subtotal', 'grand_total', 'customer_name', 'discount_amount'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'transacted_at';
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $transactions = (clone $query)->orderBy($sortBy, $sortDir)->orderByDesc('id')->paginate(10)->withQueryString();

        // Summary metrics across active transactions
        $activeCompleted = PharmacyPosTransaction::where('status', PharmacyPosTransaction::STATUS_COMPLETED)
            ->where(function ($q) {
                $q->whereNull('charge_status')
                  ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
            });

        $grossTotal = (float) (clone $activeCompleted)->sum('subtotal');
        $rxGross    = (float) (clone $activeCompleted)->where('sale_type', 'prescription')->sum('subtotal');
        $otcGross   = max(0.0, round($grossTotal - $rxGross, 2));

        $summary = [
            'total_transactions' => PharmacyPosTransaction::count(),
            'gross_amount'       => $grossTotal,
            'total_discounts'    => (float) (clone $activeCompleted)->sum('discount_amount'),
            'net_amount'         => (float) (clone $activeCompleted)->sum('grand_total'),
            'collected_sales'    => (float) (clone $activeCompleted)->where('payment_status', PharmacyPosTransaction::PAY_PAID)->sum('grand_total'),
            'pending_charges'    => (float) (clone $activeCompleted)->whereIn('payment_status', [PharmacyPosTransaction::PAY_PENDING_CHARGE, PharmacyPosTransaction::PAY_POSTED_ACCOUNT, PharmacyPosTransaction::PAY_UNPAID])->sum('grand_total'),
            'rx_gross'           => $rxGross,
            'otc_gross'          => $otcGross,
            'rx_pct'             => $grossTotal > 0 ? round(($rxGross / $grossTotal) * 100, 1) : 0.0,
            'otc_pct'            => $grossTotal > 0 ? round(($otcGross / $grossTotal) * 100, 1) : 0.0,
        ];

        $salesTrend7d = collect(range(6, 0))->map(function (int $daysAgo) {
            $d = now()->subDays($daysAgo);
            $amt = (float) PharmacyPosTransaction::where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                ->where(function ($q) {
                    $q->whereNull('charge_status')
                      ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                })
                ->whereDate('transacted_at', $d->toDateString())
                ->sum('subtotal');

            return [
                'label' => $d->format('M d'),
                'total' => round($amt, 2),
            ];
        })->values();

        $salesTrend30d = collect(range(29, 0))->map(function (int $daysAgo) {
            $d = now()->subDays($daysAgo);
            $amt = (float) PharmacyPosTransaction::where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                ->where(function ($q) {
                    $q->whereNull('charge_status')
                      ->orWhere('charge_status', '!=', PharmacyPosTransaction::CHARGE_CANCELLED);
                })
                ->whereDate('transacted_at', $d->toDateString())
                ->sum('subtotal');

            return [
                'label' => $d->format('M d'),
                'total' => round($amt, 2),
            ];
        })->values();

        $recentActivities = (clone $activeCompleted)
            ->latest('transacted_at')
            ->latest('id')
            ->take(5)
            ->get();

        $patients = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name']);
        $forwardingStatuses = PharmacyBillingForwarding::STATUSES;

        return view('pharmacy.sales.index', compact(
            'transactions',
            'summary',
            'sortBy',
            'sortDir',
            'patients',
            'forwardingStatuses',
            'salesTrend7d',
            'salesTrend30d',
            'recentActivities'
        ));
    }

    public function show(PharmacyPosTransaction $transaction): View
    {
        $this->authorizeAccess();

        $transaction->load([
            'items.prescriptionItem.dispensingRecords.pharmacist',
            'patient',
            'prescription.doctor',
            'prescription.items.dispensingRecords.pharmacist',
            'pharmacist',
            'discountAuthorizedBy',
            'postedByUser',
            'voidedByUser',
            'refundedByUser',
            'refunds.processedByUser',
            'discountAdjustments.appliedByUser',
            'discountAdjustments.authorizedByUser',
            'billingForwarding.forwardedByUser',
        ]);

        return view('pharmacy.sales.show', compact('transaction'));
    }

    public function print(PharmacyPosTransaction $transaction): View
    {
        $this->authorizeAccess();

        $transaction->load([
            'items.prescriptionItem.dispensingRecords.pharmacist',
            'patient',
            'prescription.doctor',
            'pharmacist',
            'discountAuthorizedBy',
            'postedByUser',
            'voidedByUser',
            'billingForwarding',
        ]);

        return view('pharmacy.sales.print', compact('transaction'));
    }
}
