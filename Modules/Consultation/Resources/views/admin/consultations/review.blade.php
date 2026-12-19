@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $sexLabels = ['male' => __('consultation.sex_male'), 'female' => __('consultation.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';

        // Baris tabel Data Pendaftar & Informasi Janji Temu (dipakai layar & cetak).
        $patientRows = [
            [__('common.name'), optional($patient)->name ?: '-'],
            [__('common.patient_number'), optional($patient)->patient_number ?: '-'],
            [__('common.sex'), $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-')],
            [__('common.birthday'), $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date)],
            [__('common.phone'), optional($patient)->phone ?: '-'],
            [__('common.email'), optional($patient)->email ?: '-'],
            [__('common.address'), optional($patient)->address ?: '-'],
        ];

        $appointmentRows = [
            [__('consultation.schedule'), $fmt(optional($appointment)->booking_date ?: optional($appointment)->starts_at, 'd/m/Y H:i')],
            [__('common.branch'), optional(optional($consultation)->branch)->name ?: '-'],
            [__('appointments.service_type'), optional(optional($consultation)->serviceType)->name ?: '-'],
            [__('common.staff'), optional(optional($consultation)->staffUser)->name ?: '-'],
            [__('events.title'), optional(optional($appointment)->event)->name ?: '-'],
            [__('common.status'), optional(optional($appointment)->status)->name ?: '-'],
            [__('appointments.no_urut'), optional($appointment)->no_urut ?: '-'],
        ];
    @endphp

    {{-- Gaya khusus halaman review: konten layar tidak dicetak, lembar laporan hanya tampil saat print. --}}
    <style>
        .consultation-print-only { display: none; }
        @media print {
            .consultation-print-only { display: block !important; }
        }
        .consultation-detail-table th:first-child { width: 34%; text-align: left; }
        .consultation-detail-table th,
        .consultation-detail-table td { text-align: left; vertical-align: top; }
        .consultation-history-table th:first-child { width: 22%; }
        .consultation-history-table th:nth-child(2) { width: 30%; }
        .consultation-history-table th:last-child { width: auto; }
        .consultation-history-table th,
        .consultation-history-table td { text-align: left; vertical-align: top; }

        /* Saat dicetak: rapatkan spasi agar tidak menghabiskan banyak ruang. */
        @media print {
            .appointment-report-heading { margin: .25rem 0 .75rem; }
            .assessment-print-info { margin: 0 0 .75rem; break-inside: avoid; }
        }
    </style>

    <div class="space-y-4 w-full appointment-report-no-print">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i data-lucide="printer"></i> {{ __('consultation.print') }}
                </button>
                @if($showEdit)
                    <a href="{{ route($routeName . '.start', $consultation->appointment_id) }}" class="btn btn-primary btn-sm">
                        <i data-lucide="pencil"></i> {{ __('common.edit') }}
                    </a>
                @endif
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                </a>
            </div>
        </div>

        {{-- ==================== Data Pendaftar & Informasi Janji Temu ====================
             Format tabel tanpa border, sama seperti halaman admin/consultations/start. --}}
        <div class="assessment-print-info">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.registrant') }}</th></tr>
                                    @foreach($patientRows as [$label, $value])
                                        <tr>
                                            <th class="assessment-print-label">{{ $label }}</th>
                                            <td class="assessment-print-colon">:</td>
                                            <td>{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.appointment_info') }}</th></tr>
                                    @foreach($appointmentRows as [$label, $value])
                                        <tr>
                                            <th class="assessment-print-label">{{ $label }}</th>
                                            <td class="assessment-print-colon">:</td>
                                            <td>{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- ==================== Detail Konsultasi ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.detail') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('consultation.channel') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional(optional($consultation)->consultationChannel)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('consultation.status') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        <span class="badge badge-secondary">{{ optional(optional($consultation)->consultationStatus)->name ?: '-' }}</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('consultation.started_at') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt(optional($consultation)->started_at, 'd/m/Y H:i') }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('consultation.ended_at') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt(optional($consultation)->ended_at, 'd/m/Y H:i') }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('consultation.reason') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600 js-richtext-view">{!! optional($consultation)->reason ?: '-' !!}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('consultation.summary') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600 js-richtext-view">{!! optional($consultation)->summary ?: '-' !!}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Riwayat Konsultasi ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('consultation.history_title') }}</div>
            <div class="card-body !p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-500 border-b border-slate-100">
                                <th class="px-4 py-2">{{ __('consultation.history_date') }}</th>
                                <th class="px-4 py-2">{{ __('consultation.history_change') }}</th>
                                <th class="px-4 py-2">{{ __('consultation.history_note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($histories as $history)
                                <tr class="border-b border-slate-50 align-top">
                                    <td class="px-4 py-2 whitespace-nowrap">{{ optional($history->changed_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $history->from_status ?: '-' }} &rarr; {{ $history->to_status ?: '-' }}</td>
                                    <td class="px-4 py-2 js-richtext-view">{!! $history->note ?: '-' !!}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-400">{{ __('consultation.history_empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== Lembar cetak (hanya tampil saat print) ==================== --}}
    <article class="consultation-print-only appointment-report-sheet appointment-report-page">
        <header class="appointment-report-header">
            <div class="appointment-report-logo">
                @if($selectedMitra?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}"
                         alt="{{ $selectedMitra->name }}">
                @else
                    <span>{{ $selectedMitra?->name ?? __('common.mitra') }}</span>
                @endif
            </div>
            <div class="appointment-report-mitra">
                <strong>{{ $selectedMitra?->name ?? __('common.mitra') }}</strong>
                @if($selectedMitra?->address)
                    <span>{{ $selectedMitra->address }}</span>
                @endif
                <span>
                    {{ $selectedMitra?->phone ?? '' }}
                    @if($selectedMitra?->phone && $selectedMitra?->email) &middot; @endif
                    {{ $selectedMitra?->email ?? '' }}
                </span>
            </div>
        </header>

        <div class="appointment-report-heading">
            <h1>{{ $title }}</h1>
        </div>

        {{-- Data Pendaftar & Informasi Janji Temu dicetak dua kolom berdampingan
             agar tidak menghabiskan banyak ruang halaman. --}}
        <div class="assessment-print-info">
            <table>
                <tbody>
                    <tr>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.registrant') }}</th></tr>
                                    @foreach($patientRows as [$label, $value])
                                        <tr>
                                            <th class="assessment-print-label">{{ $label }}</th>
                                            <td class="assessment-print-colon">:</td>
                                            <td>{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                        <td>
                            <table>
                                <tbody>
                                    <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.appointment_info') }}</th></tr>
                                    @foreach($appointmentRows as [$label, $value])
                                        <tr>
                                            <th class="assessment-print-label">{{ $label }}</th>
                                            <td class="assessment-print-colon">:</td>
                                            <td>{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="appointment-report-branch-title"><span>{{ __('consultation.detail') }}</span></div>
        <div class="appointment-report-table-wrap">
            <table class="appointment-report-table consultation-detail-table">
                <tbody>
                    <tr>
                        <th>{{ __('consultation.channel') }}</th>
                        <td>{{ optional(optional($consultation)->consultationChannel)->name ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('consultation.status') }}</th>
                        <td>{{ optional(optional($consultation)->consultationStatus)->name ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('consultation.started_at') }}</th>
                        <td>{{ $fmt(optional($consultation)->started_at, 'd/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('consultation.ended_at') }}</th>
                        <td>{{ $fmt(optional($consultation)->ended_at, 'd/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th>{{ __('consultation.reason') }}</th>
                        <td class="appointment-report-note js-richtext-view">{!! optional($consultation)->reason ?: '-' !!}</td>
                    </tr>
                    <tr>
                        <th>{{ __('consultation.summary') }}</th>
                        <td class="appointment-report-note js-richtext-view">{!! optional($consultation)->summary ?: '-' !!}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="appointment-report-branch-title"><span>{{ __('consultation.history_title') }}</span></div>
        <div class="appointment-report-table-wrap">
            <table class="appointment-report-table consultation-history-table">
                <thead>
                    <tr>
                        <th>{{ __('consultation.history_date') }}</th>
                        <th>{{ __('consultation.history_change') }}</th>
                        <th>{{ __('consultation.history_note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $history)
                        <tr>
                            <td>{{ optional($history->changed_at)->format('d/m/Y H:i') ?: '-' }}</td>
                            <td>{{ $history->from_status ?: '-' }} &rarr; {{ $history->to_status ?: '-' }}</td>
                            <td class="appointment-report-note js-richtext-view">{!! $history->note ?: '-' !!}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="appointment-report-empty">{{ __('consultation.history_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="appointment-report-staff">
            <span>{{ __('consultation.report_staff') }}</span>
            <strong>{{ auth()->user()?->name ? '(' . auth()->user()->name . ')' : '—' }}</strong>
        </footer>
    </article>
@endsection
