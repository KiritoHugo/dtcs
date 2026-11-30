@extends('layouts.app')
@section('title', 'My Profile')
@section('page-title', 'My Profile')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Settings</a></li>
    <li class="breadcrumb-item active">Profile</li>
@endsection

@section('content')
    <div class="mb-3">
        <a href="{{ route('settings.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Settings</span>
        </a>
    </div>

    @include('profile.partials.account-profile', ['user' => $user ?? auth()->user()])
@endsection
