@extends('layouts.guest')

@section('title', __('auth.register_title'))

@section('content')
    <h1 class="auth-login-title">{{ __('auth.register_title') }}</h1>
    <p class="auth-login-subtitle">{{ __('auth.register_subtitle') }}</p>

    <form method="POST" action="{{ route('mitra.register.store') }}" class="space-y-5">
        @csrf

        <div>
            <label class="form-label" for="register-mitra-name">{{ __('auth.mitra_name') }}</label>
            <input id="register-mitra-name" type="text" name="mitra_name" value="{{ old('mitra_name') }}"
                   class="form-control" required>
            <p class="mt-1 text-xs text-slate-400">{{ __('auth.frontpage_public') }}: {{ url('/') }}/nama-mitra</p>
        </div>

        <div>
            <label class="form-label" for="register-owner-name">{{ __('auth.owner_name') }}</label>
            <input id="register-owner-name" type="text" name="name" value="{{ old('name') }}"
                   class="form-control" required>
        </div>

        <div>
            <label class="form-label" for="register-email">{{ __('auth.email') }}</label>
            <input id="register-email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control" placeholder="nama@klinik.id" autocomplete="username" required>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="form-label" for="register-password">{{ __('auth.password_label') }}</label>
                <div class="auth-password-wrap auth-password-wrap--compact">
                    <input id="register-password" type="password" name="password" class="form-control"
                           autocomplete="new-password" required>
                    <button type="button" class="auth-password-toggle" data-password-toggle="register-password"
                            data-show-label="{{ __('auth.show_password') }}" data-hide-label="{{ __('auth.hide_password') }}"
                            aria-label="{{ __('auth.show_password') }}" aria-pressed="false">
                        <span data-password-toggle-icon aria-hidden="true"><i data-lucide="eye"></i></span>
                        <span data-password-toggle-label>{{ __('auth.show_password') }}</span>
                    </button>
                </div>
            </div>
            <div>
                <label class="form-label" for="register-password-confirmation">{{ __('auth.confirm_label') }}</label>
                <input id="register-password-confirmation" type="password" name="password_confirmation"
                       class="form-control" autocomplete="new-password" required>
            </div>
        </div>

        <div>
            <label class="form-label" for="register-locale">{{ __('common.language') }}</label>
            <select id="register-locale" name="locale" class="form-control">
                @foreach(config('lbacloud.locales') as $code => $loc)
                    <option value="{{ $code }}" @selected(old('locale', 'id') === $code)>{{ $loc['label'] }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary w-full justify-center">
            <i data-lucide="user-plus" aria-hidden="true"></i>
            {{ __('common.register') }}
        </button>
    </form>

    <div class="auth-register-link">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}"><i data-lucide="log-in" aria-hidden="true"></i> {{ __('common.login') }}</a>
    </div>
@endsection
