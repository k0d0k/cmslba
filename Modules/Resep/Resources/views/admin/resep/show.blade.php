@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        // Baris Data Pendaftar & Informasi Janji Temu (mengikuti layout
        // admin/consultations/{id}/review).
        $sexLabels = ['male' => __('consultation.sex_male'), 'female' => __('consultation.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';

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
            [__('common.branch'), optional(optional($appointment)->branch)->name ?: '-'],
            [__('appointments.service_type'), optional(optional($appointment)->serviceType)->name ?: '-'],
            [__('common.staff'), optional(optional($appointment)->staffUser)->name ?: '-'],
            [__('events.title'), optional(optional($appointment)->event)->name ?: '-'],
            [__('common.status'), optional(optional($appointment)->status)->name ?: '-'],
            [__('appointments.no_urut'), optional($appointment)->no_urut ?: '-'],
            [__('resep.no_urut'), optional($counter)->no_urut ?: '-'],
        ];

        $statusLabels = [
            'draft'     => __('resep.status_draft'),
            'ready'     => __('resep.status_ready'),
            'dispensed' => __('resep.status_dispensed'),
            'cancelled' => __('resep.status_cancelled'),
        ];
        $waktuOptions = (array) __('resep.waktu_minum_options');
        $saatOptions = (array) __('resep.saat_minum_options');
        $satuanOptions = (array) __('resep.satuan_options');
    @endphp

    <div class="space-y-4 w-full">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            <div class="flex items-center gap-2">
                <a href="{{ route($routeName . '.edit', $record->getRouteKey()) }}" class="btn btn-primary btn-sm">
                    <i data-lucide="pencil"></i> {{ __('common.edit') }}
                </a>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                </a>
            </div>
        </div>

        {{-- ==================== Data Pendaftar & Informasi Janji Temu ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('resep.detail') }}</div>
            <div class="card-body">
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
            </div>
        </div>

        {{-- ==================== Detail Resep ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('resep.detail') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">{{ __('common.status') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">
                        <span class="badge badge-secondary">{{ $statusLabels[$record->status] ?? ($record->status ?: '-') }}</span>
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('resep.signed_by') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($record->signedBy)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('resep.signed_date') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt($record->signed_date, 'd/m/Y H:i') }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('resep.dispensing_by') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ optional($record->dispensingBy)->name ?: '-' }}</div>
                </div>
                <div>
                    <label class="form-label">{{ __('resep.dispensing_date') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{{ $fmt($record->dispensing_date, 'd/m/Y H:i') }}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('resep.diagnosis') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{!! $record->diagnosis ?: '-' !!}</div>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="form-label">{{ __('common.note') }}</label>
                    <div class="form-control bg-slate-50 text-slate-600">{!! $record->notes ?: '-' !!}</div>
                </div>
            </div>
        </div>

        {{-- ==================== Rincian Obat ==================== --}}
        <div class="card">
            <div class="card-header">{{ __('resep.obat') }}</div>
            <div class="card-body !p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-500 border-b border-slate-100">
                                <th class="px-4 py-2">No</th>
                                <th class="px-4 py-2">{{ __('common.brand') }}</th>
                                <th class="px-4 py-2">{{ __('resep.waktu_minum') }}</th>
                                <th class="px-4 py-2">{{ __('resep.saat_minum') }}</th>
                                <th class="px-4 py-2">{{ __('resep.dosis') }}</th>
                                <th class="px-4 py-2">{{ __('resep.satuan') }}</th>
                                <th class="px-4 py-2">{{ __('common.note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($record->details as $index => $detail)
                                <tr class="border-b border-slate-50 align-top">
                                    <td class="px-4 py-2">{{ $index + 1 }}</td>
                                    <td class="px-4 py-2">{{ optional($detail->brand)->name ?: '-' }}</td>
                                    <td class="px-4 py-2">{{ $waktuOptions[$detail->waktu_minum] ?? ($detail->waktu_minum ?: '-') }}</td>
                                    <td class="px-4 py-2">{{ $saatOptions[$detail->saat_minum] ?? ($detail->saat_minum ?: '-') }}</td>
                                    <td class="px-4 py-2">{{ $detail->dosis ?: '-' }}</td>
                                    <td class="px-4 py-2">{{ $satuanOptions[$detail->satuan] ?? ($detail->satuan ?: '-') }}</td>
                                    <td class="px-4 py-2">{{ $detail->note ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-400">{{ __('resep.no_obat') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
