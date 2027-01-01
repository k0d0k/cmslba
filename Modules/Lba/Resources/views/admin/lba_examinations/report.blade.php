@extends('layouts.admin')

@section('title', $title)

@section('content')
@php
    $statusCount = max(1, $statuses->count());
    $reportingUser = $reportingUserName ?? '';
    $startDate = $filters['start_date'] ?? '';
    $endDate = $filters['end_date'] ?? '';

    // Waktu pemeriksaan: captured_at, atau created_at bila kosong.
    $fmtDt = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';

    // Warna badge per status pemeriksaan LBA:
    // Terjadwal, Sedang Berlangsung, Selesai, Dibatalkan.
    $statusStyle = function ($name) {
        $n = mb_strtolower((string) $name);
        if (str_contains($n, 'batal') || str_contains($n, 'cancel')) {
            return ['bg' => '#fee2e2', 'fg' => '#b91c1c'];   // Dibatalkan  (merah)
        }
        if (str_contains($n, 'selesai') || str_contains($n, 'complete') || str_contains($n, 'done')) {
            return ['bg' => '#d1fae5', 'fg' => '#047857'];   // Selesai  (hijau)
        }
        if (str_contains($n, 'berlangsung') || str_contains($n, 'proses')
            || str_contains($n, 'progress') || str_contains($n, 'berjalan')) {
            return ['bg' => '#e0e7ff', 'fg' => '#4338ca'];   // Sedang Berlangsung  (indigo)
        }
        if (str_contains($n, 'terjadwal') || str_contains($n, 'jadwal') || str_contains($n, 'schedule')) {
            return ['bg' => '#dbeafe', 'fg' => '#1d4ed8'];   // Terjadwal  (biru)
        }
        return ['bg' => '#f1f5f9', 'fg' => '#475569'];
    };
@endphp

<style>
    .apt-doc { margin: 0 auto; width: 210mm; min-height: 297mm; background: #fff; color: #0f172a;
        font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        font-size: 12px; line-height: 1.5; padding: 14mm 13mm; box-shadow: 0 6px 24px rgba(15,23,42,.12); border-radius: 6px; }
    .apt-head { display: flex; align-items: flex-start; gap: 14px; padding-bottom: 12px; border-bottom: 2px solid var(--color-primary, #087f80); }
    .apt-logo { flex: 0 0 66px; width: 66px; height: 66px; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;
        display: flex; align-items: center; justify-content: center; background: #f8fafc; color: #64748b; font-size: 10px; text-align: center; padding: 4px; }
    .apt-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
    .apt-head-body { flex: 1 1 auto; min-width: 0; }
    .apt-mitra { font-size: 17px; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .apt-contact { font-size: 11px; color: #475569; margin-top: 4px; display: flex; flex-direction: column; gap: 1px; }
    .apt-head-side { flex: 0 0 auto; text-align: right; font-size: 11px; color: #475569; }
    .apt-tag { display: inline-block; padding: 2px 10px; border-radius: 999px; background: var(--color-primary, #087f80); color: #fff;
        font-weight: 600; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; }
    .apt-title { text-align: center; margin: 16px 0 4px; }
    .apt-title h1 { margin: 0; font-size: 19px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #0f172a; }
    .apt-title .apt-sub { margin-top: 3px; font-size: 11px; color: #64748b; }
    .apt-section { margin-top: 16px; }
    .apt-section-title { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; text-transform: uppercase;
        letter-spacing: .6px; color: #0f172a; margin: 0 0 8px; }
    .apt-section-title::before { content: ''; width: 4px; height: 14px; border-radius: 2px; background: var(--color-primary, #087f80); }
    .apt-section-title::after { content: ''; flex: 1; height: 1px; background: #e2e8f0; }
    .apt-branch-title { display: flex; align-items: center; gap: 6px; margin: 14px 0 6px; font-size: 12px; font-weight: 700; color: #0f172a; }
    .apt-branch-title::before { content: ''; width: 3px; height: 12px; border-radius: 2px; background: var(--color-primary, #087f80); }
    .apt-table { width: 100%; border-collapse: collapse; margin-top: 2px; }
    .apt-table th, .apt-table td { border: 1px solid #cbd5e1; padding: 5px 7px; font-size: 11px; vertical-align: top; text-align: left; }
    .apt-table thead th { background: var(--color-primary, #087f80); color: #fff; font-weight: 600; text-align: center; }
    .apt-table tbody tr:nth-child(even) { background: #f8fafc; }
    .apt-c { text-align: center; }
    .apt-event-row td { background: #f1f5f9; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: .3px; font-size: 10px; }
    .apt-subtotal td { background: #f8fafc; font-weight: 700; }
    .apt-empty { text-align: center; color: #94a3b8; }
    .apt-note { white-space: pre-wrap; overflow-wrap: anywhere; color: #334155; }
    .apt-badge { display: inline-block; padding: 1px 9px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
    .apt-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 26px; text-align: center; }
    .apt-sign .sp { height: 54px; }
    .apt-page-break { break-before: page; page-break-before: always; }

    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        main.p-4 { padding: 0 !important; }
        body { background: #fff !important; }
        .apt-no-print { display: none !important; }
        .apt-doc { width: auto; min-height: 0; padding: 0; box-shadow: none; border-radius: 0; }
        .apt-section-title, .apt-branch-title, .apt-event-row td { break-after: avoid; }
        .apt-table tr, .apt-table tbody tr:nth-child(even) { break-inside: avoid; }
        .apt-table thead { display: table-header-group; }
    }
</style>

{{-- =========================================================
     FILTER LAPORAN (TIDAK IKUT DICETAK)
========================================================== --}}
<div class="card mb-4 apt-no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.lba_examinations.report') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">

            {{-- Filter Mitra --}}
            <div>
                <label class="form-label" for="report-mitra">{{ __('common.mitra') }}</label>
                <select id="report-mitra" name="mitra_uuid" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterMitras as $mitra)
                        <option value="{{ $mitra->uuid }}" @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $mitra->uuid)>
                            {{ $mitra->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Cabang --}}
            <div>
                <label class="form-label" for="report-cabang">{{ __('common.branch') }}</label>
                <select id="report-cabang" name="cabang_id" class="form-control">
                    <option value="">{{ __('common.all_branches') }}</option>
                    @foreach($filterCabangs as $cabang)
                        <option value="{{ $cabang->id }}" @selected((string) ($filters['cabang_id'] ?? '') === (string) $cabang->id)>
                            {{ $cabang->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Mode --}}
            <div>
                <label class="form-label" for="report-mode">{{ __('lba.mode') }}</label>
                <select id="report-mode" name="mode" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterModes as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($filters['mode'] ?? '') === (string) $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Petugas --}}
            <div>
                <label class="form-label" for="report-operator">{{ __('common.staff') }}</label>
                <select id="report-operator" name="operator_user_id" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterOperators as $operator)
                        <option value="{{ $operator->id }}" @selected((string) ($filters['operator_user_id'] ?? '') === (string) $operator->id)>
                            {{ $operator->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Tanggal Mulai --}}
            <div>
                <label class="form-label" for="report-start-date">{{ __('appointments.date_from') }}</label>
                <div class="appointment-date-picker">
                    <input id="report-start-date" type="date" name="start_date" lang="{{ app()->getLocale() }}"
                           value="{{ $startDate }}" class="form-control appointment-date-input">
                    <button type="button" class="appointment-date-trigger" data-open-date-picker
                            aria-label="{{ __('appointments.open_date_picker') }}">
                        <i data-lucide="calendar-days" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Tanggal Selesai --}}
            <div>
                <label class="form-label" for="report-end-date">{{ __('appointments.date_to') }}</label>
                <div class="appointment-date-picker">
                    <input id="report-end-date" type="date" name="end_date" lang="{{ app()->getLocale() }}"
                           value="{{ $endDate }}" class="form-control appointment-date-input">
                    <button type="button" class="appointment-date-trigger" data-open-date-picker
                            aria-label="{{ __('appointments.open_date_picker') }}">
                        <i data-lucide="calendar-days" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Tombol Filter --}}
            <div class="lg:col-span-4 flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i data-lucide="filter" aria-hidden="true"></i> {{ __('common.filter') }}
                </button>
                <a href="{{ route('admin.lba_examinations.report') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i> {{ __('common.reset') }}
                </a>
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i data-lucide="printer" aria-hidden="true"></i> {{ __('lba.print_report') }}
                </button>
                <span class="ml-auto text-xs text-slate-500">
                    {{ __('lba.period') }}:
                    {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}
                </span>
            </div>
        </form>
    </div>
</div>


{{-- =========================================================
     LEMBAR LAPORAN
========================================================== --}}
<article class="apt-doc">

    {{-- HEADER MITRA --}}
    <header class="apt-head">
        <div class="apt-logo">
            @if($selectedMitra?->logo)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}"
                     alt="{{ $selectedMitra->name }}">
            @else
                <span>{{ $selectedMitra?->name ?? __('common.mitra') }}</span>
            @endif
        </div>

        <div class="apt-head-body">
            <div class="apt-mitra">{{ $selectedMitra?->name ?? __('common.mitra') }}</div>
            <div class="apt-contact">
                @if($selectedMitra?->address)<span>{{ $selectedMitra->address }}</span>@endif
                <span>
                    {{ $selectedMitra?->phone ?? '' }}
                    @if($selectedMitra?->phone && $selectedMitra?->email) &middot; @endif
                    {{ $selectedMitra?->email ?? '' }}
                </span>
            </div>
        </div>

        <div class="apt-head-side">
            <span class="apt-tag">{{ $title }}</span>
            <div style="margin-top: 6px;">
                {{ __('lba.period') }}<br>
                <strong>{{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</strong>
            </div>
            <div style="margin-top: 4px;">
                {{ __('lba.report_staff') }}<br>
                <strong>{{ $reportingUser ?: '—' }}</strong>
            </div>
        </div>
    </header>

    {{-- JUDUL --}}
    <div class="apt-title">
        <h1>{{ $title }}</h1>
        <div class="apt-sub">
            {{ $selectedMitra?->name }}
            @if($selectedMitra?->name) &middot; @endif
            {{ __('lba.period') }} {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}
        </div>
    </div>


    {{-- =====================================================
         RESUME BERDASARKAN PETUGAS
    ====================================================== --}}
    <section class="apt-section">
        <h2 class="apt-section-title">{{ __('lba.resume_by_operator') }}</h2>

        <table class="apt-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 2.5rem;">{{ __('lba.number_short') }}</th>
                    <th rowspan="2" style="width: 12%;">{{ __('common.branch') }}</th>
                    <th rowspan="2" style="width: 22%;">{{ __('lba.operator_col') }}</th>
                    <th colspan="{{ $statusCount }}">{{ __('common.status') }}</th>
                </tr>
                <tr>
                    @forelse($statuses as $status)
                        <th>{{ $status->name }}</th>
                    @empty
                        <th>&ndash;</th>
                    @endforelse
                </tr>
            </thead>
            <tbody>
                @forelse($operatorResume as $branchGroup)
                    @php $branchName = $branchGroup['branch']?->name ?? __('lba.no_branch'); @endphp
                    @foreach($branchGroup['rows'] as $rowIndex => $row)
                        <tr>
                            @if($rowIndex === 0)
                                <td class="apt-c" rowspan="{{ $branchGroup['rows']->count() }}">{{ $loop->parent->iteration }}</td>
                                <td rowspan="{{ $branchGroup['rows']->count() }}">{{ $branchName }}</td>
                            @endif
                            <td>{{ $row['label'] }}</td>
                            @forelse($statuses as $status)
                                <td class="apt-c">{{ $row['counts'][$status->id] ?? 0 }}</td>
                            @empty
                                <td class="apt-c">0</td>
                            @endforelse
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="{{ 3 + $statusCount }}" class="apt-empty">{{ __('lba.report_empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>


    {{-- =====================================================
         RESUME BERDASARKAN MODE
    ====================================================== --}}
    <section class="apt-section">
        <h2 class="apt-section-title">{{ __('lba.resume_by_mode') }}</h2>

        <table class="apt-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 2.5rem;">{{ __('lba.number_short') }}</th>
                    <th rowspan="2" style="width: 12%;">{{ __('common.branch') }}</th>
                    <th rowspan="2" style="width: 22%;">{{ __('lba.mode_col') }}</th>
                    <th colspan="{{ $statusCount }}">{{ __('common.status') }}</th>
                </tr>
                <tr>
                    @forelse($statuses as $status)
                        <th>{{ $status->name }}</th>
                    @empty
                        <th>&ndash;</th>
                    @endforelse
                </tr>
            </thead>
            <tbody>
                @forelse($modeResume as $branchGroup)
                    @php $branchName = $branchGroup['branch']?->name ?? __('lba.no_branch'); @endphp
                    @foreach($branchGroup['rows'] as $rowIndex => $row)
                        <tr>
                            @if($rowIndex === 0)
                                <td class="apt-c" rowspan="{{ $branchGroup['rows']->count() }}">{{ $loop->parent->iteration }}</td>
                                <td rowspan="{{ $branchGroup['rows']->count() }}">{{ $branchName }}</td>
                            @endif
                            <td>{{ $row['label'] }}</td>
                            @forelse($statuses as $status)
                                <td class="apt-c">{{ $row['counts'][$status->id] ?? 0 }}</td>
                            @empty
                                <td class="apt-c">0</td>
                            @endforelse
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="{{ 3 + $statusCount }}" class="apt-empty">{{ __('lba.report_empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>


    {{-- =====================================================
         DETAIL PEMERIKSAAN (HALAMAN BARU)
    ====================================================== --}}
    <div class="apt-page-break"></div>

    <section class="apt-section">
        <h2 class="apt-section-title">{{ __('lba.report_by_date') }}</h2>

        @forelse($sections as $section)
            @php
                $branchName = $section['branch']?->name ?? __('lba.no_branch');
                $rowNumber = 0;
            @endphp

            <div class="apt-branch-title">
                {{ __('lba.branch_name') }}: {{ $branchName }}
            </div>

            <table class="apt-table">
                <thead>
                    <tr>
                        <th style="width: 2.5rem;">{{ __('lba.number_short') }}</th>
                        <th style="width: 9rem;">{{ __('lba.captured_at') }}</th>
                        <th style="width: 7.5rem;">{{ __('common.patient_number') }}</th>
                        <th>{{ __('common.patient') }}</th>
                        <th style="width: 8rem;">{{ __('common.status') }}</th>
                        <th style="width: 30%;">{{ __('lba.remark') }}</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($section['modes'] as $modeExaminations)
                        @php
                            $modeKey = $modeExaminations->first()->mode ?: 'manual';
                        @endphp
                        <tr class="apt-event-row">
                            <td colspan="6">
                                {{ $modeLabels[$modeKey] ?? $modeKey }}
                            </td>
                        </tr>

                        @foreach($modeExaminations as $examination)
                            @php
                                $rowNumber++;
                                $style = $statusStyle($examination->examinationStatus?->name);
                                $performedAt = $examination->captured_at ?: $examination->created_at;
                            @endphp

                            <tr>
                                <td class="apt-c">{{ $rowNumber }}</td>
                                <td class="apt-c">{{ $fmtDt($performedAt) }}</td>
                                <td>{{ $examination->patient?->patient_number ?: '—' }}</td>
                                <td>{{ $examination->patient?->name ?: '—' }}</td>
                                <td class="apt-c">
                                    @if($examination->examinationStatus)
                                        <span class="apt-badge" style="background: {{ $style['bg'] }}; color: {{ $style['fg'] }}">
                                            {{ $examination->examinationStatus->name }}
                                        </span>
                                    @else
                                        &ndash;
                                    @endif
                                </td>
                                <td class="apt-note">{{ $examination->latestEvent?->note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    @endforeach

                    {{-- SUBTOTAL CABANG --}}
                    <tr class="apt-subtotal">
                        <td colspan="4">{{ __('lba.branch_subtotal', ['branch' => $branchName]) }}</td>
                        <td colspan="2" class="apt-c">
                            {{ $section['examinations']->count() }} {{ __('lba.title') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        @empty
            <div class="apt-empty">{{ __('lba.report_empty') }}</div>
        @endforelse
    </section>


    {{-- TANDA TANGAN --}}
    <div class="apt-sign">
        <div></div>
        <div>
            <div>{{ __('lba.report_staff') }}</div>
            <div class="sp"></div>
            <div>( {{ $reportingUser ?: '.........................' }} )</div>
        </div>
    </div>
</article>
@endsection
