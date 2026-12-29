@extends('layouts.admin')

@section('title', $title)

@section('content')
@php
    // Laporan Rekam Medis mandiri (A4) — tidak memakai template resep.
    $details = collect($resep->details ?? []);
    $waktuOptions = (array) __('resep.waktu_minum_options');
    $saatOptions  = (array) __('resep.saat_minum_options');
    $satuanOptions = (array) __('resep.satuan_options');

    $fmt   = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
    $fmtDt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '-';

    $birthDate = optional($patient)->date_of_birth ?: optional($patient)->birth_date;
    $visitDate = optional($appointment)->booking_date ?: optional($appointment)->starts_at;

    // No. Rekam Medis diturunkan dari no. pasien, hanya prefix "PAT-" diganti "RKM-".
    $patientNumber = (string) (optional($patient)->patient_number ?? '');
    $medicalRecordNo = $patientNumber !== ''
        ? preg_replace('/^PAT-/i', 'RKM-', $patientNumber)
        : '-';

    $sexRaw = optional($patient)->sex;
    $sexLabel = match ($sexRaw) {
        'male'   => __('common.male'),
        'female' => __('common.female'),
        default  => $sexRaw ?: '-',
    };

    // Label warna status resep (draft/ready/dispensed/cancelled).
    $statusMeta = [
        'draft'     => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        'ready'     => ['bg' => '#fef3c7', 'fg' => '#b45309'],
        'dispensed' => ['bg' => '#d1fae5', 'fg' => '#047857'],
        'redeemed'  => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        'cancelled' => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];
    $resepStatusLabels = [
        'draft'     => __('resep.status_draft'),
        'ready'     => __('resep.status_ready'),
        'dispensed' => __('resep.status_dispensed'),
        'redeemed'  => __('resep.status_redeemed'),
        'cancelled' => __('resep.status_cancelled'),
    ];
    $resepStatus = (string) ($resep->status ?? '');
    $statusStyle = $statusMeta[$resepStatus] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
    $statusLabel = $resepStatusLabels[$resepStatus] ?? ($resepStatus ?: '-');

    // Markdown hasil analisis AI. HTML bawaan konten dirender (tidak di-escape)
    // agar tag tidak ikut tercetak sebagai teks.
    $aiMd = function (?string $text): string {
        if (trim((string) $text) === '') {
            return '';
        }
        try {
            return \Illuminate\Support\Str::markdown($text, ['html_input' => 'allow']);
        } catch (\Throwable $e) {
            return '<p>' . nl2br(e((string) $text)) . '</p>';
        }
    };

    $hasObservation = $examination && (
        $examination->observation_area || $examination->rbc_visual_description
        || $examination->cell_distribution_description || $examination->visible_structure_description
        || $examination->motion_observation || $examination->operator_observation
    );
    $hasAssessmentInfo = $assessment && (
        $assessment->program_phase || $assessment->brand_id || $assessment->status || $assessment->notes
    );
    $hasAssessmentData = $consultation || $examination || $lbaImages->isNotEmpty()
        || $assessmentResults->isNotEmpty() || $aiAnalyses->isNotEmpty() || $hasAssessmentInfo;
@endphp

<style>
    .mr-doc { margin: 0 auto; width: 210mm; min-height: 297mm; background: #fff; color: #0f172a;
        font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        font-size: 12px; line-height: 1.5; padding: 14mm 13mm; box-shadow: 0 6px 24px rgba(15,23,42,.12); border-radius: 6px; }
    .mr-head { display: flex; align-items: flex-start; gap: 14px; padding-bottom: 12px; border-bottom: 2px solid var(--color-primary, #087f80); }
    .mr-logo { flex: 0 0 66px; width: 66px; height: 66px; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;
        display: flex; align-items: center; justify-content: center; background: #f8fafc; color: #64748b; font-size: 10px; text-align: center; padding: 4px; }
    .mr-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
    .mr-head-body { flex: 1 1 auto; min-width: 0; }
    .mr-mitra { font-size: 17px; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .mr-cabang { font-size: 13px; font-weight: 600; color: #334155; margin-top: 1px; }
    .mr-contact { font-size: 11px; color: #475569; margin-top: 4px; display: flex; flex-direction: column; gap: 1px; }
    .mr-head-side { flex: 0 0 auto; text-align: right; font-size: 11px; color: #475569; }
    .mr-tag { display: inline-block; padding: 2px 10px; border-radius: 999px; background: var(--color-primary, #087f80); color: #fff;
        font-weight: 600; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; }
    .mr-title { text-align: center; margin: 16px 0 4px; }
    .mr-title h1 { margin: 0; font-size: 19px; font-weight: 700; letter-spacing: 3px; text-transform: uppercase; color: #0f172a; }
    .mr-title .mr-sub { margin-top: 3px; font-size: 11px; color: #64748b; }
    .mr-section { margin-top: 16px; }
    .mr-section-title { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; text-transform: uppercase;
        letter-spacing: .6px; color: #0f172a; margin: 0 0 8px; }
    .mr-section-title::before { content: ''; width: 4px; height: 14px; border-radius: 2px; background: var(--color-primary, #087f80); }
    .mr-section-title::after { content: ''; flex: 1; height: 1px; background: #e2e8f0; }
    .mr-sub-title { font-size: 11px; font-weight: 700; color: #0f766e; text-transform: uppercase; letter-spacing: .4px; margin: 12px 0 6px; }
    .mr-grid { display: grid; gap: 2px 28px; }
    .mr-grid.c2 { grid-template-columns: 1fr 1fr; }
    .mr-kv { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .mr-kv td { padding: 2.5px 0; vertical-align: top; }
    .mr-kv .k { width: 42%; color: #64748b; }
    .mr-kv .s { width: 10px; color: #94a3b8; }
    .mr-kv .v { color: #0f172a; word-break: break-word; }
    .mr-table { width: 100%; border-collapse: collapse; margin-top: 2px; }
    .mr-table th, .mr-table td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 11px; vertical-align: top; text-align: left; }
    .mr-table thead th { background: var(--color-primary, #087f80); color: #fff; font-weight: 600; }
    .mr-table tbody tr:nth-child(even) { background: #f8fafc; }
    .mr-empty { text-align: center; color: #94a3b8; }
    .mr-note { white-space: pre-line; color: #334155; }
    .mr-badge { display: inline-block; padding: 1px 9px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
    .mr-images { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 4px; }
    .mr-image { border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px; background: #fff; }
    .mr-image img { width: 100%; height: auto; display: block; border-radius: 4px; }
    .mr-image .cap { font-size: 10px; color: #64748b; margin-top: 3px; }
    .mr-ai { border: 1px solid #e2e8f0; border-radius: 8px; margin-top: 8px; overflow: hidden; }
    .mr-ai-h { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 5px 9px; font-size: 10.5px; color: #334155; }
    .mr-ai-b { padding: 7px 10px; line-height: 1.55; }
    .mr-ai-b h1, .mr-ai-b h2, .mr-ai-b h3 { font-size: 12px; margin: .5em 0 .25em; }
    .mr-ai-b ul, .mr-ai-b ol { margin: .25em 0 .25em 1.1em; padding: 0; }
    .mr-ai-b p { margin: .25em 0; }
    .mr-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 26px; text-align: center; }
    .mr-sign .sp { height: 54px; }
    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        main.p-4 { padding: 0 !important; }
        body { background: #fff !important; }
        .mr-doc { width: auto; min-height: 0; padding: 0; box-shadow: none; border-radius: 0; }
        /* Konten dibiarkan mengalir antar halaman (mis. analisis AI mengisi sisa
           halaman lalu lanjut ke halaman berikutnya). Hanya judul yang dijaga
           tetap menempel dengan isinya, dan potongan kecil (baris tabel/gambar)
           yang tidak dipotong. */
        .mr-section-title, .mr-sub-title, .mr-ai-h { break-after: avoid; }
        .mr-table tr, .mr-kv tr, .mr-image { break-inside: avoid; }
        .mr-section, .mr-ai { break-inside: auto; }
        .mr-ai { overflow: visible; }
        .mr-table thead { display: table-header-group; }
    }
</style>

{{-- Tombol aksi (tidak ikut tercetak). --}}
<div class="card mb-4 appointment-report-no-print">
    <div class="card-body flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i data-lucide="printer" aria-hidden="true"></i> {{ __('resep.print') }}
        </button>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.rekam_medis.index') }}">
            <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('common.back') }}
        </a>
    </div>
</div>

<article class="mr-doc">
    {{-- Header: identitas mitra & cabang (logo, telepon, email, alamat). --}}
    <header class="mr-head">
        <div class="mr-logo">
            @if(!empty($mitra?->logo))
                <img src="{{ \Illuminate\Support\Facades\Storage::url($mitra->logo) }}" alt="{{ $mitra->name }}">
            @else
                <span>{{ $mitra?->name ?? __('common.mitra') }}</span>
            @endif
        </div>
        <div class="mr-head-body">
            <div class="mr-mitra">{{ $mitra?->name ?? __('common.mitra') }}</div>
            @if($cabang)
                <div class="mr-cabang">{{ $cabang->name }}</div>
            @endif
            <div class="mr-contact">
                @if(optional($cabang)->phone)<span>{{ __('common.phone') }}: {{ $cabang->phone }}</span>@endif
                @if(optional($cabang)->email)<span>{{ __('common.email') }}: {{ $cabang->email }}</span>@endif
                @if(optional($cabang)->address)<span>{{ __('common.address') }}: {{ $cabang->address }}</span>@endif
            </div>
        </div>
        <div class="mr-head-side">
            <span class="mr-tag">{{ __('resep.rekam_medis_title') }}</span>
            <div style="margin-top: 6px;">
                {{ __('resep.rec_no') }}<br>
                <strong>{{ $medicalRecordNo }}</strong>
            </div>
            <div style="margin-top: 4px;">
                {{ __('resep.visit_date') }}<br>
                <strong>{{ $visitDate ? $fmt($visitDate, 'd/m/Y H:i') : '-' }}</strong>
            </div>
        </div>
    </header>

    {{-- Judul dokumen. --}}
    <div class="mr-title">
        <h1>{{ __('resep.rekam_medis_title') }}</h1>
        <div class="mr-sub">{{ $mitra?->name }}@if($cabang) &middot; {{ $cabang->name }}@endif</div>
    </div>

    {{-- 1. Data Pasien. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('resep.patient_data') }}</h2>
        <div class="mr-grid c2">
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('resep.patient_name') }}</td><td class="s">:</td><td class="v">{{ optional($patient)->name ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.patient_number') }}</td><td class="s">:</td><td class="v">{{ optional($patient)->patient_number ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.sex') }}</td><td class="s">:</td><td class="v">{{ $sexLabel }}</td></tr>
                    <tr><td class="k">{{ __('common.birthday') }}</td><td class="s">:</td><td class="v">{{ $birthDate ? $fmt($birthDate) : '-' }}</td></tr>
                </tbody>
            </table>
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('common.phone') }}</td><td class="s">:</td><td class="v">{{ optional($patient)->phone ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.email') }}</td><td class="s">:</td><td class="v">{{ optional($patient)->email ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.address') }}</td><td class="s">:</td><td class="v">{{ optional($patient)->address ?: '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- 2. Data Janji Temu. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('resep.rec_appointment') }}</h2>
        <div class="mr-grid c2">
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('resep.visit_no') }}</td><td class="s">:</td><td class="v">{{ optional($appointment)->no_urut ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.branch') }}</td><td class="s">:</td><td class="v">{{ optional(optional($appointment)->branch)->name ?: (optional($cabang)->name ?: '-') }}</td></tr>
                </tbody>
            </table>
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('lba.service_type') }}</td><td class="s">:</td><td class="v">{{ optional(optional($appointment)->serviceType)->name ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.visit_date') }}</td><td class="s">:</td><td class="v">{{ $visitDate ? $fmt($visitDate, 'd/m/Y H:i') : '-' }}</td></tr>
                </tbody>
            </table>
        </div>
        @if(optional($appointment)->notes)
            <table class="mr-kv" style="margin-top: 4px;">
                <tbody>
                    <tr><td class="k">{{ __('common.note') }}</td><td class="s">:</td><td class="v mr-note">{{ $appointment->notes }}</td></tr>
                </tbody>
            </table>
        @endif
    </section>

    {{-- 3. Data Resep. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('resep.rec_resep') }}</h2>
        <div class="mr-grid c2">
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('resep.no_urut') }}</td><td class="s">:</td><td class="v">{{ optional($resep->counter)->no_urut ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.status') }}</td><td class="s">:</td>
                        <td class="v"><span class="mr-badge" style="background: {{ $statusStyle['bg'] }}; color: {{ $statusStyle['fg'] }}">{{ $statusLabel }}</span></td></tr>
                </tbody>
            </table>
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('resep.signed_by') }}</td><td class="s">:</td><td class="v">{{ optional($resep->signedBy)->name ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.signed_date') }}</td><td class="s">:</td><td class="v">{{ $resep->signed_date ? $fmt($resep->signed_date, 'd/m/Y H:i') : '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.dispensing_by') }}</td><td class="s">:</td><td class="v">{{ optional($resep->dispensingBy)->name ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.dispensing_date') }}</td><td class="s">:</td><td class="v">{{ $resep->dispensing_date ? $fmt($resep->dispensing_date, 'd/m/Y H:i') : '-' }}</td></tr>
                </tbody>
            </table>
        </div>

        @if($resep->diagnosis)
            <table class="mr-kv" style="margin-top: 4px;"><tbody>
                <tr><td class="k">{{ __('resep.diagnosis') }}</td><td class="s">:</td><td class="v mr-note">{{ $resep->diagnosis }}</td></tr>
            </tbody></table>
        @endif
        @if($resep->notes)
            <table class="mr-kv"><tbody>
                <tr><td class="k">{{ __('common.note') }}</td><td class="s">:</td><td class="v mr-note">{{ $resep->notes }}</td></tr>
            </tbody></table>
        @endif

        <div class="mr-sub-title">{{ __('resep.obat') }}</div>
        <table class="mr-table">
            <thead>
                <tr>
                    <th style="width: 2.2rem;">No</th>
                    <th style="width: auto;">{{ __('common.brand') }}</th>
                    <th style="width: 7rem;">{{ __('resep.waktu_minum') }}</th>
                    <th style="width: 7rem;">{{ __('resep.saat_minum') }}</th>
                    <th style="width: 4rem;">{{ __('resep.dosis') }}</th>
                    <th style="width: 5rem;">{{ __('resep.satuan') }}</th>
                    <th style="width: 9rem;">{{ __('common.note') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($details as $i => $detail)
                    <tr>
                        <td style="text-align: center;">{{ $i + 1 }}</td>
                        <td>{{ optional($detail->brand)->name ?: '-' }}</td>
                        <td>{{ $waktuOptions[$detail->waktu_minum] ?? ($detail->waktu_minum ?: '-') }}</td>
                        <td>{{ $saatOptions[$detail->saat_minum] ?? ($detail->saat_minum ?: '-') }}</td>
                        <td style="text-align: center;">{{ $detail->dosis ?: '-' }}</td>
                        <td>{{ $satuanOptions[$detail->satuan] ?? ($detail->satuan ?: '-') }}</td>
                        <td class="mr-note">{{ $detail->note ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="mr-empty">-</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- 3b. Riwayat Status Resep (patient_resep_status_histories). --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('resep.history_title') }}</h2>
        <table class="mr-table">
            <thead>
                <tr>
                    <th style="width: 2.2rem;">No</th>
                    <th style="width: 12rem;">{{ __('common.status') }}</th>
                    <th style="width: auto;">{{ __('common.note') }}</th>
                    <th style="width: 10rem;">{{ __('common.user') }}</th>
                    <th style="width: 8.5rem;">{{ __('common.time') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(collect($resep->statusHistories ?? []) as $i => $h)
                    @php
                        $toLabel = $h->to_status ? ($resepStatusLabels[$h->to_status] ?? $h->to_status) : '-';
                        $fromLabel = $h->from_status ? ($resepStatusLabels[$h->from_status] ?? $h->from_status) : null;
                        $toStyle = $statusMeta[$h->to_status] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $i + 1 }}</td>
                        <td>
                            @if($fromLabel)
                                <span style="color: #64748b;">{{ $fromLabel }}</span> &rarr;
                            @endif
                            <span class="mr-badge" style="background: {{ $toStyle['bg'] }}; color: {{ $toStyle['fg'] }}">{{ $toLabel }}</span>
                        </td>
                        <td class="mr-note">{{ $h->note ?: '-' }}</td>
                        <td>{{ optional($h->changedBy)->name ?: '-' }}</td>
                        <td>{{ $h->changed_at ? $fmt($h->changed_at, 'd/m/Y H:i') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="mr-empty">{{ __('resep.history_empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- 4. Data Asesmen LBA (konsultasi, pemeriksaan, hasil indikator, gambar, AI). --}}
    @if($hasAssessmentData)
        <section class="mr-section">
            <h2 class="mr-section-title">{{ __('resep.rec_assesment_data') }}</h2>

            {{-- Konsultasi. --}}
            @if($consultation)
                <div class="mr-sub-title">{{ __('resep.rec_consultation') }}</div>
                <div class="mr-grid c2">
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('consultation.channel') }}</td><td class="s">:</td><td class="v">{{ optional($consultation->consultationChannel)->name ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.service_type') }}</td><td class="s">:</td><td class="v">{{ optional($consultation->serviceType)->name ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('consultation.status') }}</td><td class="s">:</td><td class="v">{{ optional($consultation->consultationStatus)->name ?: '-' }}</td></tr>
                    </tbody></table>
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('consultation.schedule') }}</td><td class="s">:</td><td class="v">{{ $fmtDt($consultation->scheduled_at) }}</td></tr>
                        <tr><td class="k">{{ __('consultation.started_at') }}</td><td class="s">:</td><td class="v">{{ $fmtDt($consultation->started_at) }}</td></tr>
                        <tr><td class="k">{{ __('consultation.ended_at') }}</td><td class="s">:</td><td class="v">{{ $fmtDt($consultation->ended_at) }}</td></tr>
                    </tbody></table>
                </div>
                @if($consultation->reason)
                    <table class="mr-kv" style="margin-top: 4px;"><tbody>
                        <tr><td class="k">{{ __('consultation.reason') }}</td><td class="s">:</td><td class="v mr-note js-richtext-view">{!! $consultation->reason !!}</td></tr>
                    </tbody></table>
                @endif
                @if($consultation->summary)
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('consultation.summary') }}</td><td class="s">:</td><td class="v mr-note js-richtext-view">{!! $consultation->summary !!}</td></tr>
                    </tbody></table>
                @endif
            @endif

            {{-- Pemeriksaan LBA + observasi + sampel. --}}
            @if($examination)
                <div class="mr-sub-title">{{ __('resep.rec_examination') }}</div>
                <div class="mr-grid c2">
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('lba.no_urut') }}</td><td class="s">:</td><td class="v">{{ $examination->no_urut ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.captured_at') }}</td><td class="s">:</td><td class="v">{{ $fmtDt($examination->captured_at) }}</td></tr>
                        <tr><td class="k">{{ __('lba.status') }}</td><td class="s">:</td><td class="v">{{ optional($examination->examinationStatus)->name ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.operator') }}</td><td class="s">:</td><td class="v">{{ optional($examination->operator)->name ?: '-' }}</td></tr>
                    </tbody></table>
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('lba.mode') }}</td><td class="s">:</td><td class="v">{{ $examination->mode ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.instrument') }}</td><td class="s">:</td><td class="v">{{ $examination->instrument ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.magnification') }}</td><td class="s">:</td><td class="v">{{ $examination->magnification ?: '-' }}</td></tr>
                    </tbody></table>
                </div>

                @if($hasObservation)
                    <div class="mr-sub-title">{{ __('lba.ws_tab_observation') }}</div>
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('lba.ws_observation_area') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->observation_area ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.ws_rbc_visual') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->rbc_visual_description ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.ws_cell_distribution') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->cell_distribution_description ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.ws_visible_structure') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->visible_structure_description ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.ws_motion_observation') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->motion_observation ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('lba.ws_operator_observation') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->operator_observation ?: '-' }}</td></tr>
                    </tbody></table>
                @endif

                @if($examination->sample)
                    <div class="mr-sub-title">{{ __('lba.ws_sample_title') }}</div>
                    <div class="mr-grid c2">
                        <table class="mr-kv"><tbody>
                            <tr><td class="k">{{ __('lba.ws_sample_type') }}</td><td class="s">:</td><td class="v">{{ optional($examination->sample)->sample_type ?: '-' }}</td></tr>
                            <tr><td class="k">{{ __('lba.ws_sample_site') }}</td><td class="s">:</td><td class="v">{{ optional($examination->sample)->collection_site ?: '-' }}</td></tr>
                        </tbody></table>
                        <table class="mr-kv"><tbody>
                            <tr><td class="k">{{ __('lba.ws_sample_time') }}</td><td class="s">:</td><td class="v">{{ $fmt(optional($examination->sample)->collected_at) }}</td></tr>
                            <tr><td class="k">{{ __('lba.ws_sample_prep') }}</td><td class="s">:</td><td class="v">{{ optional($examination->sample)->preparation_method ?: '-' }}</td></tr>
                        </tbody></table>
                    </div>
                    @if(optional($examination->sample)->notes)
                        <table class="mr-kv" style="margin-top: 4px;"><tbody>
                            <tr><td class="k">{{ __('lba.ws_sample_notes') }}</td><td class="s">:</td><td class="v mr-note">{{ $examination->sample->notes }}</td></tr>
                        </tbody></table>
                    @endif
                @endif
            @endif

            {{-- Asesmen LBA (ringkasan). --}}
            @if($hasAssessmentInfo)
                <div class="mr-sub-title">{{ __('resep.rec_assessment') }}</div>
                <div class="mr-grid c2">
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('lba.program_phase') }}</td><td class="s">:</td><td class="v">{{ optional($assessment)->program_phase ?: '-' }}</td></tr>
                        <tr><td class="k">{{ __('common.brand') }}</td><td class="s">:</td><td class="v">{{ optional(optional($assessment)->brand)->name ?: '-' }}</td></tr>
                    </tbody></table>
                    <table class="mr-kv"><tbody>
                        <tr><td class="k">{{ __('lba.status') }}</td><td class="s">:</td><td class="v">{{ optional($assessment)->status ?: '-' }}</td></tr>
                    </tbody></table>
                </div>
                @if(optional($assessment)->notes)
                    <table class="mr-kv" style="margin-top: 4px;"><tbody>
                        <tr><td class="k">{{ __('common.note') }}</td><td class="s">:</td><td class="v mr-note">{{ $assessment->notes }}</td></tr>
                    </tbody></table>
                @endif
            @endif

            {{-- Hasil asesmen indikator. --}}
            @if($assessmentResults->isNotEmpty())
                <div class="mr-sub-title">{{ __('lba.ws_results_title') }}</div>
                <table class="mr-table">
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
                                <td class="mr-note">{{ $r->note ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- Gambar pemeriksaan LBA. --}}
            @if($lbaImages->isNotEmpty())
                <div class="mr-sub-title">{{ __('resep.rec_images') }}</div>
                <div class="mr-images">
                    @foreach($lbaImages as $image)
                        <div class="mr-image">
                            <img src="{{ route('admin.lba_assessments.image_file', $image->id) }}"
                                 alt="{{ $image->original_name ?: __('lba.ws_image_alt') }}">
                            <div class="cap">
                                {{ $image->original_name ?: ($image->object_key ?: '-') }}
                                @if($image->captured_at) &middot; {{ $fmtDt($image->captured_at) }}@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Hasil analisis AI. --}}
            @if($aiAnalyses->isNotEmpty())
                <div class="mr-sub-title">{{ __('resep.rec_ai') }}</div>
                @foreach($aiAnalyses as $ai)
                    <div class="mr-ai">
                        <div class="mr-ai-h">
                            {{ __('common.model') }}: <strong>{{ $ai->model_name ?: '-' }}</strong>
                            @if($ai->provider) &middot; {{ $ai->provider }}@endif
                            &middot; {{ $fmtDt($ai->created_at) }}
                        </div>
                        <div class="mr-ai-b">{!! $aiMd($ai->content) ?: '-' !!}</div>
                    </div>
                @endforeach
            @endif
        </section>
    @endif

    {{-- Tanda tangan penanggung jawab. --}}
    <div class="mr-sign">
        <div>
            <div>{{ __('resep.signed_by') }}</div>
            <div class="sp"></div>
            <div>( {{ optional($resep->signedBy)->name ?: '.........................' }} )</div>
        </div>
        <div>
            <div>{{ __('resep.dispensing_by') }}</div>
            <div class="sp"></div>
            <div>( {{ optional($resep->dispensingBy)->name ?: '.........................' }} )</div>
        </div>
    </div>
</article>
@endsection
