<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LabCriticalAlert;
use App\Models\User;
use App\Services\Lab\CriticalAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LabCriticalAlertController extends Controller
{
    public function __construct(
        protected CriticalAlertService $criticalAlertService
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();

        $query = LabCriticalAlert::with([
            'patient',
            'labRequest.doctor',
            'labTest',
            'labResult',
            'verifiedBy',
            'notifiedBy',
            'acknowledgedBy',
        ]);

        if ($user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'med-tech'])) {
            $query->whereHas('labRequest', fn ($q) => $q->where('doctor_id', $user->id));
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('alert_no', 'like', "%{$search}%")
                  ->orWhereHas('labRequest', fn ($r) => $r->where('request_no', 'like', "%{$search}%"))
                  ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('patient_no', 'like', "%{$search}%"))
                  ->orWhereHas('labTest', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        if ($verif = $request->input('verification_status')) {
            $query->where('verification_status', $verif);
        }

        if ($notif = $request->input('notification_status')) {
            $query->where('notification_status', $notif);
        }

        if ($level = $request->input('alert_level')) {
            $query->where('alert_level', $level);
        }

        $alerts = $query->latest('detected_at')->paginate(15)->withQueryString();

        $summaryBase = LabCriticalAlert::query();
        if ($user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'med-tech'])) {
            $summaryBase->whereHas('labRequest', fn ($q) => $q->where('doctor_id', $user->id));
        }

        $summary = [
            'total'        => (clone $summaryBase)->count(),
            'pending_verif'=> (clone $summaryBase)->where('verification_status', LabCriticalAlert::VERIF_PENDING)->count(),
            'pending_notif'=> (clone $summaryBase)->where('notification_status', LabCriticalAlert::NOTIF_PENDING)->count(),
            'notified'     => (clone $summaryBase)->where('notification_status', LabCriticalAlert::NOTIF_NOTIFIED)->count(),
            'acknowledged' => (clone $summaryBase)->where('notification_status', LabCriticalAlert::NOTIF_ACKNOWLEDGED)->count(),
        ];

        return view('lab.alerts.index', compact('alerts', 'summary'));
    }

    public function show(LabCriticalAlert $alert): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'med-tech'])) {
            abort_if($alert->labRequest?->doctor_id !== $user->id, 403, 'Unauthorized access to another physician\'s critical alert.');
        }

        $alert->load([
            'patient',
            'labRequest.doctor',
            'labTest.category',
            'labResult.technologist',
            'verifiedBy',
            'notifiedBy',
            'acknowledgedBy',
            'notifications.recordedBy',
            'notifications.recipient',
        ]);

        $doctors = User::whereHas('roles', fn ($q) => $q->where('slug', 'doctor'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'department']);

        return view('lab.alerts.show', compact('alert', 'doctors'));
    }

    /**
     * Verify the underlying lab result for a critical alert.
     * Strictly enforces existing lis.results.verify permission for med-tech verifiers.
     */
    public function verify(LabCriticalAlert $alert): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! ($user?->hasRole('med-tech') && $user?->hasPermission('lis.results.verify')),
            403,
            'Only authorized laboratory personnel with verification authority (lis.results.verify) can verify critical results.'
        );

        $result = $alert->labResult;
        abort_if(! $result, 404, 'Underlying laboratory result not found.');

        DB::transaction(function () use ($result, $user) {
            if ($result->status === 'Encoded') {
                $result->update([
                    'status'       => 'Validated',
                    'validated_by' => $user->id,
                    'validated_at' => now(),
                ]);
            }

            $this->criticalAlertService->syncVerificationFromResult($result->fresh(), $user);
        });

        ActivityLog::create([
            'user_id'       => $user->id,
            'action'        => 'Critical Lab Result Verified',
            'module'        => 'Laboratory',
            'severity'      => ActivityLog::SEVERITY_INFO,
            'result'        => ActivityLog::RESULT_SUCCESS,
            'description'   => "Critical alert [{$alert->alert_no}] verified (LabResult #{$result->id}).",
            'loggable_type' => LabCriticalAlert::class,
            'loggable_id'   => $alert->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', "Critical alert {$alert->alert_no} has been verified.");
    }

    /**
     * Record physician notification for a critical alert.
     * Does NOT automatically mark the alert as Acknowledged.
     */
    public function notify(Request $request, LabCriticalAlert $alert): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if(
            ! ($user?->hasRole('med-tech') && ($user->hasPermission('lis.alerts.manage') || $user->hasPermission('lis.results.enter'))),
            403,
            'Only authorized laboratory personnel can record critical alert notifications.'
        );

        $validated = $request->validate([
            'notified_recipient_id'   => ['nullable', 'integer', 'exists:users,id'],
            'notified_recipient_name' => ['nullable', 'string', 'max:120'],
            'channel'                 => ['required', 'string', Rule::in(['Phone Call', 'Direct Verbal', 'In-App Alert', 'Pager / SMS'])],
            'notes'                   => ['nullable', 'string', 'max:1000'],
        ]);

        $this->criticalAlertService->recordNotification($alert, $validated, $user);

        return back()->with('success', "Physician notification logged for {$alert->alert_no}. Acknowledgement remains separate until confirmed.");
    }

    /**
     * Separately record physician acknowledgement (by attending doctor or documented read-back by lab staff).
     */
    public function acknowledge(Request $request, LabCriticalAlert $alert): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isOrderingDoctor = $user?->hasRole('doctor') && $alert->labRequest?->doctor_id === $user->id;
        $isLabStaff       = $user?->hasRole('med-tech') && ($user->hasPermission('lis.alerts.acknowledge') || $user->hasPermission('lis.alerts.manage'));

        abort_if(
            ! ($isOrderingDoctor || $isLabStaff),
            403,
            'Only the ordering physician or authorized laboratory staff documenting physician read-back may record acknowledgement.'
        );

        $validated = $request->validate([
            'acknowledged_by_name' => ['nullable', 'string', 'max:120'],
            'channel'              => ['nullable', 'string', 'max:50'],
            'read_back_confirmed'  => ['nullable', 'boolean'],
            'notes'                => ['nullable', 'string', 'max:1000'],
        ]);

        $this->criticalAlertService->recordAcknowledgement($alert, $validated, $user);

        return back()->with('success', "Critical alert {$alert->alert_no} has been marked as Acknowledged.");
    }
}
