@extends('layouts.admin')

@section('title', __('lba.chat_sina'))

@section('content')
    <div class="space-y-4 max-w-3xl">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-semibold text-slate-700">{{ __('lba.chat_sina') }}</h1>
                <p class="text-xs text-slate-500">
                    {{ optional($patient)->name ?: __('common.patient') }}
                    @if(optional($patient)->patient_number)
                        &middot; {{ __('common.patient_number') }}: {{ $patient->patient_number }}
                    @endif
                </p>
            </div>
            <a href="{{ url()->previous() }}" class="btn btn-secondary btn-sm">
                <i data-lucide="arrow-left"></i> {{ __('common.back') }}
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                @if(! $patient)
                    <p class="text-sm text-slate-400">{{ __('common.no_data') }}</p>
                @else
                    @include('sina::partials.chat', [
                        'chatKey'    => 'sina-patient-chat',
                        'patient'    => $patient,
                        'mitra'      => $mitra,
                        'sinaConfig' => $sinaConfig,
                        'height'     => 'h-[30rem]',
                    ])
                @endif
            </div>
        </div>
    </div>
@endsection
