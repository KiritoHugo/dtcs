@extends('layouts.app')
@section('title', 'New Radiology Request')
@section('page-title', 'New Radiology Request')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.requests.index') }}">Requests</a></li>
    <li class="breadcrumb-item active">New</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('radiology.requests.store') }}">
            @csrf
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person me-2"></i>Imaging Request Details</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select @error('patient_id') is-invalid @enderror" required>
                            <option value="">— Select Patient —</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ old('patient_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->last_name }}, {{ $p->first_name }} ({{ $p->patient_no }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if(isset($procedures) && $procedures->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catalog Procedure (Recommended)</label>
                        <select name="catalog_service_id" id="risProcedureSelect" class="form-select @error('catalog_service_id') is-invalid @enderror">
                            <option value="">— Select Standard Radiology Procedure —</option>
                            @foreach($procedures as $proc)
                                <option value="{{ $proc->id }}"
                                        data-modality="{{ $proc->modality }}"
                                        data-body-part="{{ $proc->default_body_part }}"
                                        data-price="{{ number_format((float) ($proc->base_price ?? 0), 2, '.', '') }}"
                                        data-stat="{{ number_format((float) ($proc->stat_surcharge ?? 0), 2, '.', '') }}"
                                        data-emergency="{{ number_format((float) ($proc->emergency_surcharge ?? 0), 2, '.', '') }}"
                                        {{ (string) old('catalog_service_id') === (string) $proc->id ? 'selected' : '' }}>
                                    [{{ $proc->code }}] {{ $proc->name }} ({{ $proc->modality }}) — ₱{{ number_format((float) ($proc->base_price ?? 0), 2) }}
                                </option>
                            @endforeach
                        </select>
                        @error('catalog_service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text small">Selecting an active catalog procedure automatically snapshots the approved Admin price and applicable priority surcharge upon submission.</div>
                    </div>
                    @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Modality / Procedure <span class="text-danger">*</span></label>
                            <select name="modality" id="risModalitySelect" class="form-select @error('modality') is-invalid @enderror" required>
                                <option value="">— Select Modality —</option>
                                @foreach($modalities as $m)
                                    <option value="{{ $m }}" {{ old('modality') === $m ? 'selected' : '' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                            @error('modality')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Body Part / Region <span class="text-danger">*</span></label>
                            <input type="text" name="body_part" id="risBodyPartInput" class="form-control @error('body_part') is-invalid @enderror" value="{{ old('body_part') }}" placeholder="e.g. Chest, Left Knee, Brain" required>
                            @error('body_part')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                            <select name="priority" id="risPrioritySelect" class="form-select @error('priority') is-invalid @enderror" required>
                                <option value="Routine" {{ old('priority') === 'Routine' ? 'selected' : '' }}>Routine (Standard Price)</option>
                                <option value="Urgent" {{ old('priority') === 'Urgent' ? 'selected' : '' }}>Urgent (Standard Price)</option>
                                <option value="STAT" {{ old('priority') === 'STAT' ? 'selected' : '' }}>STAT (+ STAT Surcharge)</option>
                                <option value="Emergency" {{ old('priority') === 'Emergency' ? 'selected' : '' }}>Emergency (+ Emergency Surcharge)</option>
                            </select>
                            @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Estimated Procedure Charge <span class="badge bg-light text-muted border fw-normal">Read-Only</span></label>
                            <div id="risCostEstimateBox" class="p-2 rounded border bg-light small">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Standard Price:</span>
                                    <strong class="font-monospace" id="risEstBase">₱0.00</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Priority Surcharge:</span>
                                    <strong class="font-monospace" id="risEstSurcharge">₱0.00</strong>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-1 mt-1">
                                    <span class="fw-semibold">Estimated Total:</span>
                                    <strong class="font-monospace text-success" id="risEstTotal">₱0.00</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const procSel = document.getElementById('risProcedureSelect');
                            const modSel  = document.getElementById('risModalitySelect');
                            const bodyInp = document.getElementById('risBodyPartInput');
                            const prioSel = document.getElementById('risPrioritySelect');
                            const baseEl  = document.getElementById('risEstBase');
                            const surEl   = document.getElementById('risEstSurcharge');
                            const totEl   = document.getElementById('risEstTotal');

                            function fmt(n) {
                                return '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            }

                            function updateEstimate(autoFillFields) {
                                if (!procSel) return;
                                const opt = procSel.options[procSel.selectedIndex];
                                if (!opt || !opt.value) {
                                    baseEl.textContent = fmt(0);
                                    surEl.textContent  = fmt(0);
                                    totEl.textContent  = fmt(0);
                                    return;
                                }
                                if (autoFillFields) {
                                    if (opt.dataset.modality && modSel) modSel.value = opt.dataset.modality;
                                    if (opt.dataset.bodyPart && bodyInp && !bodyInp.value.trim()) bodyInp.value = opt.dataset.bodyPart;
                                }
                                const base = parseFloat(opt.dataset.price || '0');
                                const stat = parseFloat(opt.dataset.stat || '0');
                                const emer = parseFloat(opt.dataset.emergency || '0');
                                const prio = prioSel ? prioSel.value : 'Routine';
                                const sur  = prio === 'Emergency' ? emer : (prio === 'STAT' ? stat : 0);
                                baseEl.textContent = fmt(base);
                                surEl.textContent  = fmt(sur);
                                totEl.textContent  = fmt(base + sur);
                            }

                            procSel?.addEventListener('change', () => updateEstimate(true));
                            prioSel?.addEventListener('change', () => updateEstimate(false));
                            updateEstimate(false);
                        });
                    </script>
                    <div class="mt-3">
                        <label class="form-label fw-semibold">Clinical Information / History</label>
                        <textarea name="clinical_information" class="form-control @error('clinical_information') is-invalid @enderror" rows="4" placeholder="Describe symptoms, tentative diagnosis, reason for study...">{{ old('clinical_information') }}</textarea>
                        @error('clinical_information')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Submit Request</button>
                <a href="{{ route('radiology.requests.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
