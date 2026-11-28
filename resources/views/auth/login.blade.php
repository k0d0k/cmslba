@extends('layouts.guest')

@section('title', __('auth.login_title'))

@section('content')
    <h1 class="auth-login-title">{{ __('auth.login_title') }}</h1>
    <p class="auth-login-subtitle">{{ __('auth.welcome_back') }}</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
        @csrf

        <div>
            <label class="form-label" for="login-email">{{ __('auth.email') }}</label>
            <input id="login-email" type="text" name="email" value="{{ old('email') }}"
                   class="form-control" placeholder="nama@klinik.id" autocomplete="username" autofocus required>
        </div>

        <div>
            <label class="form-label" for="login-password">{{ __('auth.password_label') }}</label>
            <div class="auth-password-wrap">
                <input id="login-password" type="password" name="password" class="form-control"
                       autocomplete="current-password" required>
                <button type="button" class="auth-password-toggle" data-password-toggle="login-password"
                        data-show-label="{{ __('auth.show_password') }}" data-hide-label="{{ __('auth.hide_password') }}"
                        aria-label="{{ __('auth.show_password') }}" aria-pressed="false">
                    <span data-password-toggle-icon aria-hidden="true"><i data-lucide="eye"></i></span>
                    <span data-password-toggle-label>{{ __('auth.show_password') }}</span>
                </button>
            </div>
        </div>

        <label class="auth-remember">
            <input type="checkbox" name="remember" class="form-check" value="1">
            {{ __('auth.remember') }}
        </label>

        <button type="submit" class="btn btn-primary w-full justify-center">
            <i data-lucide="log-in" aria-hidden="true"></i>
            {{ __('common.login') }}
        </button>
    </form>

    <div class="auth-register-link">
        {{ __('auth.new_mitra') }}
        <a href="{{ route('mitra.register') }}"><i data-lucide="user-plus" aria-hidden="true"></i> {{ __('common.register') }}</a>
    </div>
@endsection
