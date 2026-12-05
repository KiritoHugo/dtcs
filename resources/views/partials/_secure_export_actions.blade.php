@php
    $seResourceType = (string) ($resourceType ?? '');
    $seResourceId   = isset($resourceId) && $resourceId !== null && $resourceId !== '' ? (string) $resourceId : '';
    $seLabel        = (string) ($label ?? 'DTCS Clinical Record');
    $seFilters      = isset($filters) && is_array($filters) ? $filters : [];
    $sePrintLabel   = (string) ($printLabel ?? 'Print');
    $sePdfLabel     = (string) ($pdfLabel ?? 'Export PDF');
    $seCsvLabel     = (string) ($csvLabel ?? 'Export CSV');
    $seMenuLabel    = (string) ($menuLabel ?? 'Print & Export Actions');
    $seIsPmsRoute   = request()->routeIs('pharmacy.*') || request()->routeIs('reports.pharmacy.*');
@endphp

@if($seResourceType !== '' && ! $seIsPmsRoute)
    <x-kebab-menu :label="$seMenuLabel" class="dtcs-secure-export-group" data-secure-export-group="{{ $seResourceType }}">
        @include('partials._secure_export_menu_items', [
            'resourceType' => $seResourceType,
            'resourceId'   => $seResourceId,
            'label'        => $seLabel,
            'filters'      => $seFilters,
            'printLabel'   => $sePrintLabel,
            'pdfLabel'     => $sePdfLabel,
            'csvLabel'     => $seCsvLabel,
            'divider'      => false,
        ])
    </x-kebab-menu>
@endif
