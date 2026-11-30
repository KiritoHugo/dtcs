@extends('layouts.app')
@section('title', 'Appearance — Settings')
@section('page-title', 'Appearance')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Settings</a></li>
    <li class="breadcrumb-item active">Appearance</li>
@endsection

@push('styles')
<style>
    .settings-theme-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .settings-theme-card {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.45rem;
        padding: 1rem;
        border-radius: 10px;
        border: 1px solid var(--line) !important;
        background: var(--card) !important;
        color: var(--text) !important;
        text-align: left;
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    .settings-theme-card:hover {
        border-color: var(--signal) !important;
    }

    .settings-theme-card.active {
        border-color: var(--signal-dark) !important;
        background: rgba(20, 199, 154, 0.08) !important;
        box-shadow: 0 0 0 2px rgba(20, 199, 154, 0.18) !important;
    }

    html[data-theme="dark"] .settings-theme-card.active {
        border-color: var(--signal) !important;
        background: rgba(20, 199, 154, 0.14) !important;
    }

    @media (max-width: 767.98px) {
        .settings-theme-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="mb-3">
    <a href="{{ route('settings.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Settings</span>
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-palette" style="color: var(--signal-dark);"></i>
                <span>Appearance &amp; Theme</span>
            </div>
            <div class="card-body">
                <p class="text-soft mb-3" style="font-size: 0.85rem;">
                    Choose how HIMS DTCS appears on this device. Your selection applies immediately across all pages.
                </p>
                <div class="settings-theme-grid">
                    <button type="button" class="theme-btn settings-theme-card" data-theme-val="light">
                        <i class="bi bi-sun fs-5"></i>
                        <div>
                            <div class="fw-semibold" style="font-size: 0.88rem;">Light</div>
                            <div class="text-soft" style="font-size: 0.74rem;">Bright clinical workspace</div>
                        </div>
                    </button>
                    <button type="button" class="theme-btn settings-theme-card" data-theme-val="dark">
                        <i class="bi bi-moon-stars fs-5"></i>
                        <div>
                            <div class="fw-semibold" style="font-size: 0.88rem;">Dark</div>
                            <div class="text-soft" style="font-size: 0.74rem;">Low-glare dark interface</div>
                        </div>
                    </button>
                    <button type="button" class="theme-btn settings-theme-card" data-theme-val="system">
                        <i class="bi bi-display fs-5"></i>
                        <div>
                            <div class="fw-semibold" style="font-size: 0.88rem;">System</div>
                            <div class="text-soft" style="font-size: 0.74rem;">Match device preference</div>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
