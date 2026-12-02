@extends('layouts.admin')

@section('title', $title . ' - ' . $patient->name)

@section('content')
    <div class="space-y-4">
        <div class="card">
            <div class="card-body flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">{{ __('assessment.patient_dashboard') }}</p>
                    <h1 class="text-2xl font-semibold text-slate-800">{{ $patient->name }}</h1>
                    <p class="text-sm text-slate-500">
                        {{ $patient->patient_number ?: '-' }} · {{ $patient->phone ?: '-' }} · {{ $patient->email ?: '-' }}
                    </p>
                </div>
                <a class="btn btn-secondary" href="{{ route('admin.pelanggan.index') }}">
                    <i data-lucide="arrow-left"></i> {{ __('common.back') }}
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.appointments_tab') }}</p><p class="text-2xl font-semibold">{{ $appointments->count() }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.assessments_tab') }}</p><p class="text-2xl font-semibold">{{ $assessments->count() }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.lba_tab') }}</p><p class="text-2xl font-semibold">{{ $examinations->count() }}</p></div></div>
        </div>

        <div class="card">
            <div class="card-header border-b-0 pb-0">
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="{{ __('assessment.patient_dashboard') }}">
                    <button type="button" class="btn btn-primary btn-sm" data-patient-tab="appointments">{{ __('assessment.appointments_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="assessments">{{ __('assessment.assessments_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="lba">{{ __('assessment.lba_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="sina">{{ __('assessment.sina_tab') }}</button>
                </div>
            </div>
            <div class="card-body">
                <section data-patient-panel="appointments">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold">{{ __('assessment.appointments_tab') }}</h2>
                        @if($canCreateAppointment)
                            <a class="btn btn-primary btn-sm" href="{{ route('admin.appointments.create', ['patient_id' => $patient->id]) }}"><i data-lucide="plus"></i> {{ __('assessment.new_appointment') }}</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-slate-500"><th class="p-2">{{ __('appointments.starts_at') }}</th><th class="p-2">{{ __('common.branch') }}</th><th class="p-2">{{ __('appointments.service_type') }}</th><th class="p-2">{{ __('common.status') }}</th><th class="p-2">{{ __('appointments.no_urut') }}</th><th class="p-2">{{ __('common.actions') }}</th></tr></thead>
                            <tbody>
                                @forelse($appointments as $appointment)
                                    <tr class="border-b">
                                        <td class="p-2">{{ optional($appointment->starts_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                        <td class="p-2">{{ optional($appointment->branch)->name ?: '-' }}</td>
                                        <td class="p-2">{{ optional($appointment->serviceType)->name ?: '-' }}</td>
                                        <td class="p-2">{{ optional($appointment->status)->name ?: '-' }}</td>
                                        <td class="p-2">{{ $appointment->no_urut ?: '-' }}</td>
                                        <td class="p-2"><a class="btn btn-secondary btn-sm" href="{{ route('admin.appointments.show', $appointment->getRouteKey()) }}">{{ __('common.view') }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="6">{{ __('assessment.empty_appointments') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="hidden" data-patient-panel="assessments">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold">{{ __('assessment.assessments_tab') }}</h2>
                        @if($canCreateAssessment)
                            <a class="btn btn-primary btn-sm" href="{{ $assessmentCreateUrl }}"><i data-lucide="plus"></i> {{ __('assessment.new_assessment') }}</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-slate-500"><th class="p-2">{{ __('assessment.number') }}</th><th class="p-2">{{ __('assessment.date') }}</th><th class="p-2">{{ __('assessment.template') }}</th><th class="p-2">{{ __('common.status') }}</th><th class="p-2">{{ __('common.actions') }}</th></tr></thead>
                            <tbody>
                                @forelse($assessments as $assessment)
                                    <tr class="border-b">
                                        <td class="p-2">{{ $assessment->assessment_number }}</td>
                                        <td class="p-2">{{ optional($assessment->assessment_date)->format('d/m/Y H:i') ?: '-' }}</td>
                                        <td class="p-2">{{ optional($assessment->template)->name ?: '-' }}</td>
                                        <td class="p-2">{{ $assessment->status }}</td>
                                        <td class="p-2"><a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.show', $assessment->getRouteKey()) }}">{{ __('common.view') }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="5">{{ __('assessment.empty_assessments') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="hidden" data-patient-panel="lba">
                    <h2 class="mb-3 font-semibold">{{ __('assessment.lba_tab') }}</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-slate-500"><th class="p-2">{{ __('lba.no_urut') }}</th><th class="p-2">{{ __('lba.captured_at') }}</th><th class="p-2">{{ __('common.branch') }}</th><th class="p-2">{{ __('common.status') }}</th><th class="p-2">{{ __('common.actions') }}</th></tr></thead>
                            <tbody>
                                @forelse($examinations as $examination)
                                    <tr class="border-b">
                                        <td class="p-2">{{ $examination->no_urut ?: '-' }}</td>
                                        <td class="p-2">{{ optional($examination->captured_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                        <td class="p-2">{{ optional($examination->branch)->name ?: '-' }}</td>
                                        <td class="p-2">{{ optional($examination->examinationStatus)->name ?: '-' }}</td>
                                        <td class="p-2"><a class="btn btn-secondary btn-sm" href="{{ route('admin.lba_assessments.review', $examination->getRouteKey()) }}">{{ __('common.view') }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="5">{{ __('assessment.empty_lba') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="hidden" data-patient-panel="sina">
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg bg-indigo-50 p-5">
                        <div>
                            <h2 class="font-semibold text-slate-800">{{ __('assessment.sina_title') }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ __('assessment.sina_description') }}</p>
                        </div>
                        <a class="btn btn-primary" href="{{ $sinaChatUrl }}"><i data-lucide="message-circle"></i> {{ __('assessment.open_sina') }}</a>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-patient-tab]').forEach(function (button) {
            button.addEventListener('click', function () {
                var name = button.dataset.patientTab;
                document.querySelectorAll('[data-patient-tab]').forEach(function (tab) {
                    tab.classList.toggle('btn-primary', tab === button);
                    tab.classList.toggle('btn-secondary', tab !== button);
                });
                document.querySelectorAll('[data-patient-panel]').forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.dataset.patientPanel !== name);
                });
            });
        });
    </script>
@endsection
