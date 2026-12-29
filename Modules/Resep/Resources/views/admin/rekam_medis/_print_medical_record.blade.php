@php
    // Bagian tambahan lembar cetak Rekam Medis: Konsultasi, Pemeriksaan LBA,
    // Gambar pemeriksaan LBA, Asesmen LBA, dan Hasil Analisis AI. Setiap bagian
    // hanya dirender bila datanya ada.
    $consultation      = $consultation ?? null;
    $examination       = $examination ?? null;
    $assessment        = $assessment ?? null;
    $assessmentResults = $assessmentResults ?? collect();
    $aiAnalyses        = $aiAnalyses ?? collect();
    $lbaImages         = $lbaImages ?? collect();

    $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
    $fmtDt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '-';

    $aiMd = function (?string $text): string {
        if (trim((string) $text) === '') {
            return '';
        }
        try {
            return \Illuminate\Support\Str::markdown($text);
        } catch (\Throwable $e) {
            return '<p>' . nl2br(e((string) $text)) . '</p>';
        }
    };

    $hasAssessmentInfo = $assessment
        && ($assessment->program_phase || $assessment->brand_id || $assessment->status || $assessment->notes);

    $hasAny = $consultation
        || $examination
        || $lbaImages->isNotEmpty()
        || $hasAssessmentInfo
        || $assessmentResults->isNotEmpty()
        || $aiAnalyses->isNotEmpty();
@endphp

@if($hasAny)
<article class="appointment-report-sheet appointment-report-page appointment-report-page-break resep-print-sheet">
    <div class="appointment-report-heading" style="text-align: center;">
        <h1>{{ __('resep.rekam_medis_title') }}</h1>
    </div>

    {{-- Konsultasi (lba_consultation). --}}
    @if($consultation)
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('resep.rec_consultation') }}</span>
            </div>
            <div class="assessment-print-info">
                <table>
                    <tbody>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.channel') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($consultation->consultationChannel)->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.service_type') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($consultation->serviceType)->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.status') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($consultation->consultationStatus)->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.schedule') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $fmtDt($consultation->scheduled_at) }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.started_at') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $fmtDt($consultation->started_at) }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.ended_at') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $fmtDt($consultation->ended_at) }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.reason') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td class="appointment-report-note">{{ $consultation->reason ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('consultation.summary') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td class="appointment-report-note">{{ $consultation->summary ?: '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Pemeriksaan LBA (lba_examination) + pengambilan sampel. --}}
    @if($examination)
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('resep.rec_examination') }}</span>
            </div>
            <div class="assessment-print-info">
                <table>
                    <tbody>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.no_urut') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $examination->no_urut ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.captured_at') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $fmtDt($examination->captured_at) }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.status') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($examination->examinationStatus)->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.operator') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($examination->operator)->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.mode') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $examination->mode ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.instrument') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $examination->instrument ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.magnification') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ $examination->magnification ?: '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Observasi Mikroskopis oleh Operator. --}}
            @if($examination->observation_area || $examination->rbc_visual_description
                || $examination->cell_distribution_description || $examination->visible_structure_description
                || $examination->motion_observation || $examination->operator_observation)
                <div class="appointment-report-branch-title" style="margin-top: .75rem;">
                    <span>{{ __('lba.ws_tab_observation') }}</span>
                </div>
                <div class="assessment-print-info">
                    <table>
                        <tbody>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_observation_area') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $examination->observation_area ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_rbc_visual') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $examination->rbc_visual_description ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_cell_distribution') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $examination->cell_distribution_description ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_visible_structure') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $examination->visible_structure_description ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_motion_observation') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $examination->motion_observation ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_operator_observation') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $examination->operator_observation ?: '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Pengambilan Sampel (lba_examinations_sample). --}}
            @if($examination->sample)
                <div class="appointment-report-branch-title" style="margin-top: .75rem;">
                    <span>{{ __('lba.ws_sample_title') }}</span>
                </div>
                <div class="assessment-print-info">
                    <table>
                        <tbody>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_sample_type') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td>{{ optional($examination->sample)->sample_type ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_sample_site') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td>{{ optional($examination->sample)->collection_site ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_sample_time') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td>{{ $fmt(optional($examination->sample)->collected_at) }}</td>
                            </tr>
                            <tr>
                                <th class="assessment-print-label">{{ __('lba.ws_sample_prep') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td>{{ optional($examination->sample)->preparation_method ?: '-' }}</td>
                            </tr>
                            @if(optional($examination->sample)->notes)
                                <tr>
                                    <th class="assessment-print-label">{{ __('lba.ws_sample_notes') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td class="appointment-report-note">{{ $examination->sample->notes }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    {{-- Gambar pemeriksaan LBA (lba_images). --}}
    @if($lbaImages->isNotEmpty())
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('resep.rec_images') }}</span>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; margin-top: .5rem;">
                @foreach($lbaImages as $image)
                    <div style="border: 1px solid #cbd5e1; border-radius: .5rem; padding: .35rem;">
                        <img src="{{ route('admin.lba_assessments.image_file', $image->id) }}"
                             alt="{{ $image->original_name ?: __('lba.ws_image_alt') }}"
                             style="width: 100%; height: auto; display: block; border-radius: .25rem;">
                        <div style="margin-top: .25rem; font-size: 10px; color: #475569;">
                            {{ $image->original_name ?: ($image->object_key ?: '-') }}
                            @if($image->captured_at)
                                &middot; {{ $fmtDt($image->captured_at) }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Asesmen LBA (lba_assessment). --}}
    @if($hasAssessmentInfo)
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('resep.rec_assessment') }}</span>
            </div>
            <div class="assessment-print-info">
                <table>
                    <tbody>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.program_phase') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($assessment)->program_phase ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('common.brand') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional(optional($assessment)->brand)->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="assessment-print-label">{{ __('lba.status') }}</th>
                            <td class="assessment-print-colon">:</td>
                            <td>{{ optional($assessment)->status ?: '-' }}</td>
                        </tr>
                        @if(optional($assessment)->notes)
                            <tr>
                                <th class="assessment-print-label">{{ __('common.note') }}</th>
                                <td class="assessment-print-colon">:</td>
                                <td class="appointment-report-note">{{ $assessment->notes }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Hasil Analisis AI (lba_examinations_ai). --}}
    @if($aiAnalyses->isNotEmpty())
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('resep.rec_ai') }}</span>
            </div>
            @foreach($aiAnalyses as $ai)
                <div style="margin-top: .75rem; border: 1px solid #cbd5e1; border-radius: .5rem;">
                    <div style="border-bottom: 1px solid #cbd5e1; padding: .35rem .5rem; font-size: 11px; color: #334155;">
                        {{ __('common.model') }}: <strong>{{ $ai->model_name ?: '-' }}</strong>
                        @if($ai->provider) &middot; {{ $ai->provider }} @endif
                        &middot; {{ $fmtDt($ai->created_at) }}
                    </div>
                    <div style="padding: .5rem; line-height: 1.5;">
                        {!! $aiMd($ai->content) ?: '-' !!}
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Hasil Asesmen Indikator (bila ada, ditampilkan di halaman rekam medis). --}}
    @if($assessmentResults->isNotEmpty())
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('lba.ws_results_title') }}</span>
            </div>
            <div class="appointment-report-table-wrap">
                <table class="appointment-report-table">
                    <thead>
                        <tr>
                            <th style="width: 2.5rem;">{{ __('lba.ws_results_no') }}</th>
                            <th style="width: auto;">{{ __('lba.ws_results_indicator') }}</th>
                            <th style="width: 6rem;">{{ __('lba.ws_results_result') }}</th>
                            <th style="width: 14rem;">{{ __('lba.ws_results_note') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assessmentResults as $r)
                            <tr>
                                <td style="text-align: center;">{{ $loop->iteration }}</td>
                                <td>{{ optional($r->itemPemeriksaan)->translatedName() ?: '-' }}</td>
                                <td style="text-align: center; text-transform: uppercase;">{{ $r->result ?: '-' }}</td>
                                <td class="appointment-report-note">{{ $r->note ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</article>
@endif
