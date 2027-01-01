@extends('layouts.admin')

@section('title', $title)

@section('content')
@php
    // Format angka ribuan untuk nilai kredit.
    $fmt  = fn ($value) => number_format((int) $value, 0, ',', '.');
    $rows = collect($rows ?? []);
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
    .mr-table .num { text-align: right; font-variant-numeric: tabular-nums; }
    .mr-table .center { text-align: center; }
    .mr-empty { text-align: center; color: #94a3b8; }
    .mr-summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 4px 0 10px; }
    .mr-summary .mr-card { border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px; text-align: center; background: #f8fafc; }
    .mr-summary .mr-card span { display: block; font-size: 10px; color: #64748b; }
    .mr-summary .mr-card strong { font-size: 16px; }
    .mr-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 26px; text-align: center; }
    .mr-sign .sp { height: 54px; }
    .mr-row-opening td { background: #eef6f6 !important; font-weight: 600; }
    .mr-row-total td { background: #f1f5f9 !important; font-weight: 700; }
    .mr-row-closing td { background: #e8f5ee !important; font-weight: 700; }
    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        main.p-4 { padding: 0 !important; }
        body { background: #fff !important; }
        .mr-doc { width: auto; min-height: 0; padding: 0; box-shadow: none; border-radius: 0; }
        .mr-section-title { break-after: avoid; }
        .mr-table tr, .mr-kv tr { break-inside: avoid; }
        .mr-table thead { display: table-header-group; }
    }
</style>

{{-- =========================================================
     FILTER LAPORAN (TIDAK IKUT DICETAK)
========================================================== --}}
<div class="card mb-4 appointment-report-no-print">
    <div class="card-body">
        <form method="GET"
              action="{{ route('admin.sina.report') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">

            {{-- Filter Mitra --}}
            <div>
                <label class="form-label" for="report-mitra">{{ __('common.mitra') }}</label>
                <select id="report-mitra" name="mitra_uuid" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterMitras as $mitra)
                        <option value="{{ $mitra->uuid }}"
                            @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $mitra->uuid)>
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
                        <option value="{{ $cabang->id }}"
                            @selected((string) ($filters['cabang_id'] ?? '') === (string) $cabang->id)>
                            {{ $cabang->name }}
                        </option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-500 mt-1">{{ __('sina.report_cabang_hint') }}</p>
            </div>

            {{-- Tanggal Mulai --}}
            <div>
                <label class="form-label" for="report-start-date">{{ __('appointments.date_from') }}</label>
                <div class="appointment-date-picker">
                    <input id="report-start-date" type="date" name="start_date"
                           lang="{{ app()->getLocale() }}"
                           value="{{ $filters['start_date'] ?? '' }}"
                           class="form-control appointment-date-input">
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
                    <input id="report-end-date" type="date" name="end_date"
                           lang="{{ app()->getLocale() }}"
                           value="{{ $filters['end_date'] ?? '' }}"
                           class="form-control appointment-date-input">
                    <button type="button" class="appointment-date-trigger" data-open-date-picker
                            aria-label="{{ __('appointments.open_date_picker') }}">
                        <i data-lucide="calendar-days" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            {{-- Tombol --}}
            <div class="lg:col-span-4 flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i data-lucide="filter" aria-hidden="true"></i>
                    {{ __('common.filter') }}
                </button>
                <a href="{{ route('admin.sina.report') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                    {{ __('common.reset') }}
                </a>
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i data-lucide="printer" aria-hidden="true"></i>
                    {{ __('sina.report_print') }}
                </button>
                <span class="ml-auto text-xs text-slate-500">
                    {{ __('sina.report_period') }}:
                    {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}
                </span>
            </div>
        </form>
    </div>
</div>

{{-- =========================================================
     DOKUMEN LAPORAN (GAYA BUKU KAS / RAPOR KEUANGAN)
========================================================== --}}
<article class="mr-doc">

    {{-- Header: identitas mitra & cabang. --}}
    <header class="mr-head">
        <div class="mr-logo">
            @if($selectedMitra?->logo)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}" alt="{{ $selectedMitra->name }}">
            @else
                <span>{{ $selectedMitra?->name ?? __('common.mitra') }}</span>
            @endif
        </div>
        <div class="mr-head-body">
            <div class="mr-mitra">{{ $selectedMitra?->name ?? __('common.mitra') }}</div>
            @if($selectedCabang)
                <div class="mr-cabang">{{ $selectedCabang->name }}</div>
            @endif
            <div class="mr-contact">
                @if($selectedCabang && $selectedCabang->phone)<span>{{ __('common.phone') }}: {{ $selectedCabang->phone }}</span>@endif
                @if($selectedCabang && $selectedCabang->email)<span>{{ __('common.email') }}: {{ $selectedCabang->email }}</span>@endif
                @if($selectedCabang && $selectedCabang->address)<span>{{ __('common.address') }}: {{ $selectedCabang->address }}</span>@endif
                @if(! $selectedCabang && $selectedMitra)
                    @if($selectedMitra->phone)<span>{{ __('common.phone') }}: {{ $selectedMitra->phone }}</span>@endif
                    @if($selectedMitra->email)<span>{{ __('common.email') }}: {{ $selectedMitra->email }}</span>@endif
                    @if($selectedMitra->address)<span>{{ __('common.address') }}: {{ $selectedMitra->address }}</span>@endif
                @endif
            </div>
        </div>
        <div class="mr-head-side">
            <span class="mr-tag">{{ __('sina.report_short') }}</span>
            <div style="margin-top: 6px;">
                {{ __('sina.report_period') }}<br>
                <strong>{{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</strong>
            </div>
        </div>
    </header>

    {{-- Judul dokumen. --}}
    <div class="mr-title">
        <h1>{{ $title }}</h1>
        <div class="mr-sub">
            {{ $selectedMitra?->name ?? __('common.mitra') }}@if($selectedCabang) &middot; {{ $selectedCabang->name }}@endif
        </div>
    </div>

    {{-- Ringkasan saldo. --}}
    <div class="mr-summary">
        <div class="mr-card"><span>{{ __('sina.report_opening') }}</span><strong>{{ $fmt($opening) }}</strong></div>
        <div class="mr-card"><span>{{ __('sina.report_in') }}</span><strong style="color:#047857;">{{ $fmt($totalIn) }}</strong></div>
        <div class="mr-card"><span>{{ __('sina.report_out') }}</span><strong style="color:#b91c1c;">{{ $fmt($totalOut) }}</strong></div>
        <div class="mr-card"><span>{{ __('sina.report_closing') }}</span><strong style="color:var(--color-primary, #087f80);">{{ $fmt($closing) }}</strong></div>
    </div>

    {{-- Info periode & unit. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('sina.report_detail') }}</h2>
        <div class="mr-grid c2">
            <table class="mr-kv"><tbody>
                <tr><td class="k">{{ __('sina.report_period') }}</td><td class="s">:</td>
                    <td class="v">{{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</td></tr>
                <tr><td class="k">{{ __('common.mitra') }}</td><td class="s">:</td>
                    <td class="v">{{ $selectedMitra?->name ?? '-' }}</td></tr>
            </tbody></table>
            <table class="mr-kv"><tbody>
                <tr><td class="k">{{ __('sina.unit') }}</td><td class="s">:</td><td class="v">{{ $unit }}</td></tr>
                <tr><td class="k">{{ __('common.branch') }}</td><td class="s">:</td>
                    <td class="v">{{ $selectedCabang?->name ?? __('common.all_branches') }}</td></tr>
            </tbody></table>
        </div>
    </section>

    {{-- Buku kas kredit SINA AI. --}}
    <section class="mr-section">
        <h2 class="mr-section-title">{{ __('sina.report_ledger') }}</h2>
        <table class="mr-table">
            <thead>
                <tr>
                    <th style="width: 1.8rem;" class="center">No</th>
                    <th style="width: 5.6rem;">{{ __('sina.th_time') }}</th>
                    <th style="width: auto;">{{ __('sina.th_note') }}</th>
                    <th style="width: 9rem;">{{ __('sina.th_reference') }}</th>
                    <th style="width: 4.8rem;">{{ __('sina.th_queue') }}</th>
                    <th style="width: 5.6rem;">{{ __('common.branch') }}</th>
                    <th style="width: 4.6rem;" class="num">{{ __('sina.report_in') }}</th>
                    <th style="width: 4.6rem;" class="num">{{ __('sina.report_out') }}</th>
                    <th style="width: 5.4rem;" class="num">{{ __('sina.report_balance') }}</th>
                </tr>
            </thead>
            <tbody>
                {{-- Saldo awal (kredit sebelum tanggal periode). --}}
                <tr class="mr-row-opening">
                    <td class="center">&ndash;</td>
                    <td>{{ $rangeStart->format('d/m/Y') }}</td>
                    <td>{{ __('sina.report_opening') }}</td>
                    <td>{{ __('sina.report_opening_ref') }}</td>
                    <td>&ndash;</td>
                    <td>&ndash;</td>
                    <td class="num">-</td>
                    <td class="num">-</td>
                    <td class="num">{{ $fmt($opening) }}</td>
                </tr>

                @forelse($rows as $i => $row)
                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td>{{ $row['date']->format('d/m/Y H:i') }}</td>
                        <td>{{ $row['desc'] }}</td>
                        <td>{{ $row['ref'] }}</td>
                        <td>{{ $row['no_urut'] ?? '-' }}</td>
                        <td>{{ $row['cabang'] ?? '-' }}</td>
                        <td class="num">{{ $row['in'] ? $fmt($row['in']) : '-' }}</td>
                        <td class="num">{{ $row['out'] ? $fmt($row['out']) : '-' }}</td>
                        <td class="num">{{ $fmt($row['balance']) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="mr-empty">{{ __('sina.report_empty') }}</td>
                    </tr>
                @endforelse

                {{-- Total mutasi periode. --}}
                <tr class="mr-row-total">
                    <td colspan="6" class="num">{{ __('sina.report_total_move') }}</td>
                    <td class="num">{{ $fmt($totalIn) }}</td>
                    <td class="num">{{ $fmt($totalOut) }}</td>
                    <td class="num">&ndash;</td>
                </tr>

                {{-- Sisa saldo akhir. --}}
                <tr class="mr-row-closing">
                    <td colspan="6" class="num">{{ __('sina.report_closing') }}</td>
                    <td class="num">&ndash;</td>
                    <td class="num">&ndash;</td>
                    <td class="num">{{ $fmt($closing) }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    {{-- Tanda tangan. --}}
    <div class="mr-sign">
        <div>
            <div>{{ __('sina.report_sign_made') }}</div>
            <div class="sp"></div>
            <div>( {{ auth()->user()?->name ?? '.........................' }} )</div>
        </div>
        <div>
            <div>{{ __('sina.report_sign_approved') }}</div>
            <div class="sp"></div>
            <div>( ......................... )</div>
        </div>
    </div>
</article>
@endsection
