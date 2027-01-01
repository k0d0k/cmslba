@extends('layouts.admin')

@section('title', __('common.dashboard'))

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        @foreach($cards as $card)
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs uppercase text-slate-400 font-semibold">{{ $card['label'] }}</div>
                        <div class="text-3xl font-bold text-slate-800 mt-1">{{ $card['value'] }}</div>
                    </div>
                    <div class="w-3 h-10 rounded-full" style="background: {{ $card['color'] }}"></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
        <div class="card lg:col-span-2">
            <div class="card-header">{{ __('common.welcome') }}, {{ auth()->user()->name }}</div>
            <div class="card-body text-sm text-slate-600 space-y-2">
                @if(filled($welcomeText))
                    <div class="js-richtext-view">{!! $welcomeText !!}</div>
                @else
                    <p>{!! __('dashboard.boilerplate') !!}</p>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>{!! __('dashboard.bullet_menu') !!}</li>
                        <li>{!! __('dashboard.bullet_assign') !!}</li>
                        <li>{!! __('dashboard.bullet_slug') !!}</li>
                        <li>{{ __('dashboard.bullet_generator') }}</li>
                    </ul>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">{{ __('common.active_mitra') }}</div>
            <div class="card-body text-sm text-slate-600">
                @if($activeMitra)
                    <div class="font-semibold text-slate-800">{{ $activeMitra->name }}</div>
                    <div class="text-xs text-slate-400 mb-3">{{ $activeMitra->db_name }}</div>
                    <div class="flex items-center justify-between border-t border-slate-100 py-2">
                        <span>{{ __('dashboard.card_branch') }}</span><span class="font-semibold">{{ $tenantStats['cabang'] }}</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-100 py-2">
                        <span>{{ __('dashboard.card_customer') }}</span><span class="font-semibold">{{ $tenantStats['pelanggan'] }}</span>
                    </div>
                    <a href="{{ route('frontpage.mitra', $activeMitra->slug) }}" target="_blank" class="btn btn-secondary btn-sm mt-3 w-full justify-center">
                        {{ __('dashboard.view_frontpage') }}
                    </a>
                @else
                    <p class="text-slate-400">{{ __('messages.no_data') }}</p>
                @endif
            </div>
        </div>
    </div>

    @php
        // Ubah deret bulanan (kunci Y-m) menjadi label => nilai agar mudah dibaca.
        $apptMonthly = [];
        $sinaMonthly = [];
        foreach ($months as $key => $label) {
            $apptMonthly[$label] = $appointmentStats['monthly'][$key] ?? 0;
            $sinaMonthly[$label] = $sinaStats['monthly'][$key] ?? 0;
        }
    @endphp

    {{-- ==================== Infografik Laporan ==================== --}}
    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-base font-semibold text-slate-800">{{ __('dashboard.report_title') }}</h2>
        <span class="text-xs text-slate-400">{{ __('dashboard.report_period') }}: {{ implode(' - ', [array_key_first($months), array_key_last($months)]) }}</span>
    </div>

    {{-- 1. Janji Temu per bulan (per mitra, cabang, jenis layanan). --}}
    <div class="card mb-4">
        <div class="card-header flex items-center justify-between">
            <span>{{ __('dashboard.appt_title') }}</span>
            @if($activeMitra)
                <span class="text-xs font-normal text-slate-400">{{ __('common.mitra') }}: {{ $activeMitra->name }} &middot; {{ __('dashboard.appt_total') }}: {{ $appointmentStats['total'] }}</span>
            @endif
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('dashboard.appt_monthly') }}</div>
                    @include('dashboard::partials.bar-chart', ['series' => $apptMonthly, 'color' => '#465fff', 'empty' => __('dashboard.appt_no_data')])
                </div>
                <div class="grid grid-cols-1 gap-5">
                    <div>
                        <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('dashboard.appt_by_service') }}</div>
                        @include('dashboard::partials.distribution', ['items' => $appointmentStats['byService'], 'color' => '#10b981', 'empty' => __('dashboard.appt_no_data')])
                    </div>
                    <div>
                        <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('dashboard.appt_by_branch') }}</div>
                        @include('dashboard::partials.distribution', ['items' => $appointmentStats['byBranch'], 'color' => '#f59e0b', 'empty' => __('dashboard.appt_no_data')])
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Konsumsi kredit SINA AI. --}}
    <div class="card mb-4">
        <div class="card-header flex items-center justify-between">
            <span>{{ __('dashboard.sina_title') }}</span>
            @if($activeMitra)
                <span class="text-xs font-normal text-slate-400">{{ __('common.mitra') }}: {{ $activeMitra->name }}</span>
            @endif
        </div>
        <div class="card-body">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="text-xs text-slate-400">{{ __('dashboard.sina_used') }}</div>
                    <div class="mt-1 text-xl font-bold text-slate-800">{{ number_format($sinaStats['used']) }}</div>
                </div>
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="text-xs text-slate-400">{{ __('dashboard.sina_balance') }}</div>
                    <div class="mt-1 text-xl font-bold text-emerald-600">{{ number_format($sinaStats['balance']) }}</div>
                </div>
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="text-xs text-slate-400">{{ __('dashboard.sina_granted') }}</div>
                    <div class="mt-1 text-xl font-bold text-slate-800">{{ number_format($sinaStats['granted']) }}</div>
                </div>
                <div class="rounded-lg border border-slate-200 p-3">
                    <div class="text-xs text-slate-400">{{ __('dashboard.sina_topped_up') }}</div>
                    <div class="mt-1 text-xl font-bold text-slate-800">{{ number_format($sinaStats['toppedUp']) }}</div>
                </div>
            </div>
            <div class="mb-2 flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('dashboard.sina_monthly') }}</span>
                <span class="text-xs text-slate-400">{{ __('dashboard.sina_chats') }}: {{ number_format($sinaStats['chats']) }}</span>
            </div>
            @include('dashboard::partials.bar-chart', ['series' => $sinaMonthly, 'color' => '#0ea5e9', 'empty' => __('dashboard.sina_no_data')])
        </div>
    </div>

    {{-- 3. Jumlah user per mitra dan cabang. --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <span>{{ __('dashboard.users_by_mitra') }}</span>
                <span class="text-xs font-normal text-slate-400">{{ __('common.total') }}: {{ number_format($userStats['total']) }}</span>
            </div>
            <div class="card-body">
                @include('dashboard::partials.distribution', ['items' => $userStats['byMitra'], 'color' => '#465fff', 'empty' => __('dashboard.users_no_data')])
            </div>
        </div>
        <div class="card">
            <div class="card-header">{{ __('dashboard.users_by_branch') }}</div>
            <div class="card-body">
                @include('dashboard::partials.distribution', ['items' => $userStats['byBranch'], 'color' => '#10b981', 'empty' => __('dashboard.users_no_data')])
            </div>
        </div>
    </div>
@endsection
