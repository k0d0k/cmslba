@extends('layouts.admin')

@section('title', __('common.view') . ' ' . $title)

@section('content')
    @php
        $details = [
            __('common.patient') => optional($record->patient)->name,
            __('common.branch') => optional($record->branch)->name,
            __('events.title') => optional($record->event)->name,
            __('common.staff') => optional($record->staffUser)->name_with_role,
            __('appointments.starts_at') => $record->starts_at?->format('d/m/Y H:i'),
            __('appointments.ends_at') => $record->ends_at?->format('d/m/Y H:i'),
            __('appointments.service_type') => optional($record->serviceType)->name,
            __('common.status') => optional($record->status)->name,
            __('common.note') => $record->notes,
        ];
    @endphp

    <div class="space-y-4">
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <span>{{ __('common.detail') }} {{ $title }}</span>
                <div class="flex items-center gap-2">
                    @if($canUpdate)
                        <a href="{{ route($routeName . '.edit', $record->getRouteKey()) }}" class="btn btn-primary btn-sm">
                            <i data-lucide="pencil"></i> {{ __('common.edit') }}
                        </a>
                    @endif
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                        <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                    </a>
                </div>
            </div>
            <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($details as $label => $value)
                    <div>
                        <div class="text-xs text-slate-500 mb-1">{{ $label }}</div>
                        <div class="text-sm text-slate-800 whitespace-pre-line">{{ filled($value) ? $value : '-' }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header">{{ __('appointments.history') }}</div>
            <div class="card-body">
                @forelse($record->statusHistories->sortByDesc('changed_at') as $history)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-3 border-b border-slate-100 last:border-0">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="text-slate-500">{{ $history->fromStatus?->name ?? '-' }}</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-slate-400"></i>
                            <span class="font-medium text-slate-800">{{ $history->toStatus?->name ?? '-' }}</span>
                            @if($history->note)
                                <span class="text-slate-500">({{ $history->note }})</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ $history->changed_at?->format('d/m/Y H:i') ?? '-' }}
                            @if($history->changedBy)
                                &middot; {{ $history->changedBy->name }}
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('appointments.no_history') }}</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
