@php
    // Halaman kedua lembar resep: hasil asesmen indikator (mengikuti bagian 7
    // pada admin/lba_examinations/{id}/result). Variabel: $assessmentResults,
    // $totalIndicators, $examinationNoUrut, $examinationCapturedAt.
    $assessmentResults = $assessmentResults ?? collect();
    $totalIndicators = $totalIndicators ?? (int) $assessmentResults->count();

    $examinationNoUrut = $examinationNoUrut ?? null;
    $examinationCapturedAt = $examinationCapturedAt ?? null;
    $fmtCaptured = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '-';

    $countHijau = $assessmentResults->where('result', 'hijau')->count();
    $countKuning = $assessmentResults->where('result', 'kuning')->count();
    $countMerah = $assessmentResults->where('result', 'merah')->count();
    $countRated = (int) $assessmentResults->sum('rate');
    $countUnrated = max(0, (int) $totalIndicators - $countRated);
@endphp

<article class="appointment-report-sheet appointment-report-page appointment-report-page-break resep-print-sheet">
    <div class="appointment-report-heading" style="text-align: center;">
        <h1>{{ __('lba.ws_tab_results') }}</h1>
    </div>

    {{-- Info pemeriksaan: nomor urut & waktu pemeriksaan (2 kolom sejajar). --}}
    <div class="resep-assessment-meta">
        <div><span>{{ __('lba.no_urut') }}</span>: <strong>{{ $examinationNoUrut ?: '-' }}</strong></div>
        <div><span>{{ __('lba.captured_at') }}</span>: <strong>{{ $fmtCaptured($examinationCapturedAt) }}</strong></div>
    </div>

    {{-- Ringkasan jumlah indikator per hasil. --}}
    <div class="resep-assessment-summary">
        <div class="resep-assessment-card">
            <span>{{ __('lba.ws_results_summary_hijau') }}</span>
            <strong style="color: #16a34a;">{{ $countHijau }}</strong>
        </div>
        <div class="resep-assessment-card">
            <span>{{ __('lba.ws_results_summary_kuning') }}</span>
            <strong style="color: #f59e0b;">{{ $countKuning }}</strong>
        </div>
        <div class="resep-assessment-card">
            <span>{{ __('lba.ws_results_summary_merah') }}</span>
            <strong style="color: #ef4444;">{{ $countMerah }}</strong>
        </div>
        <div class="resep-assessment-card">
            <span>{{ __('lba.ws_results_summary_unrated') }}</span>
            <strong style="color: #06b6d4;">{{ $countUnrated }}</strong>
        </div>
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
                @forelse($assessmentResults as $r)
                    <tr>
                        <td style="text-align: center;">{{ $loop->iteration }}</td>
                        <td>{{ optional($r->itemPemeriksaan)->translatedName() ?: '-' }}</td>
                        <td style="text-align: center; text-transform: uppercase;">{{ $r->result ?: '-' }}</td>
                        <td class="appointment-report-note">{{ $r->note ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="appointment-report-empty">{{ __('lba.ws_results_empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
