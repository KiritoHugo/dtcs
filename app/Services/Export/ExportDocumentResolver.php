<?php

namespace App\Services\Export;

use App\Models\Appointment;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabSpecimen;
use App\Models\Patient;
use App\Models\RadiologyReport;
use App\Models\RadiologyRequest;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\User;
use App\Services\ReportService;
use App\Services\Settings\SettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Resolves, authorizes, and formats non-PMS DTCS records and reports into a unified
 * Print / Encrypted PDF / Encrypted CSV document payload.
 *
 * Security invariants:
 * - PMS (Pharmacy Management System) is strictly excluded and rejected with 403.
 * - Re-enforces existing Laravel Policies, role checks, and Doctor patient-ownership scoping
 *   server-side on every single export request.
 * - Uses privacy-safe reference slugs in filenames (no patient names/PII in filenames).
 */
class ExportDocumentResolver
{
    public const ALLOWED_TYPES = [
        'patient',
        'lab_result',
        'lab_request',
        'lab_specimen',
        'radiology_report',
        'radiology_request',
        'medisense_assessment',
        'appointments',
        'surgery_schedule',
        'surgery_request',
        'diet_plan',
        'diet_request',
        'report_lab_activity',
        'report_lab_volume',
        'report_lab_completed',
        'report_lab_pending',
        'report_radiology_activity',
        'report_radiology_volume',
        'report_radiology_completed',
        'report_radiology_pending',
        'report_surgery_activity',
        'report_surgery_completed',
        'report_surgery_cancelled',
        'report_surgery_or_utilization',
        'report_diet_activity',
        'report_diet_active',
        'report_diet_completed',
        'report_clinical_patient_activity',
        'report_clinical_doctor_activity',
        'report_clinical_services_summary',
    ];

    public function __construct(
        protected ReportService $reportService,
        protected SettingsService $settings
    ) {}

    /**
     * Resolve, authorize, and build the structured export document for the given user & resource.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *   module: string,
     *   record_type: string,
     *   record_ref: string,
     *   file_base: string,
     *   loggable: ?Model,
     *   hospital_name: string,
     *   department: string,
     *   title: string,
     *   reference: string,
     *   generated_at: string,
     *   exported_by: string,
     *   metadata: array<string, string>,
     *   sections: array<int, array<string, mixed>>,
     *   table: array{heading: string, headers: array<int, string>, rows: array<int, array<int, string>>},
     *   csv_headers: array<int, string>,
     *   csv_rows: array<int, array<int, string>>
     * }
     */
    public function resolve(User $user, string $resourceType, int|string|null $resourceId = null, array $filters = []): array
    {
        $normalized = strtolower(trim($resourceType));

        // Hard PMS exclusion
        if (str_contains($normalized, 'pharmacy') || str_contains($normalized, 'pms') || str_contains($normalized, 'prescription')) {
            abort(403, 'Pharmacy Management System (PMS) records are excluded from this export workflow.');
        }

        if (! in_array($normalized, self::ALLOWED_TYPES, true)) {
            abort(404, 'Unsupported export resource type.');
        }

        $displayTz    = (string) $this->settings->get('system.timezone', 'Asia/Manila');
        $hospitalName = (string) $this->settings->get('hospital.name', 'Diagnostics, Treatment & Clinical Services (DTCS)');
        $generatedAt  = now($displayTz)->format('M d, Y h:i A T');
        $exportedBy   = $user->name . ' (' . $user->role_name . ')';

        $doc = match ($normalized) {
            'patient'              => $this->buildPatientDocument($user, (int) $resourceId),
            'lab_result'           => $this->buildLabResultDocument($user, (int) $resourceId),
            'lab_request'          => $this->buildLabRequestDocument($user, (int) $resourceId),
            'lab_specimen'         => $this->buildLabSpecimenDocument($user, (int) $resourceId),
            'radiology_report'     => $this->buildRadiologyReportDocument($user, (int) $resourceId),
            'radiology_request'    => $this->buildRadiologyRequestDocument($user, (int) $resourceId),
            'medisense_assessment' => $this->buildMedisenseDocument($user, (int) $resourceId),
            'appointments'         => $this->buildAppointmentsDocument($user, $filters),
            'surgery_schedule'     => $this->buildSurgeryScheduleDocument($user, (int) $resourceId),
            'surgery_request'      => $this->buildSurgeryRequestDocument($user, (int) $resourceId),
            'diet_plan'            => $this->buildDietPlanDocument($user, (int) $resourceId),
            'diet_request'         => $this->buildDietRequestDocument($user, (int) $resourceId),
            default                => $this->buildReportDocument($user, $normalized, $filters),
        };

        $safeRef  = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($doc['safe_slug'] ?? ('REC' . ($resourceId ?: '0')))) ?: 'EXPORT';
        $modSlug  = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $doc['module']) ?: 'dtcs');
        $fileBase = sprintf('dtcs-%s-%s-%s', $modSlug, $safeRef, now($displayTz)->format('Ymd'));

        return array_merge([
            'hospital_name' => $hospitalName,
            'generated_at'  => $generatedAt,
            'exported_by'   => $exportedBy,
            'file_base'     => $fileBase,
            'loggable'      => null,
            'metadata'      => [],
            'sections'      => [],
            'table'         => ['heading' => '', 'headers' => [], 'rows' => []],
            'csv_headers'   => [],
            'csv_rows'      => [],
        ], $doc);
    }

    // ════════════════════════════════════════════════════════════════════════
    // PATIENT DIRECTORY (STRICTLY READ-ONLY)
    // ════════════════════════════════════════════════════════════════════════

    protected function buildPatientDocument(User $user, int $id): array
    {
        $patient = Patient::with([
            'labRequests.items.labTest',
            'radiologyRequests',
            'surgeryRequests',
            'dietRequests',
        ])->findOrFail($id);

        Gate::forUser($user)->authorize('view', $patient);

        $rows = [];
        foreach ($patient->labRequests as $lr) {
            $rows[] = ['Laboratory (LIS)', $lr->request_no, $lr->items->pluck('labTest.name')->filter()->implode(', ') ?: 'Lab Order', $lr->status, $lr->requested_at?->format('Y-m-d H:i') ?? '—'];
        }
        foreach ($patient->radiologyRequests as $rr) {
            $rows[] = ['Radiology (RIS)', $rr->request_no, trim($rr->modality . ' — ' . $rr->body_part), $rr->status, $rr->requested_at?->format('Y-m-d H:i') ?? '—'];
        }
        foreach ($patient->surgeryRequests as $sr) {
            $rows[] = ['Surgery (SORS)', $sr->request_no, $sr->procedure_name, $sr->status, $sr->requested_at?->format('Y-m-d H:i') ?? '—'];
        }
        foreach ($patient->dietRequests as $dr) {
            $rows[] = ['Nutrition (DNMS)', $dr->request_no, $dr->diet_type, $dr->status, $dr->requested_at?->format('Y-m-d H:i') ?? '—'];
        }

        $headers = ['Subsystem', 'Reference No', 'Service / Procedure', 'Status', 'Date Requested'];

        return [
            'module'      => 'Patient',
            'record_type' => 'Patient Profile',
            'record_ref'  => $patient->patient_no ?: ('PAT-' . $patient->id),
            'safe_slug'   => 'PAT' . $patient->id,
            'loggable'    => $patient,
            'department'  => 'Patient Directory (Read-Only)',
            'title'       => 'Patient Clinical Profile Summary',
            'reference'   => $patient->patient_no ?: ('PAT-' . $patient->id),
            'metadata'    => [
                'Patient Name' => $patient->full_name,
                'Patient No'   => $patient->patient_no ?? '—',
                'DOB / Gender' => ($patient->date_of_birth?->format('M d, Y') ?? '—') . ' / ' . ($patient->gender ?? '—'),
                'Patient Type' => $patient->patient_type ?? 'Outpatient',
                'Blood Type'   => $patient->blood_type ?? 'Not recorded',
                'Ward / Bed'   => $patient->ward ? ($patient->ward . ' / ' . ($patient->bed_number ?: 'N/A')) : 'Outpatient',
            ],
            'sections' => array_values(array_filter([
                [
                    'heading' => 'Contact & Demographics',
                    'kv'      => [
                        'Phone'   => $patient->phone ?? 'Not recorded',
                        'Email'   => $patient->email ?? 'Not recorded',
                        'Address' => $patient->address ?? 'Not recorded',
                    ],
                ],
                $patient->clinical_findings ? [
                    'heading' => 'Clinical Findings',
                    'body'    => $patient->clinical_findings,
                ] : null,
            ])),
            'table'       => ['heading' => 'Authorized Clinical Records (Non-PMS)', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => array_merge(['Patient No', 'Patient Name', 'Patient Type', 'Address', 'Clinical Findings'], $headers),
            'csv_rows'    => empty($rows)
                ? [[$patient->patient_no ?? '', $patient->full_name, $patient->patient_type ?? '', $patient->address ?? '', $patient->clinical_findings ?? '', 'None', '—', 'No clinical records', '—', '—']]
                : array_map(fn ($r) => array_merge([$patient->patient_no ?? '', $patient->full_name, $patient->patient_type ?? '', $patient->address ?? '', $patient->clinical_findings ?? ''], $r), $rows),
        ];
    }

    // ════════════════════════════════════════════════════════════════════════
    // LIS — LABORATORY INFORMATION SYSTEM
    // ════════════════════════════════════════════════════════════════════════

    protected function buildLabResultDocument(User $user, int $id): array
    {
        $result = LabResult::with([
            'requestItem.labTest',
            'requestItem.labRequest.patient',
            'requestItem.labRequest.doctor',
            'requestItem.labRequest.items.result',
            'requestItem.labRequest.items.labTest',
            'technologist',
            'validator',
            'releaser',
        ])->findOrFail($id);

        Gate::forUser($user)->authorize('view', $result);

        $req     = $result->requestItem?->labRequest;
        $patient = $req?->patient;
        $items   = $req ? $req->items : collect([$result->requestItem])->filter();

        $headers = ['Test Name', 'Result Value', 'Unit', 'Normal Range', 'Flag / Status', 'Remarks'];
        $rows    = [];
        foreach ($items as $item) {
            $res = $item->result;
            if (! $res) {
                continue;
            }
            if ($user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'med-tech']) && $res->status !== 'Released') {
                continue;
            }
            $rows[] = [
                $item->labTest?->name ?? 'Laboratory Test',
                $res->result_value ?? '—',
                $res->unit ?? ($item->labTest?->unit ?? '—'),
                $res->normal_range ?? ($item->labTest?->normal_range ?? '—'),
                ($res->is_abnormal ? 'ABNORMAL · ' : '') . ($res->status ?? 'Pending'),
                $res->remarks ?? '—',
            ];
        }

        return [
            'module'      => 'Laboratory',
            'record_type' => 'Lab Result',
            'record_ref'  => ($req?->request_no ?? ('LR-' . $result->id)),
            'safe_slug'   => 'LABRES' . $result->id,
            'loggable'    => $result,
            'department'  => 'Laboratory Information System (LIS)',
            'title'       => 'Laboratory Diagnostic Result Report',
            'reference'   => $req?->request_no ?? ('RESULT-' . $result->id),
            'metadata'    => [
                'Patient'        => $patient?->full_name ?? '—',
                'Patient No'     => $patient?->patient_no ?? '—',
                'Ordering MD'    => $req?->doctor?->name ?? '—',
                'Result Status'  => $result->status ?? 'Pending',
                'Released At'    => $result->released_at?->format('M d, Y H:i') ?? 'Not yet released',
                'Technologist'   => $result->technologist?->name ?? '—',
            ],
            'sections' => [
                [
                    'heading' => 'Verification & Sign-off',
                    'kv'      => [
                        'Validated By' => $result->validator?->name ?? 'Pending Validation',
                        'Released By'  => $result->releaser?->name ?? 'Pending Release',
                    ],
                ],
            ],
            'table'       => ['heading' => 'Diagnostic Test Results', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => array_merge(['Request No', 'Patient No', 'Result Status'], $headers),
            'csv_rows'    => array_map(fn ($r) => array_merge([$req?->request_no ?? '', $patient?->patient_no ?? '', $result->status ?? ''], $r), $rows),
        ];
    }

    protected function buildLabRequestDocument(User $user, int $id): array
    {
        $req = LabRequest::with(['patient', 'doctor', 'items.labTest', 'items.result'])->findOrFail($id);
        Gate::forUser($user)->authorize('view', $req);

        $headers = ['Test Code', 'Test Name', 'Category', 'Item Status', 'Result'];
        $rows    = $req->items->map(function ($item) use ($user) {
            $res = $item->result;
            $val = ($res && ($res->status === 'Released' || ! $user->hasRole('doctor'))) ? ($res->result_value ?? 'Pending') : 'Pending Release';
            return [
                $item->labTest?->code ?? '—',
                $item->labTest?->name ?? 'Test',
                $item->labTest?->category ?? '—',
                $item->status ?? 'Pending',
                $val,
            ];
        })->all();

        return [
            'module'      => 'Laboratory',
            'record_type' => 'Lab Request',
            'record_ref'  => $req->request_no,
            'safe_slug'   => 'LABREQ' . $req->id,
            'loggable'    => $req,
            'department'  => 'Laboratory Information System (LIS)',
            'title'       => 'Laboratory Request Order',
            'reference'   => $req->request_no,
            'metadata'    => [
                'Patient'     => $req->patient?->full_name ?? '—',
                'Patient No'  => $req->patient?->patient_no ?? '—',
                'Ordering MD' => $req->doctor?->name ?? '—',
                'Priority'    => $req->priority ?? 'Routine',
                'Status'      => $req->status ?? 'Pending',
                'Requested'   => $req->requested_at?->format('M d, Y H:i') ?? '—',
            ],
            'sections' => $req->clinical_notes ? [['heading' => 'Clinical Notes', 'lines' => [$req->clinical_notes]]] : [],
            'table'       => ['heading' => 'Requested Laboratory Tests', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => array_merge(['Request No', 'Patient No', 'Priority', 'Request Status'], $headers),
            'csv_rows'    => array_map(fn ($r) => array_merge([$req->request_no, $req->patient?->patient_no ?? '', $req->priority ?? '', $req->status ?? ''], $r), $rows),
        ];
    }

    protected function buildLabSpecimenDocument(User $user, int $id): array
    {
        abort_unless($user->hasAnyRole(['super_admin', 'admin', 'med-tech']), 403, 'Unauthorized to export specimen records.');

        $specimen = LabSpecimen::with(['patient', 'labRequest.items.labTest'])->findOrFail($id);
        if ($specimen->labRequest) {
            Gate::forUser($user)->authorize('view', $specimen->labRequest);
        }

        $headers = ['Field', 'Value'];
        $rows    = [
            ['Specimen ID', $specimen->specimen_no],
            ['Lab Request', $specimen->labRequest?->request_no ?? '—'],
            ['Patient', $specimen->patient?->full_name ?? '—'],
            ['Patient No', $specimen->patient?->patient_no ?? '—'],
            ['Specimen Type', $specimen->display_specimen_type ?? '—'],
            ['Container', $specimen->display_container_type ?? '—'],
            ['Status', $specimen->status ?? '—'],
            ['Collected At', $specimen->collected_at?->format('Y-m-d H:i') ?? '—'],
        ];

        return [
            'module'      => 'Laboratory',
            'record_type' => 'Lab Specimen',
            'record_ref'  => $specimen->specimen_no,
            'safe_slug'   => 'SPEC' . $specimen->id,
            'loggable'    => $specimen,
            'department'  => 'Laboratory Information System (LIS)',
            'title'       => 'Laboratory Specimen Chain-of-Custody Record',
            'reference'   => $specimen->specimen_no,
            'metadata'    => [
                'Specimen ID' => $specimen->specimen_no,
                'Request No'  => $specimen->labRequest?->request_no ?? '—',
                'Patient'     => $specimen->patient?->full_name ?? '—',
                'Status'      => $specimen->status ?? '—',
            ],
            'sections'    => [],
            'table'       => ['heading' => 'Specimen Details', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    // ════════════════════════════════════════════════════════════════════════
    // RIS — RADIOLOGY INFORMATION SYSTEM
    // ════════════════════════════════════════════════════════════════════════

    protected function buildRadiologyReportDocument(User $user, int $id): array
    {
        $report = RadiologyReport::with(['radiologyRequest.patient', 'radiologyRequest.doctor', 'radiologist', 'approvedBy', 'releasedBy'])->findOrFail($id);
        Gate::forUser($user)->authorize('view', $report);

        $req = $report->radiologyRequest;

        $headers = ['Request No', 'Patient No', 'Modality', 'Body Part', 'Status', 'Findings', 'Impression', 'Recommendations'];
        $rows    = [[
            $req?->request_no ?? ('RAD-' . $report->id),
            $req?->patient?->patient_no ?? '—',
            $req?->modality ?? '—',
            $req?->body_part ?? '—',
            $report->status ?? 'Draft',
            $report->findings ?? '—',
            $report->impression ?? '—',
            $report->recommendations ?? '—',
        ]];

        return [
            'module'      => 'Radiology',
            'record_type' => 'Radiology Report',
            'record_ref'  => $req?->request_no ?? ('RADREP-' . $report->id),
            'safe_slug'   => 'RADREP' . $report->id,
            'loggable'    => $report,
            'department'  => 'Radiology Information System (RIS)',
            'title'       => 'Diagnostic Radiology Interpretation Report',
            'reference'   => $req?->request_no ?? ('RADREP-' . $report->id),
            'metadata'    => [
                'Patient'     => $req?->patient?->full_name ?? '—',
                'Patient No'  => $req?->patient?->patient_no ?? '—',
                'Modality'    => trim(($req?->modality ?? '—') . ' — ' . ($req?->body_part ?? '')),
                'Referring MD'=> $req?->doctor?->name ?? '—',
                'Report Status' => $report->status ?? 'Draft',
                'Radiologist' => $report->radiologist?->name ?? '—',
            ],
            'sections' => [
                ['heading' => 'Technique', 'lines' => [$report->technique ?: 'Standard imaging protocol.']],
                ['heading' => 'Diagnostic Findings', 'lines' => [$report->findings ?: 'No findings recorded.']],
                ['heading' => 'Clinical Impression', 'lines' => [$report->impression ?: 'No impression recorded.']],
                ['heading' => 'Recommendations', 'lines' => [$report->recommendations ?: 'Clinical correlation advised.']],
                [
                    'heading' => 'Approval & Release',
                    'kv'      => [
                        'Approved By' => ($report->approvedBy?->name ?? 'Pending') . ($report->approved_at ? ' (' . $report->approved_at->format('M d, Y H:i') . ')' : ''),
                        'Released By' => ($report->releasedBy?->name ?? 'Pending') . ($report->released_at ? ' (' . $report->released_at->format('M d, Y H:i') . ')' : ''),
                    ],
                ],
            ],
            'table'       => ['heading' => '', 'headers' => [], 'rows' => []],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    protected function buildRadiologyRequestDocument(User $user, int $id): array
    {
        $req = RadiologyRequest::with(['patient', 'doctor', 'report'])->findOrFail($id);
        Gate::forUser($user)->authorize('view', $req);

        $headers = ['Field', 'Value'];
        $rows    = [
            ['Request No', $req->request_no],
            ['Patient', $req->patient?->full_name ?? '—'],
            ['Patient No', $req->patient?->patient_no ?? '—'],
            ['Ordering Doctor', $req->doctor?->name ?? '—'],
            ['Modality', $req->modality ?? '—'],
            ['Body Part', $req->body_part ?? '—'],
            ['Priority', $req->priority ?? 'Routine'],
            ['Status', $req->status ?? 'Pending'],
            ['Requested At', $req->requested_at?->format('Y-m-d H:i') ?? '—'],
            ['Completed At', $req->completed_at?->format('Y-m-d H:i') ?? '—'],
        ];

        return [
            'module'      => 'Radiology',
            'record_type' => 'Radiology Request',
            'record_ref'  => $req->request_no,
            'safe_slug'   => 'RADREQ' . $req->id,
            'loggable'    => $req,
            'department'  => 'Radiology Information System (RIS)',
            'title'       => 'Radiology Imaging Examination Details',
            'reference'   => $req->request_no,
            'metadata'    => [
                'Patient'     => $req->patient?->full_name ?? '—',
                'Patient No'  => $req->patient?->patient_no ?? '—',
                'Modality'    => ($req->modality ?? '—') . ' / ' . ($req->body_part ?? '—'),
                'Status'      => $req->status ?? 'Pending',
            ],
            'sections' => $req->clinical_information ? [['heading' => 'Clinical Information', 'lines' => [$req->clinical_information]]] : [],
            'table'       => ['heading' => 'Examination Details', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    // ════════════════════════════════════════════════════════════════════════
    // DOCTOR — MEDISENSE ASSESSMENT & CONSULTATIONS / APPOINTMENTS
    // ════════════════════════════════════════════════════════════════════════

    protected function buildMedisenseDocument(User $user, int $patientId): array
    {
        abort_unless($user->hasRole('doctor'), 403, 'Clinical assessment exports are restricted to authorized Doctors.');

        $patient = Patient::with(['labRequests.items.result', 'radiologyRequests.report'])->findOrFail($patientId);
        abort_unless($patient->isAuthorizedForDoctor($user), 403, 'You are not authorized to export this patient\'s clinical assessment.');

        $headers = ['Diagnostic Source', 'Reference', 'Summary', 'Status'];
        $rows    = [];
        foreach ($patient->labRequests->where('doctor_id', $user->id) as $lr) {
            $rows[] = ['Laboratory (LIS)', $lr->request_no, $lr->clinical_notes ?: 'Lab diagnostic order', $lr->status];
        }
        foreach ($patient->radiologyRequests->where('doctor_id', $user->id) as $rr) {
            $imp = ($rr->report && $rr->report->status === 'Released') ? $rr->report->impression : ($rr->clinical_information ?: 'Imaging study');
            $rows[] = ['Radiology (RIS)', $rr->request_no, $imp, $rr->status];
        }

        return [
            'module'      => 'Patient',
            'record_type' => 'Clinical Assessment',
            'record_ref'  => $patient->patient_no ?: ('PAT-' . $patient->id),
            'safe_slug'   => 'ASSESS' . $patient->id,
            'loggable'    => $patient,
            'department'  => 'Clinical Decision Support & Assessment',
            'title'       => 'Doctor Patient Clinical Assessment Summary',
            'reference'   => $patient->patient_no ?: ('PAT-' . $patient->id),
            'metadata'    => [
                'Patient'     => $patient->full_name,
                'Patient No'  => $patient->patient_no ?? '—',
                'Clinician'   => $user->name,
                'Patient Type'=> $patient->patient_type ?? 'Outpatient',
            ],
            'sections'    => [],
            'table'       => ['heading' => 'Correlated Diagnostic Findings (Non-PMS)', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => array_merge(['Patient No'], $headers),
            'csv_rows'    => array_map(fn ($r) => array_merge([$patient->patient_no ?? ''], $r), $rows),
        ];
    }

    protected function buildAppointmentsDocument(User $user, array $filters): array
    {
        abort_unless($user->hasAnyRole(['super_admin', 'admin', 'doctor']), 403, 'Unauthorized to export appointment records.');

        $query = Appointment::with(['patient', 'doctor'])->orderByDesc('scheduled_at');
        if ($user->hasRole('doctor') && ! $user->hasAnyRole(['super_admin', 'admin'])) {
            $query->where('doctor_id', $user->id);
        }
        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('scheduled_at', '>=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('scheduled_at', '<=', (string) $filters['date_to']);
        }

        $appointments = $query->limit(500)->get();
        $headers      = ['Appointment No', 'Patient', 'Doctor', 'Department', 'Scheduled At', 'Type', 'Status'];
        $rows         = $appointments->map(fn ($a) => [
            $a->appointment_no ?? ('APT-' . $a->id),
            $a->patient?->full_name ?? '—',
            $a->doctor?->name ?? '—',
            $a->department ?? '—',
            $a->scheduled_at?->format('Y-m-d H:i') ?? '—',
            $a->type ?? 'Consultation',
            $a->status ?? 'Scheduled',
        ])->all();

        return [
            'module'      => 'Patient',
            'record_type' => 'Consultations & Appointments',
            'record_ref'  => 'APPOINTMENTS',
            'safe_slug'   => 'CONSULTATIONS',
            'department'  => 'Outpatient Consultations & Scheduling',
            'title'       => 'Outpatient Appointments & Consultation Schedule',
            'reference'   => 'APT-' . now()->format('Ymd'),
            'metadata'    => [
                'Total Records' => (string) count($rows),
                'Scope'         => $user->hasRole('doctor') && ! $user->hasAnyRole(['super_admin', 'admin']) ? 'Assigned Doctor Schedule' : 'Hospital Outpatient Schedule',
            ],
            'sections'    => [],
            'table'       => ['heading' => 'Consultation Records', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    // ════════════════════════════════════════════════════════════════════════
    // SORS — SURGERY & OPERATING ROOM SYSTEM
    // ════════════════════════════════════════════════════════════════════════

    protected function buildSurgeryScheduleDocument(User $user, int $id): array
    {
        $schedule = SurgerySchedule::with([
            'surgeryRequest.patient',
            'surgeryRequest.doctor',
            'operatingRoom',
            'surgicalTeam.surgeon',
            'approvedBy',
        ])->findOrFail($id);

        Gate::forUser($user)->authorize('view', $schedule);

        $req = $schedule->surgeryRequest;

        $headers = ['Field', 'Value'];
        $rows    = [
            ['Schedule No', $schedule->schedule_no],
            ['Request No', $req?->request_no ?? '—'],
            ['Patient', $req?->patient?->full_name ?? '—'],
            ['Patient No', $req?->patient?->patient_no ?? '—'],
            ['Procedure', $req?->procedure_name ?? '—'],
            ['Urgency', $req?->urgency ?? 'Elective'],
            ['Operating Room', $schedule->operatingRoom?->name ?? 'Unassigned'],
            ['Lead Surgeon', $schedule->surgicalTeam?->surgeon?->name ?? ($req?->doctor?->name ?? '—')],
            ['Scheduled At', $schedule->scheduled_at?->format('Y-m-d H:i') ?? '—'],
            ['Duration (Min)', (string) ($schedule->duration_minutes ?? 60)],
            ['Operational Status', $schedule->status ?? 'Scheduled'],
            ['Readiness Status', $schedule->readiness_status ?? 'Pending Prep'],
            ['Admin Approval', $schedule->effective_approval_status],
        ];

        return [
            'module'      => 'Surgery',
            'record_type' => 'Surgery Schedule',
            'record_ref'  => $schedule->schedule_no,
            'safe_slug'   => 'SORSCH' . $schedule->id,
            'loggable'    => $schedule,
            'department'  => 'Surgery & Operating Room System (SORS)',
            'title'       => 'Operating Room Surgery Schedule Sheet',
            'reference'   => $schedule->schedule_no,
            'metadata'    => [
                'Patient'        => $req?->patient?->full_name ?? '—',
                'Procedure'      => $req?->procedure_name ?? '—',
                'Operating Room' => $schedule->operatingRoom?->name ?? 'Unassigned',
                'Scheduled At'   => $schedule->scheduled_at?->format('M d, Y h:i A') ?? '—',
                'Status'         => $schedule->status ?? 'Scheduled',
                'Admin Approval' => $schedule->effective_approval_status,
            ],
            'sections' => $schedule->notes ? [['heading' => 'Operational Notes', 'lines' => [$schedule->notes]]] : [],
            'table'       => ['heading' => 'Schedule Details', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    protected function buildSurgeryRequestDocument(User $user, int $id): array
    {
        $req = SurgeryRequest::with(['patient', 'doctor'])->findOrFail($id);
        Gate::forUser($user)->authorize('view', $req);

        $headers = ['Field', 'Value'];
        $rows    = [
            ['Request No', $req->request_no],
            ['Patient', $req->patient?->full_name ?? '—'],
            ['Patient No', $req->patient?->patient_no ?? '—'],
            ['Procedure', $req->procedure_name ?? '—'],
            ['Diagnosis', $req->diagnosis ?? '—'],
            ['Urgency', $req->urgency ?? 'Elective'],
            ['Anesthesia', $req->anesthesia_type ?? '—'],
            ['Ordering Doctor', $req->doctor?->name ?? '—'],
            ['Status', $req->status ?? 'Pending'],
            ['Requested At', $req->requested_at?->format('Y-m-d H:i') ?? '—'],
        ];

        return [
            'module'      => 'Surgery',
            'record_type' => 'Surgery Request',
            'record_ref'  => $req->request_no,
            'safe_slug'   => 'SORREQ' . $req->id,
            'loggable'    => $req,
            'department'  => 'Surgery & Operating Room System (SORS)',
            'title'       => 'Clinical Surgery Request Record',
            'reference'   => $req->request_no,
            'metadata'    => [
                'Patient'     => $req->patient?->full_name ?? '—',
                'Procedure'   => $req->procedure_name ?? '—',
                'Urgency'     => $req->urgency ?? 'Elective',
                'Status'      => $req->status ?? 'Pending',
            ],
            'sections'    => $req->clinical_indication ? [['heading' => 'Clinical Indication', 'lines' => [$req->clinical_indication]]] : [],
            'table'       => ['heading' => 'Request Summary', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    // ════════════════════════════════════════════════════════════════════════
    // DNMS — DIETARY & NUTRITION MANAGEMENT SYSTEM
    // ════════════════════════════════════════════════════════════════════════

    protected function buildDietPlanDocument(User $user, int $id): array
    {
        $plan = DietPlan::with([
            'dietRequest.patient',
            'dietRequest.doctor',
            'dietRequest.nutritionAssessments',
            'nutritionAssessments',
            'dietitian',
            'mealSchedules',
        ])->findOrFail($id);

        Gate::forUser($user)->authorize('view', $plan);

        $req         = $plan->dietRequest;
        $assessments = $req?->nutritionAssessments?->isNotEmpty()
            ? $req->nutritionAssessments
            : $plan->nutritionAssessments;

        $sections = [
            [
                'heading' => 'Plan & Nutritional Targets',
                'kv'      => [
                    'Diet Type'       => $req?->diet_type ?? '—',
                    'Target Calories' => ($plan->total_calories ? $plan->total_calories . ' kcal/day' : 'Not set'),
                    'Plan Details'    => $plan->plan_details ?? '—',
                    'Allergies'       => $req?->allergies ?: 'None documented',
                    'Restrictions'    => $req?->food_restrictions ?: 'None documented',
                ],
            ],
        ];

        if ($assessments && $assessments->isNotEmpty()) {
            $assessLines = $assessments->map(fn ($a) => sprintf(
                '[%s · %s] BMI: %s | Risk: %s | Notes: %s',
                $a->assessment_type ?? 'Assessment',
                $a->assessed_at?->format('Y-m-d') ?? $a->created_at?->format('Y-m-d') ?? '—',
                $a->bmi ?? 'N/A',
                $a->nutritional_risk ?? 'N/A',
                $a->clinical_summary ?? $a->assessment_notes ?? '—'
            ))->all();
            $sections[] = ['heading' => 'Nutrition Assessments', 'lines' => $assessLines];
        }

        $headers = ['Meal Date', 'Meal Type', 'Menu', 'Calories', 'Status'];
        $rows    = $plan->mealSchedules->map(fn ($m) => [
            $m->meal_date?->format('Y-m-d') ?? '—',
            $m->meal_type ?? '—',
            $m->menu ?? '—',
            $m->calories ? (string) $m->calories : '—',
            $m->delivery_status ?? ($m->is_served ? 'Served' : 'Scheduled'),
        ])->all();

        return [
            'module'      => 'Diet',
            'record_type' => 'Diet Plan & Nutrition Assessment',
            'record_ref'  => $plan->plan_no ?? ('DP-' . $plan->id),
            'safe_slug'   => 'DIETPLAN' . $plan->id,
            'loggable'    => $plan,
            'department'  => 'Dietary & Nutrition Management System (DNMS)',
            'title'       => 'Clinical Diet Plan & Meal Schedule',
            'reference'   => $plan->plan_no ?? ('DP-' . $plan->id),
            'metadata'    => [
                'Patient'    => $req?->patient?->full_name ?? '—',
                'Patient No' => $req?->patient?->patient_no ?? '—',
                'Diet Type'  => $req?->diet_type ?? '—',
                'Dietitian'  => $plan->dietitian?->name ?? '—',
                'Start Date' => $plan->start_date?->format('M d, Y') ?? '—',
                'Status'     => $plan->effective_status ?? $plan->status ?? 'Active',
            ],
            'sections'    => $sections,
            'table'       => ['heading' => 'Scheduled Meals', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => array_merge(['Plan No', 'Patient No', 'Diet Type'], $headers),
            'csv_rows'    => empty($rows)
                ? [[$plan->plan_no ?? '', $req?->patient?->patient_no ?? '', $req?->diet_type ?? '', '—', '—', 'No meals scheduled', '—', '—']]
                : array_map(fn ($r) => array_merge([$plan->plan_no ?? '', $req?->patient?->patient_no ?? '', $req?->diet_type ?? ''], $r), $rows),
        ];
    }

    protected function buildDietRequestDocument(User $user, int $id): array
    {
        $req = DietRequest::with(['patient', 'doctor', 'nutritionAssessments'])->findOrFail($id);
        Gate::forUser($user)->authorize('view', $req);

        $headers = ['Field', 'Value'];
        $rows    = [
            ['Request No', $req->request_no],
            ['Patient', $req->patient?->full_name ?? '—'],
            ['Patient No', $req->patient?->patient_no ?? '—'],
            ['Ordering Doctor', $req->doctor?->name ?? '—'],
            ['Diet Type', $req->diet_type ?? '—'],
            ['Allergies', $req->allergies ?: 'None documented'],
            ['Food Restrictions', $req->food_restrictions ?: 'None documented'],
            ['Status', $req->status ?? 'Pending'],
            ['Requested At', $req->requested_at?->format('Y-m-d H:i') ?? '—'],
        ];

        $sections = [];
        if ($req->clinical_notes) {
            $sections[] = ['heading' => 'Clinical Notes', 'lines' => [$req->clinical_notes]];
        }
        if ($req->nutritionAssessments->isNotEmpty()) {
            $sections[] = [
                'heading' => 'Nutrition Assessments',
                'lines'   => $req->nutritionAssessments->map(fn ($a) => sprintf(
                    '[%s] Risk: %s | BMI: %s | Notes: %s',
                    $a->assessment_type ?? 'Assessment',
                    $a->nutritional_risk ?? 'N/A',
                    $a->bmi ?? 'N/A',
                    $a->clinical_summary ?? $a->assessment_notes ?? '—'
                ))->all(),
            ];
        }

        return [
            'module'      => 'Diet',
            'record_type' => 'Diet Order & Assessment',
            'record_ref'  => $req->request_no,
            'safe_slug'   => 'DIETREQ' . $req->id,
            'loggable'    => $req,
            'department'  => 'Dietary & Nutrition Management System (DNMS)',
            'title'       => 'Clinical Diet Order & Nutrition Record',
            'reference'   => $req->request_no,
            'metadata'    => [
                'Patient'    => $req->patient?->full_name ?? '—',
                'Diet Type'  => $req->diet_type ?? '—',
                'Doctor'     => $req->doctor?->name ?? '—',
                'Status'     => $req->status ?? 'Pending',
            ],
            'sections'    => $sections,
            'table'       => ['heading' => 'Diet Order Details', 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }

    // ════════════════════════════════════════════════════════════════════════
    // NON-PMS REPORTS (REUSING ReportService)
    // ════════════════════════════════════════════════════════════════════════

    protected function buildReportDocument(User $user, string $type, array $filters): array
    {
        $subReq = Request::create('/reports', 'GET', $filters);
        [$from, $to] = $this->reportService->parseDateRange($subReq);

        $category = match (true) {
            str_starts_with($type, 'report_lab_')       => 'laboratory',
            str_starts_with($type, 'report_radiology_') => 'radiology',
            str_starts_with($type, 'report_surgery_')   => 'surgery',
            str_starts_with($type, 'report_diet_')      => 'diet',
            str_starts_with($type, 'report_clinical_')  => 'clinical',
            default                                     => abort(403, 'Unauthorized report category.'),
        };

        abort_unless($this->reportService->canAccess($category, $user->primaryRole), 403, 'You are not authorized to export this report.');

        $periodLabel = $from->format('M d, Y') . ' to ' . $to->format('M d, Y');

        if ($category === 'laboratory') {
            if ($type === 'report_lab_volume') {
                $vol     = $this->reportService->labTestVolume($from, $to);
                $headers = ['Test Name', 'Total Ordered', 'Completed', 'Pending'];
                $rows    = $vol->map(fn ($v) => [$v->labTest?->name ?? 'Test', (string) $v->total, (string) $v->completed, (string) $v->pending])->all();
                $title   = 'Laboratory Test Volume Report';
            } else {
                if ($type === 'report_lab_completed') {
                    $subReq->merge(['status' => 'Completed']);
                } elseif ($type === 'report_lab_pending') {
                    $subReq->merge(['status' => 'Pending']);
                }
                $records = $this->reportService->labActivityDetails($from, $to, $subReq);
                $headers = ['Request No', 'Patient', 'Tests', 'Ordered By', 'Priority', 'Status', 'Requested At'];
                $rows    = collect($records->items())->map(fn ($r) => [
                    $r->request_no,
                    $r->patient?->full_name ?? '—',
                    $r->items->pluck('labTest.name')->filter()->implode('; ') ?: '—',
                    $r->doctor?->name ?? '—',
                    $r->priority ?? 'Routine',
                    $r->status ?? 'Pending',
                    $r->requested_at?->format('Y-m-d H:i') ?? '—',
                ])->all();
                $title = match ($type) {
                    'report_lab_completed' => 'Completed Laboratory Results Report',
                    'report_lab_pending'   => 'Pending Laboratory Requests Report',
                    default                => 'Laboratory Activity Report',
                };
            }

            return [
                'module'      => 'Laboratory',
                'record_type' => $title,
                'record_ref'  => strtoupper($type),
                'safe_slug'   => strtoupper(str_replace('report_', '', $type)),
                'department'  => 'Laboratory Information System (LIS)',
                'title'       => $title,
                'reference'   => 'RPT-' . now()->format('Ymd'),
                'metadata'    => ['Reporting Period' => $periodLabel, 'Record Count' => (string) count($rows)],
                'table'       => ['heading' => $title, 'headers' => $headers, 'rows' => $rows],
                'csv_headers' => $headers,
                'csv_rows'    => $rows,
            ];
        }

        if ($category === 'radiology') {
            if ($type === 'report_radiology_volume') {
                $vol     = $this->reportService->radiologyVolumeByModality($from, $to);
                $headers = ['Modality', 'Total Studies', 'Completed', 'Pending'];
                $rows    = $vol->map(fn ($v) => [$v->modality ?? 'Other', (string) $v->total, (string) ($v->completed ?? 0), (string) ($v->pending ?? 0)])->all();
                $title   = 'Radiology Modality Volume Report';
            } elseif ($type === 'report_radiology_pending') {
                $records = $this->reportService->radiologyPendingInterpretations($from, $to, $subReq);
                $headers = ['Request No', 'Patient', 'Modality', 'Body Part', 'Priority', 'Status', 'Requested At'];
                $rows    = collect($records->items())->map(fn ($r) => [
                    $r->request_no,
                    $r->patient?->full_name ?? '—',
                    $r->modality ?? '—',
                    $r->body_part ?? '—',
                    $r->priority ?? 'Routine',
                    $r->status ?? 'Pending',
                    $r->requested_at?->format('Y-m-d H:i') ?? '—',
                ])->all();
                $title = 'Radiology Pending Interpretations Report';
            } else {
                if ($type === 'report_radiology_completed') {
                    $subReq->merge(['status' => 'Completed']);
                }
                $records = $this->reportService->radiologyActivityDetails($from, $to, $subReq);
                $headers = ['Request No', 'Patient', 'Modality', 'Body Part', 'Ordered By', 'Priority', 'Status', 'Requested At'];
                $rows    = collect($records->items())->map(fn ($r) => [
                    $r->request_no,
                    $r->patient?->full_name ?? '—',
                    $r->modality ?? '—',
                    $r->body_part ?? '—',
                    $r->doctor?->name ?? '—',
                    $r->priority ?? 'Routine',
                    $r->status ?? 'Pending',
                    $r->requested_at?->format('Y-m-d H:i') ?? '—',
                ])->all();
                $title = $type === 'report_radiology_completed' ? 'Completed Radiology Studies Report' : 'Radiology Activity Report';
            }

            return [
                'module'      => 'Radiology',
                'record_type' => $title,
                'record_ref'  => strtoupper($type),
                'safe_slug'   => strtoupper(str_replace('report_', '', $type)),
                'department'  => 'Radiology Information System (RIS)',
                'title'       => $title,
                'reference'   => 'RPT-' . now()->format('Ymd'),
                'metadata'    => ['Reporting Period' => $periodLabel, 'Record Count' => (string) count($rows)],
                'table'       => ['heading' => $title, 'headers' => $headers, 'rows' => $rows],
                'csv_headers' => $headers,
                'csv_rows'    => $rows,
            ];
        }

        if ($category === 'surgery') {
            if ($type === 'report_surgery_or_utilization') {
                $util    = $this->reportService->orUtilization($from, $to);
                $headers = ['Operating Room', 'Total Cases', 'Completed', 'Scheduled / Active'];
                $rows    = collect($util)->map(fn ($u) => [
                    is_array($u) ? ($u['name'] ?? 'OR') : ($u->name ?? 'OR'),
                    (string) (is_array($u) ? ($u['total'] ?? 0) : ($u->total_cases ?? $u->total ?? 0)),
                    (string) (is_array($u) ? ($u['completed'] ?? 0) : ($u->completed_cases ?? $u->completed ?? 0)),
                    (string) (is_array($u) ? ($u['active'] ?? 0) : ($u->active_cases ?? 0)),
                ])->all();
                $title = 'Operating Room Utilization Report';
            } else {
                if ($type === 'report_surgery_completed') {
                    $subReq->merge(['status' => 'Completed']);
                } elseif ($type === 'report_surgery_cancelled') {
                    $subReq->merge(['status' => 'Cancelled']);
                }
                $records = $this->reportService->surgeryActivityDetails($from, $to, $subReq);
                $headers = ['Request No', 'Patient', 'Procedure', 'Urgency', 'Doctor', 'Status', 'Requested At'];
                $rows    = collect($records->items())->map(fn ($r) => [
                    $r->request_no,
                    $r->patient?->full_name ?? '—',
                    $r->procedure_name ?? '—',
                    $r->urgency ?? 'Elective',
                    $r->doctor?->name ?? '—',
                    $r->status ?? 'Pending',
                    $r->requested_at?->format('Y-m-d H:i') ?? '—',
                ])->all();
                $title = match ($type) {
                    'report_surgery_completed' => 'Completed Surgeries Report',
                    'report_surgery_cancelled' => 'Cancelled Surgeries Report',
                    default                    => 'Surgery Activity Report',
                };
            }

            return [
                'module'      => 'Surgery',
                'record_type' => $title,
                'record_ref'  => strtoupper($type),
                'safe_slug'   => strtoupper(str_replace('report_', '', $type)),
                'department'  => 'Surgery & Operating Room System (SORS)',
                'title'       => $title,
                'reference'   => 'RPT-' . now()->format('Ymd'),
                'metadata'    => ['Reporting Period' => $periodLabel, 'Record Count' => (string) count($rows)],
                'table'       => ['heading' => $title, 'headers' => $headers, 'rows' => $rows],
                'csv_headers' => $headers,
                'csv_rows'    => $rows,
            ];
        }

        if ($category === 'diet') {
            if ($type === 'report_diet_active') {
                $subReq->merge(['status' => 'Active']);
            } elseif ($type === 'report_diet_completed') {
                $subReq->merge(['status' => 'Completed']);
            }
            $records = $this->reportService->dietActivityDetails($from, $to, $subReq);
            $headers = ['Request No', 'Patient', 'Diet Type', 'Ordered By', 'Status', 'Requested At'];
            $rows    = collect($records->items())->map(fn ($r) => [
                $r->request_no,
                $r->patient?->full_name ?? '—',
                $r->diet_type ?? '—',
                $r->doctor?->name ?? '—',
                $r->status ?? 'Pending',
                $r->requested_at?->format('Y-m-d H:i') ?? '—',
            ])->all();
            $title = match ($type) {
                'report_diet_active'    => 'Active Diet Plans Report',
                'report_diet_completed' => 'Completed Diet Orders Report',
                default                 => 'Diet & Nutrition Activity Report',
            };

            return [
                'module'      => 'Diet',
                'record_type' => $title,
                'record_ref'  => strtoupper($type),
                'safe_slug'   => strtoupper(str_replace('report_', '', $type)),
                'department'  => 'Dietary & Nutrition Management System (DNMS)',
                'title'       => $title,
                'reference'   => 'RPT-' . now()->format('Ymd'),
                'metadata'    => ['Reporting Period' => $periodLabel, 'Record Count' => (string) count($rows)],
                'table'       => ['heading' => $title, 'headers' => $headers, 'rows' => $rows],
                'csv_headers' => $headers,
                'csv_rows'    => $rows,
            ];
        }

        // Clinical Summary Reports (Non-PMS columns only)
        if ($type === 'report_clinical_doctor_activity') {
            $records = $this->reportService->doctorActivityReport($from, $to);
            $headers = ['Doctor', 'Lab Orders', 'Radiology Orders', 'Surgery Orders'];
            $rows    = collect($records)->map(fn ($d) => [
                $d->name ?? 'Doctor',
                (string) ($d->lab_requests_as_doctor_count ?? $d->lab_requests_count ?? 0),
                (string) ($d->radiology_requests_as_doctor_count ?? $d->radiology_requests_count ?? 0),
                (string) ($d->surgery_requests_as_doctor_count ?? $d->surgery_requests_count ?? 0),
            ])->all();
            $title = 'Doctor Clinical Activity Summary';
        } elseif ($type === 'report_clinical_services_summary') {
            $summary = $this->reportService->servicesSummary($from, $to);
            $headers = ['Service Module', 'Total', 'Completed', 'Pending'];
            $rows    = [
                ['Laboratory (LIS)', (string) ($summary['laboratory']['total'] ?? 0), (string) ($summary['laboratory']['completed'] ?? 0), (string) ($summary['laboratory']['pending'] ?? 0)],
                ['Radiology (RIS)', (string) ($summary['radiology']['total'] ?? 0), (string) ($summary['radiology']['completed'] ?? 0), (string) ($summary['radiology']['pending'] ?? 0)],
                ['Surgery (SORS)', (string) ($summary['surgery']['total'] ?? 0), (string) ($summary['surgery']['completed'] ?? 0), (string) ($summary['surgery']['pending'] ?? 0)],
                ['Nutrition (DNMS)', (string) ($summary['diet']['total'] ?? 0), (string) ($summary['diet']['completed'] ?? 0), (string) ($summary['diet']['pending'] ?? 0)],
            ];
            $title = 'Hospital Clinical Services Summary (Non-PMS)';
        } else {
            $records = $this->reportService->patientActivityReport($from, $to, $subReq);
            $headers = ['Patient No', 'Patient Name', 'Type', 'Lab', 'Radiology', 'Surgery', 'Diet'];
            $rows    = collect($records->items())->map(fn ($p) => [
                $p->patient_no ?? '—',
                $p->full_name ?? '—',
                $p->patient_type ?? 'Outpatient',
                (string) ($p->lab_requests_count ?? 0),
                (string) ($p->radiology_requests_count ?? 0),
                (string) ($p->surgery_requests_count ?? 0),
                (string) ($p->diet_requests_count ?? 0),
            ])->all();
            $title = 'Patient Clinical Activity Report (Non-PMS)';
        }

        return [
            'module'      => 'Patient',
            'record_type' => $title,
            'record_ref'  => strtoupper($type),
            'safe_slug'   => strtoupper(str_replace('report_', '', $type)),
            'department'  => 'DTCS Clinical Summary Reports',
            'title'       => $title,
            'reference'   => 'RPT-' . now()->format('Ymd'),
            'metadata'    => ['Reporting Period' => $periodLabel, 'Record Count' => (string) count($rows)],
            'table'       => ['heading' => $title, 'headers' => $headers, 'rows' => $rows],
            'csv_headers' => $headers,
            'csv_rows'    => $rows,
        ];
    }
}
