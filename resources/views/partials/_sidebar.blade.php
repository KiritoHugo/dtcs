{{-- ─── Sidebar Navigation (role-aware) ─── --}}
@php
    $role = auth()->user()?->primaryRole;

    // Is any child route in this module currently active?
    $patientsActive = request()->routeIs('patients.*');
    $labActive      = request()->routeIs('lab.*');
    $radActive      = request()->routeIs('radiology.*');
    $pmsActive      = request()->routeIs('pharmacy.*');
    $sorActive      = request()->routeIs('surgery.*');
    $dnmActive      = request()->routeIs('diet.*') || request()->routeIs('reports.diet.*');
    $reportsActive  = request()->routeIs('reports.*') && !request()->routeIs('reports.diet.*') && !request()->routeIs('reports.surgery.*');
    $adminActive    = request()->routeIs('admin.*');
@endphp


@if($role === 'super_admin')
{{-- ────────────────────────────────────────────────────────────
     DTCS SUPER ADMIN: Centralized System Governance & Monitoring
──────────────────────────────────────────────────────────── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">MAIN</div>
<a href="{{ route('super-admin.dashboard') }}" class="nav-link {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i> Dashboard
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">ACCESS &amp; GOVERNANCE</div>
<a href="{{ route('super-admin.users.index') }}" class="nav-link {{ request()->routeIs('super-admin.users.*') || request()->routeIs('admin.users.*') || request()->routeIs('super-admin.admins.*') ? 'active' : '' }}">
    <i class="bi bi-people"></i> User Management
</a>
<a href="{{ route('admin.roles.index') }}" class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
    <i class="bi bi-shield-lock"></i> Roles &amp; Permissions
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">SYSTEM MONITORING</div>
<a href="{{ route('super-admin.monitoring.subsystems') }}" class="nav-link {{ request()->routeIs('super-admin.monitoring.subsystems*') ? 'active' : '' }}">
    <i class="bi bi-heart-pulse"></i> Subsystem Health Monitoring
</a>
<a href="{{ route('super-admin.monitoring.performance') }}" class="nav-link {{ request()->routeIs('super-admin.monitoring.performance*') ? 'active' : '' }}">
    <i class="bi bi-cpu"></i> System Performance
</a>
<a href="{{ route('super-admin.monitoring.database') }}" class="nav-link {{ request()->routeIs('super-admin.monitoring.database*') ? 'active' : '' }}">
    <i class="bi bi-database-check"></i> Database Monitoring
</a>
<a href="{{ route('super-admin.monitoring.integrations') }}" class="nav-link {{ request()->routeIs('super-admin.monitoring.integrations*') ? 'active' : '' }}">
    <i class="bi bi-plug"></i> Integration Monitoring
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">MONITORING &amp; AUDIT</div>
<a href="{{ route('super-admin.analytics.index') }}" class="nav-link {{ request()->routeIs('super-admin.analytics.*') ? 'active' : '' }}">
    <i class="bi bi-graph-up-arrow"></i> System Analytics
</a>
<a href="{{ route('super-admin.audit-vault.index') }}" class="nav-link {{ request()->routeIs('super-admin.audit-vault.*') ? 'active' : '' }}">
    <i class="bi bi-journal-check"></i> Audit Logs
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">SYSTEM &amp; SECURITY</div>
<a href="{{ route('super-admin.settings.index') }}" class="nav-link {{ request()->routeIs('super-admin.settings.*') ? 'active' : '' }}">
    <i class="bi bi-shield-check"></i> Security Settings
</a>
<a href="{{ route('super-admin.backup.index') }}" class="nav-link {{ request()->routeIs('super-admin.backup.*') ? 'active' : '' }}">
    <i class="bi bi-database-down"></i> Backup &amp; Recovery
</a>
<a href="{{ route('super-admin.system-settings.index') }}" class="nav-link {{ request()->routeIs('super-admin.system-settings.*') ? 'active' : '' }}">
    <i class="bi bi-sliders"></i> System Settings
</a>

@elseif($role === 'admin')
{{-- ────────────────────────────────────────────────────────────
     DTCS ADMIN: Hospital Operations & Administrative Oversight
──────────────────────────────────────────────────────────── --}}
@php
    $adminUser = auth()->user();
    $canApproveSors = $adminUser?->hasPermission('sors.schedules.approve') ?? false;
    $canAccessPricing = $adminUser && (
        $adminUser->hasPermission('lis.pricing.manage')
        || $adminUser->hasPermission('ris.pricing.manage')
        || $adminUser->hasPermission('lis.pricing.view')
        || $adminUser->hasPermission('ris.pricing.view')
    );
    $subsystemOverviewActive = request()->routeIs('lab.*')
        || request()->routeIs('radiology.*')
        || request()->routeIs('pharmacy.*')
        || request()->routeIs('surgery.*')
        || request()->routeIs('diet.*');
    $adminReportsActive = request()->routeIs('reports.*');
@endphp

<div class="sb-nav-label" style="margin-top:.5rem;">MAIN</div>
<a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i> Dashboard
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">HOSPITAL OPERATIONS</div>
<a href="{{ route('admin.operations.index') }}" class="nav-link {{ request()->routeIs('admin.operations.*') ? 'active' : '' }}">
    <i class="bi bi-activity"></i> Operations Monitor
</a>
<a href="{{ route('admin.appointments.index') }}" class="nav-link {{ request()->routeIs('admin.appointments.*') ? 'active' : '' }}">
    <i class="bi bi-calendar-check"></i> Outpatient Appointments
</a>
<a href="{{ route('patients.index') }}" class="nav-link {{ $patientsActive ? 'active' : '' }}">
    <i class="bi bi-folder2-open"></i> Patient Directory
</a>
<a href="{{ route('admin.patients.intake') }}" class="nav-link {{ request()->routeIs('admin.patients.intake*') || request()->routeIs('admin.patients.link-portal') ? 'active' : '' }}">
    <i class="bi bi-person-vcard"></i> Patient Portal Linking
</a>
@if($canApproveSors)
<a href="{{ route('admin.sors-approvals.index') }}" class="nav-link {{ request()->routeIs('admin.sors-approvals.*') ? 'active' : '' }}">
    <i class="bi bi-calendar2-check"></i> SORS Schedule Approvals
</a>
@endif

<div class="sb-nav-label" style="margin-top:.5rem;">PERSONNEL &amp; DEPARTMENTS</div>
<a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
    <i class="bi bi-people"></i> User Accounts Directory
</a>
<a href="{{ route('admin.doctors.index') }}" class="nav-link {{ request()->routeIs('admin.doctors.*') ? 'active' : '' }}">
    <i class="bi bi-person-badge"></i> Doctor Accounts &amp; Provisioning
</a>
<a href="{{ route('admin.staff.index') }}" class="nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
    <i class="bi bi-person-workspace"></i> Staff Accounts
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">CATALOG &amp; CONFIGURATION</div>
@if($canAccessPricing)
<a href="{{ route('admin.pricing.diagnostics.index') }}" class="nav-link {{ request()->routeIs('admin.pricing.*') ? 'active' : '' }}">
    <i class="bi bi-tags"></i> Catalog &amp; Service Pricing
</a>
@endif
<a href="{{ route('admin.hospital-settings.index') }}" class="nav-link {{ request()->routeIs('admin.hospital-settings.*') ? 'active' : '' }}">
    <i class="bi bi-building-gear"></i> Hospital Settings &amp; Financial Rules
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">OVERSIGHT &amp; REPORTS</div>
<button class="nav-link sb-group-toggle {{ $subsystemOverviewActive ? 'active' : '' }}"
        data-bs-toggle="collapse" data-bs-target="#grp-admin-subsystems"
        aria-expanded="{{ $subsystemOverviewActive ? 'true' : 'false' }}" aria-controls="grp-admin-subsystems">
    <i class="bi bi-grid-1x2"></i>
    <span class="sb-group-label">Subsystem Overview</span>
    <i class="bi bi-chevron-down sb-chevron"></i>
</button>
<div class="collapse {{ $subsystemOverviewActive ? 'show' : '' }}" id="grp-admin-subsystems">
    <div class="sb-group-body">
        <a href="{{ route('lab.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('lab.*') ? 'active' : '' }}">
            <i class="bi bi-clipboard2-pulse"></i> Laboratory (LIS)
        </a>
        <a href="{{ route('radiology.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('radiology.*') ? 'active' : '' }}">
            <i class="bi bi-activity"></i> Radiology (RIS)
        </a>
        <a href="{{ route('pharmacy.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('pharmacy.*') ? 'active' : '' }}">
            <i class="bi bi-capsule"></i> Pharmacy (PMS)
        </a>
        <a href="{{ route('surgery.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('surgery.*') ? 'active' : '' }}">
            <i class="bi bi-heart-pulse"></i> Surgery (SORS)
        </a>
        <a href="{{ route('diet.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('diet.*') ? 'active' : '' }}">
            <i class="bi bi-apple"></i> Nutrition (DNMS)
        </a>
    </div>
</div>
<a href="{{ route('reports.index') }}" class="nav-link {{ $adminReportsActive ? 'active' : '' }}">
    <i class="bi bi-bar-chart-line"></i> Reports &amp; Analytics
</a>
<a href="{{ route('admin.audit-logs.index') }}" class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
    <i class="bi bi-journal-text"></i> Operational Audit Logs
</a>
<a href="{{ route('admin.roles.index') }}" class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
    <i class="bi bi-shield-lock"></i> Roles &amp; Permissions
</a>




@elseif($role === 'patient')
{{-- ──────────────────────────────
     PATIENT: Personal Healthcare Portal
────────────────────────────── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">MY HEALTH PORTAL</div>
<a href="{{ route('patient.dashboard') }}" class="nav-link {{ request()->routeIs('patient.dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2 text-success"></i> My Dashboard
</a>
<a href="{{ route('patient.profile') }}" class="nav-link {{ request()->routeIs('patient.profile') ? 'active' : '' }}">
    <i class="bi bi-person-gear"></i> My Profile
</a>
<a href="{{ route('patient.appointments') }}" class="nav-link {{ request()->routeIs('patient.appointments*') ? 'active' : '' }}">
    <i class="bi bi-calendar-check"></i> My Appointments
</a>
<a href="{{ route('patient.results') }}" class="nav-link {{ request()->routeIs('patient.results') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-medical text-success"></i> Diagnostic Results
</a>
<a href="{{ route('patient.prescriptions') }}" class="nav-link {{ request()->routeIs('patient.prescriptions') ? 'active' : '' }}">
    <i class="bi bi-capsule text-warning"></i> My Prescriptions
</a>
<a href="{{ route('patient.treatments') }}" class="nav-link {{ request()->routeIs('patient.treatments') ? 'active' : '' }}">
    <i class="bi bi-heart-pulse text-danger"></i> Treatment Plans
</a>
<a href="{{ route('patient.billing') }}" class="nav-link {{ request()->routeIs('patient.billing') ? 'active' : '' }}">
    <i class="bi bi-receipt text-primary"></i> Bills & Receipts
</a>
<a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
    <i class="bi bi-bell"></i> Notifications
</a>
<a href="{{ route('patient.help') }}" class="nav-link {{ request()->routeIs('patient.help') ? 'active' : '' }}">
    <i class="bi bi-question-circle"></i> Help & Support
</a>

@else
{{-- ──────────────────────────────
     NON-ADMIN: Clinical Services Navigation
────────────────────────────── --}}

@if($role === 'doctor')
<div class="sb-nav-label" style="margin-top:.5rem;">MAIN</div>
<a href="{{ route('doctor.dashboard') }}" class="nav-link {{ request()->routeIs('doctor.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
<a href="{{ route('admin.appointments.index') }}" class="nav-link {{ request()->routeIs('admin.appointments.*') ? 'active' : '' }}"><i class="bi bi-calendar3"></i> Appointments</a>
<a href="{{ route('medisense.index') }}" class="nav-link {{ request()->routeIs('medisense.*') ? 'active' : '' }}"><i class="bi bi-cpu-fill text-success"></i> MediSense AI <span class="sb-badge">AI</span></a>

<div class="sb-nav-label" style="margin-top:.5rem;">DIAGNOSTIC SERVICES</div>

{{-- ── Laboratory (LIS) ── --}}
<button class="nav-link sb-group-toggle {{ $labActive ? 'active' : '' }}"
        data-bs-toggle="collapse" data-bs-target="#grp-lab"
        aria-expanded="{{ $labActive ? 'true' : 'false' }}" aria-controls="grp-lab">
    <i class="bi bi-clipboard2-pulse"></i>
    <span class="sb-group-label">Laboratory <span class="sb-badge">LIS</span></span>
    <i class="bi bi-chevron-down sb-chevron"></i>
</button>
<div class="collapse {{ $labActive ? 'show' : '' }}" id="grp-lab">
    <div class="sb-group-body">
        <a href="{{ route('lab.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('lab.dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i> Overview
        </a>
        <a href="{{ route('lab.requests.index') }}" class="nav-link sb-sub {{ request()->routeIs('lab.requests.*') ? 'active' : '' }}">
            <i class="bi bi-list-task"></i> Lab Requests
        </a>
        <a href="{{ route('lab.results.index') }}" class="nav-link sb-sub {{ request()->routeIs('lab.results.*') ? 'active' : '' }}">
            <i class="bi bi-journal-medical"></i> Lab Results
        </a>
    </div>
</div>

{{-- ── Radiology (RIS) ── --}}
<button class="nav-link sb-group-toggle {{ $radActive ? 'active' : '' }}"
        data-bs-toggle="collapse" data-bs-target="#grp-rad"
        aria-expanded="{{ $radActive ? 'true' : 'false' }}" aria-controls="grp-rad">
    <i class="bi bi-activity"></i>
    <span class="sb-group-label">Radiology <span class="sb-badge">RIS</span></span>
    <i class="bi bi-chevron-down sb-chevron"></i>
</button>
<div class="collapse {{ $radActive ? 'show' : '' }}" id="grp-rad">
    <div class="sb-group-body">
        <a href="{{ route('radiology.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('radiology.dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i> Overview
        </a>
        <a href="{{ route('radiology.requests.index') }}" class="nav-link sb-sub {{ request()->routeIs('radiology.requests.*') ? 'active' : '' }}">
            <i class="bi bi-image"></i> Imaging Requests
        </a>
        <a href="{{ route('radiology.reports.index') }}" class="nav-link sb-sub {{ request()->routeIs('radiology.reports.*') ? 'active' : '' }}">
            <i class="bi bi-file-text"></i> Reports
        </a>
    </div>
</div>

<div class="sb-nav-label" style="margin-top:.5rem;">CLINICAL MODULES</div>

{{-- ── Pharmacy (PMS) — Doctor Clinical Prescriptions Only ── --}}
<button class="nav-link sb-group-toggle {{ $pmsActive ? 'active' : '' }}"
        data-bs-toggle="collapse" data-bs-target="#grp-pms"
        aria-expanded="{{ $pmsActive ? 'true' : 'false' }}" aria-controls="grp-pms">
    <i class="bi bi-capsule"></i>
    <span class="sb-group-label">Pharmacy <span class="sb-badge">PMS</span></span>
    <i class="bi bi-chevron-down sb-chevron"></i>
</button>
<div class="collapse {{ $pmsActive ? 'show' : '' }}" id="grp-pms">
    <div class="sb-group-body">
        <a href="{{ route('pharmacy.dashboard') }}" class="nav-link sb-sub {{ request()->routeIs('pharmacy.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Overview
        </a>
        <a href="{{ route('pharmacy.prescriptions.index') }}" class="nav-link sb-sub {{ request()->routeIs('pharmacy.prescriptions.*') ? 'active' : '' }}">
            <i class="bi bi-prescription2"></i> My Prescriptions
        </a>
    </div>
</div>

{{-- ── Clinical Orders (Doctor-facing requests to SORS & DNMS) ── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">CLINICAL ORDERS</div>
<a href="{{ route('surgery.requests.index') }}" class="nav-link {{ request()->routeIs('surgery.requests.*') ? 'active' : '' }}">
    <i class="bi bi-scissors"></i>
    <span class="sb-group-label">Surgery Requests <span class="sb-badge">SORS</span></span>
</a>
<a href="{{ route('diet.requests.index') }}" class="nav-link {{ request()->routeIs('diet.requests.*') ? 'active' : '' }}">
    <i class="bi bi-apple"></i>
    <span class="sb-group-label">Diet / Nutrition Orders <span class="sb-badge">DNMS</span></span>
</a>

{{-- ── Patients ── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">PATIENTS</div>
<a href="{{ route('patients.index') }}" class="nav-link {{ $patientsActive ? 'active' : '' }}">
    <i class="bi bi-people"></i> Patient Directory
</a>

{{-- ── Doctor Reports Entry Point ── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">REPORTS</div>
<a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') && !request()->routeIs('reports.diet.*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-bar-graph"></i> Clinical Reports
</a>


@elseif($role === 'pharmacist')
{{-- ── Pharmacist Role: Complete PMS & POS Navigation ── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">MAIN</div>
<a href="{{ route('pharmacy.dashboard') }}" class="nav-link {{ request()->routeIs('pharmacy.dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i> Pharmacy Dashboard
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">PHARMACY OPERATIONS</div>
<a href="{{ route('pharmacy.prescriptions.index') }}" class="nav-link {{ request()->routeIs('pharmacy.prescriptions.*') || request()->routeIs('pharmacy.dispensing.*') ? 'active' : '' }}">
    <i class="bi bi-prescription2"></i> Prescription Management
</a>
<a href="{{ route('pharmacy.pos.index') }}" class="nav-link {{ request()->routeIs('pharmacy.pos.*') ? 'active' : '' }}">
    <i class="bi bi-calculator"></i> Point of Sale
</a>

@php
    $pmsProductsPricingActive = request()->routeIs('pharmacy.products.*') || request()->routeIs('pharmacy.pricing.*');
    $pmsStockMgmtActive = request()->routeIs('pharmacy.inventory.items*')
        || request()->routeIs('pharmacy.medicines.*');
    $pmsSupplyReqActive = request()->routeIs('pharmacy.orders.*')
        || request()->routeIs('pharmacy.supply-requests.*')
        || request()->routeIs('pharmacy.inventory.replenishment.*');
@endphp

<div class="sb-nav-label" style="margin-top:.5rem;">INVENTORY</div>

{{-- A. Products & Pricing (Unified Single-Page Workspace: Catalog + Pricing) --}}
<a href="{{ route('pharmacy.products.index') }}" class="nav-link {{ $pmsProductsPricingActive ? 'active' : '' }}">
    <i class="bi bi-tags"></i> Products &amp; Pricing
</a>

{{-- B. Stock Monitoring --}}
<a href="{{ route('pharmacy.inventory.items') }}" class="nav-link {{ $pmsStockMgmtActive ? 'active' : '' }}">
    <i class="bi bi-box-seam"></i> Stock Monitoring
</a>

{{-- C. Supply Requests (Unified Single-Page Workspace: Create + Tracking + Receive Deliveries) --}}
<a href="{{ route('pharmacy.orders.index') }}" class="nav-link {{ $pmsSupplyReqActive ? 'active' : '' }}">
    <i class="bi bi-send-check"></i> Supply Requests
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">SALES & TRANSACTIONS</div>
<a href="{{ route('pharmacy.sales.index') }}" class="nav-link {{ request()->routeIs('pharmacy.sales.*') ? 'active' : '' }}">
    <i class="bi bi-receipt-cutoff"></i> Sales Records
</a>
<a href="{{ route('pharmacy.transactions.outpatient') }}" class="nav-link {{ request()->routeIs('pharmacy.transactions.outpatient*') ? 'active' : '' }}">
    <i class="bi bi-bag-check"></i> Outpatient Transactions
</a>
<a href="{{ route('pharmacy.transactions.inpatient') }}" class="nav-link {{ request()->routeIs('pharmacy.transactions.inpatient*') ? 'active' : '' }}">
    <i class="bi bi-hospital"></i> Inpatient Transactions
</a>
<a href="{{ route('pharmacy.discounts.index') }}" class="nav-link {{ request()->routeIs('pharmacy.discounts.*') ? 'active' : '' }}">
    <i class="bi bi-percent"></i> Discounts & Adjustments
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">REPORTS</div>
<a href="{{ route('reports.pharmacy.activity') }}" class="nav-link {{ request()->routeIs('reports.pharmacy.*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-bar-graph"></i> Pharmacy Reports
</a>

@elseif(in_array($role, ['or-coordinator', 'or-staff']))
{{-- ── Staff – SORS: Dedicated Surgery / Operating Room Navigation ── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">SURGERY / OPERATING ROOM</div>
<a href="{{ route('surgery.dashboard') }}" class="nav-link {{ request()->routeIs('surgery.dashboard') ? 'active' : '' }}">
    <i class="bi bi-grid-1x2"></i> Overview
</a>
<a href="{{ route('surgery.requests.index') }}" class="nav-link {{ request()->routeIs('surgery.requests.*') ? 'active' : '' }}">
    <i class="bi bi-scissors"></i> Surgery Requests
</a>
<a href="{{ route('surgery.schedules.index') }}" class="nav-link {{ request()->routeIs('surgery.schedules.*') ? 'active' : '' }}">
    <i class="bi bi-calendar3"></i> OR Schedules
</a>
<a href="{{ route('surgery.calendar') }}" class="nav-link {{ request()->routeIs('surgery.calendar') ? 'active' : '' }}">
    <i class="bi bi-calendar-week"></i> Surgery Calendar
</a>
@if($role === 'or-coordinator')
<div class="sb-nav-label" style="margin-top:.5rem;">REPORTS</div>
<a href="{{ route('reports.surgery.activity') }}" class="nav-link {{ request()->routeIs('reports.surgery.*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-bar-graph"></i> Surgery Reports
</a>
@endif

@elseif($role === 'dietitian')
{{-- ── Dietitian: Clinical Nutrition Assessment, Diet Planning & Dietary Coordination ── --}}
<div class="sb-nav-label" style="margin-top:.5rem;">MAIN</div>
<a href="{{ route('diet.dashboard') }}" class="nav-link {{ request()->routeIs('diet.dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i> Overview
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">DIET &amp; NUTRITION (DNMS)</div>
<a href="{{ route('diet.requests.index') }}" class="nav-link {{ request()->routeIs('diet.requests.*') ? 'active' : '' }}">
    <i class="bi bi-clipboard2-pulse"></i> Diet Orders
</a>
<a href="{{ route('diet.plans.index') }}" class="nav-link {{ request()->routeIs('diet.plans.*') ? 'active' : '' }}">
    <i class="bi bi-journal-medical"></i> Diet Plans &amp; Meals
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">REPORTS</div>
<a href="{{ route('reports.diet.activity') }}" class="nav-link {{ request()->routeIs('reports.diet.*') ? 'active' : '' }}">
    <i class="bi bi-bar-chart"></i> Nutrition Reports
</a>

@else
{{-- ── Single-Department Clinical Roles: Flat Direct Navigation ── --}}
@if($role === 'radiology')
@php
    $risUser = auth()->user();
    $isRisDashboardActive = request()->routeIs('radiology.dashboard') || request()->routeIs('dashboard');
    $isRisWorklistActive  = (request()->routeIs('radiology.requests.index') && request('view') === 'tracking')
        || (request()->routeIs('radiology.requests.show') && request('from') === 'worklist');
    $isRisRequestsActive  = request()->routeIs('radiology.requests.*') && ! $isRisWorklistActive;
@endphp
<div class="sb-nav-label" style="margin-top:.5rem;">DASHBOARD</div>
<a href="{{ route('dashboard') }}" class="nav-link {{ $isRisDashboardActive ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i> Dashboard
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">DIAGNOSTIC SERVICES</div>
@if($risUser?->hasPermission('ris.requests.view'))
<a href="{{ route('radiology.requests.index') }}" class="nav-link {{ $isRisRequestsActive ? 'active' : '' }}">
    <i class="bi bi-list-task"></i> Radiology Requests
</a>
@endif
@if($risUser?->hasPermission('ris.procedures.manage') || $risUser?->hasPermission('ris.requests.view'))
<a href="{{ route('radiology.requests.index', ['view' => 'tracking']) }}" class="nav-link {{ $isRisWorklistActive ? 'active' : '' }}">
    <i class="bi bi-clipboard2-pulse"></i> Examination Worklist
</a>
@endif
@if($risUser?->hasPermission('diagnostics.results.view') || $risUser?->hasPermission('ris.reports.review') || $risUser?->hasPermission('ris.reports.prepare'))
<a href="{{ route('radiology.results.index') }}" class="nav-link {{ request()->routeIs('radiology.results.*') ? 'active' : '' }}">
    <i class="bi bi-journal-medical"></i> Radiology Results
</a>
@endif
@if($risUser?->hasPermission('ris.reports.review') || $risUser?->hasPermission('ris.reports.prepare') || $risUser?->hasPermission('ris.reports.print'))
<a href="{{ route('radiology.reports.index') }}" class="nav-link {{ request()->routeIs('radiology.reports.*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-medical"></i> Radiology Reports
</a>
@endif

@if($risUser?->hasPermission('ris.catalog.view'))
<div class="sb-nav-label" style="margin-top:.5rem;">RADIOLOGY MANAGEMENT</div>
<a href="{{ route('radiology.catalog.index') }}" class="nav-link {{ request()->routeIs('radiology.catalog.*') ? 'active' : '' }}">
    <i class="bi bi-book-half"></i> Radiology Service Catalog
</a>
@endif

@if($risUser?->hasPermission('ris.analytics.view'))
<div class="sb-nav-label" style="margin-top:.5rem;">ANALYTICS</div>
<a href="{{ route('reports.radiology.activity') }}" class="nav-link {{ request()->routeIs('reports.radiology.*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-bar-graph"></i> RIS Analytics &amp; Reports
</a>
@endif

@else
<div class="sb-nav-label" style="margin-top:.5rem;">MAIN</div>
<a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('*.dashboard') && !request()->routeIs('admin.dashboard') ? 'active' : '' }}">
    <i class="bi bi-speedometer2"></i> Dashboard
</a>

@if($role === 'med-tech')
<div class="sb-nav-label" style="margin-top:.5rem;">DIAGNOSTIC SERVICES</div>
{{-- ── Laboratory (LIS) — Diagnostic Services ── --}}
<a href="{{ route('lab.requests.index') }}" class="nav-link {{ request()->routeIs('lab.requests.*') ? 'active' : '' }}">
    <i class="bi bi-list-task"></i> Lab Requests
</a>
<a href="{{ route('lab.results.index') }}" class="nav-link {{ request()->routeIs('lab.results.*') ? 'active' : '' }}">
    <i class="bi bi-journal-medical"></i> Lab Results
</a>
<a href="{{ route('lab.alerts.index') }}" class="nav-link {{ request()->routeIs('lab.alerts.*') ? 'active' : '' }}">
    <i class="bi bi-exclamation-octagon"></i> Critical Alerts
</a>
<a href="{{ route('reports.laboratory.activity') }}" class="nav-link {{ request()->routeIs('reports.laboratory.*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-bar-graph"></i> Laboratory Reports
</a>

<div class="sb-nav-label" style="margin-top:.5rem;">LABORATORY MANAGEMENT</div>
<a href="{{ route('lab.catalog.index') }}" class="nav-link {{ request()->routeIs('lab.catalog.*') ? 'active' : '' }}">
    <i class="bi bi-book-half"></i> Test Catalog &amp; Reference Ranges
</a>
<a href="{{ route('lab.resources.index') }}" class="nav-link {{ request()->routeIs('lab.resources.*') ? 'active' : '' }}">
    <i class="bi bi-box-seam"></i> Lab Resource Monitoring
</a>
@endif
@endif

@endif
@endif




{{-- ── Dropdown styles (scoped to sidebar, admin only) ── --}}
@once
<style>
    #sidebar .nav-link {
        border-left: none !important;
        margin: 2px 12px;
        border-radius: 6px;
        padding: 0.55rem 0.85rem;
        color: var(--sidebar-text-soft);
        font-family: var(--font-body);
        font-size: .84rem;
        font-weight: 400;
        display: flex;
        align-items: center;
        gap: .65rem;
        text-decoration: none;
        transition: none;
    }

    #sidebar .nav-link i:first-child,
    #sidebar .sb-group-toggle i:first-child,
    #sidebar .nav-link.sb-sub i:first-child {
        width: 20px !important;
        text-align: center !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 1rem;
        opacity: .75;
        flex-shrink: 0 !important;
        transition: none;
    }

    #sidebar .nav-link:hover {
        background: var(--sidebar-hover-bg) !important;
        color: var(--sidebar-hover-text) !important;
    }
    #sidebar .nav-link:hover i:first-child {
        opacity: 1;
    }

    #sidebar .nav-link.active {
        background: var(--sidebar-active-bg) !important;
        color: var(--sidebar-active-text) !important;
        font-weight: 600;
    }
    #sidebar .nav-link.active i:first-child {
        opacity: 1;
        color: var(--sidebar-active-text);
    }

    /* ── Group toggle button ── */
    .sb-group-toggle {
        background: none;
        border: none !important;
        display: flex;
        align-items: center;
        gap: .65rem;
        width: calc(100% - 24px) !important;
        margin: 2px 12px;
        border-radius: 6px;
        text-align: left;
        font-family: var(--font-body);
        font-size: .84rem;
        font-weight: 400;
        color: var(--sidebar-text-soft);
        padding: 0.55rem 0.85rem;
        cursor: pointer;
        text-transform: none;
        transition: none;
    }
    
    .sb-group-toggle:hover {
        background: var(--sidebar-hover-bg) !important;
        color: var(--sidebar-hover-text) !important;
    }
    .sb-group-toggle:hover i:first-child {
        opacity: 1;
    }

    .sb-group-toggle.active {
        background: var(--sidebar-active-bg) !important;
        color: var(--sidebar-active-text) !important;
        font-weight: 600;
    }
    .sb-group-toggle.active i:first-child {
        opacity: 1;
        color: var(--signal);
    }

    /* Label text + module badge */
    .sb-group-label {
        flex: 1;
        display: flex;
        align-items: center;
        gap: .4rem;
    }
    .sb-badge {
        font-family: var(--font-mono);
        font-size: .52rem;
        font-weight: 650;
        letter-spacing: .06em;
        background: rgba(20,199,154,.12);
        color: var(--signal);
        border: 1px solid rgba(20,199,154,0.25);
        border-radius: .25rem;
        padding: .06rem .28rem;
        line-height: 1.4;
        transition: none;
    }
    .sb-group-toggle.active .sb-badge,
    .sb-group-toggle:hover .sb-badge {
        background: rgba(20,199,154,.2);
    }

    /* Rotating chevron */
    .sb-chevron {
        font-size: .65rem;
        color: var(--sidebar-text-soft);
        flex-shrink: 0;
        transition: none;
    }
    .sb-group-toggle[aria-expanded="true"] .sb-chevron {
        transform: rotate(-180deg);
        color: var(--signal);
    }
    @media (prefers-reduced-motion: reduce) {
        .sb-chevron { transition: none; }
    }

    /* Sub-items list body */
    .sb-group-body {
        border-left: 1px solid var(--sidebar-border);
        margin-left: 1.85rem;
        padding-left: 0.1rem;
        margin-top: 1px;
        margin-bottom: 3px;
    }
    .nav-link.sb-sub {
        font-size: .81rem !important;
        padding: .4rem 0.85rem !important;
        color: var(--sidebar-text-soft) !important;
        margin: 1px 12px 1px 4px !important;
        border-radius: 5px !important;
    }
    .nav-link.sb-sub i {
        font-size: .82rem !important;
        opacity: .55;
    }
    .nav-link.sb-sub:hover {
        background: var(--sidebar-hover-bg) !important;
        color: var(--sidebar-hover-text) !important;
    }
    .nav-link.sb-sub:hover i { opacity: .85; }
    .nav-link.sb-sub.active {
        background: var(--sidebar-active-bg) !important;
        color: var(--sidebar-active-text) !important;
        font-weight: 500 !important;
    }
    .nav-link.sb-sub.active i { opacity: 1; }
</style>
@endonce
