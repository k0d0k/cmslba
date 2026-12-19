@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $patient = $assessment->pelanggan;
        $patientLabel = trim(($patient?->patient_number ?: $patient?->id) . ' ' . ($patient?->name ?? ''));
    @endphp

    {{-- Tombol aksi (tidak ikut tercetak) --}}
    <div class="card mb-4 appointment-report-no-print">
        <div class="card-body flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i data-lucide="printer" aria-hidden="true"></i> {{ __('assessment.print') }}
            </button>
            <a class="btn btn-secondary btn-sm" href="{{ route($routeName . '.show', $assessment->getRouteKey()) }}">
                <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('common.back') }}
            </a>
        </div>
    </div>

    <article class="appointment-report-sheet appointment-report-page">
        {{-- Header: logo & nama mitra + identitas cabang --}}
        <header class="appointment-report-header">
            <div class="appointment-report-logo">
                @if($mitra?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($mitra->logo) }}"
                         alt="{{ $mitra->name }}">
                @else
                    <span>{{ $mitra?->name ?? __('common.mitra') }}</span>
                @endif
            </div>
            <div class="appointment-report-mitra">
                <strong>{{ $mitra?->name ?? __('common.mitra') }}</strong>
                @if($cabang)
                    <span>{{ $cabang->name }}</span>
                    <span>
                        {{ $cabang->phone ?? '' }}
                        @if($cabang->phone && $cabang->email) &middot; @endif
                        {{ $cabang->email ?? '' }}
                    </span>
                @endif
            </div>
        </header>

        <div class="appointment-report-heading">
            <h1>{{ __('assessment.detail_title') }} &middot; {{ $assessment->assessment_number }}</h1>
            <p>{{ $patientLabel ?: '-' }} @if($patientLabel) &middot; @endif {{ optional($assessment->assessment_date)->format('d/m/Y H:i') }}</p>
            <p>
                {{ __('assessment.template') }}: {{ optional($assessment->template)->name ?: '-' }}
                &middot; v{{ optional($assessment->templateVersion)->version ?: '-' }}
                &middot; {{ __('common.status') }}: {{ $assessment->status }}
            </p>
        </div>

        @if($assessment->chief_complaint)
            <section class="appointment-report-branch">
                <div class="appointment-report-branch-title">
                    <span>{{ __('assessment.chief_complaint') }}</span>
                </div>
                <p class="appointment-report-note">{{ $assessment->chief_complaint }}</p>
            </section>
        @endif

        @foreach($assessment->templateVersion->sections as $section)
            <section class="appointment-report-branch">
                <div class="appointment-report-branch-title">
                    <span>{{ __('assessment.section') }}</span>
                    <strong>: {{ $section->name }}</strong>
                </div>

                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th>{{ __('assessment.questions') }}</th>
                                <th>{{ __('assessment.result_summary') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($section->questions as $question)
                                @php
                                    $answer = $assessment->answers->firstWhere('question_id', $question->id);
                                    $value = data_get($answer?->answer_value, 'value', $answer?->answer_text);
                                    if (is_array($value)) {
                                        $value = implode(', ', $value);
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $question->label }}</td>
                                    <td class="appointment-report-note">{{ $value ?: '-' }}{{ $value && $question->unit ? ' ' . $question->unit : '' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="appointment-report-empty">-</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Gambar capture mikroskop untuk section Observasi Mikroskopis --}}
                @if($section->code === 'MICROSCOPIC_OBSERVATION' && $lbaImages->isNotEmpty())
                    <p class="mt-2 font-medium">{{ __('assessment.microscope_images') }}</p>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach($lbaImages as $image)
                            <div class="rounded-md border border-slate-200 p-1">
                                <img src="{{ $image['url'] }}" alt="" class="h-32 w-full rounded object-cover">
                                <p class="mt-1 truncate text-[11px] text-slate-500">{{ $image['label'] }}</p>
                                <p class="truncate text-[10px] text-slate-400">{{ $image['captured_at'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach

        @if($assessment->clinical_notes)
            <section class="appointment-report-branch">
                <div class="appointment-report-branch-title">
                    <span>{{ __('assessment.clinical_notes') }}</span>
                </div>
                <p class="appointment-report-note">{{ $assessment->clinical_notes }}</p>
            </section>
        @endif

        @if($assessment->diagnoses->isNotEmpty())
            <section class="appointment-report-branch">
                <div class="appointment-report-branch-title">
                    <span>{{ __('assessment.diagnoses') }}</span>
                </div>
                @foreach($assessment->diagnoses as $diagnosis)
                    <p class="appointment-report-note">{{ $diagnosis->diagnosis_name }} {{ $diagnosis->diagnosis_code }}</p>
                @endforeach
            </section>
        @endif

        @if($assessment->plans->isNotEmpty())
            <section class="appointment-report-branch">
                <div class="appointment-report-branch-title">
                    <span>{{ __('assessment.plans') }}</span>
                </div>
                @foreach($assessment->plans as $plan)
                    <p class="appointment-report-note">{{ $plan->title }} &middot; {{ $plan->status }}</p>
                @endforeach
            </section>
        @endif
    </article>
@endsection
