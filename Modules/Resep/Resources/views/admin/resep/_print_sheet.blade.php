@php
    // Partial lembar resep A4. Variabel: $config, $resep, $mitra, $cabang.
    use Modules\Resep\Services\ResepTemplateService;

    $config = $config ?? ResepTemplateService::config();
    $appointment = $resep->appointment;
    $patient = $resep->pelanggan ?: optional($appointment)->patient;
    $details = collect($resep->details ?? []);

    $title = ResepTemplateService::pick($config, 'title');
    $headerNote = ResepTemplateService::pick($config, 'header_note');
    $footerNote = ResepTemplateService::pick($config, 'footer_note');
    $reportHtml = ResepTemplateService::pick($config, 'report_html');

    $waktuOptions = (array) __('resep.waktu_minum_options');
    $saatOptions = (array) __('resep.saat_minum_options');
    $satuanOptions = (array) __('resep.satuan_options');
    $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';
    $visitDate = optional($appointment)->booking_date ?: optional($appointment)->starts_at;
    $birthDate = optional($patient)->date_of_birth ?: optional($patient)->birth_date;
@endphp

<article class="appointment-report-sheet appointment-report-page resep-print-sheet">
    {{-- Header: identitas mitra & cabang (nama, telepon, email, alamat). --}}
    <header class="appointment-report-header">
        @if(!empty($config['show_logo']))
            <div class="appointment-report-logo">
                @if($mitra?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($mitra->logo) }}" alt="{{ $mitra->name }}">
                @else
                    <span>{{ $mitra?->name ?? __('common.mitra') }}</span>
                @endif
            </div>
        @endif
        <div class="appointment-report-mitra">
            @if(!empty($config['show_mitra']))
                <strong>{{ $mitra?->name ?? __('common.mitra') }}</strong>
            @endif
            @if($cabang)
                @if(!empty($config['show_cabang']))
                    <span>{{ $cabang->name }}</span>
                @endif
                @if(!empty($config['show_phone']) || !empty($config['show_email']))
                    <span>
                        @if(!empty($config['show_phone'])){{ $cabang->phone ?? '' }}@endif
                        @if(!empty($config['show_phone']) && !empty($config['show_email']) && $cabang->phone && $cabang->email) &middot; @endif
                        @if(!empty($config['show_email'])){{ $cabang->email ?? '' }}@endif
                    </span>
                @endif
                @if(!empty($config['show_address']) && $cabang->address)
                    <span>{{ $cabang->address }}</span>
                @endif
            @endif
            @if($headerNote !== '')
                <span>{{ $headerNote }}</span>
            @endif
        </div>
    </header>

    {{-- Judul dokumen (mengikuti bahasa aktif). --}}
    <div class="appointment-report-heading" style="text-align: center;">
        <h1>{{ $title }}</h1>
    </div>

    {{-- Data pasien (kiri) & informasi resep (kanan). --}}
    <div class="assessment-print-info">
        <table>
            <tbody>
                <tr>
                    <td>
                        <table>
                            <tbody>
                                <tr><th colspan="3" class="assessment-print-section">{{ __('resep.patient_data') }}</th></tr>
                                <tr>
                                    <th class="assessment-print-label">{{ __('resep.patient_name') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td>{{ optional($patient)->name ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="assessment-print-label">{{ __('resep.patient_number') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td>{{ optional($patient)->patient_number ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="assessment-print-label">{{ __('common.birthday') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td>{{ $birthDate ? $fmt($birthDate) : '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                    <td>
                        <table>
                            <tbody>
                                <tr><th colspan="3" class="assessment-print-section">{{ __('resep.detail') }}</th></tr>
                                <tr>
                                    <th class="assessment-print-label">{{ __('resep.no_urut') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td>{{ optional($resep->counter)->no_urut ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="assessment-print-label">{{ __('resep.visit_no') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td>{{ optional($appointment)->no_urut ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="assessment-print-label">{{ __('resep.visit_date') }}</th>
                                    <td class="assessment-print-colon">:</td>
                                    <td>{{ $visitDate ? $fmt($visitDate, 'd/m/Y H:i') : '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Teks laporan bebas (rich text) — ditampilkan di atas daftar obat. --}}
    @if($reportHtml !== '')
        <section class="appointment-report-branch">
            <div class="js-richtext-view">{!! $reportHtml !!}</div>
        </section>
    @endif

    {{-- Rincian obat. --}}
    <section class="appointment-report-branch">
        <div class="appointment-report-branch-title">
            <span>{{ __('resep.obat') }}</span>
        </div>
        <div class="appointment-report-table-wrap">
            <table class="appointment-report-table">
                <thead>
                    <tr>
                        <th style="width: 2.5rem;">No</th>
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
                            <td class="appointment-report-note">{{ $detail->note ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="appointment-report-empty">-</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if(!empty($config['show_diagnosis']) && $resep->diagnosis)
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('resep.diagnosis') }}</span>
            </div>
            <p class="appointment-report-note">{{ $resep->diagnosis }}</p>
        </section>
    @endif

    @if(!empty($config['show_note']) && $resep->notes)
        <section class="appointment-report-branch">
            <div class="appointment-report-branch-title">
                <span>{{ __('common.note') }}</span>
            </div>
            <p class="appointment-report-note">{{ $resep->notes }}</p>
        </section>
    @endif

    {{-- Tanda tangan / penyerahan. --}}
    <div class="appointment-report-staff">
        <table style="width: 100%;">
            <tbody>
                <tr>
                    <td style="width: 50%; text-align: center; vertical-align: top;">
                        <div>{{ __('resep.signed_by') }}</div>
                        <div style="height: 3rem;"></div>
                        <div>( {{ optional($resep->signedBy)->name ?: '.........................' }} )</div>
                    </td>
                    <td style="width: 50%; text-align: center; vertical-align: top;">
                        <div>{{ __('resep.dispensing_by') }}</div>
                        <div style="height: 3rem;"></div>
                        <div>( {{ optional($resep->dispensingBy)->name ?: '.........................' }} )</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    @if($footerNote !== '')
        <p class="appointment-report-total" style="text-align: center;">{{ $footerNote }}</p>
    @endif
</article>

{{-- Halaman kedua: hasil asesmen indikator (jika ada). --}}
@if(!empty($assessmentResults) && $assessmentResults->isNotEmpty())
    @include('resep::admin.resep._print_assessment', [
        'assessmentResults'     => $assessmentResults,
        'totalIndicators'       => $totalIndicators ?? null,
        'examinationNoUrut'     => $examinationNoUrut ?? null,
        'examinationCapturedAt' => $examinationCapturedAt ?? null,
    ])
@endif
