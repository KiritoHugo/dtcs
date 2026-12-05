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
        <strong>Clinical &amp; Pricing Governance:</strong> Approved procedure prices and surcharges are displayed <strong>read-only</strong> here and are managed operationally by Admin under DTCS Catalog &amp; Service Pricing. Billing/Cashier handles all payment collection.
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('radiology.catalog.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search code, modality, category, region…" style="max-width: 280px;">
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->filled('search'))
                <a href="{{ route('radiology.catalog.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Modality</th>
                        <th>Procedure</th>
                        <th>Covered Regions &amp; Prep</th>
                        <th class="text-end">Standard Price <i class="bi bi-lock-fill text-muted" title="Read-only"></i></th>
                        <th class="text-end">Surcharges</th>
                        <th>Status</th>
                        <th class="text-end">Orders</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $svc)
                        <tr>
                            <td class="font-monospace fw-semibold text-primary">{{ $svc['code'] }}</td>
                            <td><span class="badge bg-secondary font-monospace">{{ $svc['modality'] }}</span></td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $svc['name'] }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $svc['category'] ?? 'Diagnostic Imaging' }}</div>
                            </td>
                            <td class="text-secondary" style="max-width: 260px;">
                                <div>{{ $svc['regions'] }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $svc['prep'] }}</div>
                            </td>
                            <td class="text-end font-monospace fw-bold text-success">
                                ₱{{ number_format((float) ($svc['base_price'] ?? 0), 2) }}
                            </td>
                            <td class="text-end font-monospace" style="font-size: 0.76rem;">
                                <div>STAT: +₱{{ number_format((float) ($svc['stat_surcharge'] ?? 0), 2) }}</div>
                                <div class="text-muted">EMER: +₱{{ number_format((float) ($svc['emergency_surcharge'] ?? 0), 2) }}</div>
                            </td>
                            <td>
                                @php $st = $svc['status'] ?? 'active'; @endphp
                                <span class="badge bg-{{ $st === 'active' ? 'success' : ($st === 'inactive' ? 'warning text-dark' : 'danger') }}">
                                    {{ ucfirst($st) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="fw-semibold">{{ number_format($svc['total_requests']) }}</div>
                                <div class="text-success" style="font-size: 0.72rem;">{{ number_format($svc['completed_count']) }} done</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No radiology catalog services match your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
