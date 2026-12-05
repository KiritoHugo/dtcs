@props([
    'label' => 'Actions',
    'align' => 'end',
    'buttonClass' => '',
    'menuClass' => '',
])

<div {{ $attributes->merge(['class' => 'dropdown d-inline-block print-hide no-print dtcs-kebab-dropdown']) }}>
    <button class="table-action-btn dtcs-kebab-btn dropdown-toggle no-arrow {{ $buttonClass }}"
            type="button"
            data-bs-toggle="dropdown"
            data-bs-popper-config='{"strategy":"fixed"}'
            aria-expanded="false"
            title="{{ $label }}"
            aria-label="{{ $label }}">
        <i class="bi bi-three-dots-vertical"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-{{ $align }} shadow-sm dtcs-kebab-menu {{ $menuClass }}">
        {{ $slot }}
    </ul>
</div>
