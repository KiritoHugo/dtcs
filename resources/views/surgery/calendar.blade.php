@extends('layouts.app')
@section('title', 'Surgery Calendar')
@section('page-title', 'Operating Room Surgery Calendar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('surgery.dashboard') }}">Surgery (SORS)</a></li>
    <li class="breadcrumb-item active">Calendar</li>
@endsection

@section('content')
@php
    $emergencies = $upcomingSchedules->filter(fn($s) => ($s->surgeryRequest->urgency ?? 'Elective') === 'Emergency');
    $urgents     = $upcomingSchedules->filter(fn($s) => ($s->surgeryRequest->urgency ?? 'Elective') === 'Urgent');
    $electives   = $upcomingSchedules->filter(fn($s) => ($s->surgeryRequest->urgency ?? 'Elective') === 'Elective');
    $todayList   = $todaySchedules ?? $upcomingSchedules->filter(fn($s) => $s->scheduled_at && $s->scheduled_at->isToday());
@endphp

<div class="sors-cal-shell">
    {{-- ── Row 1: Top Page Header (Icon + Title Left, Pill Actions Right) ── --}}
    <div class="sors-cal-topbar">
        <div class="sors-cal-title-wrap">
            <span class="sors-cal-title-icon" aria-hidden="true">
                <i class="bi bi-calendar2-week"></i>
            </span>
            <div>
                <h1 class="sors-cal-title mb-0">Operating Room Surgery Calendar</h1>
            </div>
        </div>

        <div class="sors-cal-top-actions">
            <button type="button"
                    class="btn sors-pill-btn d-lg-none"
                    data-bs-toggle="collapse"
                    data-bs-target="#sidebarPanelCollapse"
                    aria-expanded="false"
                    aria-controls="sidebarPanelCollapse">
                <i class="bi bi-layout-sidebar-inset"></i>
                <span>Agenda</span>
            </button>

            @if(auth()->user()->hasRole('or-coordinator'))
                <a href="{{ route('surgery.schedules.create') }}" class="btn sors-pill-btn sors-pill-btn-schedule">
                    <i class="bi bi-calendar-plus"></i>
                    <span>Schedule</span>
                </a>
            @endif

            <button type="button" class="btn sors-pill-btn" id="btnPrintSchedule" onclick="window.print()" title="Print Surgery Schedule">
                <i class="bi bi-printer"></i>
                <span>Print</span>
            </button>
        </div>
    </div>

    {{-- ── Row 2: Full-Width Search & Segmented View Switcher Toolbar ── --}}
    <div class="sors-cal-card sors-cal-toolbar-card mb-3">
        <div class="sors-cal-toolbar-inner">
            <div class="sors-cal-search-wrap">
                <i class="bi bi-search sors-cal-search-icon"></i>
                <input type="search"
                       id="filterSearch"
                       class="sors-cal-search-input"
                       placeholder="Search date, surgery, patient..."
                       aria-label="Search date, surgery, patient"
                       autocomplete="off">
                <div id="calendarSearchDropdown" class="sors-search-dropdown d-none"></div>
            </div>

            <div class="sors-view-segmented" role="group" aria-label="Calendar view mode">
                <button type="button" class="sors-seg-btn calendar-view-btn" data-view="timeGridDay" id="btnViewDay">Day</button>
                <button type="button" class="sors-seg-btn calendar-view-btn active" data-view="timeGridWeek" id="btnViewWeek">Week</button>
                <button type="button" class="sors-seg-btn calendar-view-btn" data-view="dayGridMonth" id="btnViewMonth">Month</button>
                <button type="button" class="sors-seg-btn calendar-view-btn" data-view="multiMonthYear" id="btnViewYear">Year</button>
            </div>
        </div>
    </div>

    {{-- ── Row 3: Dual-Panel Main Layout ── --}}
    <div class="row g-3 align-items-start">
        {{-- Left Sidebar Column --}}
        <div class="col-lg-4 col-xl-3 collapse d-lg-block" id="sidebarPanelCollapse">
            {{-- 1. Mini Month Calendar Card --}}
            <div class="sors-cal-card sors-mini-card mb-3">
                <div class="sors-mini-header">
                    <div class="sors-mini-title" id="miniMonthTitle">
                        <i class="bi bi-calendar3 text-primary"></i>
                        <span id="miniMonthYearText">{{ now()->format('F Y') }}</span>
                    </div>
                    <div class="sors-mini-nav">
                        <button type="button" class="sors-circle-nav-btn" id="miniPrevMonth" aria-label="Previous month">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" class="sors-circle-nav-btn" id="miniNextMonth" aria-label="Next month">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
                <div class="sors-mini-body">
                    <div class="mini-calendar-grid header-grid">
                        <div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div>
                    </div>
                    <div class="mini-calendar-grid body-grid" id="miniCalendarGrid">
                        {{-- Populated via JS --}}
                    </div>
                </div>
            </div>

            {{-- 2. Emergency Surgeries (Soft Rose Card) --}}
            <div class="sors-urgency-card sors-urgency-emergency mb-3">
                <div class="sors-urgency-head">
                    <span class="sors-urgency-title text-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>Emergency Surgeries</span>
                    </span>
                    <span class="sors-urgency-pill sors-pill-rose">{{ $emergencies->count() }} Active</span>
                </div>
                <div class="sors-urgency-body" id="upcomingEmergencyAgendaList">
                    @forelse($emergencies as $sched)
                        <div class="sors-mini-agenda-item agenda-item-card"
                             data-schedule-id="{{ $sched->id }}"
                             data-procedure="{{ $sched->surgeryRequest->procedure_name ?? '' }}"
                             data-patient="{{ $sched->surgeryRequest->patient->full_name ?? '' }}"
                             data-request-no="{{ $sched->surgeryRequest->request_no ?? '' }}">
                            <div class="sors-mini-agenda-main">
                                <div class="sors-mini-agenda-time">
                                    {{ $sched->scheduled_at->format('M d') }} &bull; {{ $sched->scheduled_at->format('g:i A') }}
                                </div>
                                <div class="sors-mini-agenda-proc">{{ $sched->surgeryRequest->procedure_name ?? 'Surgical Procedure' }}</div>
                                <div class="sors-mini-agenda-pt">{{ $sched->surgeryRequest->patient->full_name ?? 'Patient' }}</div>
                            </div>
                            <span class="sors-or-chip sors-or-chip-rose">{{ $sched->operatingRoom->name ?? 'OR' }}</span>
                        </div>
                    @empty
                        <div class="sors-urgency-empty">No emergency surgeries.</div>
                    @endforelse
                </div>
            </div>

            {{-- 3. Urgent Surgeries (Soft Mint Card) --}}
            <div class="sors-urgency-card sors-urgency-urgent mb-3">
                <div class="sors-urgency-head">
                    <span class="sors-urgency-title sors-text-mint">
                        <i class="bi bi-clock-fill"></i>
                        <span>Urgent Surgeries</span>
                    </span>
                    <span class="sors-urgency-pill sors-pill-mint">{{ $urgents->count() }} Urgent</span>
                </div>
                <div class="sors-urgency-body" id="upcomingUrgentAgendaList">
                    @forelse($urgents as $sched)
                        <div class="sors-mini-agenda-item agenda-item-card"
                             data-schedule-id="{{ $sched->id }}"
                             data-procedure="{{ $sched->surgeryRequest->procedure_name ?? '' }}"
                             data-patient="{{ $sched->surgeryRequest->patient->full_name ?? '' }}"
                             data-request-no="{{ $sched->surgeryRequest->request_no ?? '' }}">
                            <div class="sors-mini-agenda-main">
                                <div class="sors-mini-agenda-time">
                                    {{ $sched->scheduled_at->format('M d') }} &bull; {{ $sched->scheduled_at->format('g:i A') }}
                                </div>
                                <div class="sors-mini-agenda-proc">{{ $sched->surgeryRequest->procedure_name ?? 'Surgical Procedure' }}</div>
                                <div class="sors-mini-agenda-pt">{{ $sched->surgeryRequest->patient->full_name ?? 'Patient' }}</div>
                            </div>
                            <span class="sors-or-chip sors-or-chip-mint">{{ $sched->operatingRoom->name ?? 'OR' }}</span>
                        </div>
                    @empty
                        <div class="sors-urgency-empty">No urgent surgeries.</div>
                    @endforelse
                </div>
            </div>

            {{-- 4. Elective Surgeries (Soft Ice-Blue Collapsible Card) --}}
            <div class="sors-urgency-card sors-urgency-elective mb-3">
                <button type="button"
                        class="sors-urgency-head sors-urgency-toggle w-100 border-0 bg-transparent text-start"
                        data-bs-toggle="collapse"
                        data-bs-target="#electiveListCollapse"
                        aria-expanded="false"
                        aria-controls="electiveListCollapse">
                    <span class="sors-urgency-title sors-text-royal">
                        <i class="bi bi-patch-check-fill"></i>
                        <span>Elective Surgeries</span>
                    </span>
                    <span class="d-inline-flex align-items-center gap-1.5">
                        <span class="sors-urgency-pill sors-pill-blue">{{ $electives->count() }} Elective</span>
                        <i class="bi bi-chevron-right sors-elective-chevron text-primary"></i>
                    </span>
                </button>
                <div class="collapse" id="electiveListCollapse">
                    <div class="sors-urgency-body pt-1" id="upcomingElectiveAgendaList">
                        @forelse($electives as $sched)
                            <div class="sors-mini-agenda-item agenda-item-card"
                                 data-schedule-id="{{ $sched->id }}"
                                 data-procedure="{{ $sched->surgeryRequest->procedure_name ?? '' }}"
                                 data-patient="{{ $sched->surgeryRequest->patient->full_name ?? '' }}"
                                 data-request-no="{{ $sched->surgeryRequest->request_no ?? '' }}">
                                <div class="sors-mini-agenda-main">
                                    <div class="sors-mini-agenda-time">
                                        {{ $sched->scheduled_at->format('M d') }} &bull; {{ $sched->scheduled_at->format('g:i A') }}
                                    </div>
                                    <div class="sors-mini-agenda-proc">{{ $sched->surgeryRequest->procedure_name ?? 'Surgical Procedure' }}</div>
                                    <div class="sors-mini-agenda-pt">{{ $sched->surgeryRequest->patient->full_name ?? 'Patient' }}</div>
                                </div>
                                <span class="sors-or-chip sors-or-chip-blue">{{ $sched->operatingRoom->name ?? 'OR' }}</span>
                            </div>
                        @empty
                            <div class="sors-urgency-empty">No elective surgeries.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- 5. Today's Surgeries Card --}}
            <div class="sors-cal-card sors-today-card">
                <div class="sors-today-head">
                    <i class="bi bi-calendar2-check text-primary"></i>
                    <span>Today's Surgeries</span>
                </div>
                <div class="sors-today-list" id="todaySurgeriesList">
                    @forelse($todayList as $sched)
                        <div class="sors-today-item agenda-item-card"
                             data-schedule-id="{{ $sched->id }}"
                             data-procedure="{{ $sched->surgeryRequest->procedure_name ?? '' }}"
                             data-patient="{{ $sched->surgeryRequest->patient->full_name ?? '' }}"
                             data-request-no="{{ $sched->surgeryRequest->request_no ?? '' }}">
                            <div class="sors-today-item-left">
                                <div class="sors-today-time">
                                    {{ $sched->scheduled_at->format('M d') }} &bull; {{ $sched->scheduled_at->format('g:i A') }}
                                </div>
                                <div class="sors-today-proc">{{ $sched->surgeryRequest->procedure_name ?? 'Surgical Procedure' }}</div>
                            </div>
                            <span class="sors-or-chip sors-or-chip-blue">{{ $sched->operatingRoom->name ?? 'OR' }}</span>
                        </div>
                    @empty
                        <div class="sors-urgency-empty py-3">No surgeries scheduled for today.</div>
                    @endforelse
                </div>
                <div class="sors-today-footer">
                    <a href="{{ route('surgery.schedules.index') }}" class="sors-view-all-link">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Right Main Calendar Viewport Card --}}
        <div class="col-lg-8 col-xl-9">
            <div class="sors-cal-card sors-main-cal-card">
                {{-- Filter Dropdowns (Left) + Date Range Navigation (Right) --}}
                <div class="sors-main-cal-header">
                    <div class="sors-filter-pills">
                        <select id="filterRoom" class="form-select form-select-sm sors-filter-select" aria-label="Filter by Operating Room">
                            <option value="">All ORs</option>
                            @foreach($operatingRooms as $room)
                                <option value="{{ $room->name }}">{{ $room->name }}</option>
                            @endforeach
                        </select>

                        <select id="filterStatus" class="form-select form-select-sm sors-filter-select" aria-label="Filter by Status">
                            <option value="">All Statuses</option>
                            @foreach(['Scheduled', 'Delayed', 'In Progress', 'Completed', 'Postponed'] as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
                            @endforeach
                        </select>

                        <select id="filterAnesthesia" class="form-select form-select-sm sors-filter-select" aria-label="Filter by Anesthesia">
                            <option value="">All Anesthesia</option>
                            @foreach(($anesthesiaTypes ?? \App\Models\SurgeryRequest::ANESTHESIA_TYPES) as $anes)
                                <option value="{{ $anes }}">{{ $anes }}</option>
                            @endforeach
                        </select>

                        <select id="filterApproval" class="form-select form-select-sm sors-filter-select" aria-label="Filter by Admin Approval">
                            <option value="">All Approvals</option>
                            @foreach(\App\Models\SurgerySchedule::APPROVAL_STATUSES as $ast)
                                <option value="{{ $ast }}">{{ $ast }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sors-date-nav">
                        <button type="button" class="sors-nav-chevron" id="btnPrev" aria-label="Previous period" title="Previous">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" class="sors-date-pill" id="btnToday" title="Jump to Today">
                            <i class="bi bi-calendar4-event text-primary"></i>
                            <span id="calendarTitle">Loading Date...</span>
                        </button>
                        <button type="button" class="sors-nav-chevron" id="btnNext" aria-label="Next period" title="Next">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>

                {{-- FullCalendar Viewport --}}
                <div id="calendarWrapper" class="sors-fc-wrapper">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="sors-cal-footer-note">
        Hospital Information Management System &bull; Surgery &amp; Operating Room Scheduler
    </div>
</div>

{{-- Event Details Modal --}}
<div class="modal fade" id="eventDetailsModal" tabindex="-1" aria-labelledby="eventDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm-fullscreen">
        <div class="modal-content sors-modal-content">
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="eventDetailsModalLabel" style="font-size: 0.98rem;">
                    <i class="bi bi-activity text-primary"></i>Surgery Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 0.75rem;"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="sors-modal-label">Procedure</div>
                        <h5 class="fw-bold mb-0 text-primary" id="modalProcedure" style="font-size: 1.12rem; line-height: 1.35;"></h5>
                    </div>

                    <div class="row g-3 pt-1">
                        <div class="col-6">
                            <div class="sors-modal-label">Patient</div>
                            <div class="fw-semibold" id="modalPatient" style="font-size: 0.88rem;"></div>
                        </div>
                        <div class="col-6">
                            <div class="sors-modal-label">Operating Room</div>
                            <div class="fw-semibold text-primary d-flex align-items-center gap-1" style="font-size: 0.88rem;">
                                <i class="bi bi-door-open"></i>
                                <span id="modalOR"></span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 border-top pt-3">
                        <div class="col-6">
                            <div class="sors-modal-label">Date &amp; Time</div>
                            <div class="fw-semibold" id="modalScheduleTime" style="font-size: 0.85rem;"></div>
                        </div>
                        <div class="col-6">
                            <div class="sors-modal-label">Duration &amp; Anesthesia</div>
                            <div style="font-size: 0.85rem;">
                                <span class="fw-semibold" id="modalDuration"></span> mins
                                <span class="text-muted"> &bull; </span>
                                <span id="modalAnesthesia" class="text-muted"></span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 border-top pt-3">
                        <div class="col-6">
                            <div class="sors-modal-label">Surgeon</div>
                            <div class="fw-semibold" id="modalSurgeon" style="font-size: 0.85rem;"></div>
                        </div>
                        <div class="col-6">
                            <div class="sors-modal-label">Requested By</div>
                            <div id="modalRequestedBy" style="font-size: 0.85rem;"></div>
                        </div>
                    </div>

                    <div class="border-top pt-3 mt-1 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap gap-3">
                            <div>
                                <div class="sors-modal-label">Status</div>
                                <span class="badge" id="modalStatus" style="font-size: 0.74rem; padding: 0.4em 0.8em;"></span>
                            </div>
                            <div>
                                <div class="sors-modal-label">Admin Approval</div>
                                <span class="badge" id="modalApprovalStatus" style="font-size: 0.74rem; padding: 0.4em 0.8em;"></span>
                            </div>
                        </div>
                        <a id="modalViewScheduleLink" href="#" class="btn btn-sm btn-primary px-3 fw-semibold d-inline-flex align-items-center gap-1.5" style="border-radius: 0.55rem; background: #1D63ED; border-color: #1D63ED;">
                            <i class="bi bi-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════
       SORS CLINICAL CALENDAR THEME (Matches Clean Blue Reference UI)
    ═══════════════════════════════════════════════════════════════ */
    .sors-cal-shell {
        --sors-canvas: #F3F7FD;
        --sors-surface: #FFFFFF;
        --sors-border: #E2EBF6;
        --sors-royal: #1D63ED;
        --sors-royal-soft: #EEF4FD;
        --sors-royal-chip: #DBEAFE;
        --sors-royal-text: #1D4ED8;
        --sors-ink: #13233A;
        --sors-muted: #64748B;
        --sors-shadow: 0 2px 12px rgba(15, 35, 66, 0.045);

        background: var(--sors-canvas);
        border: 1px solid var(--sors-border);
        border-radius: 18px;
        padding: 1.25rem;
    }

    /* Row 1: Top Header */
    .sors-cal-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .sors-cal-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }

    .sors-cal-title-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #E6EFFD;
        color: var(--sors-royal);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .sors-cal-title {
        font-family: var(--font-display), sans-serif;
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--sors-ink);
        letter-spacing: -0.02em;
    }

    .sors-cal-top-actions {
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .sors-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.45rem 0.95rem;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--sors-ink);
        background: var(--sors-surface);
        border: 1px solid #D9E4F2;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(15, 35, 66, 0.04);
    }

    .sors-pill-btn i {
        color: var(--sors-royal);
        font-size: 0.95rem;
    }

    .sors-pill-btn:hover {
        background: #F6F9FF;
        border-color: #BDD2F5;
        color: var(--sors-royal);
    }

    /* Shared White Cards */
    .sors-cal-card {
        background: var(--sors-surface);
        border: 1px solid var(--sors-border);
        border-radius: 14px;
        box-shadow: var(--sors-shadow);
    }

    /* Row 2: Search + Segmented View Switcher */
    .sors-cal-toolbar-card {
        padding: 0.7rem 0.95rem;
    }

    .sors-cal-toolbar-inner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .sors-cal-search-wrap {
        position: relative;
        flex: 1 1 280px;
        max-width: 720px;
    }

    .sors-cal-search-icon {
        position: absolute;
        left: 0.9rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sors-royal);
        font-size: 0.92rem;
        pointer-events: none;
    }

    .sors-cal-search-input {
        width: 100%;
        height: 38px;
        padding: 0.4rem 1rem 0.4rem 2.45rem;
        font-size: 0.85rem;
        color: var(--sors-ink);
        background: #F5F8FD;
        border: 1px solid #DCE7F5;
        border-radius: 10px;
        outline: none;
    }

    .sors-cal-search-input::placeholder {
        color: #7B8FA8;
    }

    .sors-cal-search-input:focus {
        background: #FFFFFF;
        border-color: var(--sors-royal);
        box-shadow: 0 0 0 3px rgba(29, 99, 237, 0.12);
    }

    .sors-search-dropdown {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        background: var(--sors-surface);
        border: 1px solid var(--sors-border);
        border-radius: 12px;
        box-shadow: 0 12px 30px rgba(15, 35, 66, 0.12);
        z-index: 1045;
        max-height: 320px;
        overflow-y: auto;
    }

    .sors-view-segmented {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        background: #EEF4FC;
        border: 1px solid #DCE7F5;
        border-radius: 10px;
        padding: 3px;
    }

    .sors-seg-btn {
        border: none !important;
        background: transparent !important;
        color: #475569 !important;
        font-size: 0.8rem !important;
        font-weight: 600 !important;
        padding: 0.36rem 0.85rem !important;
        border-radius: 8px !important;
        cursor: pointer;
    }

    .sors-seg-btn:hover {
        color: var(--sors-royal) !important;
    }

    .sors-seg-btn.active {
        background: var(--sors-royal) !important;
        color: #FFFFFF !important;
        box-shadow: 0 2px 6px rgba(29, 99, 237, 0.25) !important;
    }

    /* Left Sidebar: Mini Month Calendar */
    .sors-mini-card {
        padding: 0.9rem 1rem 1rem;
    }

    .sors-mini-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.8rem;
    }

    .sors-mini-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.94rem;
        font-weight: 700;
        color: var(--sors-ink);
    }

    .sors-mini-nav {
        display: inline-flex;
        gap: 0.35rem;
    }

    .sors-circle-nav-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 1px solid #E2EBF6;
        background: #F8FBFF;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        cursor: pointer;
    }

    .sors-circle-nav-btn:hover {
        background: var(--sors-royal-soft);
        color: var(--sors-royal);
        border-color: #C4D9FA;
    }

    .mini-calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 3px;
        text-align: center;
    }

    .mini-calendar-grid.header-grid {
        font-size: 0.72rem;
        font-weight: 700;
        color: #334155;
        padding-bottom: 0.45rem;
        margin-bottom: 0.25rem;
    }

    .mini-day-cell {
        aspect-ratio: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 50%;
        cursor: pointer;
        color: var(--sors-ink);
        position: relative;
    }

    .mini-day-cell:hover {
        background: var(--sors-royal-soft);
        color: var(--sors-royal);
    }

    .mini-day-cell.other-month {
        color: #94A3B8;
        font-weight: 500;
        opacity: 0.65;
    }

    .mini-day-cell.is-today {
        background: var(--sors-royal) !important;
        color: #FFFFFF !important;
        font-weight: 700 !important;
        box-shadow: 0 2px 8px rgba(29, 99, 237, 0.35);
    }

    .mini-day-cell .event-dot {
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background-color: var(--sors-royal);
        position: absolute;
        bottom: 2px;
    }

    .mini-day-cell.is-today .event-dot {
        background-color: #FFFFFF;
    }

    /* Left Sidebar: Soft-Tinted Urgency Cards */
    .sors-urgency-card {
        border-radius: 14px;
        padding: 0.8rem 0.95rem;
        box-shadow: 0 1px 6px rgba(15, 35, 66, 0.03);
    }

    .sors-urgency-emergency {
        background: #FFF4F4;
        border: 1px solid #FAD9D9;
    }

    .sors-urgency-urgent {
        background: #F1FBF5;
        border: 1px solid #D1F2DE;
    }

    .sors-urgency-elective {
        background: #F3F8FF;
        border: 1px solid #D9E8FE;
    }

    .sors-urgency-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .sors-urgency-title {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.86rem;
        font-weight: 700;
    }

    .sors-text-mint { color: #15803D; }
    .sors-text-royal { color: #1D4ED8; }

    .sors-urgency-pill {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .sors-pill-rose { background: #FEE2E2; color: #B91C1C; }
    .sors-pill-mint { background: #DCFCE7; color: #15803D; }
    .sors-pill-blue { background: #DBEAFE; color: #1D4ED8; }

    .sors-urgency-body {
        margin-top: 0.55rem;
        max-height: 210px;
        overflow-y: auto;
    }

    .sors-urgency-empty {
        text-align: center;
        font-size: 0.78rem;
        color: var(--sors-muted);
        padding: 0.35rem 0 0.15rem;
    }

    .sors-mini-agenda-item {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.55rem 0.65rem;
        margin-top: 0.4rem;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(15, 35, 66, 0.06);
        border-radius: 10px;
        cursor: pointer;
    }

    .sors-mini-agenda-item:hover {
        background: #FFFFFF;
        border-color: #C7DBF8;
    }

    .sors-mini-agenda-main { min-width: 0; flex: 1; }
    .sors-mini-agenda-time { font-size: 0.72rem; font-weight: 600; color: var(--sors-muted); }
    .sors-mini-agenda-proc { font-size: 0.8rem; font-weight: 700; color: var(--sors-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sors-mini-agenda-pt { font-size: 0.72rem; color: var(--sors-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .sors-elective-chevron { font-size: 0.75rem; }

    /* OR Room Chips */
    .sors-or-chip {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .sors-or-chip-blue { background: #DBEAFE; color: #1D4ED8; }
    .sors-or-chip-rose { background: #FEE2E2; color: #B91C1C; }
    .sors-or-chip-mint { background: #DCFCE7; color: #15803D; }

    /* Today's Surgeries Card */
    .sors-today-card {
        padding: 0.9rem 1rem 0.75rem;
    }

    .sors-today-head {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--sors-ink);
        margin-bottom: 0.65rem;
    }

    .sors-today-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        padding: 0.6rem 0.25rem;
        border-top: 1px solid #EDF2FA;
        cursor: pointer;
    }

    .sors-today-item:hover {
        background: #F8FBFF;
        border-radius: 8px;
    }

    .sors-today-item-left { min-width: 0; }
    .sors-today-time { font-size: 0.76rem; font-weight: 600; color: #334155; }
    .sors-today-proc { font-size: 0.84rem; font-weight: 700; color: var(--sors-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .sors-today-footer {
        border-top: 1px solid #EDF2FA;
        margin-top: 0.35rem;
        padding-top: 0.6rem;
        text-align: right;
    }

    .sors-view-all-link {
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--sors-royal);
        text-decoration: none;
    }

    .sors-view-all-link:hover {
        text-decoration: underline;
    }

    /* Right Main Calendar Card */
    .sors-main-cal-card {
        padding: 1rem 1.15rem 1.2rem;
    }

    .sors-main-cal-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .sors-filter-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .sors-filter-select {
        width: auto;
        min-width: 112px;
        height: 34px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #1E293B;
        background-color: #F8FBFF;
        border: 1px solid #DCE7F5;
        border-radius: 999px;
        padding-left: 0.85rem;
        padding-right: 1.9rem;
    }

    .sors-filter-select:focus {
        border-color: var(--sors-royal);
        box-shadow: 0 0 0 3px rgba(29, 99, 237, 0.1);
    }

    .sors-date-nav {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .sors-nav-chevron {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid #E2EBF6;
        background: #FFFFFF;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        cursor: pointer;
    }

    .sors-nav-chevron:hover {
        background: var(--sors-royal-soft);
        color: var(--sors-royal);
        border-color: #C4D9FA;
    }

    .sors-date-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.35rem 0.75rem;
        border-radius: 10px;
        border: 1px solid transparent;
        background: transparent;
        font-family: var(--font-display), sans-serif;
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--sors-ink);
        cursor: pointer;
        white-space: nowrap;
    }

    .sors-date-pill:hover {
        background: var(--sors-royal-soft);
        color: var(--sors-royal);
    }

    .sors-fc-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    /* ── FullCalendar Visual Skin (Blue & White Reference Style) ── */
    #calendar {
        font-family: var(--font-body), sans-serif;
        min-width: 300px;
        --fc-border-color: #E5EEF8;
        --fc-today-bg-color: rgba(29, 99, 237, 0.045);
        --fc-now-indicator-color: #DC2626;
        --fc-neutral-bg-color: #F4F8FE;
        --fc-page-bg-color: #FFFFFF;
    }

    #calendar .fc-col-header {
        background: #EEF4FD;
    }

    #calendar .fc-col-header-cell-cushion {
        color: #1D4ED8;
        font-size: 0.76rem;
        font-weight: 700;
        padding: 0.55rem 0.25rem;
        text-decoration: none;
    }

    #calendar .fc-scrollgrid {
        border-radius: 12px;
        overflow: hidden;
        border-color: #E2EBF6;
    }

    #calendar .fc-daygrid-day-number {
        color: #1E293B;
        font-weight: 600;
        font-size: 0.8rem;
        text-decoration: none;
        padding: 4px 6px;
    }

    #calendar .fc-day-today .fc-daygrid-day-number {
        background: #1D63ED;
        color: #FFFFFF !important;
        border-radius: 50%;
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700 !important;
        margin: 2px;
        padding: 0;
    }

    /* Multi-Month Year Grid (3x4 Crisp Cards matching Reference Image!) */
    #calendar .fc-multimonth {
        border: none !important;
        background: transparent !important;
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 0.9rem !important;
        padding: 0 !important;
    }

    #calendar .fc-multimonth-month {
        width: 100% !important;
        padding: 0 !important;
        background: #FFFFFF;
        border: 1px solid #E2EBF6;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(15, 35, 66, 0.03);
    }

    #calendar .fc-multimonth-header {
        background: #F4F8FE !important;
        padding: 0 !important;
    }

    #calendar .fc-multimonth-title {
        font-size: 0.92rem !important;
        font-weight: 700 !important;
        color: #13233A !important;
        padding: 0.65rem 0.5rem 0.45rem !important;
        text-align: center;
    }

    #calendar .fc-multimonth-header-table th {
        background: #EBF2FC !important;
        border-color: #E2EBF6 !important;
    }

    #calendar .fc-multimonth-daygrid {
        background: #FFFFFF !important;
    }

    #calendar .fc-multimonth-daygrid-table td {
        border-color: #F1F5FA !important;
    }

    #calendar .fc-multimonth .fc-daygrid-day-top {
        justify-content: center !important;
    }

    #calendar .fc-multimonth .fc-daygrid-day-frame {
        min-height: 2.15rem !important;
    }

    /* Event Cards inside Day/Week/Month */
    #calendar .fc-event {
        cursor: pointer !important;
        border-radius: 8px !important;
        border: 1px solid rgba(29, 99, 237, 0.16) !important;
        background: #EFF6FF !important;
        color: #13233A !important;
        margin: 1.5px 2px !important;
        box-shadow: 0 1px 2px rgba(15, 35, 66, 0.04);
        overflow: hidden !important;
    }

    #calendar .fc-event:hover {
        box-shadow: 0 3px 8px rgba(29, 99, 237, 0.14) !important;
    }

    .fc-compact-event {
        padding: 4px 6px;
        line-height: 1.25;
        font-size: 0.72rem;
        color: #13233A;
    }

    .sors-cal-footer-note {
        text-align: center;
        font-size: 0.76rem;
        color: var(--sors-muted);
        margin-top: 1.15rem;
    }

    .sors-modal-content {
        border: 1px solid #E2EBF6;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 16px 40px rgba(15, 35, 66, 0.14);
    }

    .sors-modal-label {
        font-size: 0.68rem;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.04em;
        color: #64748B;
        margin-bottom: 0.2rem;
    }

    /* ── Dark Mode Harmonization ── */
    html[data-theme="dark"] .sors-cal-shell {
        --sors-canvas: #0A0F14;
        --sors-surface: #111820;
        --sors-border: #1F2D3D;
        --sors-royal-soft: rgba(29, 99, 237, 0.16);
        --sors-ink: #F1F5F9;
        --sors-muted: #94A3B8;
    }

    html[data-theme="dark"] .sors-cal-title-icon { background: rgba(29, 99, 237, 0.2); color: #60A5FA; }
    html[data-theme="dark"] .sors-pill-btn { background: #16202A; border-color: #263547; color: #F1F5F9; }
    html[data-theme="dark"] .sors-cal-search-input { background: #16202A; border-color: #263547; color: #F1F5F9; }
    html[data-theme="dark"] .sors-view-segmented { background: #16202A; border-color: #263547; }
    html[data-theme="dark"] .sors-seg-btn { color: #CBD5E1 !important; }
    html[data-theme="dark"] .sors-circle-nav-btn,
    html[data-theme="dark"] .sors-nav-chevron,
    html[data-theme="dark"] .sors-filter-select { background: #16202A; border-color: #263547; color: #E2E8F0; }
    html[data-theme="dark"] .sors-urgency-emergency { background: rgba(220, 38, 38, 0.12); border-color: rgba(220, 38, 38, 0.3); }
    html[data-theme="dark"] .sors-urgency-urgent { background: rgba(22, 163, 74, 0.12); border-color: rgba(22, 163, 74, 0.3); }
    html[data-theme="dark"] .sors-urgency-elective { background: rgba(29, 99, 237, 0.12); border-color: rgba(29, 99, 237, 0.3); }
    html[data-theme="dark"] .sors-mini-agenda-item { background: rgba(17, 24, 32, 0.85); border-color: #263547; }
    html[data-theme="dark"] #calendar { --fc-border-color: #1F2D3D; --fc-page-bg-color: #111820; --fc-neutral-bg-color: #16202A; }
    html[data-theme="dark"] #calendar .fc-col-header,
    html[data-theme="dark"] #calendar .fc-multimonth-header,
    html[data-theme="dark"] #calendar .fc-multimonth-header-table th { background: #16202A !important; }
    html[data-theme="dark"] #calendar .fc-multimonth-month,
    html[data-theme="dark"] #calendar .fc-multimonth-daygrid { background: #111820 !important; border-color: #1F2D3D !important; }
    html[data-theme="dark"] #calendar .fc-multimonth-title,
    html[data-theme="dark"] #calendar .fc-daygrid-day-number { color: #E2E8F0 !important; }
    html[data-theme="dark"] #calendar .fc-event { background: rgba(29, 99, 237, 0.22) !important; color: #F1F5F9 !important; }
    html[data-theme="dark"] .fc-compact-event { color: #F1F5F9; }

    /* ── Responsive Breakpoints ── */
    @media (max-width: 1199.98px) {
        #calendar .fc-multimonth {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }

    @media (max-width: 767.98px) {
        .sors-cal-shell { padding: 0.75rem; border-radius: 12px; }
        .sors-cal-title { font-size: 1.1rem; }
        .sors-view-segmented { width: 100%; justify-content: space-between; }
        .sors-seg-btn { flex: 1; text-align: center; }
        .sors-filter-pills { width: 100%; }
        .sors-filter-select { flex: 1 1 calc(50% - 0.35rem); }
        .sors-date-nav { width: 100%; justify-content: space-between; }
        #calendar .fc-multimonth {
            grid-template-columns: 1fr !important;
        }
    }

    /* Modal Backdrop Layering */
    .modal-backdrop { z-index: 1050 !important; }
    #eventDetailsModal { z-index: 1060 !important; }

    /* Print Stylesheet */
    @media print {
        body * { visibility: hidden; }
        .sors-cal-shell, .sors-cal-shell * { visibility: visible; }
        .sors-cal-shell { position: absolute; left: 0; top: 0; width: 100%; border: none; background: #fff; }
        .sors-cal-top-actions, .sors-cal-toolbar-card, .sors-filter-pills, #sidebarPanelCollapse { display: none !important; }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
let globalCalendarInstance = null;
let allSurgeryEvents = [];
let miniCurrentDate = new Date();

document.addEventListener('DOMContentLoaded', function () {
    const calendarEl       = document.getElementById('calendar');
    const titleEl          = document.getElementById('calendarTitle');
    const filterSearch     = document.getElementById('filterSearch');
    const filterRoom       = document.getElementById('filterRoom');
    const filterStatus     = document.getElementById('filterStatus');
    const filterAnesthesia = document.getElementById('filterAnesthesia');
    const filterApproval   = document.getElementById('filterApproval');
    const viewBtns         = document.querySelectorAll('.calendar-view-btn');

    let currentView = window.innerWidth < 768 ? 'timeGridDay' : 'timeGridWeek';

    function updateViewButtons(viewName) {
        currentView = viewName;
        viewBtns.forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-view') === viewName);
        });
    }

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: currentView,
        headerToolbar: false,
        navLinks: true,
        nowIndicator: true,
        scrollTime: '07:00:00',
        slotMinTime: '06:00:00',
        slotMaxTime: '22:00:00',
        multiMonthMaxColumns: 3,
        multiMonthMinWidth: 210,
        dayMaxEvents: 3,
        windowResize: function () {
            if (window.innerWidth < 768 && calendar.view.type === 'timeGridWeek') {
                calendar.changeView('timeGridDay');
            }
        },

        events: function (info, successCallback, failureCallback) {
            fetch('{{ route("surgery.calendar.events") }}')
                .then(res => res.json())
                .then(data => {
                    allSurgeryEvents = data;
                    renderMiniCalendar(miniCurrentDate);

                    const searchVal     = (filterSearch?.value || '').trim().toLowerCase();
                    const roomVal       = filterRoom?.value || '';
                    const statusVal     = filterStatus?.value || '';
                    const anesthesiaVal = filterAnesthesia?.value || '';
                    const approvalVal   = filterApproval?.value || '';

                    const filtered = allSurgeryEvents.filter(e => {
                        const p = e.extendedProps || {};
                        const titleMatch = !searchVal ||
                            (e.title && e.title.toLowerCase().includes(searchVal)) ||
                            (p.procedure && p.procedure.toLowerCase().includes(searchVal)) ||
                            (p.patient_name && p.patient_name.toLowerCase().includes(searchVal)) ||
                            (p.surgeon && p.surgeon.toLowerCase().includes(searchVal)) ||
                            (p.request_no && p.request_no.toLowerCase().includes(searchVal)) ||
                            (p.scheduled_at && p.scheduled_at.toLowerCase().includes(searchVal));

                        const roomMatch       = !roomVal || p.or === roomVal;
                        const statusMatch     = !statusVal || p.status === statusVal;
                        const anesthesiaMatch = !anesthesiaVal || (p.anesthesia_type || '') === anesthesiaVal;
                        const approvalMatch   = !approvalVal || (p.approval_status || 'Pending Approval') === approvalVal;

                        return titleMatch && roomMatch && statusMatch && anesthesiaMatch && approvalMatch;
                    });

                    successCallback(filtered);
                })
                .catch(err => failureCallback(err));
        },

        datesSet: function (info) {
            if (titleEl) titleEl.textContent = info.view.title;
            updateViewButtons(info.view.type);
        },

        eventContent: function (arg) {
            const p = arg.event.extendedProps || {};
            const status = p.status || 'Scheduled';
            const timeStr = arg.timeText || p.start_time || '';
            const orName = p.or || 'OR';
            const patient = p.patient_name || '';
            const procedure = p.procedure || arg.event.title;

            let accentColor = '#1D63ED';
            if (status === 'Completed') accentColor = '#15803D';
            else if (status === 'In Progress' || status === 'Delayed') accentColor = '#D97706';
            else if (status === 'Postponed') accentColor = '#64748B';

            if (arg.view.type === 'multiMonthYear') {
                const pill = document.createElement('div');
                pill.className = 'text-truncate px-1';
                pill.style.cssText = `font-size: 0.65rem; font-weight: 600; border-left: 3px solid ${accentColor}; padding-left: 4px;`;
                pill.title = `${timeStr} ${procedure} — ${patient} (${orName})`;
                pill.textContent = procedure;
                return { domNodes: [pill] };
            }

            const container = document.createElement('div');
            container.className = 'fc-compact-event w-100 h-100 text-truncate';
            container.style.borderLeft = `3px solid ${accentColor}`;
            container.title = `${procedure} — ${patient} (${orName})`;

            container.innerHTML = `
                <div class="d-flex align-items-center justify-content-between gap-1 mb-0.5">
                    <span class="fw-bold text-truncate" style="font-size: 0.68rem; color: ${accentColor};">${timeStr}</span>
                    <span class="badge rounded-pill px-1.5" style="font-size: 0.58rem; font-weight: 700; background: #DBEAFE; color: #1D4ED8;">${orName}</span>
                </div>
                <div class="fw-bold text-truncate" style="font-size: 0.72rem; line-height: 1.2;">${procedure}</div>
                ${patient ? `<div class="text-muted text-truncate" style="font-size: 0.65rem;">${patient}</div>` : ''}
            `;
            return { domNodes: [container] };
        },

        eventClick: function (info) {
            showScheduleModal(info.event);
        },

        height: 'auto',
    });

    calendar.render();
    globalCalendarInstance = calendar;

    // Navigation controls
    document.getElementById('btnToday')?.addEventListener('click', () => {
        calendar.today();
        miniCurrentDate = new Date();
        renderMiniCalendar(miniCurrentDate);
    });
    document.getElementById('btnPrev')?.addEventListener('click', () => calendar.prev());
    document.getElementById('btnNext')?.addEventListener('click', () => calendar.next());

    // View switcher
    viewBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetView = this.getAttribute('data-view');
            calendar.changeView(targetView);
            updateViewButtons(targetView);
        });
    });

    // Live Search Dropdown
    const calendarSearchDropdown = document.getElementById('calendarSearchDropdown');
    const localEscapeHtml = (str) => typeof escapeHtml === 'function'
        ? escapeHtml(str)
        : String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

    function hideCalendarDropdown() {
        if (calendarSearchDropdown) {
            calendarSearchDropdown.classList.add('d-none');
            calendarSearchDropdown.innerHTML = '';
        }
    }

    document.addEventListener('click', function (e) {
        if (filterSearch && calendarSearchDropdown && !filterSearch.contains(e.target) && !calendarSearchDropdown.contains(e.target)) {
            hideCalendarDropdown();
        }
    });

    let searchTimeout;
    filterSearch?.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        const searchInputVal = this.value.trim().toLowerCase();

        searchTimeout = setTimeout(() => {
            calendar.refetchEvents();

            document.querySelectorAll('.agenda-item-card').forEach(item => {
                const procedure = (item.getAttribute('data-procedure') || '').toLowerCase();
                const patient   = (item.getAttribute('data-patient') || '').toLowerCase();
                const reqNo     = (item.getAttribute('data-request-no') || '').toLowerCase();

                const match = !searchInputVal ||
                    procedure.includes(searchInputVal) ||
                    patient.includes(searchInputVal) ||
                    reqNo.includes(searchInputVal);

                item.style.display = match ? '' : 'none';
            });

            if (searchInputVal.length < 2) {
                hideCalendarDropdown();
                return;
            }

            if (allSurgeryEvents && calendarSearchDropdown) {
                const matches = allSurgeryEvents.filter(e => {
                    const p = e.extendedProps || {};
                    return (e.title && e.title.toLowerCase().includes(searchInputVal)) ||
                        (p.procedure && p.procedure.toLowerCase().includes(searchInputVal)) ||
                        (p.patient_name && p.patient_name.toLowerCase().includes(searchInputVal)) ||
                        (p.surgeon && p.surgeon.toLowerCase().includes(searchInputVal)) ||
                        (p.request_no && p.request_no.toLowerCase().includes(searchInputVal)) ||
                        (p.scheduled_at && p.scheduled_at.toLowerCase().includes(searchInputVal));
                });

                if (matches.length === 0) {
                    calendarSearchDropdown.innerHTML = `
                        <div class="px-3 py-3 text-center text-muted small">
                            <i class="bi bi-search d-block mb-1 fs-5 opacity-50"></i>
                            No matching surgeries found.
                        </div>`;
                    calendarSearchDropdown.classList.remove('d-none');
                } else {
                    let html = '';
                    matches.slice(0, 8).forEach(item => {
                        const props = item.extendedProps || {};
                        const status = props.status || 'Scheduled';
                        html += `
                            <div class="calendar-dropdown-item d-flex align-items-center justify-content-between gap-2 px-3 py-2 border-bottom" data-id="${item.id}" style="cursor: pointer;">
                                <div class="text-start min-w-0">
                                    <div class="fw-semibold small text-truncate">${localEscapeHtml(props.procedure)}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">${localEscapeHtml(props.patient_name)} &bull; ${localEscapeHtml(props.request_no)}</div>
                                    <div class="text-muted" style="font-size: 0.7rem;">${localEscapeHtml(props.scheduled_at)} &bull; ${localEscapeHtml(props.or)}</div>
                                </div>
                                <span class="badge rounded-pill" style="background: #DBEAFE; color: #1D4ED8; font-size: 0.65rem;">${localEscapeHtml(status)}</span>
                            </div>`;
                    });
                    calendarSearchDropdown.innerHTML = html;
                    calendarSearchDropdown.classList.remove('d-none');

                    calendarSearchDropdown.querySelectorAll('.calendar-dropdown-item').forEach(el => {
                        el.addEventListener('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            hideCalendarDropdown();
                            const schedId = this.getAttribute('data-id');
                            const fcEvent = calendar.getEventById(schedId);
                            if (fcEvent) {
                                calendar.gotoDate(fcEvent.start);
                                showScheduleModal(fcEvent);
                            }
                        });
                    });
                }
            }
        }, 220);
    });

    [filterRoom, filterStatus, filterAnesthesia, filterApproval].forEach(sel => {
        sel?.addEventListener('change', () => calendar.refetchEvents());
    });

    // Mini Calendar Navigation
    document.getElementById('miniPrevMonth')?.addEventListener('click', () => {
        miniCurrentDate.setMonth(miniCurrentDate.getMonth() - 1);
        renderMiniCalendar(miniCurrentDate);
    });
    document.getElementById('miniNextMonth')?.addEventListener('click', () => {
        miniCurrentDate.setMonth(miniCurrentDate.getMonth() + 1);
        renderMiniCalendar(miniCurrentDate);
    });

    renderMiniCalendar(miniCurrentDate);
});

function renderMiniCalendar(date) {
    const gridEl  = document.getElementById('miniCalendarGrid');
    const titleEl = document.getElementById('miniMonthYearText');
    if (!gridEl || !titleEl) return;

    const year  = date.getFullYear();
    const month = date.getMonth();
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    titleEl.textContent = `${monthNames[month]} ${year}`;

    const firstDay        = new Date(year, month, 1).getDay();
    const daysInMonth     = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();

    const today    = new Date();
    const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

    const eventDates = new Set();
    allSurgeryEvents.forEach(e => {
        const p = e.extendedProps || {};
        if (p.scheduled_date) eventDates.add(p.scheduled_date);
    });

    gridEl.innerHTML = '';

    for (let i = firstDay - 1; i >= 0; i--) {
        const cell = document.createElement('div');
        cell.className = 'mini-day-cell other-month';
        cell.textContent = daysInPrevMonth - i;
        gridEl.appendChild(cell);
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const cell = document.createElement('div');
        const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        cell.className = 'mini-day-cell' + (dateStr === todayStr ? ' is-today' : '');
        cell.textContent = day;

        if (eventDates.has(dateStr)) {
            const dot = document.createElement('div');
            dot.className = 'event-dot';
            cell.appendChild(dot);
        }

        cell.addEventListener('click', function () {
            if (globalCalendarInstance) {
                globalCalendarInstance.gotoDate(dateStr);
                if (window.innerWidth < 768) {
                    globalCalendarInstance.changeView('timeGridDay');
                }
            }
        });

        gridEl.appendChild(cell);
    }

    const totalCells     = firstDay + daysInMonth;
    const remainingCells = (7 - (totalCells % 7)) % 7;
    for (let i = 1; i <= remainingCells; i++) {
        const cell = document.createElement('div');
        cell.className = 'mini-day-cell other-month';
        cell.textContent = i;
        gridEl.appendChild(cell);
    }
}

function showScheduleModal(eventObj) {
    const p = eventObj.extendedProps || {};

    document.getElementById('modalProcedure').textContent    = p.procedure || eventObj.title;
    document.getElementById('modalPatient').textContent      = p.patient_name ? `${p.patient_name} (${p.patient_no || 'N/A'})` : 'N/A';
    document.getElementById('modalOR').textContent           = p.or || 'Unassigned';
    document.getElementById('modalScheduleTime').textContent = p.scheduled_at || 'N/A';
    document.getElementById('modalDuration').textContent     = p.duration || 60;
    document.getElementById('modalAnesthesia').textContent   = p.anesthesia_type || 'Not Yet Determined';
    document.getElementById('modalSurgeon').textContent      = p.surgeon || 'N/A';
    document.getElementById('modalRequestedBy').textContent  = p.request_by || 'N/A';

    const statusEl = document.getElementById('modalStatus');
    statusEl.textContent = p.status || 'Scheduled';
    statusEl.className = 'badge';
    if (p.status === 'Completed') statusEl.classList.add('bg-success');
    else if (p.status === 'Scheduled') statusEl.classList.add('bg-primary');
    else if (p.status === 'In Progress' || p.status === 'Delayed') statusEl.classList.add('bg-warning', 'text-dark');
    else if (p.status === 'Postponed') statusEl.classList.add('bg-secondary');
    else statusEl.classList.add('bg-danger');

    const approvalEl = document.getElementById('modalApprovalStatus');
    if (approvalEl) {
        const appStatus = p.approval_status || 'Pending Approval';
        approvalEl.textContent = appStatus;
        approvalEl.className = 'badge';
        if (appStatus === 'Approved') approvalEl.classList.add('bg-success');
        else if (appStatus === 'Revision Requested') approvalEl.classList.add('bg-warning', 'text-dark');
        else if (appStatus === 'Rejected') approvalEl.classList.add('bg-danger');
        else approvalEl.classList.add('bg-info', 'text-dark');
    }

    document.getElementById('modalViewScheduleLink').href = `/surgery/schedules/${eventObj.id}`;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('eventDetailsModal')).show();
}

document.addEventListener('click', function (e) {
    const item = e.target.closest('.agenda-item-card');
    if (item) {
        const schedId = item.getAttribute('data-schedule-id');
        if (schedId) openAgendaDetails(schedId);
    }
});

function openAgendaDetails(scheduleId) {
    const foundEvent = allSurgeryEvents.find(e => String(e.id) === String(scheduleId));
    if (foundEvent) {
        showScheduleModal(foundEvent);
    } else {
        window.location.href = `/surgery/schedules/${scheduleId}`;
    }
}
</script>
@endpush
