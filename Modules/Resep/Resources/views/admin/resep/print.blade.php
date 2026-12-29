@extends('layouts.admin')

@section('title', $title)

@section('content')
@php
    use Modules\Resep\Services\ResepTemplateService;

    // Lembar resep A4 mandiri — tata letak mengikuti admin/rekam_medis/{id}/print.
    // Konfigurasi Template Resep (title, header/footer note, show_*) tetap dipakai.
    $config = $config ?? ResepTemplateService::config();

    $appointment = $resep->appointment;
    $patient = $resep->pelanggan ?: optional($appointment)->patient;
    $details = collect($resep->details ?? []);

    $docTitle   = ResepTemplateService::pick($config, 'title') ?: __('resep.print_title');
    $headerNote = ResepTemplateService::pick($config, 'header_note');
    $footerNote = ResepTemplateService::pick($config, 'footer_note');
    $reportHtml = ResepTemplateService::pick($config, 'report_html');

    $waktuOptions  = (array) __('resep.waktu_minum_options');
    $saatOptions   = (array) __('resep.saat_minum_options');
    $satuanOptions = (array) __('resep.satuan_options');

    $fmt   = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
    $fmtDt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '-';

    $visitDate = optional($appointment)->booking_date ?: optional($appointment)->starts_at;
    $birthDate = optional($patient)->date_of_birth ?: optional($patient)->birth_date;
    $resepNo   = optional($resep->counter)->no_urut;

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

    // Halaman kedua: hasil asesmen indikator dari pemeriksaan LBA (bila ada).
    $results = collect($assessmentResults ?? []);
    $hasResults = $results->isNotEmpty() || $examinationNoUrut || $examinationCapturedAt;
    $countHijau  = $results->where('result', 'hijau')->count();
    $countKuning = $results->where('result', 'kuning')->count();
    $countMerah  = $results->where('result', 'merah')->count();
    $countUnrated = max(0, (int) ($totalIndicators ?? $results->count()) - (int) $results->sum('rate'));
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
    .mr-summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 10px; }
    .mr-summary .mr-card { border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 8px; text-align: center; background: #f8fafc; }
    .mr-summary .mr-card span { display: block; font-size: 10px; color: #64748b; }
    .mr-summary .mr-card strong { font-size: 16px; }
    .mr-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 26px; text-align: center; }
    .mr-sign .sp { height: 54px; }
    .mr-footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 11px; color: #64748b; }
    .mr-page-break { break-before: page; page-break-before: always; }
    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        main.p-4 { padding: 0 !important; }
        body { background: #fff !important; }
        .mr-doc { width: auto; min-height: 0; padding: 0; box-shadow: none; border-radius: 0; }
        .mr-section-title, .mr-sub-title { break-after: avoid; }
        .mr-table tr, .mr-kv tr { break-inside: avoid; }
        .mr-section { break-inside: auto; }
        .mr-table thead { display: table-header-group; }
    }
</style>

{{-- Tombol aksi (tidak ikut tercetak). --}}
<div class="card mb-4 appointment-report-no-print">
    <div class="card-body flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i data-lucide="printer" aria-hidden="true"></i> {{ __('resep.print') }}
        </button>
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.resep_queue.index') }}">
            <i data-lucide="arrow-left" aria-hidden="true"></i> {{ __('common.back') }}
        </a>
    </div>
</div>

<article class="mr-doc">
    {{-- Header: identitas mitra & cabang (logo, telepon, email, alamat). --}}
    <header class="mr-head">
        @if(!empty($config['show_logo']))
            <div class="mr-logo">
                @if($mitra?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($mitra->logo) }}" alt="{{ $mitra->name }}">
                @else
                    <span>{{ $mitra?->name ?? __('common.mitra') }}</span>
                @endif
            </div>
        @endif
        <div class="mr-head-body">
            @if(!empty($config['show_mitra']))
                <div class="mr-mitra">{{ $mitra?->name ?? __('common.mitra') }}</div>
            @endif
            @if($cabang && !empty($config['show_cabang']))
                <div class="mr-cabang">{{ $cabang->name }}</div>
            @endif
            <div class="mr-contact">
                @if($cabang && !empty($config['show_phone']) && $cabang->phone)<span>{{ __('common.phone') }}: {{ $cabang->phone }}</span>@endif
                @if($cabang && !empty($config['show_email']) && $cabang->email)<span>{{ __('common.email') }}: {{ $cabang->email }}</span>@endif
                @if($cabang && !empty($config['show_address']) && $cabang->address)<span>{{ __('common.address') }}: {{ $cabang->address }}</span>@endif
                @if($headerNote !== '')<span>{{ $headerNote }}</span>@endif
            </div>
        </div>
        <div class="mr-head-side">
            <span class="mr-tag">{{ $docTitle }}</span>
            <div style="margin-top: 6px;">
                {{ __('resep.no_urut') }}<br>
                <strong>{{ $resepNo ?: '-' }}</strong>
            </div>
            <div style="margin-top: 4px;">
                {{ __('resep.visit_date') }}<br>
                <strong>{{ $visitDate ? $fmt($visitDate, 'd/m/Y H:i') : '-' }}</strong>
            </div>
        </div>
    </header>

    {{-- Judul dokumen. --}}
    <div class="mr-title">
        <h1>{{ $docTitle }}</h1>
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
                </tbody>
            </table>
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('common.birthday') }}</td><td class="s">:</td><td class="v">{{ $birthDate ? $fmt($birthDate) : '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.phone') }}</td><td class="s">:</td><td class="v">{{ optional($patient)->phone ?: '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- 2. Detail Resep. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('resep.detail') }}</h2>
        <div class="mr-grid c2">
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('resep.no_urut') }}</td><td class="s">:</td><td class="v">{{ $resepNo ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.visit_no') }}</td><td class="s">:</td><td class="v">{{ optional($appointment)->no_urut ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('common.status') }}</td><td class="s">:</td>
                        <td class="v"><span class="mr-badge" style="background: {{ $statusStyle['bg'] }}; color: {{ $statusStyle['fg'] }}">{{ $statusLabel }}</span></td></tr>
                </tbody>
            </table>
            <table class="mr-kv">
                <tbody>
                    <tr><td class="k">{{ __('resep.visit_date') }}</td><td class="s">:</td><td class="v">{{ $visitDate ? $fmt($visitDate, 'd/m/Y H:i') : '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.signed_by') }}</td><td class="s">:</td><td class="v">{{ optional($resep->signedBy)->name ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.signed_date') }}</td><td class="s">:</td><td class="v">{{ $resep->signed_date ? $fmt($resep->signed_date, 'd/m/Y H:i') : '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.dispensing_by') }}</td><td class="s">:</td><td class="v">{{ optional($resep->dispensingBy)->name ?: '-' }}</td></tr>
                    <tr><td class="k">{{ __('resep.dispensing_date') }}</td><td class="s">:</td><td class="v">{{ $resep->dispensing_date ? $fmt($resep->dispensing_date, 'd/m/Y H:i') : '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- 2b. Riwayat Status Resep (patient_resep_status_histories). --}}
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

    {{-- Laporan bebas (rich text) bila diisi pada Template Resep. --}}
    @if($reportHtml !== '')
        <section class="mr-section">
            <div class="js-richtext-view">{!! $reportHtml !!}</div>
        </section>
    @endif

    {{-- 3. Rincian Obat. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('resep.obat') }}</h2>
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

    {{-- Diagnosis (bila diaktifkan pada template & terisi). --}}
    @if(!empty($config['show_diagnosis']) && $resep->diagnosis)
        <section class="mr-section">
            <h2 class="mr-section-title">{{ __('resep.diagnosis') }}</h2>
            <p class="mr-note" style="margin: 0;">{{ $resep->diagnosis }}</p>
        </section>
    @endif

    {{-- Catatan (bila diaktifkan pada template & terisi). --}}
    @if(!empty($config['show_note']) && $resep->notes)
        <section class="mr-section">
            <h2 class="mr-section-title">{{ __('common.note') }}</h2>
            <p class="mr-note" style="margin: 0;">{{ $resep->notes }}</p>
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

    @if($footerNote !== '')
        <div class="mr-footer">{{ $footerNote }}</div>
    @endif
</article>

{{-- Halaman kedua: hasil asesmen indikator (bila ada). --}}
@if($hasResults)
    <article class="mr-doc mr-page-break">
        <div class="mr-title">
            <h1>{{ __('lba.ws_tab_results') }}</h1>
            <div class="mr-sub">{{ $mitra?->name }}@if($cabang) &middot; {{ $cabang->name }}@endif</div>
        </div>

        <section class="mr-section">
            <div class="mr-grid c2">
                <table class="mr-kv"><tbody>
                    <tr><td class="k">{{ __('lba.no_urut') }}</td><td class="s">:</td><td class="v">{{ $examinationNoUrut ?: '-' }}</td></tr>
                </tbody></table>
                <table class="mr-kv"><tbody>
                    <tr><td class="k">{{ __('lba.captured_at') }}</td><td class="s">:</td><td class="v">{{ $fmtDt($examinationCapturedAt) }}</td></tr>
                </tbody></table>
            </div>
        </section>

        <div class="mr-summary">
            <div class="mr-card"><span>{{ __('lba.ws_results_summary_hijau') }}</span><strong style="color:#16a34a;">{{ $countHijau }}</strong></div>
            <div class="mr-card"><span>{{ __('lba.ws_results_summary_kuning') }}</span><strong style="color:#f59e0b;">{{ $countKuning }}</strong></div>
            <div class="mr-card"><span>{{ __('lba.ws_results_summary_merah') }}</span><strong style="color:#ef4444;">{{ $countMerah }}</strong></div>
            <div class="mr-card"><span>{{ __('lba.ws_results_summary_unrated') }}</span><strong style="color:#06b6d4;">{{ $countUnrated }}</strong></div>
        </div>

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
                @forelse($results as $r)
                    <tr>
                        <td style="text-align: center;">{{ $loop->iteration }}</td>
                        <td>{{ optional($r->itemPemeriksaan)->translatedName() ?: '-' }}</td>
                        <td style="text-align: center; text-transform: uppercase;">{{ $r->result ?: '-' }}</td>
                        <td class="mr-note">{{ $r->note ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="mr-empty">{{ __('lba.ws_results_empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </article>
@endif
@endsection
