@extends('layouts.admin')

@section('title', $title . ' - ' . $patient->name)

@section('content')
    <div class="space-y-4">
        @if($errors->any())
            <div class="card border border-red-200">
                <div class="card-body text-sm text-red-600">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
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

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.appointments_tab') }}</p><p class="text-2xl font-semibold">{{ $appointments->count() }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.assessments_tab') }}</p><p class="text-2xl font-semibold">{{ $assessments->count() }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.consultations_tab') }}</p><p class="text-2xl font-semibold">{{ $consultations->count() }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-sm text-slate-500">{{ __('assessment.resep_tab') }}</p><p class="text-2xl font-semibold">{{ $reseps->count() }}</p></div></div>
        </div>

        <div class="card">
            <div class="card-header border-b-0 pb-0">
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="{{ __('assessment.patient_dashboard') }}">
                    <button type="button" class="btn btn-primary btn-sm" data-patient-tab="patient"><i data-lucide="user-round"></i> {{ __('assessment.patient_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="appointments"><i data-lucide="calendar-clock"></i> {{ __('assessment.appointments_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="assessments"><i data-lucide="clipboard-heart"></i> {{ __('assessment.assessments_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="consultations"><i data-lucide="message-square"></i> {{ __('assessment.consultations_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="lba"><i data-lucide="microscope"></i> {{ __('assessment.lba_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="resep"><i data-lucide="pill"></i> {{ __('assessment.resep_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="medical_record"><i data-lucide="file-text"></i> {{ __('assessment.medical_record_tab') }}</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-patient-tab="sina"><i data-lucide="message-circle"></i> {{ __('assessment.sina_tab') }}</button>
                </div>
            </div>
            <div class="card-body">
                {{-- ==================== 1. Pelanggan/Pasien ==================== --}}
                <section data-patient-panel="patient">
                    <h2 class="mb-3 font-semibold">{{ __('assessment.patient_profile') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-[auto_1fr]">
                        <div class="w-32">
                            @if($patient->picture)
                                <button type="button" class="js-image-preview inline-block" data-full-src="{{ \Illuminate\Support\Facades\Storage::url($patient->picture) }}">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($patient->picture) }}" alt="" class="w-32 h-32 rounded-lg object-cover border border-slate-200 cursor-pointer hover:opacity-80">
                                </button>
                            @else
                                <div class="w-32 h-32 rounded-lg bg-slate-50 border border-dashed border-slate-200 grid place-items-center text-slate-300">
                                    <i data-lucide="image"></i>
                                </div>
                            @endif
                        </div>
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                            <div><dt class="text-xs text-slate-400">{{ __('common.patient_number') }}</dt><dd class="text-sm text-slate-700">{{ $patient->patient_number ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.name') }}</dt><dd class="text-sm text-slate-700">{{ $patient->name ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.sex') }}</dt><dd class="text-sm text-slate-700">{{ $patient->sex ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.birthday') }}</dt><dd class="text-sm text-slate-700">{{ optional($patient->date_of_birth)->format('d/m/Y') ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.email') }}</dt><dd class="text-sm text-slate-700">{{ $patient->email ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.phone') }}</dt><dd class="text-sm text-slate-700">{{ $patient->phone ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.city') }}</dt><dd class="text-sm text-slate-700">{{ $patient->city ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.region') }}</dt><dd class="text-sm text-slate-700">{{ $patient->region ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.country') }}</dt><dd class="text-sm text-slate-700">{{ $patient->country ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-400">{{ __('common.status') }}</dt><dd class="text-sm text-slate-700">{{ $patient->is_active ? __('common.active') : __('common.inactive') }}</dd></div>
                        </dl>
                    </div>
                    @if($patient->address)
                        <div class="mt-4">
                            <dt class="text-xs text-slate-400">{{ __('common.address') }}</dt>
                            <dd class="text-sm text-slate-700">{{ $patient->address }}</dd>
                        </div>
                    @endif
                </section>

                {{-- ==================== 2. Appointments ==================== --}}
                <section class="hidden" data-patient-panel="appointments">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold">{{ __('assessment.appointments_tab') }}</h2>
                        @if($canCreateAppointment)
                            <a class="btn btn-primary btn-sm" href="{{ route('admin.appointments.create', ['patient_id' => $patient->id, '_redirect' => $dashboardUrl]) }}"><i data-lucide="plus"></i> {{ __('assessment.new_appointment') }}</a>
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
                                        <td class="p-2">
                                            <div class="flex flex-wrap items-center gap-1">
                                                <a class="btn btn-secondary btn-sm" href="{{ route('admin.appointments.show', $appointment->getRouteKey()) }}">{{ __('common.view') }}</a>
                                                @if($canCreateAssessment)
                                                    <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.create', ['patient_id' => $patient->id, 'appointment_id' => $appointment->id, '_redirect' => $dashboardUrl]) }}">{{ __('assessment.new_assessment') }}</a>
                                                @endif
                                                @if($canCreateConsultation)
                                                    <form method="POST" action="{{ route('admin.consultations.begin', $appointment->getRouteKey()) }}" class="js-confirm inline"
                                                          data-title="{{ __('consultation.confirm_start_title') }}"
                                                          data-confirm="{{ __('consultation.confirm_start') }}"
                                                          data-confirm-text="{{ __('consultation.confirm_start_yes') }}">
                                                        @csrf
                                                        <input type="hidden" name="_redirect" value="{{ $dashboardUrl }}">
                                                        <button type="submit" class="btn btn-secondary btn-sm">{{ __('assessment.new_consultation') }}</button>
                                                    </form>
                                                @endif
                                                @if($canCreateLba)
                                                    <form method="POST" action="{{ route('admin.lba_examinations.begin', $appointment->getRouteKey()) }}" class="js-confirm inline"
                                                          data-title="{{ __('lba.confirm_start_title') }}"
                                                          data-confirm="{{ __('lba.confirm_start') }}"
                                                          data-confirm-text="{{ __('lba.confirm_start_yes') }}">
                                                        @csrf
                                                        <input type="hidden" name="_redirect" value="{{ $dashboardUrl }}">
                                                        <button type="submit" class="btn btn-secondary btn-sm">{{ __('assessment.new_lba') }}</button>
                                                    </form>
                                                @endif
                                                @if($canCreateResep)
                                                    <button type="button" class="btn btn-secondary btn-sm" data-open-resep-modal data-appointment-id="{{ $appointment->id }}">{{ __('assessment.new_resep') }}</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="6">{{ __('assessment.empty_appointments') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- ==================== 3. Assessment ==================== --}}
                <section class="hidden" data-patient-panel="assessments">
                    <h2 class="mb-3 font-semibold">{{ __('assessment.assessments_tab') }}</h2>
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

                {{-- ==================== 4. Konsultasi ==================== --}}
                <section class="hidden" data-patient-panel="consultations">
                    <h2 class="mb-3 font-semibold">{{ __('assessment.consultations_tab') }}</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-slate-500"><th class="p-2">{{ __('consultation.schedule') }}</th><th class="p-2">{{ __('consultation.status') }}</th><th class="p-2">{{ __('common.staff') }}</th><th class="p-2">{{ __('appointments.no_urut') }}</th><th class="p-2">{{ __('assessment.medical_record_detail') }}</th><th class="p-2">{{ __('common.actions') }}</th></tr></thead>
                            <tbody>
                                @forelse($consultations as $consultation)
                                    <tr class="border-b">
                                        <td class="p-2">{{ optional($consultation->started_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                        <td class="p-2">{{ optional($consultation->consultationStatus)->name ?: '-' }}</td>
                                        <td class="p-2">{{ optional($consultation->staffUser)->name ?: '-' }}</td>
                                        <td class="p-2">{{ optional($consultation->appointment)->no_urut ?: '-' }}</td>
                                        <td class="p-2">{{ \Illuminate\Support\Str::limit($consultation->summary, 60) ?: '-' }}</td>
                                        <td class="p-2"><a class="btn btn-secondary btn-sm" href="{{ route('admin.consultations.review', $consultation->getRouteKey()) }}">{{ __('common.view') }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="6">{{ __('assessment.empty_consultations') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- ==================== 5. Pemeriksaan LBA ==================== --}}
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

                {{-- ==================== 6. Resep ==================== --}}
                <section class="hidden" data-patient-panel="resep">
                    <h2 class="mb-3 font-semibold">{{ __('assessment.resep_tab') }}</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-slate-500"><th class="p-2">{{ __('common.brand') }}</th><th class="p-2">{{ __('appointments.no_urut') }}</th><th class="p-2">{{ __('resep.diagnosis') }}</th><th class="p-2">{{ __('resep.waktu_minum') }}</th><th class="p-2">{{ __('resep.dosis') }}</th><th class="p-2">{{ __('common.status') }}</th><th class="p-2">{{ __('common.actions') }}</th></tr></thead>
                            <tbody>
                                @forelse($reseps as $resep)
                                    <tr class="border-b">
                                        <td class="p-2">{{ optional($resep->brand)->name ?: '-' }}</td>
                                        <td class="p-2">{{ optional($resep->appointment)->no_urut ?: '-' }}</td>
                                        <td class="p-2">{{ \Illuminate\Support\Str::limit($resep->diagnosis, 50) ?: '-' }}</td>
                                        <td class="p-2">{{ $resep->waktu_minum ?: '-' }}</td>
                                        <td class="p-2">{{ $resep->dosis ?: '-' }}</td>
                                        <td class="p-2">{{ __('resep.status_' . $resep->status) }}</td>
                                        <td class="p-2"><a class="btn btn-secondary btn-sm" href="{{ route('admin.resep.edit', $resep->getRouteKey()) }}">{{ __('common.edit') }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="7">{{ __('assessment.empty_resep') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- ==================== 7. Medical Record ==================== --}}
                <section class="hidden" data-patient-panel="medical_record">
                    <h2 class="mb-3 font-semibold">{{ __('assessment.medical_record_tab') }}</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left text-slate-500"><th class="p-2">{{ __('assessment.medical_record_date') }}</th><th class="p-2">{{ __('assessment.medical_record_type') }}</th><th class="p-2">{{ __('assessment.medical_record_activity') }}</th><th class="p-2">{{ __('assessment.medical_record_detail') }}</th><th class="p-2">{{ __('common.actions') }}</th></tr></thead>
                            <tbody>
                                @forelse($medicalRecords as $record)
                                    <tr class="border-b">
                                        <td class="p-2 whitespace-nowrap">{{ optional($record['date'])->format('d/m/Y H:i') ?: '-' }}</td>
                                        <td class="p-2"><span class="badge bg-secondary">{{ $record['type'] }}</span></td>
                                        <td class="p-2">{{ $record['title'] ?: '-' }}</td>
                                        <td class="p-2">{{ \Illuminate\Support\Str::limit($record['detail'], 70) ?: '-' }}</td>
                                        <td class="p-2"><a class="btn btn-secondary btn-sm" href="{{ $record['url'] }}">{{ __('common.view') }}</a></td>
                                    </tr>
                                @empty
                                    <tr><td class="p-4 text-center text-slate-400" colspan="5">{{ __('assessment.empty_medical_record') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- ==================== 8. Chat SINA ==================== --}}
                <section class="hidden" data-patient-panel="sina">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-slate-800">{{ __('assessment.sina_title') }}</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ __('assessment.sina_embed_hint') }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a class="btn btn-secondary btn-sm" href="{{ $sinaChatUrl }}"><i data-lucide="message-square"></i> {{ __('assessment.open_sina') }}</a>
                            <a class="btn btn-primary btn-sm" href="{{ $sinaEmbedUrl }}" target="_blank" rel="noopener"><i data-lucide="external-link"></i> {{ __('assessment.open_in_new_tab') }}</a>
                        </div>
                    </div>
                    <iframe
                        src="{{ $sinaEmbedUrl }}/"
                        title="{{ __('assessment.sina_tab') }}"
                        class="w-full rounded-lg border border-slate-200"
                        style="height: 70vh;"
                        loading="lazy"
                        referrerpolicy="no-referrer"></iframe>
                </section>
            </div>
        </div>
    </div>

    {{-- ==================== Modal: Resep Baru ==================== --}}
    @if($canCreateResep)
        <div id="resep-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-lg bg-white shadow-xl">
                <form method="POST" action="{{ route('admin.resep.store') }}" class="space-y-4 p-5">
                    @csrf
                    <input type="hidden" name="_redirect" value="{{ $dashboardUrl }}">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-slate-800">{{ __('assessment.new_resep') }}</h3>
                        <button type="button" class="text-2xl leading-none text-slate-400 hover:text-slate-600" data-close-resep-modal aria-label="{{ __('common.cancel') }}">&times;</button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label">{{ __('common.customer') }}</label>
                            <select class="form-control" disabled>
                                <option selected>{{ $patient->name }}</option>
                            </select>
                            <input type="hidden" name="pelanggan_id" value="{{ $patient->id }}">
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.appointment') }}</label>
                            <select name="appointment_id" class="form-control">
                                <option value="">-</option>
                                @foreach($appointments as $appointment)
                                    <option value="{{ $appointment->id }}">
                                        {{ optional($appointment->starts_at)->format('d/m/Y H:i') }} · {{ $appointment->no_urut ?: optional($appointment->serviceType)->name ?: '-' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.brand') }}</label>
                            <select name="brand_id" class="form-control">
                                <option value="">-</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <select name="status" class="form-control" required>
                                <option value="draft" selected>{{ __('resep.status_draft') }}</option>
                                <option value="dispensed">{{ __('resep.status_dispensed') }}</option>
                                <option value="cancelled">{{ __('resep.status_cancelled') }}</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('resep.diagnosis') }}</label>
                            <textarea name="diagnosis" rows="2" class="form-control"></textarea>
                        </div>
                        <div>
                            <label class="form-label">{{ __('resep.waktu_minum') }}</label>
                            <input type="text" name="waktu_minum" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">{{ __('resep.dosis') }}</label>
                            <input type="text" name="dosis" class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">{{ __('common.note') }}</label>
                            <textarea name="notes" rows="2" class="form-control"></textarea>
                        </div>
                        <div>
                            <label class="form-label">{{ __('resep.signed_by') }}</label>
                            <input type="text" name="signed_by" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">{{ __('resep.signed_date') }}</label>
                            <input type="datetime-local" name="signed_date" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">{{ __('resep.dispensing_by') }}</label>
                            <input type="text" name="dispensing_by" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">{{ __('resep.dispensing_date') }}</label>
                            <input type="datetime-local" name="dispensing_date" class="form-control">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" class="btn btn-secondary" data-close-resep-modal>{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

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

        (function () {
            var modal = document.getElementById('resep-modal');
            if (!modal) return;
            var open = function (appointmentId) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                var select = modal.querySelector('select[name="appointment_id"]');
                if (select && appointmentId) {
                    select.value = appointmentId;
                }
            };
            var close = function () {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };
            document.querySelectorAll('[data-open-resep-modal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    open(btn.dataset.appointmentId);
                });
            });
            document.querySelectorAll('[data-close-resep-modal]').forEach(function (btn) {
                btn.addEventListener('click', close);
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal) close();
            });
            @if($errors->any())
                open();
            @endif
        })();
    </script>
@endsection
