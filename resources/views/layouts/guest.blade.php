@php
    $authSettings = \Modules\Setting\Models\Setting::class;
    $authAppName = $authSettings::get('app_name', config('app.name'), 'app');
    $authLogo = $authSettings::get('logo', null, 'app');
    $authLogoUrl = $authLogo
        ? (\Illuminate\Support\Str::startsWith($authLogo, ['http://', 'https://'])
            ? $authLogo
            : \Illuminate\Support\Facades\Storage::disk('public')->url($authLogo))
        : null;
    $loginBackgroundImage = $authSettings::get('login_background_image', null, 'app');
    $loginBackgroundImageUrl = $loginBackgroundImage
        ? (\Illuminate\Support\Str::startsWith($loginBackgroundImage, ['http://', 'https://'])
            ? $loginBackgroundImage
            : \Illuminate\Support\Facades\Storage::disk('public')->url($loginBackgroundImage))
        : null;
    $loginGreeting = $authSettings::get('login_greeting', "Integrated Clinical\nIntelligence", 'app');
    $loginDescription = $authSettings::get(
        'login_description',
        'Satu platform untuk operasional klinik yang aman dan terhubung — dari janji temu, pemeriksaan LBA, hingga hasil dan konsultasi',
        'app',
    );
    $loginGreetingLines = preg_split('/\R/', trim($loginGreeting)) ?: [$loginGreeting];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') &middot; {{ $authAppName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <div class="auth-layout">
        <aside class="auth-brand-panel"@if($loginBackgroundImageUrl) style="background-image: url('{{ $loginBackgroundImageUrl }}')"@endif>
            <div class="auth-brand-top">
                @if($authLogoUrl)
                    <img src="{{ $authLogoUrl }}" alt="{{ $authAppName }}" class="auth-brand-logo">
                @else
                    <span class="auth-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none">
                            <path d="M16 3 27 9.5v13L16 29 5 22.5v-13L16 3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"></path>
                            <circle cx="16" cy="16" r="4.5" fill="currentColor"></circle>
                        </svg>
                    </span>
                    <span class="auth-brand-name">{{ $authAppName }}</span>
                @endif
            </div>

            <svg class="auth-brand-motif" viewBox="0 0 400 400" fill="none" aria-hidden="true">
                <circle cx="200" cy="200" r="150" stroke="currentColor" stroke-width="1"></circle>
                <circle cx="200" cy="200" r="104" stroke="currentColor" stroke-width="1"></circle>
                <circle cx="200" cy="200" r="58" stroke="currentColor" stroke-width="1"></circle>
                <g stroke="currentColor" stroke-width="1">
                    <path d="M200 42V104M200 296V358M42 200H104M296 200H358M88 88 132 132M268 268 312 312"></path>
                </g>
                <g fill="currentColor">
                    <circle cx="200" cy="104" r="4.5"></circle>
                    <circle cx="200" cy="296" r="4.5"></circle>
                    <circle cx="104" cy="200" r="4.5"></circle>
                    <circle cx="296" cy="200" r="4.5"></circle>
                    <circle cx="132" cy="132" r="3.5"></circle>
                    <circle cx="268" cy="268" r="3.5"></circle>
                </g>
            </svg>

            <div class="auth-brand-copy">
                <h1 class="auth-brand-headline">
                    @foreach($loginGreetingLines as $line)
                        <span class="{{ $loop->last && count($loginGreetingLines) > 1 ? 'is-accent' : '' }}">{{ $line }}</span>
                    @endforeach
                </h1>
                <p class="auth-brand-description">{{ $loginDescription }}</p>
            </div>

            <p class="auth-brand-footnote">{{ __('auth.login_access_note') }}</p>
        </aside>

        <main class="auth-main">
            <div class="auth-content">
                <div class="auth-form-card">
                    @if(session('success'))
                        <div class="auth-alert auth-alert-success" role="status">{{ session('success') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="auth-alert auth-alert-error" role="alert">
                            <ul>
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>

                <div class="auth-copyright">
                    &copy; {{ date('Y') }} {{ $authAppName }} &middot; {{ str_replace("\n", ' ', $loginGreeting) }}
                </div>
            </div>
        </main>
    </div>
</body>
</html>
