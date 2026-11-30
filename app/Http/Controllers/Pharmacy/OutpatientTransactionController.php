<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PharmacyPosTransaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OutpatientTransactionController extends Controller
{
    protected function authorizeAccess(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user || ! $user->hasRole('pharmacist') || ! $user->hasPermission('pms.sales.view'),
            403,
            'Only authorized pharmacy personnel can access Outpatient Transactions.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeAccess();

        $baseQuery = PharmacyPosTransaction::where('patient_type', 'Outpatient')
            ->whereNotNull('patient_id');

        $query = (clone $baseQuery)->with([
            'patient',
            'prescription.doctor',
            'prescription.items.dispensingRecords.pharmacist',
            'pharmacist',
            'discountAuthorizedBy',
            'items.prescriptionItem.dispensingRecords.pharmacist',
        ]);

        // Search by transaction number, patient name, MRN, or medication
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
                  })
                  ->orWhereHas('items', function ($it) use ($search) {
                      $it->where('medication_name', 'like', "%{$search}%")
                         ->orWhere('medicine_code', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('transacted_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('transacted_at', '<=', $dateTo);
        }

        // Filter by transaction / sale type
        if ($txnType = $request->input('transaction_type')) {
            if (in_array($txnType, ['prescription', 'Prescription Sale'], true)) {
                $query->where('sale_type', 'prescription');
            } elseif (in_array($txnType, ['walk_in', 'Outpatient Direct / OTC Sale', 'Walk-in / OTC Sale', 'Walk-In / OTC Sale'], true)) {
                $query->where('sale_type', 'walk_in');
            }
        }

        // Filter by payment status
        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        // Filter by dispensing status
        if ($dispensingStatus = $request->input('dispensing_status')) {
            if ($dispensingStatus === 'Direct Release') {
                $query->whereNull('prescription_id');
            } elseif ($dispensingStatus === 'Dispensed') {
                $query->where(function ($dq) {
                    $dq->where('dispensing_status_snapshot', 'Dispensed')
                       ->orWhereHas('prescription', fn ($p) => $p->where('status', 'Dispensed'))
                       ->orWhereNull('prescription_id');
                });
            } elseif ($dispensingStatus === 'Partially Dispensed') {
                $query->where(function ($dq) {
                    $dq->where('dispensing_status_snapshot', 'Partially Dispensed')
                       ->orWhereHas('prescription', fn ($p) => $p->where('status', \App\Models\Prescription::STATUS_PENDING)
                           ->whereHas('items.dispensingRecords'));
                });
            } elseif ($dispensingStatus === 'Pending Dispensing') {
                $query->where(function ($dq) {
                    $dq->where('dispensing_status_snapshot', 'Pending Dispensing')
                       ->orWhereHas('prescription', fn ($p) => $p->where('status', \App\Models\Prescription::STATUS_PENDING));
                });
            }
        }

        $transactions = $query->orderByDesc('transacted_at')->orderByDesc('id')->paginate(10)->withQueryString();

        // Dashboard Summary Cards for Outpatient Transactions
        $completedOutpatient = (clone $baseQuery)->where('status', PharmacyPosTransaction::STATUS_COMPLETED);
        $grossTotal = (float) (clone $completedOutpatient)->sum('subtotal');
        $rxGross    = (float) (clone $completedOutpatient)->where('sale_type', 'prescription')->sum('subtotal');
        $otcGross   = max(0.0, round($grossTotal - $rxGross, 2));

        $stats = [
            'total_transactions' => (clone $baseQuery)->count(),
            'gross_amount'       => $grossTotal,
            'total_sales'        => (float) (clone $completedOutpatient)->sum('grand_total'),
            'total_discounts'    => (float) (clone $completedOutpatient)->sum('discount_amount'),
            'paid_count'         => (clone $baseQuery)->where('payment_status', PharmacyPosTransaction::PAY_PAID)->count(),
            'unpaid_count'       => (clone $baseQuery)->whereIn('payment_status', [PharmacyPosTransaction::PAY_UNPAID, PharmacyPosTransaction::PAY_PARTIALLY_PAID])->count(),
            'rx_gross'           => $rxGross,
            'otc_gross'          => $otcGross,
            'rx_pct'             => $grossTotal > 0 ? round(($rxGross / $grossTotal) * 100, 1) : 0.0,
            'otc_pct'            => $grossTotal > 0 ? round(($otcGross / $grossTotal) * 100, 1) : 0.0,
        ];

        $salesTrend7d = collect(range(6, 0))->map(function (int $daysAgo) use ($baseQuery) {
            $d = now()->subDays($daysAgo);
            $amt = (float) (clone $baseQuery)
                ->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                ->whereDate('transacted_at', $d->toDateString())
                ->sum('subtotal');

            return [
                'label' => $d->format('M d'),
                'total' => round($amt, 2),
            ];
        })->values();

        $salesTrend30d = collect(range(29, 0))->map(function (int $daysAgo) use ($baseQuery) {
            $d = now()->subDays($daysAgo);
            $amt = (float) (clone $baseQuery)
                ->where('status', PharmacyPosTransaction::STATUS_COMPLETED)
                ->whereDate('transacted_at', $d->toDateString())
                ->sum('subtotal');

            return [
                'label' => $d->format('M d'),
                'total' => round($amt, 2),
            ];
        })->values();

        $recentActivities = (clone $completedOutpatient)
            ->latest('transacted_at')
            ->latest('id')
            ->take(5)
            ->get();

        return view('pharmacy.transactions.outpatient', compact(
            'transactions',
            'stats',
            'salesTrend7d',
            'salesTrend30d',
            'recentActivities'
        ));
    }

    public function show(PharmacyPosTransaction $transaction): View
    {
        $this->authorizeAccess();
        abort_if($transaction->resolved_patient_type !== 'Outpatient', 404, 'Transaction is not an outpatient record.');

        $transaction->load([
            'items.prescriptionItem.dispensingRecords.pharmacist',
            'patient',
            'prescription.doctor',
            'prescription.items.dispensingRecords.pharmacist',
            'pharmacist',
            'discountAuthorizedBy',
            'voidedByUser',
            'refundedByUser',
            'refunds.processedByUser',
            'discountAdjustments.appliedByUser',
        ]);

        return view('pharmacy.sales.show', compact('transaction'));
    }

    public function updatePaymentStatus(Request $request, PharmacyPosTransaction $transaction): RedirectResponse
    {
        $user = $this->authorizeAccess();
        abort_if($transaction->resolved_patient_type !== 'Outpatient', 404);

        if (in_array($transaction->status, [PharmacyPosTransaction::STATUS_VOIDED, PharmacyPosTransaction::STATUS_REFUNDED], true)) {
            return back()->with('error', "Transaction [{$transaction->transaction_no}] is {$transaction->status} and cannot be updated.");
        }

        $validated = $request->validate([
            'payment_status'    => 'required|in:Paid,Partially Paid,Unpaid',
            'payment_reference' => 'nullable|string|max:128',
            'notes'             => 'nullable|string|max:500',
        ]);

        $prevStatus = $transaction->resolved_payment_status;
        $newStatus  = $validated['payment_status'];

        // Prevent duplicate payment updates when already Paid
        if ($prevStatus === PharmacyPosTransaction::PAY_PAID && $newStatus === PharmacyPosTransaction::PAY_PAID) {
            return back()
                ->withErrors(['payment_status' => "Outpatient transaction [{$transaction->transaction_no}] is already marked as Paid. Duplicate payment updates are not permitted."])
                ->with('error', "Outpatient transaction [{$transaction->transaction_no}] is already Paid.");
        }

        // Prevent silently downgrading a finalized Paid transaction back to Unpaid/Partially Paid
        if (
            ($transaction->is_finalized || $prevStatus === PharmacyPosTransaction::PAY_PAID)
            && in_array($newStatus, [PharmacyPosTransaction::PAY_UNPAID, PharmacyPosTransaction::PAY_PARTIALLY_PAID], true)
        ) {
            return back()
                ->withErrors(['payment_status' => "Finalized paid outpatient transaction [{$transaction->transaction_no}] cannot be downgraded to [{$newStatus}] via an ordinary status update."])
                ->with('error', "Finalized paid outpatient transaction [{$transaction->transaction_no}] cannot be downgraded.");
        }

        $transaction->update([
            'payment_status'    => $newStatus,
            'is_finalized'      => ($newStatus === PharmacyPosTransaction::PAY_PAID),
            'payment_reference' => ($validated['payment_reference'] ?? null) ?: $transaction->payment_reference,
            'notes'             => ($validated['notes'] ?? null) ?: $transaction->notes,
        ]);

        // Automatically transition to Completed when payment becomes Paid and dispensing is already satisfied
        if ($newStatus === PharmacyPosTransaction::PAY_PAID) {
            $transaction->syncAutomaticCompletion();
        }

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Outpatient Payment Status Updated',
            'module'        => 'Pharmacy',
            'description'   => "Outpatient transaction [{$transaction->transaction_no}] payment status updated from [{$prevStatus}] to [{$newStatus}].",
            'loggable_type' => PharmacyPosTransaction::class,
            'loggable_id'   => $transaction->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Outpatient transaction {$transaction->transaction_no} marked as {$newStatus}.");
    }
}

