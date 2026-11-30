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
            <div class="card-header flex items-center gap-2">
                <i data-lucide="brain-circuit" aria-hidden="true"></i>
                SINA AI
            </div>
            <div class="card-body">
                @if(! $patient)
                    <p class="text-sm text-slate-400">{{ __('common.no_data') }}</p>
                @else
                    <div class="h-80 flex flex-col items-center justify-center text-center text-slate-400 border border-dashed border-slate-200 rounded-lg">
                        <i data-lucide="message-circle" class="mb-2" aria-hidden="true"></i>
                        <p class="text-sm">{{ __('lba.assessment_empty') }}</p>
                    </div>

                    <form class="mt-4 flex items-center gap-2" onsubmit="return false;">
                        <input type="text" class="form-control" placeholder="{{ __('lba.chat_sina') }}..."
                               aria-label="{{ __('lba.chat_sina') }}">
                        <button type="button" class="btn btn-primary" disabled>
                            <i data-lucide="send"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
