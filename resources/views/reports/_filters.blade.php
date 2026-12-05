{{-- ── Report Filters Partial ── --}}
<form method="GET" action="{{ url()->current() }}" class="card mb-4 print-hide" id="reportFilters">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            {{-- Date From --}}
            <div class="col-md-3 col-sm-6">
                <label class="form-label fw-semibold small mb-1">Date From</label>
                <input type="date" name="date_from" class="form-control form-control-sm"
                       value="{{ request('date_from', $from->format('Y-m-d')) }}">
            </div>
            {{-- Date To --}}
            <div class="col-md-3 col-sm-6">
                <label class="form-label fw-semibold small mb-1">Date To</label>
                <input type="date" name="date_to" class="form-control form-control-sm"
                       value="{{ request('date_to', $to->format('Y-m-d')) }}">
            </div>
            {{-- Status (optional) --}}
            @if(!empty($statuses))
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-semibold small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            {{-- Doctor (optional) --}}
            @if(!empty($doctors))
            <div class="col-md-2 col-sm-6">
                <label class="form-label fw-semibold small mb-1">Doctor</label>
                <select name="doctor_id" class="form-select form-select-sm">
                    <option value="">All Doctors</option>
                    @foreach($doctors as $d)
                        <option value="{{ $d->id }}" {{ request('doctor_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            {{-- Extra Filters Slot --}}
            @if(!empty($extraFilters))
                {!! $extraFilters !!}
            @endif
            {{-- Submit & Report-Level Kebab Menu --}}
            @php
                $currentReportRoute = request()->route()?->getName() ?? '';
                $secureReportMap = [
                    'reports.laboratory.activity'       => ['type' => 'report_lab_activity', 'label' => 'Laboratory Activity Report'],
                    'reports.laboratory.volume'         => ['type' => 'report_lab_volume', 'label' => 'Laboratory Test Volume Report'],
                    'reports.laboratory.completed'      => ['type' => 'report_lab_completed', 'label' => 'Completed Laboratory Tests Report'],
                    'reports.laboratory.pending'        => ['type' => 'report_lab_pending', 'label' => 'Pending Laboratory Tests Report'],
                    'reports.radiology.activity'        => ['type' => 'report_radiology_activity', 'label' => 'Radiology Activity Report'],
                    'reports.radiology.volume'          => ['type' => 'report_radiology_volume', 'label' => 'Radiology Volume Report'],
                    'reports.radiology.completed'       => ['type' => 'report_radiology_completed', 'label' => 'Completed Radiology Exams Report'],
                    'reports.radiology.pending'         => ['type' => 'report_radiology_pending', 'label' => 'Pending Radiology Exams Report'],
                    'reports.surgery.activity'          => ['type' => 'report_surgery_activity', 'label' => 'Surgery Activity Report'],
                    'reports.surgery.completed'         => ['type' => 'report_surgery_completed', 'label' => 'Completed Surgeries Report'],
                    'reports.surgery.cancelled'         => ['type' => 'report_surgery_cancelled', 'label' => 'Cancelled Surgeries Report'],
                    'reports.surgery.or-utilization'    => ['type' => 'report_surgery_or_utilization', 'label' => 'Operating Room Utilization Report'],
                    'reports.diet.activity'             => ['type' => 'report_diet_activity', 'label' => 'Diet & Nutrition Activity Report'],
                    'reports.diet.active'               => ['type' => 'report_diet_active', 'label' => 'Active Diet Plans Report'],
                    'reports.diet.completed'            => ['type' => 'report_diet_completed', 'label' => 'Completed Diet Plans Report'],
                    'reports.clinical.patient-activity' => ['type' => 'report_clinical_patient_activity', 'label' => 'Patient Clinical Activity Report'],
                    'reports.clinical.doctor-activity'  => ['type' => 'report_clinical_doctor_activity', 'label' => 'Doctor Activity Summary Report'],
                    'reports.clinical.services-summary' => ['type' => 'report_clinical_services_summary', 'label' => 'Clinical Services Executive Summary'],
                ];
                $secureReportCfg = (!request()->routeIs('reports.pharmacy.*') && isset($secureReportMap[$currentReportRoute]))
                    ? $secureReportMap[$currentReportRoute]
                    : null;
            @endphp
            <div class="col-md-2 col-sm-6 d-flex align-items-center gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Generate Report
                </button>
                @if($secureReportCfg)
                    @include('partials._secure_export_actions', [
                        'resourceType' => $secureReportCfg['type'],
                        'label'        => $secureReportCfg['label'],
                        'menuLabel'    => 'Report Actions',
                        'filters'      => array_filter([
                            'date_from'    => request('date_from', $from->format('Y-m-d')),
                            'date_to'      => request('date_to', $to->format('Y-m-d')),
                            'status'       => request('status'),
                            'doctor_id'    => request('doctor_id'),
                            'dietitian_id' => request('dietitian_id'),
                        ], fn ($v) => $v !== null && $v !== ''),
                    ])
                @endif
            </div>
        </div>
    </div>
</form>
