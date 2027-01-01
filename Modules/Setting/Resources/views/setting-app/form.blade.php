@extends('layouts.admin')

@section('title', __('setting.title'))

@section('content')
    <div class="card w-full">
        <div class="card-header">{{ __('setting.title') }}</div>

        <form method="POST" action="{{ route('admin.setting-app.update') }}" enctype="multipart/form-data" class="card-body space-y-4">
            @csrf

            <div>
                <label class="form-label">{{ __('setting.app_name') }}</label>
                <input type="text" name="app_name" value="{{ old('app_name', $settings['app_name']) }}" class="form-control" required>
                @error('app_name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="form-label" for="welcome-text">{{ __('setting.welcome_text') }}</label>
                <textarea id="welcome-text" name="welcome_text" rows="5" class="form-control js-richtext" placeholder="{{ __('setting.welcome_text') }}">{{ old('welcome_text', $settings['welcome_text']) }}</textarea>
                <p class="mt-1 text-xs text-slate-400">{{ __('setting.welcome_text_hint') }}</p>
                @error('welcome_text')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="form-label">{{ __('common.logo') }}</label>
                @if($settings['logo'])
                    <div class="mb-2">
                        <button type="button" class="js-image-preview inline-block" data-full-src="{{ \Illuminate\Support\Facades\Storage::url($settings['logo']) }}">
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($settings['logo']) }}" alt="{{ __('common.logo') }}" class="h-16 rounded-lg object-contain border border-slate-200 bg-white p-1 cursor-pointer hover:opacity-80">
                        </button>
                    </div>
                @endif
                <input type="file" name="logo" accept="image/*" class="form-control">
                @error('logo')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="font-semibold text-slate-700">{{ __('setting.login_section') }}</h3>
                <p class="mt-1 text-xs text-slate-500">{{ __('setting.login_section_hint') }}</p>
            </div>

            <div>
                <label class="form-label" for="login-background-image">{{ __('setting.login_background') }}</label>
                @if($settings['login_background_image'])
                    <div class="mb-2">
                        <button type="button" class="js-image-preview inline-block" data-full-src="{{ \Illuminate\Support\Facades\Storage::url($settings['login_background_image']) }}">
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($settings['login_background_image']) }}" alt="{{ __('setting.login_background') }}" class="h-24 w-auto rounded-lg object-cover border border-slate-200 cursor-pointer hover:opacity-80">
                        </button>
                    </div>
                @endif
                <input type="file" id="login-background-image" name="login_background_image" accept="image/*" class="form-control">
                <p class="mt-1 text-xs text-slate-400">{{ __('setting.login_background_hint') }}</p>
                @error('login_background_image')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="form-label" for="login-greeting">{{ __('setting.login_greeting') }}</label>
                <textarea id="login-greeting" name="login_greeting" rows="2" class="form-control" required>{{ old('login_greeting', $settings['login_greeting']) }}</textarea>
                @error('login_greeting')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="form-label" for="login-description">{{ __('setting.login_description') }}</label>
                <textarea id="login-description" name="login_description" rows="3" class="form-control" required>{{ old('login_description', $settings['login_description']) }}</textarea>
                @error('login_description')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="form-label">{{ __('setting.default_language') }}</label>
                    <select name="default_locale" class="form-control">
                        @foreach(config('lbacloud.locales') as $code => $loc)
                            <option value="{{ $code }}" @selected(old('default_locale', $settings['default_locale']) === $code)>{{ $loc['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">{{ __('common.phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $settings['phone']) }}" class="form-control">
                </div>
            </div>

            <div>
                <label class="form-label">{{ __('common.email') }}</label>
                <input type="email" name="email" value="{{ old('email', $settings['email']) }}" class="form-control">
            </div>

            <div>
                <label class="form-label">{{ __('common.address') }}</label>
                <textarea name="address" rows="2" class="form-control">{{ old('address', $settings['address']) }}</textarea>
            </div>

            <div>
                <label class="form-label">{{ __('setting.map') }}</label>
                <textarea name="map" rows="3" class="form-control" placeholder="{{ __('setting.map_placeholder') }}">{{ old('map', $settings['map']) }}</textarea>
                @if($settings['map'] && \Illuminate\Support\Str::startsWith(trim($settings['map']), '<iframe'))
                    <div class="mt-2 overflow-hidden rounded-lg border border-slate-200">
                        {!! $settings['map'] !!}
                    </div>
                @endif
            </div>

            <div>
                <label class="form-label">{{ __('setting.footer') }}</label>
                <textarea name="footer" rows="2" class="form-control" placeholder="{{ __('setting.footer_placeholder') }}">{{ old('footer', $settings['footer']) }}</textarea>
                <p class="text-slate-400 text-xs mt-1">{{ __('setting.footer_hint') }}</p>
                @error('footer')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            @if($canUpdate)
                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                </div>
            @endif
        </form>
    </div>
@endsection
