@extends('layouts.guest')

@section('title', __('auth.registration_confirmation_title'))

@section('content')
    <div class="auth-confirmation">
        <div class="auth-confirmation-icon" aria-hidden="true">
            <i data-lucide="badge-check"></i>
        </div>
        <h1 class="auth-login-title">{{ __('auth.registration_confirmation_title') }}</h1>
        <p class="auth-login-subtitle">{{ __('auth.registration_thanks', ['app' => $appName]) }}</p>
        <p class="auth-confirmation-waiting">{{ __('auth.registration_waiting_activation', ['app' => $appName]) }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary w-full justify-center">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            {{ __('common.home') }}
        </a>
    </div>
@endsection
