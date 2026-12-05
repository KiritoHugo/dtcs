@php
    $seResourceType = (string) ($resourceType ?? '');
    $seResourceId   = isset($resourceId) && $resourceId !== null && $resourceId !== '' ? (string) $resourceId : '';
    $seLabel        = (string) ($label ?? 'DTCS Clinical Record');
    $seFilters      = isset($filters) && is_array($filters) ? $filters : [];
    $sePrintLabel   = (string) ($printLabel ?? 'Print');
    $sePdfLabel     = (string) ($pdfLabel ?? 'Export PDF');
    $seCsvLabel     = (string) ($csvLabel ?? 'Export CSV');
    $seDivider      = (bool) ($divider ?? false);
    $seFiltersJson  = json_encode($seFilters, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $seIsPmsRoute   = request()->routeIs('pharmacy.*') || request()->routeIs('reports.pharmacy.*');
@endphp

@if($seResourceType !== '' && ! $seIsPmsRoute)
    @if($seDivider)
        <li><hr class="dropdown-divider"></li>
    @endif
    <li>
        <button type="button"
                class="dropdown-item d-flex align-items-center gap-2"
                data-secure-export-trigger="1"
                data-resource-type="{{ $seResourceType }}"
                data-resource-id="{{ $seResourceId }}"
                data-export-format="print"
                data-export-label="{{ $seLabel }}"
                data-export-filters="{{ $seFiltersJson }}">
            <i class="bi bi-printer text-secondary"></i>
            <span>{{ $sePrintLabel }}</span>
        </button>
    </li>
    <li>
        <button type="button"
                class="dropdown-item d-flex align-items-center gap-2"
                data-secure-export-trigger="1"
                data-resource-type="{{ $seResourceType }}"
                data-resource-id="{{ $seResourceId }}"
                data-export-format="pdf"
                data-export-label="{{ $seLabel }}"
                data-export-filters="{{ $seFiltersJson }}">
            <i class="bi bi-file-earmark-pdf text-danger"></i>
            <span>{{ $sePdfLabel }}</span>
        </button>
    </li>
    <li>
        <button type="button"
                class="dropdown-item d-flex align-items-center gap-2"
                data-secure-export-trigger="1"
                data-resource-type="{{ $seResourceType }}"
                data-resource-id="{{ $seResourceId }}"
                data-export-format="csv"
                data-export-label="{{ $seLabel }}"
                data-export-filters="{{ $seFiltersJson }}">
            <i class="bi bi-file-earmark-spreadsheet text-success"></i>
            <span>{{ $seCsvLabel }}</span>
        </button>
    </li>
@endif
