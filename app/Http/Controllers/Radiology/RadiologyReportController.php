<?php

namespace App\Http\Controllers\Radiology;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRadiologyReportRequest;
use App\Models\ActivityLog;
use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * RadiologyReportController — radiologist creates, approves, and releases diagnostic reports.
 */
class RadiologyReportController extends Controller
{
    /**
     * Structured Radiology Results index (single source of truth backed by RadiologyReport + RadiologyRequest).
     * Connected directly to examination records processed through the Examination Worklist.
     */
    public function resultsIndex(Request $request): View
    {
        $this->authorize('viewAny', RadiologyReport::class);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isScopedDoctor = $user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'radiology']);

        $baseQuery = RadiologyReport::with([
            'radiologyRequest.patient',
            'radiologyRequest.doctor',
            'radiologyRequest.images',
            'radiologist',
            'approvedBy',
            'releasedBy',
        ]);

        if ($isScopedDoctor) {
            // Requesting doctors may only access officially Released results for their own requests
            $baseQuery->where('status', 'Released')
                      ->whereHas('radiologyRequest', fn ($q) => $q->where('doctor_id', $user->id));
        }

        $summary = [
            'total'    => (clone $baseQuery)->count(),
            'draft'    => (clone $baseQuery)->where('status', 'Draft')->count(),
            'approved' => (clone $baseQuery)->where('status', 'Approved')->count(),
            'released' => (clone $baseQuery)->where('status', 'Released')->count(),
        ];

        $query = clone $baseQuery;

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('findings', 'like', "%{$search}%")
                  ->orWhere('impression', 'like', "%{$search}%")
                  ->orWhereHas('radiologyRequest', function ($rq) use ($search) {
                      $rq->where('request_no', 'like', "%{$search}%")
                         ->orWhere('modality', 'like', "%{$search}%")
                         ->orWhere('body_part', 'like', "%{$search}%")
                         ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                             ->orWhere('last_name', 'like', "%{$search}%")
                             ->orWhere('patient_no', 'like', "%{$search}%"));
                  });
            });
        }

        if ($modality = $request->input('modality')) {
            $query->whereHas('radiologyRequest', fn ($rq) => $rq->where('modality', $modality));
        }

        if (! $isScopedDoctor && ($status = $request->input('status'))) {
            $query->where('status', $status);
        }

        $results    = $query->latest()->paginate(15)->withQueryString();
        $modalities = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];
        $statuses   = $isScopedDoctor ? ['Released'] : ['Draft', 'Approved', 'Released'];

        return view('radiology.results.index', compact('results', 'modalities', 'statuses', 'summary', 'isScopedDoctor'));
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RadiologyReport::class);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isScopedDoctor = $user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'radiology']);

        $query = RadiologyReport::with('radiologyRequest.patient', 'radiologyRequest.doctor', 'radiologist', 'approvedBy', 'releasedBy');

        if ($isScopedDoctor) {
            // Only officially Released reports are visible to the requesting Doctor
            $query->where('status', 'Released')
                  ->whereHas('radiologyRequest', fn($q) => $q->where('doctor_id', $user->id));
        } elseif ($status = $request->input('status')) {
            if ($status === 'Finalized') {
                $query->whereIn('status', ['Approved', 'Released']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('impression', 'like', "%{$search}%")
                  ->orWhereHas('radiologyRequest', function ($rq) use ($search) {
                      $rq->where('request_no', 'like', "%{$search}%")
                         ->orWhere('modality', 'like', "%{$search}%")
                         ->orWhere('body_part', 'like', "%{$search}%")
                         ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                             ->orWhere('last_name', 'like', "%{$search}%")
                             ->orWhere('patient_no', 'like', "%{$search}%"));
                  });
            });
        }

        $reports = $query->latest()->paginate(15)->withQueryString();

        return view('radiology.reports.index', compact('reports', 'isScopedDoctor'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', RadiologyReport::class);

        // Only Completed examinations without an existing report are eligible for diagnostic reporting
        $pendingRequests = RadiologyRequest::where('status', 'Completed')
                           ->whereDoesntHave('report')
                           ->with('patient', 'images')
                           ->get();

        $radiologists = User::whereHas('roles', fn($q) => $q->where('slug', 'radiology'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedRequestId = $request->input('radiology_request_id');

        return view('radiology.reports.create', compact('pendingRequests', 'selectedRequestId', 'radiologists'));
    }

    public function store(StoreRadiologyReportRequest $request): RedirectResponse
    {
        $this->authorize('create', RadiologyReport::class);

        /** @var User $user */
        $user = Auth::user();

        $data = $request->validated();

        // Explicit server-side business guard: reports may ONLY be created for Completed examinations,
        // and report creation must NEVER silently mutate radiology_requests.status.
        $radReq = RadiologyRequest::findOrFail($data['radiology_request_id']);
        if ($radReq->status !== 'Completed') {
            return back()
                ->withInput()
                ->withErrors([
                    'radiology_request_id' => "A diagnostic report can only be created after the imaging examination is marked Completed (current status: {$radReq->status}).",
                ]);
        }

        if ($user->hasRole('radiology')) {
            $data['radiologist_id'] = $user->id;
        } elseif ($request->filled('radiologist_id')) {
            $data['radiologist_id'] = $request->input('radiologist_id');
        } else {
            $defaultRad = User::whereHas('roles', fn($q) => $q->where('slug', 'radiology'))
                ->where('is_active', true)
                ->first();
            $data['radiologist_id'] = $defaultRad?->id ?? $user->id;
        }

        $data['status'] = 'Draft';

        $report = RadiologyReport::create($data);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Report Created',
            'module'        => 'Radiology',
            'description'   => "Draft diagnostic radiology report #{$report->id} created for request [{$radReq->request_no}] by {$user->name}.",
            'loggable_type' => RadiologyReport::class,
            'loggable_id'   => $report->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('radiology.reports.show', $report)
                         ->with('success', 'Diagnostic radiology report created successfully as Draft.');
    }

    public function show(RadiologyReport $radiologyReport): View
    {
        $this->authorize('view', $radiologyReport);

        $radiologyReport->load(
            'radiologyRequest.patient',
            'radiologyRequest.doctor',
            'radiologyRequest.images',
            'radiologist',
            'approvedBy',
            'releasedBy'
        );

        /** @var User|null $user */
        $user = Auth::user();
        $canViewAuditHistory = $user && $user->hasAnyRole(['radiology', 'admin', 'super_admin']);

        $reportHistory = $canViewAuditHistory
            ? ActivityLog::with('user')
                ->where('loggable_type', RadiologyReport::class)
                ->where('loggable_id', $radiologyReport->id)
                ->orderBy('logged_at')
                ->orderBy('id')
                ->get()
            : collect();

        return view('radiology.reports.show', compact('radiologyReport', 'reportHistory', 'canViewAuditHistory'));
    }

    public function edit(RadiologyReport $radiologyReport): View
    {
        $this->authorize('update', $radiologyReport);

        return view('radiology.reports.edit', compact('radiologyReport'));
    }

    public function update(StoreRadiologyReportRequest $request, RadiologyReport $radiologyReport): RedirectResponse
    {
        $this->authorize('update', $radiologyReport);

        $radiologyReport->update($request->validated());

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Report Updated',
            'module'        => 'Radiology',
            'description'   => "Radiology report #{$radiologyReport->id} was updated.",
            'loggable_type' => RadiologyReport::class,
            'loggable_id'   => $radiologyReport->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('radiology.reports.show', $radiologyReport)
                         ->with('success', 'Radiology report updated successfully.');
    }

    public function destroy(RadiologyReport $radiologyReport): RedirectResponse
    {
        $this->authorize('delete', $radiologyReport);

        $reportId = $radiologyReport->id;
        $requestNo = $radiologyReport->radiologyRequest?->request_no;
        $radiologyReport->delete();

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Report Deleted',
            'module'        => 'Radiology',
            'description'   => "Draft radiology report #{$reportId} for request [{$requestNo}] was deleted.",
            'loggable_type' => RadiologyReport::class,
            'loggable_id'   => $reportId,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('radiology.reports.index')
                         ->with('success', 'Draft report deleted.');
    }

    public function approve(RadiologyReport $radiologyReport): RedirectResponse
    {
        $this->authorize('approve', $radiologyReport);

        $radiologyReport->update([
            'status'      => 'Approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Report Approved',
            'module'        => 'Radiology',
            'description'   => "Radiology report #{$radiologyReport->id} approved and finalized.",
            'loggable_type' => RadiologyReport::class,
            'loggable_id'   => $radiologyReport->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Radiology report approved and finalized.');
    }

    public function release(RadiologyReport $radiologyReport): RedirectResponse
    {
        $this->authorize('release', $radiologyReport);

        $radiologyReport->update([
            'status'      => 'Released',
            'released_by' => Auth::id(),
            'released_at' => now(),
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Report Released',
            'module'        => 'Radiology',
            'description'   => "Radiology report #{$radiologyReport->id} officially released to referring doctor.",
            'loggable_type' => RadiologyReport::class,
            'loggable_id'   => $radiologyReport->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Radiology report officially released to referring doctor.');
    }

    /** Return a draft report for correction by radiology staff. */
    public function returnForCorrection(Request $request, RadiologyReport $radiologyReport): RedirectResponse
    {
        $this->authorize('returnForCorrection', $radiologyReport);

        $validated = $request->validate([
            'correction_notes' => ['required', 'string', 'max:1000'],
        ]);

        $notes = trim($validated['correction_notes']);
        $rec = $radiologyReport->recommendations ? $radiologyReport->recommendations . "\n" : '';
        $rec .= "[Returned for Correction on " . now()->format('Y-m-d H:i') . " by " . Auth::user()->name . "]: " . $notes;

        $radiologyReport->update([
            'recommendations' => $rec,
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Report Returned for Correction',
            'module'        => 'Radiology',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'description'   => "Radiology report #{$radiologyReport->id} returned for correction. Notes: {$notes}",
            'loggable_type' => RadiologyReport::class,
            'loggable_id'   => $radiologyReport->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Radiology report returned for correction.');
    }

    /** Print-friendly view for radiology report. */
    public function print(RadiologyReport $radiologyReport): View
    {
        $this->authorize('view', $radiologyReport);
        $radiologyReport->load('radiologyRequest.patient', 'radiologyRequest.doctor', 'radiologyRequest.completedBy', 'radiologist', 'approvedBy', 'releasedBy');

        return view('radiology.reports.print', compact('radiologyReport'));
    }
}
