@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $sexLabels = ['male' => __('lba.sex_male'), 'female' => __('lba.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
        $assessment = $examination->latestAssessment;
        $modeLabels = ['manual' => __('lba.mode_manual'), 'ai' => __('lba.mode_ai'), 'hybrid' => __('lba.mode_hybrid')];
    @endphp

    <style>
        .lba-print-only { display: none; }
        @media print {
            .lba-print-only { display: block !important; }
        }
        .lba-detail-table th:first-child { width: 34%; text-align: left; }
        .lba-detail-table th,
        .lba-detail-table td { text-align: left; vertical-align: top; }
    </style>

    <div class="space-y-4 max-w-4xl appointment-report-no-print">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.lba_examinations.result', $examination->getRouteKey()) }}" class="btn btn-primary btn-sm">
                    <i data-lucide="file-text"></i> {{ __('assessment.result_title') }}
                </a>
                <a href="{{ route($routeName . '.workspace', $examination->getRouteKey()) }}" class="btn btn-primary btn-sm">
                    <i data-lucide="microscope"></i> {{ __('lba.workspace') }}
                </a>
                @if($patient)
                    <a href="{{ route('admin.sina.chat', ['patient_id' => $patient->id]) }}" class="btn btn-secondary btn-sm">
                        <i data-lucide="message-circle"></i> {{ __('lba.chat_sina') }}
                    </a>
                @endif
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i data-lucide="printer"></i> {{ __('lba.print') }}
                </button>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                </a>
            </div>
        </div>

        {{-- ==================== Data Pendaftar ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('lba.registrant') }}</div>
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
            </div>
        </div>

        {{-- ==================== Informasi Janji Temu ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('lba.appointment_info') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('lba.schedule') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt(optional($appointment)->starts_at, 'd/m/Y H:i') }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.branch') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->branch)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.service_type') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->serviceType)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.staff') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->staffUser)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('events.title') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->event)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.status') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($appointment)->status)->name ?: '-' }}</div>
                    <label class="form-label mt-2">{{ __('appointments.no_urut') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($appointment)->no_urut ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Detail Pemeriksaan ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('lba.detail') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('lba.no_urut') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $examination->no_urut ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.status') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        <span class="badge badge-secondary">{{ optional($examination->examinationStatus)->name ?: '-' }}</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('common.branch') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($examination->branch)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.operator') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($examination->operator)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.mode') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        {{ $modeLabels[$examination->mode] ?? ($examination->mode ?: '-') }}
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.captured_at') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt($examination->captured_at, 'd/m/Y H:i') }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.instrument') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $examination->instrument ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('lba.magnification') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $examination->magnification ?: '-' }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('lba.notes') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $examination->notes ?: '-' }}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Penilaian LBA ==================== --}}
        <div class="card">
            <div class="card-header flex items-center justify-between gap-2">
                <span>{{ __('lba.assessment_section') }}</span>
                @if($assessment ? $canUpdate : $canCreate)
                    <button type="button" class="btn btn-primary btn-sm" data-modal-target="lba-assessment-modal">
                        <i data-lucide="{{ $assessment ? 'pencil' : 'plus' }}"></i>
                        {{ $assessment ? __('lba.assessment_edit') : __('lba.assessment_add') }}
                    </button>
                @endif
            </div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @if($assessment)
                    <div>
                        <label class="form-label">{{ __('lba.catalog_version') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ $assessment->catalog_version ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('common.status') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ $assessment->status ?: '-' }}</div>
                    </div>
                    <div>
                        <label class="form-label">{{ __('lba.program_phase') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600">{{ $assessment->program_phase ?: '-' }}</div>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="form-label">{{ __('lba.notes') }}</label>
                        <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $assessment->notes ?: '-' }}</div>
                    </div>
                @else
                    <p class="text-slate-400 text-sm sm:col-span-2 lg:col-span-3">{{ __('lba.assessment_empty') }}</p>
                @endif
            </div>
        </div>

        {{-- ==================== Riwayat Pemeriksaan ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('lba.history_title') }}</div>
            <div class="card-body !p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-500 border-b border-slate-100">
                                <th class="px-4 py-2">{{ __('lba.history_date') }}</th>
                                <th class="px-4 py-2">{{ __('lba.history_change') }}</th>
                                <th class="px-4 py-2">{{ __('lba.history_note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $event)
                                <tr class="border-b border-slate-50 align-top">
                                    <td class="px-4 py-2 whitespace-nowrap">{{ optional($event->occurred_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $event->from_status ?: '-' }} &rarr; {{ $event->to_status ?: '-' }}</td>
                                    <td class="px-4 py-2">{{ $event->note ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-400">{{ __('lba.history_empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== Modal penilaian LBA ==================== --}}
    <div class="modal-overlay" id="lba-assessment-modal" data-modal>
        <div class="modal-box w-full max-w-lg">
            <div class="mb-3 flex items-start justify-between gap-3">
                <h3 class="text-base font-semibold text-slate-800">
                    {{ $assessment ? __('lba.assessment_edit') : __('lba.assessment_add') }}
                </h3>
                <button class="text-xl leading-none text-slate-400 hover:text-slate-600" type="button" data-modal-close aria-label="{{ __('common.close') }}">&times;</button>
            </div>
            <form method="POST" action="{{ route($routeName . '.assessment.save', $examination->getRouteKey()) }}">
                @csrf
                @if($assessment)
                    <input type="hidden" name="assessment_id" value="{{ $assessment->id }}">
                @endif
                <div class="mb-3">
                    <label class="form-label" for="lba-assessment-catalog">{{ __('lba.catalog_version') }}</label>
                    <input class="form-control" id="lba-assessment-catalog" name="catalog_version" type="text" maxlength="255" required value="{{ old('catalog_version', $assessment->catalog_version ?? 'default') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="lba-assessment-status">{{ __('common.status') }}</label>
                    <input class="form-control" id="lba-assessment-status" name="status" type="text" maxlength="255" value="{{ old('status', $assessment->status ?? 'draft') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="lba-assessment-phase">{{ __('lba.program_phase') }}</label>
                    <input class="form-control" id="lba-assessment-phase" name="program_phase" type="text" maxlength="255" value="{{ old('program_phase', $assessment->program_phase ?? 'not_specified') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="lba-assessment-notes">{{ __('lba.notes') }}</label>
                    <textarea class="form-control" id="lba-assessment-notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $assessment->notes ?? '') }}</textarea>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button class="btn btn-secondary" type="button" data-modal-close>{{ __('common.cancel') }}</button>
                    <button class="btn btn-primary" type="submit">
                        <i data-lucide="save"></i> {{ __('lba.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================== Lembar cetak (hanya tampil saat print) ==================== --}}
    <article class="lba-print-only appointment-report-sheet appointment-report-page">
        <header class="appointment-report-header">
            <div class="appointment-report-logo">
                @if($selectedMitra?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}" alt="{{ $selectedMitra->name }}">
                @else
                    <span>{{ $selectedMitra?->name ?? __('common.mitra') }}</span>
                @endif
            </div>
            <div class="appointment-report-mitra">
                <strong>{{ $selectedMitra?->name ?? __('common.mitra') }}</strong>
                @if($selectedMitra?->address)
                    <span>{{ $selectedMitra->address }}</span>
                @endif
                <span>
                    {{ $selectedMitra?->phone ?? '' }}
                    @if($selectedMitra?->phone && $selectedMitra?->email) &middot; @endif
                    {{ $selectedMitra?->email ?? '' }}
                </span>
            </div>
        </header>

        <div class="appointment-report-heading">
            <h1>{{ $title }}</h1>
            <p>{{ optional($patient)->name ?: '-' }} &middot; {{ __('common.patient_number') }}: {{ optional($patient)->patient_number ?: '-' }}</p>
            <p>{{ __('lba.no_urut') }}: {{ $examination->no_urut ?: '-' }} &middot; {{ __('lba.schedule') }}: {{ $fmt(optional($appointment)->starts_at, 'd/m/Y H:i') }}</p>
        </div>

        <div class="appointment-report-branch-title"><span>{{ __('lba.detail') }}</span></div>
        <div class="appointment-report-table-wrap">
            <table class="appointment-report-table lba-detail-table">
                <tbody>
                    <tr><th>{{ __('lba.no_urut') }}</th><td>{{ $examination->no_urut ?: '-' }}</td></tr>
                    <tr><th>{{ __('lba.status') }}</th><td>{{ optional($examination->examinationStatus)->name ?: '-' }}</td></tr>
                    <tr><th>{{ __('common.branch') }}</th><td>{{ optional($examination->branch)->name ?: '-' }}</td></tr>
                    <tr><th>{{ __('lba.operator') }}</th><td>{{ optional($examination->operator)->name ?: '-' }}</td></tr>
                    <tr><th>{{ __('lba.mode') }}</th><td>{{ $modeLabels[$examination->mode] ?? ($examination->mode ?: '-') }}</td></tr>
                    <tr><th>{{ __('lba.captured_at') }}</th><td>{{ $fmt($examination->captured_at, 'd/m/Y H:i') }}</td></tr>
                    <tr><th>{{ __('lba.instrument') }}</th><td>{{ $examination->instrument ?: '-' }}</td></tr>
                    <tr><th>{{ __('lba.magnification') }}</th><td>{{ $examination->magnification ?: '-' }}</td></tr>
                    <tr><th>{{ __('lba.notes') }}</th><td class="appointment-report-note">{{ $examination->notes ?: '-' }}</td></tr>
                </tbody>
            </table>
        </div>

        <footer class="appointment-report-staff">
            <span>{{ __('consultation.report_staff') }}</span>
            <strong>{{ auth()->user()?->name ? '(' . auth()->user()->name . ')' : '—' }}</strong>
        </footer>
    </article>
@endsection
