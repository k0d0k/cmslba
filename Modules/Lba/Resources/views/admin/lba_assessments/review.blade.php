@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $sexLabels = ['male' => __('lba.sex_male'), 'female' => __('lba.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
        $fmtDt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '-';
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

    <div class="space-y-4 w-full appointment-report-no-print">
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

        {{-- ==================== Data Pendaftar & Informasi Janji Temu ====================
             Format tabel identik halaman admin/lba_examinations/start. --}}
        <div class="assessment-print-info">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('lba.registrant') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.name') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.patient_number') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->patient_number ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.sex') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-') }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.birthday') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.phone') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->phone ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.email') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->email ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.address') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($patient)->address ?: '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('lba.appointment_info') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('lba.schedule') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $fmtDt(optional($appointment)->booking_date ?: optional($appointment)->starts_at) }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.branch') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional(optional($appointment)->branch)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('appointments.service_type') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional(optional($appointment)->serviceType)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.staff') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional(optional($appointment)->staffUser)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('events.title') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional(optional($appointment)->event)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.status') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional(optional($appointment)->status)->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('appointments.no_urut') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($appointment)->no_urut ?: '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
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
                <div class="flex items-center gap-2">
                    <a href="{{ route($routeName . '.workspace', $examination->getRouteKey()) }}" class="btn btn-secondary btn-sm">
                        <i data-lucide="microscope"></i> {{ __('lba.workspace') }}
                    </a>
                    @if($assessment ? $canUpdate : $canCreate)
                        <button type="button" class="btn btn-primary btn-sm" data-modal-target="lba-assessment-modal">
                            <i data-lucide="{{ $assessment ? 'pencil' : 'plus' }}"></i>
                            {{ $assessment ? __('lba.assessment_edit') : __('lba.assessment_add') }}
                        </button>
                    @endif
                </div>
            </div>
            <div class="card-body space-y-5">
                {{-- Info asesmen dasar --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @if($assessment)
                        <div>
                            <label class="form-label">{{ __('lba.catalog_version') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600">{{ $assessment->catalog_version ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600">{{ $assessment->status ?: '-' }}</div>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-1">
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

                {{-- Fase Program (dari workspace tab Fase Program) --}}
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('lba.ws_tab_program') }}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">{{ __('lba.program_phase') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600">{{ optional($assessment)->program_phase ?: '-' }}</div>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.brand') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($assessment)->brand)->name ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                {{-- Observasi Mikroskopis oleh Operator --}}
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('lba.ws_tab_observation') }}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">{{ __('lba.ws_observation_area') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600">{{ $examination->observation_area ?: '-' }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('lba.ws_rbc_visual') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $examination->rbc_visual_description ?: '-' }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('lba.ws_cell_distribution') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $examination->cell_distribution_description ?: '-' }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('lba.ws_visible_structure') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $examination->visible_structure_description ?: '-' }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('lba.ws_motion_observation') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $examination->motion_observation ?: '-' }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('lba.ws_operator_observation') }}</label>
                            <div class="form-control bg-slate-50 text-slate-600 whitespace-pre-line">{{ $examination->operator_observation ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                {{-- Hasil Asesmen Indikator --}}
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('lba.ws_tab_results') }}</div>
                    @if($assessmentResults->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm border border-slate-200 rounded">
                                <thead class="bg-slate-50 text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 text-left">{{ __('lba.ws_results_search_indicator') }}</th>
                                        <th class="px-3 py-2 text-left">{{ __('lba.ws_results_result') }}</th>
                                        <th class="px-3 py-2 text-left">{{ __('lba.ws_results_note') }}</th>
                                        <th class="px-3 py-2 text-left">{{ __('common.staff') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($assessmentResults as $r)
                                        <tr class="border-t border-slate-100 align-top">
                                            <td class="px-3 py-2 font-medium text-slate-700">{{ optional($r->itemPemeriksaan)->name ?: '-' }}</td>
                                            <td class="px-3 py-2">
                                                @if($r->result)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold uppercase
                                                        {{ $r->result === 'hijau' ? 'bg-green-100 text-green-700' : ($r->result === 'kuning' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                                        {{ $r->result }}
                                                    </span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="px-3 py-2 text-slate-600 whitespace-pre-line">{{ $r->note ?: '-' }}</td>
                                            <td class="px-3 py-2 text-slate-500 text-xs">{{ optional($r->staffUser)->name ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-slate-400 text-sm">{{ __('lba.ws_results_empty') }}</p>
                    @endif
                </div>

                {{-- Analisis AI --}}
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('lba.ws_tab_ai') }}</div>
                    @if($detections->isNotEmpty() || $jobs->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @if($jobs->isNotEmpty())
                                <div class="sm:col-span-2">
                                    <label class="form-label">{{ __('lba.ws_ai_analysis') }} — Jobs</label>
                                    <div class="space-y-1.5">
                                        @foreach($jobs->take(5) as $job)
                                            <div class="flex items-center justify-between text-xs px-3 py-2 bg-slate-50 rounded border border-slate-100">
                                                <span class="text-slate-600">{{ $job->model_name ?: __('lba.ws_ai_analysis') }}</span>
                                                <span class="text-slate-400">{{ $fmtDt($job->completed_at) }}</span>
                                                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">{{ $job->status }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if($detections->isNotEmpty())
                                <div class="sm:col-span-2">
                                    <label class="form-label">{{ __('lba.ws_ai_analysis') }} — Detections</label>
                                    <div class="space-y-1.5">
                                        @foreach($detections->take(10) as $det)
                                            <div class="flex items-center justify-between text-xs px-3 py-2 bg-slate-50 rounded border border-slate-100">
                                                <span class="font-medium text-slate-700">{{ $det->label ?: '-' }}</span>
                                                <span class="text-slate-500">{{ number_format(($det->confidence ?? 0) * 100, 1) }}%</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                        <p class="text-xs text-slate-400 mt-2">{{ __('lba.ws_ai_hint') }}</p>
                    @else
                        <p class="text-slate-400 text-sm">{{ __('lba.ws_ai_jobs_empty') }}</p>
                    @endif
                </div>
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

    </article>
@endsection
