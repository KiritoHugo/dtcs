<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyBillingForwarding;
use App\Models\User;
use App\Services\Pharmacy\InpatientBillingForwardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingForwardingController extends Controller
{
    public function __construct(
        protected InpatientBillingForwardingService $forwardingService
    ) {}

    protected function authorizeView(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || (
                ! $user->hasPermission('pms.billing.view')
                && ! $user->hasPermission('pms.billing.forward')
                && ! $user->hasPermission('pms.sales.view')
            ),
            403,
            'Only authorized pharmacy personnel can view Inpatient Billing Forwarding records.'
        );

        return $user;
    }

    /**
     * Write operations (retry/forward) strictly require `pms.billing.forward`.
     * Read-only permissions (`pms.sales.view`, `pms.billing.view`) never authorize billing retries.
     */
    protected function authorizeForward(): User
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! $user
            || ! $user->hasAnyRole(['pharmacist', 'admin', 'super_admin'])
            || ! $user->hasPermission('pms.billing.forward'),
            403,
            'You do not have write permission (pms.billing.forward) to forward or retry inpatient billing charges.'
        );

        return $user;
    }

    public function index(Request $request): View
    {
        $this->authorizeView();

        $query = PharmacyBillingForwarding::with([
            'transaction.pharmacist',
            'patient',
            'admission',
            'forwardedByUser',
        ]);

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('forwarding_no', 'like', "%{$search}%")
                  ->orWhere('transaction_reference', 'like', "%{$search}%")
                  ->orWhere('patient_reference', 'like', "%{$search}%")
                  ->orWhere('admission_reference', 'like', "%{$search}%")
                  ->orWhere('external_billing_reference', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pt) use ($search) {
                      $pt->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('patient_no', 'like', "%{$search}%");
                  });
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }

        $forwardings = $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total_records'   => PharmacyBillingForwarding::count(),
            'total_amount'    => (float) PharmacyBillingForwarding::sum('total_charge'),
            'pending_count'   => PharmacyBillingForwarding::where('status', PharmacyBillingForwarding::STATUS_PENDING)->count(),
            'forwarded_count' => PharmacyBillingForwarding::where('status', PharmacyBillingForwarding::STATUS_FORWARDED)->count(),
            'failed_count'    => PharmacyBillingForwarding::whereIn('status', [
                PharmacyBillingForwarding::STATUS_FAILED,
                PharmacyBillingForwarding::STATUS_RETRY,
            ])->count(),
        ];

        $statuses = PharmacyBillingForwarding::STATUSES;

        return view('pharmacy.billing.index', compact('forwardings', 'stats', 'statuses'));
    }

    public function show(PharmacyBillingForwarding $forwarding): View
    {
        $this->authorizeView();

        $forwarding->load([
            'transaction.items',
            'transaction.pharmacist',
            'transaction.prescription.doctor',
            'patient',
            'admission',
            'forwardedByUser',
        ]);

        return view('pharmacy.billing.show', compact('forwarding'));
    }

    public function retry(Request $request, PharmacyBillingForwarding $forwarding): RedirectResponse
    {
        $user = $this->authorizeForward();

        if ($forwarding->status === PharmacyBillingForwarding::STATUS_FORWARDED && ! empty($forwarding->external_billing_reference)) {
            return back()
                ->withErrors(['status' => "Forwarding record [{$forwarding->forwarding_no}] has already been Successfully Forwarded ({$forwarding->external_billing_reference}). Duplicate forwarding prevented."])
                ->with('error', "Forwarding record [{$forwarding->forwarding_no}] is already forwarded.");
        }

        if (! $forwarding->canRetry()) {
            return back()
                ->withErrors(['status' => "Forwarding record [{$forwarding->forwarding_no}] is [{$forwarding->status}] and cannot be retried."])
                ->with('error', "Forwarding record [{$forwarding->forwarding_no}] cannot be retried.");
        }

        $updated = $this->forwardingService->retryForwarding($forwarding, $user->id);

        if ($updated->status === PharmacyBillingForwarding::STATUS_FORWARDED) {
            return back()->with('success', "Inpatient charge [{$updated->transaction_reference}] forwarded to Hospital Billing (Ref: {$updated->external_billing_reference}).");
        }

        return back()->with('success', "Forwarding retry executed for [{$updated->forwarding_no}]. Current status: {$updated->status}.");
    }
}

