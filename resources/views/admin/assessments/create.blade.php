@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="card">
        <div class="card-header flex items-center justify-between gap-2">
            <span>{{ $title }}</span>
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.index') }}"><i data-lucide="arrow-left"></i> {{ __('common.back') }}</a>
        </div>
        <div class="card-body">
            @if($versions->isEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    {{ __('assessment.no_published_template') }}
                    <a class="ml-2 underline" href="{{ route('admin.assessments.templates') }}">{{ __('assessment.manage_templates') }}</a>
                </div>
            @else
                @php
                    $isEditing = ! empty($editingAssessmentId ?? null);
                @endphp
                <form method="POST" action="{{ $isEditing ? route('admin.assessments.update', $editingAssessmentId) : route('admin.assessments.store') }}" class="space-y-5">
                    @csrf
                    @if($isEditing)
                        @method('PUT')
                    @endif
                    @if(request()->query('_redirect'))
                        <input type="hidden" name="_redirect" value="{{ request()->query('_redirect') }}">
                    @endif
                    <input type="hidden" name="lba_examination_id" id="lba_examination_id" value="">
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label class="form-label" for="patient_id">{{ __('assessment.patient') }}</label>
                            <select class="form-control js-select2" id="patient_id" name="patient_id" required
                                    data-placeholder="{{ __('assessment.select_patient') }}" data-allow-clear="1">
                                <option value="">{{ __('assessment.select_patient') }}</option>
                                @foreach($patients as $patient)
                                    <option value="{{ $patient->id }}" @selected((string) old('patient_id', $selectedPatientId) === (string) $patient->id)>{{ $patient->name }} · {{ $patient->patient_number ?: $patient->phone ?: $patient->id }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="appointment_id">{{ __('assessment.appointment') }}</label>
                            <select class="form-control" id="appointment_id" name="appointment_id">
                                <option value="">{{ __('assessment.select_appointment') }}</option>
                                @foreach($appointments as $appointment)
                                    <option value="{{ $appointment->id }}" data-patient-id="{{ $appointment->pelanggan_id ?: $appointment->patient_id }}" @selected((string) old('appointment_id', $selectedAppointmentId) === (string) $appointment->id)>
                                        {{ optional($appointment->booking_date)->format('d/m/Y') ?: '-' }} · {{ $appointment->no_urut ?: '-' }} · {{ optional($appointment->patient)->patient_number ?: '-' }} · {{ optional($appointment->patient)->name ?: '-' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="template_version_id">{{ __('assessment.template') }}</label>
                            <select class="form-control" id="template_version_id" name="template_version_id" required>
                                <option value="">{{ __('assessment.select_template') }}</option>
                                @foreach($versions as $version)
                                    <option value="{{ $version->id }}" @selected((string) old('template_version_id', $selectedVersionId) === (string) $version->id)>
                                        {{ optional($version->template->category)->name }} · {{ $version->template->name }} (v{{ $version->version }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Status assessment pasien (completed / not completed) --}}
                    <div id="patient-assessments-status" class="hidden rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <p class="mb-2 text-sm font-medium text-slate-600">{{ __('assessment.patient_assessments_status') }}</p>
                        <div id="patient-assessments-list" class="flex flex-wrap gap-2"></div>
                    </div>

                    <div>
                        <label class="form-label" for="chief_complaint">{{ __('assessment.chief_complaint') }}</label>
                        <textarea class="form-control" id="chief_complaint" name="chief_complaint" rows="2">{{ old('chief_complaint', $chiefComplaint ?? '') }}</textarea>
                    </div>

                    <div id="assessment-question-fields" class="space-y-4"></div>

                    <div>
                        <label class="form-label" for="clinical_notes">{{ __('assessment.clinical_notes') }}</label>
                        <textarea class="form-control" id="clinical_notes" name="clinical_notes" rows="4">{{ old('clinical_notes', $clinicalNotes ?? '') }}</textarea>
                    </div>

                    <div>
                        <label class="form-label" for="status">{{ __('common.status') }}</label>
                        <select class="form-control" id="status" name="status" required>
                            <option value="completed" @selected((string) old('status', $assessmentStatus ?? 'completed') === 'completed')>{{ __('assessment.completed') }}</option>
                            <option value="not completed" @selected((string) old('status', $assessmentStatus ?? 'completed') === 'not completed')>{{ __('assessment.not_completed') }}</option>
                        </select>
                    </div>

                    @if($errors->any())
                        <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="flex justify-end">
                        <button class="btn btn-primary" type="submit"><i data-lucide="save"></i> {{ $isEditing ? __('assessment.save_changes') : __('assessment.start_assessment') }}</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script type="application/json" id="assessment-versions-data">{!! json_encode($versionsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
    @if(!empty($existingAnswers ?? null))
        <script type="application/json" id="assessment-existing-answers">{!! json_encode($existingAnswers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
    @endif
    @if(!empty($patientAssessments ?? null))
        <script type="application/json" id="patient-assessments-data">{!! json_encode($patientAssessments, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
    @endif
    <script>
        (function () {
            var dataEl = document.getElementById('assessment-versions-data');
            var select = document.getElementById('template_version_id');
            var container = document.getElementById('assessment-question-fields');
            if (!dataEl || !select || !container) return;
            var versions = JSON.parse(dataEl.textContent || '{}');
            var booleanLabels = { yes: @json(__('common.yes')), no: @json(__('common.no')) };

            // Jawaban existing (mode edit) untuk prefill field.
            var existingAnswersEl = document.getElementById('assessment-existing-answers');
            var existingAnswers = existingAnswersEl ? JSON.parse(existingAnswersEl.textContent || '{}') : {};

            // Assessment pasien yang sudah ada (untuk badge status).
            var patientAssessmentsEl = document.getElementById('patient-assessments-data');
            var patientAssessments = patientAssessmentsEl ? JSON.parse(patientAssessmentsEl.textContent || '[]') : [];

            function applyExistingAnswer(field, question) {
                var val = existingAnswers[question.id];
                if (val === undefined || val === null || val === '') return;
                if (question.input_type === 'checkbox' && Array.isArray(val)) {
                    var inputs = field.querySelectorAll('input[type="checkbox"]');
                    inputs.forEach(function (inp) {
                        if (val.indexOf(inp.value) !== -1) inp.checked = true;
                    });
                } else if (question.input_type === 'radio') {
                    var radios = field.querySelectorAll('input[type="radio"]');
                    radios.forEach(function (inp) {
                        if (String(inp.value) === String(val)) inp.checked = true;
                    });
                } else if (field.tagName === 'SELECT') {
                    field.value = String(val);
                } else if (field.tagName === 'INPUT' || field.tagName === 'TEXTAREA') {
                    field.value = Array.isArray(val) ? val.join(', ') : val;
                }
            }

            function el(tag, className, text) {
                var node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function render() {
                container.replaceChildren();
                var version = versions[select.value];
                if (!version) return;
                version.sections.forEach(function (section) {
                    var card = el('section', 'rounded-lg border border-slate-200 p-4');
                    var header = el('div', 'flex items-start justify-between gap-2 mb-3');
                    var titleWrap = el('div');
                    titleWrap.appendChild(el('h2', 'font-semibold text-slate-800', section.name));
                    if (section.description) titleWrap.appendChild(el('p', 'mt-1 text-sm text-slate-500', section.description));
                    header.appendChild(titleWrap);

                    // Integrasi ruang kerja mikroskop pada section Observasi Mikroskopis.
                    if (section.code === 'MICROSCOPIC_OBSERVATION') {
                        var wsWrap = el('div', 'flex flex-col items-end gap-2 shrink-0');
                        var wsBtn = el('button', 'btn btn-primary btn-sm');
                        wsBtn.type = 'button';
                        wsBtn.innerHTML = '<i data-lucide="microscope" class="inline w-4 h-4"></i> ' + @json(__('lba.workspace'));
                        wsBtn.addEventListener('click', openMicroscopeWorkspace);
                        wsWrap.appendChild(wsBtn);

                        var refreshBtn = el('button', 'btn btn-secondary btn-sm');
                        refreshBtn.type = 'button';
                        refreshBtn.innerHTML = '<i data-lucide="refresh-cw" class="inline w-3.5 h-3.5"></i> ' + @json(__('assessment.refresh_images'));
                        refreshBtn.addEventListener('click', function () { refreshMicroscopeImages(); });
                        wsWrap.appendChild(refreshBtn);

                        header.appendChild(wsWrap);
                    }
                    card.appendChild(header);

                    // Area preview gambar mikroskop untuk section observasi.
                    if (section.code === 'MICROSCOPIC_OBSERVATION') {
                        var preview = el('div', 'mb-4 rounded-lg border border-slate-200 bg-slate-50 p-3');
                        preview.id = 'microscope-images-preview';
                        preview.innerHTML = '<p class="text-xs text-slate-400">' + @json(__('assessment.no_images_yet')) + '</p>';
                        card.appendChild(preview);
                    }

                    section.questions.forEach(function (question) {
                        var wrapper = el('div', 'mb-4 last:mb-0');
                        var label = el('label', 'form-label', question.label + (question.is_required ? ' *' : ''));
                        var field;
                        if (question.input_type === 'textarea') {
                            field = el('textarea', 'form-control');
                            field.rows = 3;
                        } else if (['select', 'radio', 'checkbox', 'boolean'].indexOf(question.input_type) !== -1) {
                            field = el('div', 'space-y-2');
                            if (question.input_type === 'select' || question.input_type === 'boolean') {
                                var selectField = el('select', 'form-control');
                                selectField.name = 'answers[' + question.id + ']';
                                selectField.appendChild(new Option('—', ''));
                                var choices = question.input_type === 'boolean'
                                    ? [{ label: booleanLabels.yes, value: '1' }, { label: booleanLabels.no, value: '0' }]
                                    : question.options;
                                choices.forEach(function (option) {
                                    selectField.appendChild(new Option(option.label, option.value));
                                });
                                field = selectField;
                            } else {
                                question.options.forEach(function (option, index) {
                                    var row = el('label', 'flex items-center gap-2 text-sm');
                                    var input = document.createElement('input');
                                    input.type = question.input_type === 'checkbox' ? 'checkbox' : 'radio';
                                    input.name = question.input_type === 'checkbox' ? 'answers[' + question.id + '][]' : 'answers[' + question.id + ']';
                                    input.value = option.value;
                                    if (question.input_type === 'radio' && question.is_required && index === 0) input.required = true;
                                    row.appendChild(input);
                                    row.appendChild(el('span', '', option.label));
                                    field.appendChild(row);
                                });
                            }
                        } else {
                            field = document.createElement('input');
                            field.type = ['number', 'date', 'datetime-local'].indexOf(question.input_type) !== -1 ? question.input_type : 'text';
                            field.className = 'form-control';
                            if (question.placeholder) field.placeholder = question.placeholder;
                        }
                        if (field.tagName !== 'DIV') {
                            if (!field.name) field.name = 'answers[' + question.id + ']';
                            if (question.is_required && question.input_type !== 'checkbox') field.required = true;
                            if (question.default_value && !field.value) field.value = question.default_value;
                        }
                        // Section "Observasi Mikroskopis oleh Operator" hanya view:
                        // field diisi dari Ruang Kerja Mikroskop dan tidak dapat diedit di sini.
                        if (section.code === 'MICROSCOPIC_OBSERVATION' && field.tagName !== 'DIV') {
                            field.setAttribute('readonly', 'readonly');
                            field.classList.add('bg-slate-50');
                            field.setAttribute('data-obs-code', question.code);
                        }
                        // Prefill jawaban existing (mode edit).
                        applyExistingAnswer(field, question);
                        if (question.unit) {
                            var unitWrap = el('div', 'flex items-center gap-2');
                            unitWrap.appendChild(field);
                            unitWrap.appendChild(el('span', 'text-sm text-slate-500', question.unit));
                            field = unitWrap;
                        }
                        wrapper.appendChild(label);
                        wrapper.appendChild(field);
                        if (question.description) wrapper.appendChild(el('p', 'mt-1 text-xs text-slate-500', question.description));
                        if (section.code === 'MICROSCOPIC_OBSERVATION') {
                            wrapper.appendChild(el('p', 'mt-1 text-xs text-indigo-500', @json(__('assessment.observation_from_workspace'))));
                        }
                        card.appendChild(wrapper);
                    });
                    container.appendChild(card);
                });
                if (window.initIcons) window.initIcons(container);
            }
            select.addEventListener('change', render);
            render();

            var patientSelect = document.getElementById('patient_id');
            var appointmentSelect = document.getElementById('appointment_id');
            var examIdInput = document.getElementById('lba_examination_id');
            var microscopeUrl = @json(route('admin.assessments.microscope'));
            var microscopeImagesUrl = @json(route('admin.assessments.microscope.images'));

            // Pemetaan kode pertanyaan section MICROSCOPIC_OBSERVATION ke kolom
            // observasi pada tabel lba_examinations (diisi operator di workspace).
            var obsFieldMap = {
                OBSERVATION_AREA: 'observation_area',
                RBC_VISUAL_DESCRIPTION: 'rbc_visual_description',
                CELL_DISTRIBUTION_DESCRIPTION: 'cell_distribution_description',
                VISIBLE_STRUCTURE_DESCRIPTION: 'visible_structure_description',
                MOTION_OBSERVATION: 'motion_observation',
                OPERATOR_OBSERVATION: 'operator_observation',
            };

            function applyObservationData(observation) {
                if (!observation) return;
                var inputs = document.querySelectorAll('[data-obs-code]');
                inputs.forEach(function (inp) {
                    var code = inp.getAttribute('data-obs-code');
                    var key = obsFieldMap[code];
                    if (key && observation[key] != null) {
                        inp.value = observation[key];
                    }
                });
            }

            function clearObservationData() {
                var inputs = document.querySelectorAll('[data-obs-code]');
                inputs.forEach(function (inp) { inp.value = ''; });
            }

            function openMicroscopeWorkspace() {
                var patientId = patientSelect.value;
                if (!patientId) {
                    alert(@json(__('assessment.select_patient_first')));
                    patientSelect.focus();
                    return;
                }
                var appointmentId = appointmentSelect.value;
                fetch(microscopeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ patient_id: patientId, appointment_id: appointmentId || null }),
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.examination_id) {
                        examIdInput.value = data.examination_id;
                        window.open(data.workspace_url, '_blank', 'noopener');
                        setTimeout(refreshMicroscopeImages, 800);
                    }
                })
                .catch(function () {
                    alert(@json(__('assessment.microscope_error')));
                });
            }

            function refreshMicroscopeImages() {
                var examId = examIdInput.value;
                var preview = document.getElementById('microscope-images-preview');
                if (!examId || !preview) {
                    if (preview) preview.innerHTML = '<p class="text-xs text-slate-400">' + @json(__('assessment.no_images_yet')) + '</p>';
                    return;
                }
                fetch(microscopeImagesUrl + '?examination_id=' + encodeURIComponent(examId), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    // Isi field observasi (read-only) dari data pemeriksaan LBA.
                    applyObservationData(data.observation);

                    var images = data.images || [];
                    if (!images.length) {
                        preview.innerHTML = '<p class="text-xs text-slate-400">' + @json(__('assessment.no_images_yet')) + '</p>';
                        return;
                    }
                    var grid = document.createElement('div');
                    grid.className = 'grid grid-cols-2 sm:grid-cols-3 gap-2';
                    images.forEach(function (img) {
                        var wrap = document.createElement('a');
                        wrap.href = img.url;
                        wrap.target = '_blank';
                        wrap.className = 'block rounded-md border border-slate-200 bg-white p-1 hover:border-indigo-400';
                        wrap.innerHTML = '<img src="' + img.url + '" alt="" class="h-24 w-full object-cover rounded">'
                            + '<p class="mt-1 truncate text-[10px] text-slate-500">' + (img.label || '') + '</p>';
                        grid.appendChild(wrap);
                    });
                    preview.replaceChildren(grid);
                })
                .catch(function () {
                    preview.innerHTML = '<p class="text-xs text-red-400">' + @json(__('assessment.image_load_error')) + '</p>';
                });
            }

            function renderPatientAssessmentsStatus() {
                var box = document.getElementById('patient-assessments-status');
                var list = document.getElementById('patient-assessments-list');
                if (!box || !list) return;
                if (!patientSelect.value || !patientAssessments.length) {
                    box.classList.add('hidden');
                    list.innerHTML = '';
                    return;
                }
                box.classList.remove('hidden');
                list.innerHTML = '';
                patientAssessments.forEach(function (a) {
                    var isCompleted = a.status === 'completed';
                    var badge = document.createElement('a');
                    badge.href = a.show_url;
                    badge.target = '_blank';
                    badge.className = 'inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium ' +
                        (isCompleted ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700');
                    badge.innerHTML = (a.assessment_number || '#') + ' · ' +
                        (a.template_name || '') + ' · ' +
                        (isCompleted ? @json(__('assessment.completed')) : @json(__('assessment.not_completed'))) +
                        (a.assessment_date ? ' · ' + a.assessment_date : '');
                    list.appendChild(badge);
                });
            }

            if (patientSelect && appointmentSelect) {
                patientSelect.addEventListener('change', function () {
                    // Reset pemeriksaan LBA ketika pasien berubah.
                    examIdInput.value = '';
                    clearObservationData();
                    var preview = document.getElementById('microscope-images-preview');
                    if (preview) preview.innerHTML = '<p class="text-xs text-slate-400">' + @json(__('assessment.no_images_yet')) + '</p>';

                    Array.prototype.forEach.call(appointmentSelect.options, function (option) {
                        if (!option.value) return;
                        option.hidden = option.dataset.patientId !== patientSelect.value;
                    });
                    if (appointmentSelect.selectedOptions[0] && appointmentSelect.selectedOptions[0].hidden) {
                        appointmentSelect.value = '';
                    }
                    renderPatientAssessmentsStatus();
                });
                patientSelect.dispatchEvent(new Event('change'));
            }
        })();
    </script>

    @if(session('swal_error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.Swal?.fire({
                    icon: 'warning',
                    title: @json(__('assessment.duplicate_title')),
                    text: @json(session('swal_error')),
                });
            });
        </script>
    @endif
@endsection
