@extends('layouts.app')
@section('title', 'Settings')
@section('page-title', 'Settings')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Account</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@push('styles')
<style>
    .settings-menu-card {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 12px;
        overflow: hidden;
    }

    .settings-menu-header {
        padding: 0.9rem 1.1rem 0.65rem;
        border-bottom: 1px solid var(--line);
        font-family: var(--font-mono);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--text-soft);
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .settings-menu-list {
        padding: 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .settings-menu-item {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 0.9rem;
        border-radius: 9px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--text);
        text-align: left;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .settings-menu-item:hover {
        background: rgba(20, 199, 154, 0.08);
        border-color: rgba(20, 199, 154, 0.25);
        color: var(--signal-dark);
    }

    html[data-theme="dark"] .settings-menu-item:hover {
        background: rgba(20, 199, 154, 0.14);
        border-color: rgba(20, 199, 154, 0.32);
        color: var(--signal);
    }

    .settings-menu-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
        background: rgba(100, 116, 139, 0.1);
        color: var(--text-soft);
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .settings-menu-item:hover .settings-menu-icon {
        background: var(--signal-dark);
        color: #ffffff;
    }

    .settings-menu-text {
        min-width: 0;
        flex: 1;
    }

    .settings-menu-title {
        display: block;
        font-size: 0.88rem;
        font-weight: 600;
        line-height: 1.25;
    }

    .settings-menu-sub {
        display: block;
        font-size: 0.74rem;
        color: var(--text-soft);
        line-height: 1.25;
        margin-top: 0.12rem;
    }
</style>
@endpush

@section('content')
<div class="row g-4">
    <div class="col-lg-6 col-md-8">
        <div class="settings-menu-card shadow-sm">
            <div class="settings-menu-header">
                <i class="bi bi-sliders"></i>
                <span>Settings Options</span>
            </div>
            <div class="settings-menu-list" role="navigation" aria-label="Settings options">
                <a href="{{ route('profile.edit') }}" class="settings-menu-item" id="settings-option-profile">
                    <span class="settings-menu-icon"><i class="bi bi-person-circle"></i></span>
                    <span class="settings-menu-text">
                        <span class="settings-menu-title">Profile</span>
                        <span class="settings-menu-sub">Personal details &amp; password</span>
                    </span>
                </a>

                <a href="{{ route('settings.appearance') }}" class="settings-menu-item" id="settings-option-appearance">
                    <span class="settings-menu-icon"><i class="bi bi-palette"></i></span>
                    <span class="settings-menu-text">
                        <span class="settings-menu-title">Appearance</span>
                        <span class="settings-menu-sub">Light, dark &amp; system theme</span>
                    </span>
                </a>

                <a href="{{ route('settings.account') }}" class="settings-menu-item" id="settings-option-account">
                    <span class="settings-menu-icon"><i class="bi bi-shield-check"></i></span>
                    <span class="settings-menu-text">
                        <span class="settings-menu-title">Account &amp; Session</span>
                        <span class="settings-menu-sub">Role, status &amp; activity</span>
                    </span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
