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
                <form method="POST" action="{{ route('admin.assessments.store') }}" class="space-y-5">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label class="form-label" for="patient_id">{{ __('assessment.patient') }}</label>
                            <select class="form-control" id="patient_id" name="patient_id" required>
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
                                        {{ optional($appointment->starts_at)->format('d/m/Y H:i') }} · {{ optional($appointment->patient)->name ?: optional($appointment->pelanggan)->name ?: '-' }} · {{ optional($appointment->serviceType)->name ?: '' }}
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

                    <div>
                        <label class="form-label" for="chief_complaint">{{ __('assessment.chief_complaint') }}</label>
                        <textarea class="form-control" id="chief_complaint" name="chief_complaint" rows="2">{{ old('chief_complaint') }}</textarea>
                    </div>

                    <div id="assessment-question-fields" class="space-y-4"></div>

                    <div>
                        <label class="form-label" for="clinical_notes">{{ __('assessment.clinical_notes') }}</label>
                        <textarea class="form-control" id="clinical_notes" name="clinical_notes" rows="4">{{ old('clinical_notes') }}</textarea>
                    </div>

                    @if($errors->any())
                        <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="flex justify-end">
                        <button class="btn btn-primary" type="submit"><i data-lucide="save"></i> {{ __('assessment.start_assessment') }}</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script type="application/json" id="assessment-versions-data">{!! json_encode($versionsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
    <script>
        (function () {
            var dataEl = document.getElementById('assessment-versions-data');
            var select = document.getElementById('template_version_id');
            var container = document.getElementById('assessment-question-fields');
            if (!dataEl || !select || !container) return;
            var versions = JSON.parse(dataEl.textContent || '{}');
            var booleanLabels = { yes: @json(__('common.yes')), no: @json(__('common.no')) };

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
                    card.appendChild(el('h2', 'mb-3 font-semibold text-slate-800', section.name));
                    if (section.description) card.appendChild(el('p', 'mb-3 text-sm text-slate-500', section.description));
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
                        if (question.unit) {
                            var unitWrap = el('div', 'flex items-center gap-2');
                            unitWrap.appendChild(field);
                            unitWrap.appendChild(el('span', 'text-sm text-slate-500', question.unit));
                            field = unitWrap;
                        }
                        wrapper.appendChild(label);
                        wrapper.appendChild(field);
                        if (question.description) wrapper.appendChild(el('p', 'mt-1 text-xs text-slate-500', question.description));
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
            if (patientSelect && appointmentSelect) {
                patientSelect.addEventListener('change', function () {
                    Array.prototype.forEach.call(appointmentSelect.options, function (option) {
                        if (!option.value) return;
                        option.hidden = option.dataset.patientId !== patientSelect.value;
                    });
                    if (appointmentSelect.selectedOptions[0] && appointmentSelect.selectedOptions[0].hidden) {
                        appointmentSelect.value = '';
                    }
                });
                patientSelect.dispatchEvent(new Event('change'));
            }
        })();
    </script>
@endsection
