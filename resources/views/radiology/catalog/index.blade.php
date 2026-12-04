@extends('layouts.app')
@section('title', 'Radiology Service Catalog')
@section('page-title', 'Radiology Service Catalog')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.dashboard') }}">RIS</a></li>
    <li class="breadcrumb-item active">Radiology Service Catalog</li>
@endsection

@section('content')
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-book-half"></i></div>
        <div>
            <h1 class="pms-top-title">Radiology Service Catalog</h1>
            <p class="pms-top-sub">Standardized imaging modalities, covered anatomic regions, patient preparation guidelines, and live examination volume</p>
        </div>
    </div>
</div>

<div class="alert alert-light border d-flex align-items-center gap-2 small mb-3">
    <i class="bi bi-lock-fill text-primary"></i>
    <div>
        <strong>Clinical &amp; Billing Governance:</strong> Imaging examinations are ordered exclusively by authorized Physicians and billed through central DTCS/BDMS billing governance.
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('radiology.catalog.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search code, modality, anatomic region…" style="max-width: 280px;">
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->filled('search'))
                <a href="{{ route('radiology.catalog.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Modality</th>
                        <th>Imaging Service</th>
                        <th>Covered Anatomic Regions</th>
                        <th>Patient Preparation &amp; Safety</th>
                        <th class="text-end">Total Orders</th>
                        <th class="text-end">Completed</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $svc)
                        <tr>
                            <td class="font-monospace fw-semibold text-primary">{{ $svc['code'] }}</td>
                            <td><span class="badge bg-secondary font-monospace">{{ $svc['modality'] }}</span></td>
                            <td class="fw-semibold text-dark">{{ $svc['name'] }}</td>
                            <td class="small text-secondary">{{ $svc['regions'] }}</td>
                            <td class="small text-muted">{{ $svc['prep'] }}</td>
                            <td class="text-end fw-semibold">{{ number_format($svc['total_requests']) }}</td>
                            <td class="text-end text-success fw-semibold">{{ number_format($svc['completed_count']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No radiology catalog services match your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
