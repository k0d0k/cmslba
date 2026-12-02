@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="space-y-4">
        <div class="card">
            <div class="card-header flex items-center justify-between gap-3">
                <div>
                    <h1 class="font-semibold">{{ $title }} · {{ $assessment->assessment_number }}</h1>
                    <p class="text-sm font-normal text-slate-500">{{ optional($assessment->pelanggan)->name }} · {{ optional($assessment->assessment_date)->format('d/m/Y H:i') }}</p>
                </div>
                <div class="flex gap-2">
                    @if($assessment->pelanggan)
                        <a class="btn btn-secondary btn-sm" href="{{ route('admin.pelanggan.dashboard', $assessment->pelanggan->slug) }}"><i data-lucide="layout-dashboard"></i> {{ __('assessment.patient_dashboard') }}</a>
                    @endif
                    <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.index') }}"><i data-lucide="arrow-left"></i> {{ __('common.back') }}</a>
                </div>
            </div>
            <div class="card-body grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div><label class="form-label">{{ __('assessment.template') }}</label><div class="form-control bg-slate-50">{{ optional($assessment->template)->name ?: '-' }} · v{{ optional($assessment->templateVersion)->version ?: '-' }}</div></div>
                <div><label class="form-label">{{ __('common.status') }}</label><div class="form-control bg-slate-50">{{ $assessment->status }}</div></div>
                <div><label class="form-label">{{ __('assessment.appointment') }}</label><div class="form-control bg-slate-50">{{ $assessment->appointment_id ?: '-' }}</div></div>
                <div><label class="form-label">{{ __('assessment.chief_complaint') }}</label><div class="form-control bg-slate-50">{{ $assessment->chief_complaint ?: '-' }}</div></div>
            </div>
        </div>

        @foreach($assessment->templateVersion->sections as $section)
            <section class="card">
                <div class="card-header">{{ $section->name }}</div>
                <div class="card-body grid gap-4 sm:grid-cols-2">
                    @foreach($section->questions as $question)
                        @php
                            $answer = $assessment->answers->firstWhere('question_id', $question->id);
                            $value = data_get($answer?->answer_value, 'value', $answer?->answer_text);
                            if (is_array($value)) $value = implode(', ', $value);
                        @endphp
                        <div>
                            <label class="form-label">{{ $question->label }}</label>
                            <div class="form-control min-h-10 bg-slate-50 whitespace-pre-line">{{ $value ?: '-' }}{{ $value && $question->unit ? ' ' . $question->unit : '' }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        @if($assessment->clinical_notes)
            <section class="card">
                <div class="card-header">{{ __('assessment.clinical_notes') }}</div>
                <div class="card-body whitespace-pre-line">{{ $assessment->clinical_notes }}</div>
            </section>
        @endif

        @if($assessment->diagnoses->isNotEmpty() || $assessment->plans->isNotEmpty())
            <div class="grid gap-4 lg:grid-cols-2">
                <section class="card">
                    <div class="card-header">{{ __('assessment.diagnoses') }}</div>
                    <div class="card-body">
                        @forelse($assessment->diagnoses as $diagnosis)
                            <p class="mb-2"><strong>{{ $diagnosis->diagnosis_name }}</strong> {{ $diagnosis->diagnosis_code }}</p>
                        @empty
                            <p class="text-sm text-slate-400">-</p>
                        @endforelse
                    </div>
                </section>
                <section class="card">
                    <div class="card-header">{{ __('assessment.plans') }}</div>
                    <div class="card-body">
                        @forelse($assessment->plans as $plan)
                            <p class="mb-2"><strong>{{ $plan->title }}</strong> · {{ $plan->status }}</p>
                        @empty
                            <p class="text-sm text-slate-400">-</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>
@endsection
