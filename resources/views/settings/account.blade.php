@extends('layouts.app')
@section('title', 'Account & Session — Settings')
@section('page-title', 'Account & Session')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Settings</a></li>
    <li class="breadcrumb-item active">Account &amp; Session</li>
@endsection

@section('content')
@php
    $profileUser = $user ?? auth()->user();
@endphp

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
                <i class="bi bi-shield-check" style="color: var(--signal-dark);"></i>
                <span>Account &amp; Session</span>
            </div>
            <div class="card-body">
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-borderless align-middle mb-0">
                        <tbody>
                            <tr>
                                <td class="text-soft fw-medium py-2 ps-0" style="width: 32%; font-size: 0.82rem;">Signed-In Account</td>
                                <td class="text-dark fw-semibold py-2" style="font-size: 0.84rem;">{{ $profileUser->name }} ({{ $profileUser->email }})</td>
                            </tr>
                            <tr>
                                <td class="text-soft fw-medium py-2 ps-0" style="font-size: 0.82rem;">Assigned Role</td>
                                <td class="py-2"><span class="pill pill-signal">{{ $profileUser->roleName }}</span></td>
                            </tr>
                            <tr>
                                <td class="text-soft fw-medium py-2 ps-0" style="font-size: 0.82rem;">Account Status</td>
                                <td class="py-2">
                                    <span class="pill pill-{{ $profileUser->is_active ? 'signal' : 'coral' }}">
                                        {{ $profileUser->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-soft fw-medium py-2 ps-0" style="font-size: 0.82rem;">Last Activity</td>
                                <td class="text-dark py-2" style="font-size: 0.84rem;">{{ $profileUser->last_activity_at?->diffForHumans() ?? 'Active now' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 pt-3 border-top">
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
                        <i class="bi bi-bell"></i>
                        <span>View Notifications</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1.5">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Log Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
