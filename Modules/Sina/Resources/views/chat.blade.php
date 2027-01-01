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
                @if(! empty($sinaAccount))
                    <p class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-600">
                        <i data-lucide="mail-check" class="w-3.5 h-3.5"></i>
                        {{ __('sina.chat_connected_as', ['email' => $sinaAccount->email]) }}
                    </p>
                @endif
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

                    {{-- Historikal percakapan tersimpan (prompt & jawaban). --}}
                    @include('sina::partials.chat-history', ['history' => $history ?? collect()])
                @endif
            </div>
        </div>
    </div>
@endsection
