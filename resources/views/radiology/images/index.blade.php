@extends('layouts.app')
@section('title', 'Imaging Files')
@section('page-title', 'Radiology Imaging Files')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('radiology.dashboard') }}">RIS</a></li>
    <li class="breadcrumb-item active">Imaging Files</li>
@endsection

@section('content')
<div class="pms-top-bar">
    <div class="pms-top-left">
        <div class="pms-top-icon"><i class="bi bi-images"></i></div>
        <div>
            <h1 class="pms-top-title">Imaging Files Repository</h1>
            <p class="pms-top-sub">Authorized view and download access to uploaded DICOM, diagnostic scans, and supporting PDF documents</p>
        </div>
    </div>
    <div class="pms-top-actions">
        <a href="{{ route('radiology.requests.index', ['view' => 'tracking']) }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-activity me-1"></i>Examination Tracking
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="GET" action="{{ route('radiology.images.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search file name, request no, patient…" style="max-width: 260px;">
            <select name="modality" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                <option value="">All Modalities</option>
                @foreach($modalities as $mod)
                    <option value="{{ $mod }}" {{ request('modality') === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                @endforeach
            </select>
            <select name="file_type" class="form-select form-select-sm" style="max-width: 150px;" onchange="this.form.submit()">
                <option value="">All File Types</option>
                @foreach($fileTypes as $ft)
                    <option value="{{ $ft }}" {{ strtolower((string) request('file_type')) === $ft ? 'selected' : '' }}>{{ strtoupper($ft) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            @if(request()->hasAny(['search', 'modality', 'file_type']))
                <a href="{{ route('radiology.images.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
    </div>

    <div class="card-body p-3">
        @if($images->isNotEmpty())
            <div class="row g-3">
                @foreach($images as $img)
                    @php
                        $isImage = in_array(strtolower($img->file_type), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                        $viewUrl = route('radiology.images.view', $img);
                    @endphp
                    <div class="col-sm-6 col-lg-4">
                        <div class="card h-100 border shadow-xs overflow-hidden">
                            <div class="bg-dark d-flex align-items-center justify-content-center overflow-hidden" style="height: 150px;">
                                @if($isImage)
                                    <img src="{{ $viewUrl }}" alt="{{ $img->file_name }}" class="w-100 h-100 object-fit-cover">
                                @else
                                    <div class="text-white text-center">
                                        <i class="bi bi-{{ strtolower($img->file_type) === 'pdf' ? 'file-earmark-pdf text-danger' : 'file-earmark-medical text-info' }} fs-1"></i>
                                        <small class="d-block text-white-50 mt-1">{{ strtoupper($img->file_type) }}</small>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body p-3 small">
                                <div class="fw-semibold text-truncate mb-1" title="{{ $img->file_name }}">{{ $img->file_name }}</div>
                                @if($img->radiologyRequest)
                                    <div class="mb-1">
                                        <a href="{{ route('radiology.requests.show', $img->radiologyRequest) }}" class="fw-semibold text-decoration-none">
                                            {{ $img->radiologyRequest->request_no }}
                                        </a>
                                        <span class="badge bg-secondary ms-1">{{ $img->radiologyRequest->modality }}</span>
                                    </div>
                                    <div class="text-muted">
                                        {{ $img->radiologyRequest->patient?->last_name ?? 'N/A' }}, {{ $img->radiologyRequest->patient?->first_name ?? '' }}
                                    </div>
                                @endif
                                <div class="text-muted mt-1" style="font-size: 0.78rem;">
                                    {{ round($img->file_size / 1024) }} KB &middot; {{ strtoupper($img->file_type) }}<br>
                                    <i class="bi bi-person me-1"></i>{{ $img->uploadedBy?->name ?? 'Radiology Staff' }} &middot; {{ $img->uploaded_at?->format('M d, Y H:i') }}
                                </div>
                                @if($img->notes)
                                    <div class="mt-2 p-2 bg-light rounded text-secondary" style="font-size: 0.78rem;">{{ Str::limit($img->notes, 100) }}</div>
                                @endif
                            </div>
                            <div class="card-footer bg-light p-2 d-flex gap-2">
                                <a href="{{ $viewUrl }}" target="_blank" class="btn btn-xs btn-outline-primary flex-fill">
                                    <i class="bi bi-eye me-1"></i>View
                                </a>
                                <a href="{{ route('radiology.images.download', $img) }}" class="btn btn-xs btn-outline-secondary flex-fill">
                                    <i class="bi bi-download me-1"></i>Download
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-5 text-muted">
                <i class="bi bi-images fs-1 d-block mb-2 text-secondary"></i>
                No radiology imaging files match the selected criteria.
            </div>
        @endif
    </div>

    @if($images->hasPages())
        <div class="card-footer bg-white">{{ $images->links() }}</div>
    @endif
</div>
@endsection
