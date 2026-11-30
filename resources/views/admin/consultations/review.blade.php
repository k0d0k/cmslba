@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $sexLabels = ['male' => __('consultation.sex_male'), 'female' => __('consultation.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
    @endphp

    <div class="space-y-4 max-w-4xl">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            <div class="flex items-center gap-2">
                @if($showEdit)
                    <a href="{{ route($routeName . '.start', $consultation->appointment_id) }}" class="btn btn-primary btn-sm">
                        <i data-lucide="pencil"></i> {{ __('common.edit') }}
                    </a>
                @endif
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                </a>
            </div>
        </div>

        {{-- ==================== Data Pendaftar ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.registrant') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('common.name') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.patient_number') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->patient_number ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.sex') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        {{ $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-') }}
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.birthday') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        {{ $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date) }}
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.phone') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->phone ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.email') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->email ?: '-' }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('common.address') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($patient)->address ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Informasi Janji Temu ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.appointment_info') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('consultation.schedule') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt(optional($appointment)->starts_at, 'd/m/Y H:i') }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.branch') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($consultation)->branch)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('appointments.service_type') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($consultation)->serviceType)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.staff') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($consultation)->staffUser)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('events.title') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->event)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.status') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->status)->name ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Detail Konsultasi ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.detail') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('consultation.channel') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($consultation)->consultationChannel)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('consultation.status') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        <span class="badge badge-secondary">{{ optional(optional($consultation)->consultationStatus)->name ?: '-' }}</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('consultation.started_at') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt(optional($consultation)->started_at, 'd/m/Y H:i') }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('consultation.ended_at') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt(optional($consultation)->ended_at, 'd/m/Y H:i') }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('consultation.reason') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ optional($consultation)->reason ?: '-' }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('consultation.summary') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ optional($consultation)->summary ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Riwayat Konsultasi ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.history_title') }}</div>
            <div class="card-body !p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-500 border-b border-slate-100">
                                <th class="px-4 py-2">{{ __('consultation.history_date') }}</th>
                                <th class="px-4 py-2">{{ __('consultation.history_change') }}</th>
                                <th class="px-4 py-2">{{ __('consultation.history_note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($histories as $history)
                                <tr class="border-b border-slate-50 align-top">
                                    <td class="px-4 py-2 whitespace-nowrap">{{ optional($history->changed_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $history->from_status ?: '-' }} &rarr; {{ $history->to_status ?: '-' }}</td>
                                    <td class="px-4 py-2">{{ $history->note ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-400">{{ __('consultation.history_empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
