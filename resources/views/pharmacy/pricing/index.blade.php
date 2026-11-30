@extends('layouts.app')
@section('title', 'Product Pricing Management — Pharmacy PMS')
@section('page-title', 'Product Pricing Management')

@section('content')
@include('pharmacy.inventory._subnav')

{{-- Summary KPIs --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Active Catalog Products</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['active_products']) }} <span class="fs-6 text-muted fw-normal">/ {{ number_format($stats['total_products']) }}</span></div>
                <div class="small text-muted">Available for POS &amp; Dispensing</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Total Price Adjustments</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ number_format($stats['total_adjustments']) }}</div>
                <div class="small text-muted">Permanent audit history entries</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold text-uppercase">Increases / Decreases</div>
                <div class="fs-4 fw-bold mt-1">
                    <span class="text-danger">+{{ number_format($stats['increases_count']) }}</span>
                    <span class="text-muted mx-1">/</span>
                    <span class="text-success">-{{ number_format($stats['decreases_count']) }}</span>
                </div>
                <div class="small text-muted">Upward vs downward revisions</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Price Corrections</div>
                    <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ number_format($stats['corrections_count']) }}</div>
                </div>
                <a href="{{ route('pharmacy.pricing.history') }}" class="btn btn-sm btn-outline-primary fw-semibold mt-2">
                    <i class="bi bi-clock-history me-1"></i> View Full Price History
                </a>
            </div>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Price Adjustment Validation Failed</div>
        <ul class="mb-0 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    {{-- Left Column: Price Adjustment Form --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm sticky-top" style="top: 1rem; z-index: 10;">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-tags-fill me-2"></i>Adjust Product Selling Price</h6>
                <span class="badge bg-white text-primary">Audited Action</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('pharmacy.pricing.adjust') }}" id="priceAdjustmentForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label small fw-bold">1. Select Pharmacy Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="pricingProductSelect" class="form-select form-select-sm" required>
                            <option value="">-- Choose a product to adjust --</option>
                            @foreach($allProducts as $prod)
                                @php
                                    $activePrice = $prod->getActiveSellingPrice();
                                    $isSelected  = old('product_id', $selectedProduct?->id) == $prod->id;
                                @endphp
                                <option value="{{ $prod->id }}"
                                        data-sku="{{ $prod->sku }}"
                                        data-name="{{ $prod->medication_name }}"
                                        data-generic="{{ $prod->generic_name }}"
                                        data-price="{{ number_format($activePrice, 2, '.', '') }}"
                                        data-cost="{{ number_format($prod->getActiveAcquisitionCost(), 2, '.', '') }}"
                                        {{ $isSelected ? 'selected' : '' }}>
                                    [{{ $prod->sku }}] {{ $prod->medication_name }} — Current: ₱{{ number_format($activePrice, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3" id="currentPriceDisplayCard">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-semibold">Current Selling Price</div>
                                <div class="small text-secondary" id="selectedProductLabel">
                                    {{ $selectedProduct ? '[' . $selectedProduct->sku . '] ' . $selectedProduct->medication_name : 'Select a product above' }}
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fs-4 fw-bold font-monospace text-primary" id="currentSellingPriceDisplay">
                                    ₱{{ $selectedProduct ? number_format($selectedProduct->getActiveSellingPrice(), 2) : '0.00' }}
                                </div>
                                <div class="small text-muted font-monospace" id="currentCostDisplay">
                                    Cost: ₱{{ $selectedProduct ? number_format($selectedProduct->getActiveAcquisitionCost(), 2) : '0.00' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">2. Adjustment Type <span class="text-danger">*</span></label>
                            <select name="adjustment_type" id="adjustmentTypeSelect" class="form-select form-select-sm" required>
                                @foreach($adjustmentTypes as $type)
                                    <option value="{{ $type }}" {{ old('adjustment_type') === $type ? 'selected' : '' }}>
                                        {{ $type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">3. New Selling Price (₱) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">₱</span>
                                <input type="number" step="0.01" min="0.01" max="999999.99"
                                       name="new_selling_price" id="newSellingPriceInput"
                                       class="form-control font-monospace fw-bold"
                                       value="{{ old('new_selling_price') }}"
                                       placeholder="0.00" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">4. Adjustment Reason <span class="text-danger">*</span></label>
                        <textarea name="adjustment_reason" rows="3" class="form-control form-control-sm"
                                  placeholder="Provide the official reason for this price adjustment (e.g., Supplier batch cost revision, DOH MRP compliance update, encoding correction)..."
                                  required>{{ old('adjustment_reason') }}</textarea>
                        <div class="form-text small">
                            Historical POS transactions retain their original selling price snapshot. Only new transactions will use the updated selling price.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                        <i class="bi bi-check2-circle me-1"></i> Confirm Price Adjustment
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Right Column: Product Pricing Table & Recent Adjustments --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-journal-medical me-2 text-success"></i>Product Selling Price Directory</h6>
                <form method="GET" action="{{ route('pharmacy.pricing.index') }}" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search SKU or name..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    @if(request('search'))
                        <a href="{{ route('pharmacy.pricing.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Product ID / SKU</th>
                                <th>Product Name</th>
                                <th class="text-end">Acquisition Cost</th>
                                <th class="text-end">Current Selling Price</th>
                                <th class="text-center">Eligibility</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                @php
                                    $sellPrice = $product->getActiveSellingPrice();
                                    $costPrice = $product->getActiveAcquisitionCost();
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <span class="font-monospace fw-bold text-primary">{{ $product->sku }}</span>
                                        <div class="text-muted" style="font-size: 0.7rem;">ID: #{{ $product->id }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ $product->medication_name }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $product->generic_name }} &bull; {{ $product->dosage_form }} {{ $product->strength }}</div>
                                    </td>
                                    <td class="text-end font-monospace text-muted">₱{{ number_format($costPrice, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-success fs-6">₱{{ number_format($sellPrice, 2) }}</td>
                                    <td class="text-center">
                                        @if($product->requires_prescription)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.65rem;">Rx Required</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.65rem;">OTC</span>
                                        @endif
                                        @if($product->is_discount_eligible ?? true)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.65rem;">SC/PWD Eligible</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-0 px-2 select-product-btn"
                                                data-id="{{ $product->id }}"
                                                data-sku="{{ $product->sku }}"
                                                data-name="{{ $product->medication_name }}"
                                                data-price="{{ number_format($sellPrice, 2, '.', '') }}"
                                                data-cost="{{ number_format($costPrice, 2, '.', '') }}">
                                            <i class="bi bi-sliders me-1"></i> Adjust
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No pharmacy products found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($products->hasPages())
                <div class="card-footer bg-white py-2">
                    {{ $products->links() }}
                </div>
            @endif
        </div>

        {{-- Recent Price Adjustments Preview --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Price Adjustments</h6>
                <a href="{{ route('pharmacy.pricing.history') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold p-0">
                    Open Full Price History &rarr;
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Product</th>
                                <th class="text-end">Previous</th>
                                <th class="text-end">New Price</th>
                                <th>Type</th>
                                <th>Adjusted By</th>
                                <th class="pe-3">Date &amp; Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentHistory as $hist)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold">{{ $hist->product_name }}</div>
                                        <span class="font-monospace text-muted" style="font-size:0.7rem;">ID #{{ $hist->pharmacy_product_id }} ({{ $hist->sku }})</span>
                                    </td>
                                    <td class="text-end font-monospace text-muted">₱{{ number_format((float) $hist->previous_selling_price, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-primary">₱{{ number_format((float) $hist->new_selling_price, 2) }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $hist->resolved_adjustment_type }}</span>
                                    </td>
                                    <td>{{ $hist->resolved_adjusted_by_name }}</td>
                                    <td class="pe-3 font-monospace" style="font-size:0.75rem;">{{ $hist->resolved_adjusted_at?->format('M d, Y h:i A') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted">No price adjustments recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectEl = document.getElementById('pricingProductSelect');
    const labelEl  = document.getElementById('selectedProductLabel');
    const priceEl  = document.getElementById('currentSellingPriceDisplay');
    const costEl   = document.getElementById('currentCostDisplay');
    const inputEl  = document.getElementById('newSellingPriceInput');

    function syncSelectedDisplay() {
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt || !opt.value) {
            labelEl.textContent = 'Select a product above';
            priceEl.textContent = '₱0.00';
            costEl.textContent  = 'Cost: ₱0.00';
            return;
        }
        const sku   = opt.getAttribute('data-sku') || '';
        const name  = opt.getAttribute('data-name') || '';
        const price = parseFloat(opt.getAttribute('data-price') || '0');
        const cost  = parseFloat(opt.getAttribute('data-cost') || '0');

        labelEl.textContent = `[${sku}] ${name}`;
        priceEl.textContent = '₱' + price.toFixed(2);
        costEl.textContent  = 'Cost: ₱' + cost.toFixed(2);
    }

    if (selectEl) {
        selectEl.addEventListener('change', syncSelectedDisplay);
    }

    document.querySelectorAll('.select-product-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            if (selectEl) {
                selectEl.value = id;
                syncSelectedDisplay();
                if (inputEl) {
                    inputEl.focus();
                }
            }
        });
    });
});
</script>
@endpush
@endsection

