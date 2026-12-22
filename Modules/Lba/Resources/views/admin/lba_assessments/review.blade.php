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
        /* ==================== Lembar review siap cetak ==================== */
        .lba-rv-sheet {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: .5rem;
            padding: clamp(1rem, 2vw, 1.75rem);
            color: #1f2937;
        }
        .lba-rv-section { margin-top: 1.5rem; }
        .lba-rv-section__title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: .6rem;
            padding-bottom: .35rem;
            border-bottom: 1px solid #cbd5e1;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #0f172a;
        }
        .lba-rv-subtitle { margin: 1rem 0 .5rem; font-size: .75rem; font-weight: 700; color: #334155; }
        .lba-rv-table { width: 100%; border-collapse: collapse; font-size: .8125rem; }
        .lba-rv-table th,
        .lba-rv-table td {
            border: 1px solid #cbd5e1;
            padding: .4rem .55rem;
            text-align: left;
            vertical-align: top;
        }
        .lba-rv-table thead th { background: #f8fafc; font-weight: 600; }
        .lba-rv-table tbody tr:nth-child(even) td { background: #fcfdfe; }
        .lba-rv-table--kv th { width: 14rem; background: #f8fafc; font-weight: 600; }
        .lba-rv-table .lba-rv-center { text-align: center; }
        .lba-rv-note { white-space: pre-wrap; overflow-wrap: anywhere; }
        .lba-rv-muted { color: #94a3b8; font-size: .8125rem; }
        .lba-rv-badge {
            display: inline-block;
            padding: .1rem .5rem;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: .6875rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .lba-rv-badge--hijau { background: #dcfce7; color: #15803d; border-color: #86efac; }
        .lba-rv-badge--kuning { background: #fef3c7; color: #b45309; border-color: #fcd34d; }
        .lba-rv-badge--merah { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }

        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            .lba-rv-actionbar { display: none !important; }
            .lba-rv-sheet {
                border: 0;
                border-radius: 0;
                padding: 0;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .lba-rv-section__title { break-after: avoid; }
            .lba-rv-table { font-size: 8pt; }
            .lba-rv-table thead { display: table-header-group; }
            .lba-rv-table tr { break-inside: avoid; }
            .lba-rv-avoid-break { break-inside: avoid; }
        }
    </style>

    <div class="space-y-4 w-full">
        {{-- ==================== Aksi (tidak tercetak) ==================== --}}
        <div class="lba-rv-actionbar flex items-center justify-between">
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

        {{-- ==================== Lembar review (tampil di layar & cetak) ==================== --}}
        <article class="lba-rv-sheet">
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
                <p>{{ __('lba.no_urut') }}: {{ $examination->no_urut ?: '-' }} &middot; {{ __('lba.schedule') }}: {{ $fmtDt(optional($appointment)->booking_date ?: optional($appointment)->starts_at) }}</p>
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
            <section class="lba-rv-section lba-rv-avoid-break">
                <div class="lba-rv-section__title"><span>{{ __('lba.detail') }}</span></div>
                <table class="lba-rv-table lba-rv-table--kv">
                    <tbody>
                        <tr><th>{{ __('lba.no_urut') }}</th><td>{{ $examination->no_urut ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.status') }}</th><td>{{ optional($examination->examinationStatus)->name ?: '-' }}</td></tr>
                        <tr><th>{{ __('common.branch') }}</th><td>{{ optional($examination->branch)->name ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.operator') }}</th><td>{{ optional($examination->operator)->name ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.mode') }}</th><td>{{ $modeLabels[$examination->mode] ?? ($examination->mode ?: '-') }}</td></tr>
                        <tr><th>{{ __('lba.captured_at') }}</th><td>{{ $fmt($examination->captured_at, 'd/m/Y H:i') }}</td></tr>
                        <tr><th>{{ __('lba.instrument') }}</th><td>{{ $examination->instrument ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.magnification') }}</th><td>{{ $examination->magnification ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.notes') }}</th><td class="lba-rv-note">{{ $examination->notes ?: '-' }}</td></tr>
                    </tbody>
                </table>
            </section>

            {{-- ==================== Penilaian LBA ==================== --}}
            <section class="lba-rv-section">
                <div class="lba-rv-section__title">
                    <span>{{ __('lba.assessment_section') }}</span>
                    <span class="lba-rv-actionbar flex items-center gap-2">
                        <a href="{{ route($routeName . '.workspace', $examination->getRouteKey()) }}" class="btn btn-secondary btn-sm">
                            <i data-lucide="microscope"></i> {{ __('lba.workspace') }}
                        </a>
                        @if($assessment ? $canUpdate : $canCreate)
                            <button type="button" class="btn btn-primary btn-sm" data-modal-target="lba-assessment-modal">
                                <i data-lucide="{{ $assessment ? 'pencil' : 'plus' }}"></i>
                                {{ $assessment ? __('lba.assessment_edit') : __('lba.assessment_add') }}
                            </button>
                        @endif
                    </span>
                </div>

                {{-- Info asesmen dasar --}}
                @if($assessment)
                    <table class="lba-rv-table lba-rv-table--kv lba-rv-avoid-break">
                        <tbody>
                            <tr><th>{{ __('lba.catalog_version') }}</th><td>{{ $assessment->catalog_version ?: '-' }}</td></tr>
                            <tr><th>{{ __('common.status') }}</th><td>{{ $assessment->status ?: '-' }}</td></tr>
                            <tr><th>{{ __('lba.program_phase') }}</th><td>{{ $assessment->program_phase ?: '-' }}</td></tr>
                            <tr><th>{{ __('lba.notes') }}</th><td class="lba-rv-note">{{ $assessment->notes ?: '-' }}</td></tr>
                        </tbody>
                    </table>
                @else
                    <p class="lba-rv-muted">{{ __('lba.assessment_empty') }}</p>
                @endif

                {{-- Fase Program --}}
                <div class="lba-rv-subtitle">{{ __('lba.ws_tab_program') }}</div>
                <table class="lba-rv-table lba-rv-table--kv lba-rv-avoid-break">
                    <tbody>
                        <tr><th>{{ __('lba.program_phase') }}</th><td>{{ optional($assessment)->program_phase ?: '-' }}</td></tr>
                        <tr><th>{{ __('common.brand') }}</th><td>{{ optional(optional($assessment)->brand)->name ?: '-' }}</td></tr>
                    </tbody>
                </table>

                {{-- Observasi Mikroskopis oleh Operator --}}
                <div class="lba-rv-subtitle">{{ __('lba.ws_tab_observation') }}</div>
                <table class="lba-rv-table lba-rv-table--kv">
                    <tbody>
                        <tr><th>{{ __('lba.ws_observation_area') }}</th><td>{{ $examination->observation_area ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.ws_rbc_visual') }}</th><td class="lba-rv-note">{{ $examination->rbc_visual_description ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.ws_cell_distribution') }}</th><td class="lba-rv-note">{{ $examination->cell_distribution_description ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.ws_visible_structure') }}</th><td class="lba-rv-note">{{ $examination->visible_structure_description ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.ws_motion_observation') }}</th><td class="lba-rv-note">{{ $examination->motion_observation ?: '-' }}</td></tr>
                        <tr><th>{{ __('lba.ws_operator_observation') }}</th><td class="lba-rv-note">{{ $examination->operator_observation ?: '-' }}</td></tr>
                    </tbody>
                </table>

                {{-- Hasil Asesmen Indikator --}}
                <div class="lba-rv-subtitle">{{ __('lba.ws_tab_results') }}</div>
                @if($assessmentResults->isNotEmpty())
                    <table class="lba-rv-table">
                        <thead>
                            <tr>
                                <th>{{ __('lba.ws_results_examination') }}</th>
                                <th class="lba-rv-center">{{ __('lba.ws_results_result') }}</th>
                                <th>{{ __('lba.ws_results_note') }}</th>
                                <th>{{ __('common.staff') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assessmentResults as $r)
                                <tr>
                                    <td>{{ optional($r->itemPemeriksaan)->name ?: '-' }}</td>
                                    <td class="lba-rv-center">
                                        @if($r->result)
                                            <span class="lba-rv-badge lba-rv-badge--{{ $r->result }}">{{ $r->result }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="lba-rv-note">{{ $r->note ?: '-' }}</td>
                                    <td>{{ optional($r->staffUser)->name ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="lba-rv-muted">{{ __('lba.ws_results_empty') }}</p>
                @endif

                {{-- Analisis AI --}}
                <div class="lba-rv-subtitle">{{ __('lba.ws_tab_ai') }}</div>
                @if($detections->isNotEmpty() || $jobs->isNotEmpty())
                    @if($jobs->isNotEmpty())
                        <table class="lba-rv-table lba-rv-avoid-break">
                            <thead>
                                <tr>
                                    <th>{{ __('lba.ws_ai_analysis') }}</th>
                                    <th class="lba-rv-center">{{ __('common.status') }}</th>
                                    <th>{{ __('lba.history_date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($jobs->take(10) as $job)
                                    <tr>
                                        <td>{{ $job->model_name ?: __('lba.ws_ai_analysis') }}</td>
                                        <td class="lba-rv-center">{{ $job->status ?: '-' }}</td>
                                        <td>{{ $fmtDt($job->completed_at) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    @if($detections->isNotEmpty())
                        <table class="lba-rv-table lba-rv-avoid-break" style="margin-top:.75rem">
                            <thead>
                                <tr>
                                    <th>{{ __('lba.ws_results_examination') }}</th>
                                    <th class="lba-rv-center">{{ __('lba.ws_results_rate') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($detections->take(15) as $det)
                                    <tr>
                                        <td>{{ $det->label ?: '-' }}</td>
                                        <td class="lba-rv-center">{{ number_format(($det->confidence ?? 0) * 100, 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    <p class="lba-rv-muted" style="margin-top:.5rem;font-size:.75rem">{{ __('lba.ws_ai_hint') }}</p>
                @else
                    <p class="lba-rv-muted">{{ __('lba.ws_ai_jobs_empty') }}</p>
                @endif
            </section>

            {{-- ==================== Riwayat Pemeriksaan ==================== --}}
            <section class="lba-rv-section">
                <div class="lba-rv-section__title"><span>{{ __('lba.history_title') }}</span></div>
                @if($events->isNotEmpty())
                    <table class="lba-rv-table">
                        <thead>
                            <tr>
                                <th>{{ __('lba.history_date') }}</th>
                                <th>{{ __('lba.history_change') }}</th>
                                <th>{{ __('lba.history_note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr>
                                    <td>{{ $fmtDt($event->occurred_at ?: $event->created_at) }}</td>
                                    <td>{!! ($event->from_status ?: '-') . ' &rarr; ' . ($event->to_status ?: '-') !!}</td>
                                    <td class="lba-rv-note">{{ $event->note ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="lba-rv-muted">{{ __('lba.history_empty') }}</p>
                @endif
            </section>
        </article>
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
@endsection
