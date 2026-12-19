@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $patient = $assessment->pelanggan;
        $birthDate = $patient?->date_of_birth ?: $patient?->birth_date;
        $sexLabels = ['male' => __('assessment.sex_male'), 'female' => __('assessment.sex_female')];

        // Usia dihitung otomatis dari tanggal lahir ke tanggal hari ini (Tahun & Bulan).
        $ageText = '-';
        if ($birthDate) {
            $diff = \Illuminate\Support\Carbon::parse($birthDate)->diff(now());
            $parts = [];
            if ($diff->y) { $parts[] = $diff->y . ' ' . __('assessment.age_year'); }
            if ($diff->m) { $parts[] = $diff->m . ' ' . __('assessment.age_month'); }
            if (empty($parts)) { $parts[] = $diff->d . ' ' . __('assessment.age_day'); }
            $ageText = implode(' ', $parts);
        }
    @endphp

    {{-- Saat mencetak: sembunyikan footer layout (copyright). --}}
    <style>
        @media print {
            footer { display: none !important; }
        }
    </style>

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

        {{-- Data pasien & detail asesmen --}}
        <div class="assessment-print-info">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('assessment.patient_data') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('assessment.patient_number') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $patient?->patient_number ?: $patient?->id ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('assessment.patient_name') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $patient?->name ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('common.sex') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $sexLabels[$patient?->sex] ?? ($patient?->sex ?: '-') }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label" >{{ __('common.birthday') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td class="assessment-print-value" style="text-align: left;">{{ $birthDate ? \Illuminate\Support\Carbon::parse($birthDate)->format('d/m/Y') : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('assessment.age') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $ageText }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('assessment.assessment_detail') }}</th></tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('assessment.assessment_date') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td class="assessment-print-value" style="text-align: left;">{{ optional($assessment->assessment_date)->format('d/m/Y H:i') ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('assessment.assessment_number') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ $assessment->assessment_number ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="assessment-print-label">{{ __('assessment.template') }}</th>
                                        <td class="assessment-print-colon">:</td>
                                        <td>{{ optional($assessment->template)->name ?: '-' }} &middot; v{{ optional($assessment->templateVersion)->version ?: '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>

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
                    <strong>: {{ $section->translatedName() }}</strong>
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
                                    <td>{{ $question->translatedLabel() }}</td>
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
