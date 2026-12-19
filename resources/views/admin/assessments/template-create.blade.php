@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-700">{{ $title }}</h1>
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.templates') }}">
                <i data-lucide="arrow-left"></i> {{ __('common.back') }}
            </a>
        </div>

        <form id="template-builder-form" method="POST" action="{{ isset($template) ? route('admin.assessments.templates.update', $template->id) : route('admin.assessments.templates.store') }}" class="space-y-4">
            @csrf
            @isset($template)
                @method('PUT')
            @endisset

            {{-- ==================== Informasi Template ==================== --}}
            <div class="card">
                <div class="card-header">{{ __('assessment.template_info') }}</div>
                <div class="card-body grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label" for="category_id">{{ __('assessment.category') }} <span class="text-red-500">*</span></label>
                        <select class="form-control" id="category_id" name="category_id" required>
                            <option value="">{{ __('assessment.select_category') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $template->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @isset($template)
                    <div>
                        <label class="form-label" for="status">{{ __('common.status') }}</label>
                        <select class="form-control" id="status" name="status">
                            <option value="draft" @selected(old('status', $template->status ?? 'published') === 'draft')>{{ __('assessment.status_draft') }}</option>
                            <option value="published" @selected(old('status', $template->status ?? 'published') === 'published')>{{ __('assessment.status_published') }}</option>
                        </select>
                        @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endisset
                    <div>
                        <label class="form-label" for="code">{{ __('assessment.code') }} <span class="text-red-500">*</span></label>
                        <input class="form-control" id="code" name="code" type="text" maxlength="50" required value="{{ old('code', $template->code ?? '') }}" placeholder="LBA-CLINICAL-01">
                        @error('code') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label" for="name">{{ __('assessment.name') }} <span class="text-red-500">*</span></label>
                        <input class="form-control" id="name" name="name" type="text" maxlength="200" required value="{{ old('name', $template->name ?? '') }}">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label" for="description">{{ __('assessment.description') }}</label>
                        <textarea class="form-control" id="description" name="description" rows="2">{{ old('description', $template->description ?? '') }}</textarea>
                        @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- ==================== Builder ==================== --}}
            <div class="card">
                <div class="card-header flex items-center justify-between gap-2">
                    <span>{{ __('assessment.builder') }}</span>
                    <div class="flex items-center gap-1 rounded-lg bg-slate-100 p-1">
                        <button type="button" id="builder-mode-btn" class="btn btn-sm !py-1 !px-3 btn-primary">{{ __('assessment.builder_mode') }}</button>
                        <button type="button" id="preview-mode-btn" class="btn btn-sm !py-1 !px-3 bg-transparent text-slate-600 hover:bg-white">{{ __('assessment.preview_mode') }}</button>
                    </div>
                </div>
                <div class="card-body !p-0">
                    <div id="builder-root" class="grid grid-cols-1 lg:grid-cols-[220px_1fr_300px]">
                        {{-- Palette field types --}}
                        <div id="palette" class="border-b lg:border-b-0 lg:border-r border-slate-200 p-3 bg-slate-50 space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('assessment.field_types') }}</p>
                            <p class="text-xs text-slate-400">{{ __('assessment.click_to_add') }}</p>
                            <button type="button" data-ft="text" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500 font-bold">Aa</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_text') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_text_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="textarea" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">≡</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_textarea') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_textarea_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="number" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500 font-bold">#</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_number') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_number_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="boolean" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">?</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_boolean') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_boolean_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="select" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">▾</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_select') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_select_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="radio" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">◉</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_radio') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_radio_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="checkbox" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">☑</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_checkbox') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_checkbox_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="date" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">📅</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_date') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_date_desc') }}</span></span>
                            </button>
                            <button type="button" data-ft="datetime-local" class="palette-btn w-full flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-left text-sm hover:border-indigo-400 hover:bg-indigo-50">
                                <span class="flex h-6 w-6 items-center justify-center rounded bg-slate-100 text-slate-500">🕐</span>
                                <span class="flex flex-col"><span class="font-medium text-slate-700">{{ __('assessment.ft_datetime') }}</span><span class="text-xs text-slate-400">{{ __('assessment.ft_datetime_desc') }}</span></span>
                            </button>
                        </div>

                        {{-- Canvas --}}
                        <div id="canvas" class="p-4 min-h-[420px] bg-white">
                            <div id="sections-container" class="space-y-4"></div>
                            <button type="button" id="add-section-btn" class="mt-4 w-full rounded-lg border border-dashed border-slate-300 py-3 text-sm text-slate-500 hover:border-indigo-400 hover:text-indigo-600">
                                + {{ __('assessment.add_section') }}
                            </button>
                        </div>

                        {{-- Properties panel --}}
                        <div id="properties" class="border-t lg:border-t-0 lg:border-l border-slate-200 p-3 bg-slate-50">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-3">{{ __('assessment.properties') }}</p>
                            <div id="properties-empty" class="text-center text-sm text-slate-400 py-8">
                                <i data-lucide="settings" class="mx-auto mb-2 text-slate-300"></i>
                                {{ __('assessment.no_selection') }}
                            </div>
                            <div id="properties-content" class="hidden space-y-3"></div>
                        </div>
                    </div>

                    {{-- Preview --}}
                    <div id="preview-root" class="hidden p-4 bg-slate-50 min-h-[420px]">
                        <div id="preview-container" class="max-w-2xl mx-auto space-y-4"></div>
                    </div>
                </div>
            </div>

            @if($errors->has('definition'))
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('definition') }}</div>
            @endif

            <input type="hidden" name="definition" id="definition" value="{{ old('definition', $definition ?? '') }}">

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.assessments.templates') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
                <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> {{ isset($template) ? __('assessment.save_changes') : __('assessment.create_template') }}</button>
            </div>
        </form>
    </div>

    <script>
    (function () {
        const PALETTE_LABELS = {
            text: '{{ __('assessment.ft_text') }}',
            textarea: '{{ __('assessment.ft_textarea') }}',
            number: '{{ __('assessment.ft_number') }}',
            boolean: '{{ __('assessment.ft_boolean') }}',
            select: '{{ __('assessment.ft_select') }}',
            radio: '{{ __('assessment.ft_radio') }}',
            checkbox: '{{ __('assessment.ft_checkbox') }}',
            date: '{{ __('assessment.ft_date') }}',
            'datetime-local': '{{ __('assessment.ft_datetime') }}',
        };

        let state = { sections: [], mode: 'builder', selected: { type: null, sectionIdx: null, questionIdx: null } };

        const initialDef = document.getElementById('definition').value;
        if (initialDef) {
            try {
                const parsed = JSON.parse(initialDef);
                if (parsed && Array.isArray(parsed.sections)) {
                    state.sections = parsed.sections;
                }
            } catch (e) { /* ignore */ }
        }

        // Pastikan setiap pertanyaan memiliki id transient & array options saat memuat definisi lama.
        state.sections.forEach(function (s) {
            (s.questions || []).forEach(function (q) {
                if (!q.id) q.id = uid();
                if (!Array.isArray(q.options)) q.options = [];
            });
        });

        if (state.sections.length === 0) {
            state.sections.push(makeSection());
        }

        function uid() { return 'q_' + Math.random().toString(36).slice(2, 9); }
        function slug(s) { return (s || '').toUpperCase().replace(/[^A-Z0-9_]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 100) || 'FIELD'; }

        function makeSection() {
            const n = state.sections.length + 1;
            const defaultName = '{{ __('assessment.section') }} ' + n;
            return { code: 'SECTION_' + n, name: defaultName, name_id: defaultName, name_en: '', name_ms: '', description: '', questions: [] };
        }

        function makeQuestion(type) {
            const label = PALETTE_LABELS[type] || 'Field';
            return {
                id: uid(),
                code: slug(PALETTE_LABELS[type] || 'FIELD') + '_' + state.sections.flatMap(s => s.questions).length,
                label: label,
                label_id: label,
                label_en: '',
                label_ms: '',
                description: '',
                placeholder: '',
                input_type: type,
                required: false,
                options: ['select', 'radio', 'checkbox'].includes(type) ? [{ label: 'Pilihan 1', value: 'option_1' }] : [],
            };
        }

        const sectionsContainer = document.getElementById('sections-container');
        const propertiesEmpty = document.getElementById('properties-empty');
        const propertiesContent = document.getElementById('properties-content');
        const addSectionBtn = document.getElementById('add-section-btn');

        function render() {
            // Sections
            sectionsContainer.innerHTML = '';
            state.sections.forEach((section, sIdx) => {
                const el = document.createElement('div');
                el.className = 'rounded-lg border border-slate-200 bg-white';
                const selSection = state.selected.type === 'section' && state.selected.sectionIdx === sIdx;
                el.innerHTML = `
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-2 ${selSection ? 'bg-indigo-50' : 'bg-slate-50'}">
                        <button type="button" class="select-section flex-1 text-left text-sm font-semibold text-slate-700 hover:text-indigo-600" data-s="${sIdx}">
                            ${escapeHtml(section.code)} — ${escapeHtml(section.name_id || section.name || '')}
                            <span class="text-xs font-normal text-slate-400">(${section.questions.length})</span>
                        </button>
                        <div class="flex items-center gap-1">
                            <button type="button" class="text-slate-400 hover:text-indigo-600 p-1" data-add-q="${sIdx}" title="{{ __('assessment.add_question') }}"><i data-lucide="plus" class="w-4 h-4"></i></button>
                            <button type="button" class="text-slate-400 hover:text-red-600 p-1" data-del-s="${sIdx}" title="{{ __('assessment.delete_section') }}"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </div>
                    </div>
                    <div class="p-3 space-y-2">
                        ${section.questions.map((q, qIdx) => renderQuestion(q, sIdx, qIdx)).join('') || `<p class="text-xs text-slate-400">{{ __('assessment.no_questions') }}</p>`}
                    </div>
                `;
                sectionsContainer.appendChild(el);
            });

            // Properties
            renderProperties();
            // Preview
            if (state.mode === 'preview') renderPreview();

            if (window.lucide) lucide.createIcons();
        }

        function renderQuestion(q, sIdx, qIdx) {
            const sel = state.selected.type === 'question' && state.selected.sectionIdx === sIdx && state.selected.questionIdx === qIdx;
            return `
                <div class="group rounded-lg border ${sel ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200'} bg-white p-3 hover:border-slate-300 cursor-pointer" data-select-q data-s="${sIdx}" data-q="${qIdx}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono text-slate-400">${escapeHtml(q.code)}</span>
                                ${q.required ? '<span class="text-red-500 text-xs">*</span>' : ''}
                                <span class="text-[10px] uppercase tracking-wide text-slate-400">${escapeHtml(q.input_type)}</span>
                            </div>
                            <p class="text-sm font-medium text-slate-700 truncate">${escapeHtml(q.label_id || q.label || '')}</p>
                            ${q.description ? `<p class="text-xs text-slate-400 truncate">${escapeHtml(q.description)}</p>` : ''}
                        </div>
                        <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition">
                            <button type="button" class="text-slate-400 hover:text-indigo-600 p-1" data-up-q data-s="${sIdx}" data-q="${qIdx}"><i data-lucide="arrow-up" class="w-3.5 h-3.5"></i></button>
                            <button type="button" class="text-slate-400 hover:text-indigo-600 p-1" data-down-q data-s="${sIdx}" data-q="${qIdx}"><i data-lucide="arrow-down" class="w-3.5 h-3.5"></i></button>
                            <button type="button" class="text-slate-400 hover:text-red-600 p-1" data-del-q data-s="${sIdx}" data-q="${qIdx}"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderProperties() {
            if (state.selected.type === null) {
                propertiesEmpty.classList.remove('hidden');
                propertiesContent.classList.add('hidden');
                return;
            }
            propertiesEmpty.classList.add('hidden');
            propertiesContent.classList.remove('hidden');

            if (state.selected.type === 'section') {
                const s = state.sections[state.selected.sectionIdx];
                propertiesContent.innerHTML = `
                    <div>
                        <label class="form-label text-xs">{{ __('assessment.section_code') }}</label>
                        <input class="form-control text-sm" data-prop="code" value="${escapeAttr(s.code)}" maxlength="50">
                    </div>
                    <div>
                        <label class="form-label text-xs">{{ __('assessment.section_name_id') }} <span class="text-red-500">*</span></label>
                        <input class="form-control text-sm" data-prop="name_id" value="${escapeAttr(s.name_id || s.name || '')}" maxlength="150">
                    </div>
                    <div>
                        <label class="form-label text-xs">{{ __('assessment.section_name_en') }}</label>
                        <input class="form-control text-sm" data-prop="name_en" value="${escapeAttr(s.name_en || '')}" maxlength="150">
                    </div>
                    <div>
                        <label class="form-label text-xs">{{ __('assessment.section_name_ms') }}</label>
                        <input class="form-control text-sm" data-prop="name_ms" value="${escapeAttr(s.name_ms || '')}" maxlength="150">
                    </div>
                    <div>
                        <label class="form-label text-xs">{{ __('assessment.section_desc') }}</label>
                        <textarea class="form-control text-sm" data-prop="description" rows="2">${escapeHtml(s.description || '')}</textarea>
                    </div>
                `;
                return;
            }

            const q = state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx];
            const hasOptions = ['select', 'radio', 'checkbox'].includes(q.input_type);
            propertiesContent.innerHTML = `
                <div>
                    <label class="form-label text-xs">{{ __('assessment.q_code') }}</label>
                    <input class="form-control text-sm" data-prop="code" value="${escapeAttr(q.code)}" maxlength="100">
                </div>
                <div>
                    <label class="form-label text-xs">{{ __('assessment.q_label_id') }} <span class="text-red-500">*</span></label>
                    <input class="form-control text-sm" data-prop="label_id" value="${escapeAttr(q.label_id || q.label || '')}" maxlength="255">
                </div>
                <div>
                    <label class="form-label text-xs">{{ __('assessment.q_label_en') }}</label>
                    <input class="form-control text-sm" data-prop="label_en" value="${escapeAttr(q.label_en || '')}" maxlength="255">
                </div>
                <div>
                    <label class="form-label text-xs">{{ __('assessment.q_label_ms') }}</label>
                    <input class="form-control text-sm" data-prop="label_ms" value="${escapeAttr(q.label_ms || '')}" maxlength="255">
                </div>
                <div>
                    <label class="form-label text-xs">{{ __('assessment.q_desc') }}</label>
                    <textarea class="form-control text-sm" data-prop="description" rows="2">${escapeHtml(q.description || '')}</textarea>
                </div>
                <div>
                    <label class="form-label text-xs">{{ __('assessment.q_placeholder') }}</label>
                    <input class="form-control text-sm" data-prop="placeholder" value="${escapeAttr(q.placeholder || '')}">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" data-prop="required" ${q.required ? 'checked' : ''}>
                    {{ __('assessment.q_required') }}
                </label>
                ${hasOptions ? `
                    <div>
                        <label class="form-label text-xs">{{ __('assessment.q_options') }} <span class="text-red-500">*</span></label>
                        <div id="options-list" class="space-y-1.5"></div>
                        <button type="button" id="add-option-btn" class="mt-1 text-xs text-indigo-600 hover:text-indigo-700">+ {{ __('assessment.add_option') }}</button>
                    </div>
                ` : ''}
            `;

            if (hasOptions) renderOptions();
        }

        function renderOptions() {
            const q = state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx];
            const list = document.getElementById('options-list');
            if (!list) return;
            list.innerHTML = q.options.map((o, i) => `
                <div class="flex items-center gap-1">
                    <input class="form-control text-xs flex-1" data-opt-label="${i}" value="${escapeAttr(o.label)}" placeholder="{{ __('assessment.option_label') }}">
                    <input class="form-control text-xs flex-1" data-opt-value="${i}" value="${escapeAttr(o.value)}" placeholder="{{ __('assessment.option_value') }}">
                    <button type="button" class="text-red-400 hover:text-red-600 p-1" data-del-opt="${i}"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                </div>
            `).join('');
        }

        function renderPreview() {
            const container = document.getElementById('preview-container');
            container.innerHTML = state.sections.map(s => `
                <div class="rounded-lg border border-slate-200 bg-white p-4">
                    <h3 class="font-semibold text-slate-800 mb-1">${escapeHtml(s.name_id || s.name || '')}</h3>
                    ${s.description ? `<p class="text-xs text-slate-400 mb-3">${escapeHtml(s.description)}</p>` : ''}
                    <div class="space-y-3">
                        ${s.questions.map(q => previewField(q)).join('')}
                    </div>
                </div>
            `).join('') || '<p class="text-center text-slate-400">{{ __('assessment.preview_empty') }}</p>';
        }

        function previewField(q) {
            const req = q.required ? '<span class="text-red-500">*</span>' : '';
            const label = `<label class="block text-sm font-medium text-slate-700">${escapeHtml(q.label_id || q.label || '')} ${req}</label>`;
            const desc = q.description ? `<p class="text-xs text-slate-400">${escapeHtml(q.description)}</p>` : '';
            let input = '';
            switch (q.input_type) {
                case 'textarea': input = `<textarea class="form-control" rows="2" placeholder="${escapeAttr(q.placeholder || '')}"></textarea>`; break;
                case 'number': input = `<input type="number" class="form-control" placeholder="${escapeAttr(q.placeholder || '')}">`; break;
                case 'date': input = `<input type="date" class="form-control">`; break;
                case 'datetime-local': input = `<input type="datetime-local" class="form-control">`; break;
                case 'select': input = `<select class="form-control"><option value="">--</option>${q.options.map(o => `<option>${escapeHtml(o.label)}</option>`).join('')}</select>`; break;
                case 'radio': input = q.options.map(o => `<label class="inline-flex items-center gap-1 mr-3"><input type="radio" name="${q.id}"> ${escapeHtml(o.label)}</label>`).join(''); break;
                case 'checkbox': input = q.options.map(o => `<label class="inline-flex items-center gap-1 mr-3"><input type="checkbox"> ${escapeHtml(o.label)}</label>`).join(''); break;
                case 'boolean': input = `<label class="inline-flex items-center gap-1 mr-3"><input type="radio"> {{ __('common.yes') }}</label><label class="inline-flex items-center gap-1"><input type="radio"> {{ __('common.no') }}</label>`; break;
                default: input = `<input type="text" class="form-control" placeholder="${escapeAttr(q.placeholder || '')}">`;
            }
            return `<div>${label}${desc}${input}</div>`;
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }
        function escapeAttr(str) { return escapeHtml(str).replace(/"/g, '&quot;'); }

        function selectQuestion(sIdx, qIdx) {
            state.selected = { type: 'question', sectionIdx: sIdx, questionIdx: qIdx };
            render();
        }

        // Event delegation
        sectionsContainer.addEventListener('click', function (e) {
            const t = e.target.closest('[data-s]');
            const addQ = e.target.closest('[data-add-q]');
            const delS = e.target.closest('[data-del-s]');
            const selQ = e.target.closest('[data-select-q]');
            const upQ = e.target.closest('[data-up-q]');
            const downQ = e.target.closest('[data-down-q]');
            const delQ = e.target.closest('[data-del-q]');

            if (addQ) {
                const sIdx = +addQ.dataset.addQ;
                state.sections[sIdx].questions.push(makeQuestion('text'));
                state.selected = { type: 'question', sectionIdx: sIdx, questionIdx: state.sections[sIdx].questions.length - 1 };
                render(); return;
            }
            if (delS) {
                const sIdx = +delS.dataset.delS;
                if (!confirm('{{ __('assessment.confirm_delete_section') }}')) return;
                state.sections.splice(sIdx, 1);
                state.selected = { type: null, sectionIdx: null, questionIdx: null };
                render(); return;
            }
            if (selQ && !upQ && !downQ && !delQ) {
                selectQuestion(+selQ.dataset.s, +selQ.dataset.q);
                return;
            }
            if (upQ) {
                const sIdx = +upQ.dataset.s, qIdx = +upQ.dataset.q;
                if (qIdx > 0) {
                    const arr = state.sections[sIdx].questions;
                    [arr[qIdx - 1], arr[qIdx]] = [arr[qIdx], arr[qIdx - 1]];
                    state.selected.questionIdx = qIdx - 1;
                    render();
                }
                return;
            }
            if (downQ) {
                const sIdx = +downQ.dataset.s, qIdx = +downQ.dataset.q;
                const arr = state.sections[sIdx].questions;
                if (qIdx < arr.length - 1) {
                    [arr[qIdx + 1], arr[qIdx]] = [arr[qIdx], arr[qIdx + 1]];
                    state.selected.questionIdx = qIdx + 1;
                    render();
                }
                return;
            }
            if (delQ) {
                const sIdx = +delQ.dataset.s, qIdx = +delQ.dataset.q;
                if (!confirm('{{ __('assessment.confirm_delete_question') }}')) return;
                state.sections[sIdx].questions.splice(qIdx, 1);
                state.selected = { type: null, sectionIdx: null, questionIdx: null };
                render(); return;
            }
            if (e.target.closest('.select-section')) {
                const sIdx = +e.target.closest('.select-section').dataset.s;
                state.selected = { type: 'section', sectionIdx: sIdx, questionIdx: null };
                render();
            }
        });

        addSectionBtn.addEventListener('click', function () {
            state.sections.push(makeSection());
            state.selected = { type: 'section', sectionIdx: state.sections.length - 1, questionIdx: null };
            render();
        });

        // Palette: add question to selected section, or first section
        document.querySelectorAll('.palette-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const type = btn.dataset.ft;
                let sIdx = state.selected.sectionIdx;
                if (sIdx == null || !state.sections[sIdx]) sIdx = 0;
                state.sections[sIdx].questions.push(makeQuestion(type));
                state.selected = { type: 'question', sectionIdx: sIdx, questionIdx: state.sections[sIdx].questions.length - 1 };
                render();
            });
        });

        // Properties inputs
        propertiesContent.addEventListener('input', function (e) {
            const prop = e.target.dataset.prop;
            if (!prop) return;
            if (state.selected.type === 'section') {
                state.sections[state.selected.sectionIdx][prop] = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
            } else {
                state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx][prop] = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
            }
        });
        propertiesContent.addEventListener('change', function (e) {
            const prop = e.target.dataset.prop;
            if (prop) {
                if (state.selected.type === 'section') {
                    state.sections[state.selected.sectionIdx][prop] = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
                } else {
                    state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx][prop] = e.target.type === 'checkbox' ? e.target.checked : e.target.value;
                }
                render();
            }
            // Options
            const optLabel = e.target.dataset.optLabel;
            const optValue = e.target.dataset.optValue;
            if (optLabel != null || optValue != null) {
                const q = state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx];
                if (optLabel != null) q.options[+optLabel].label = e.target.value;
                if (optValue != null) q.options[+optValue].value = e.target.value;
            }
        });
        propertiesContent.addEventListener('click', function (e) {
            const addOpt = e.target.closest('#add-option-btn');
            const delOpt = e.target.closest('[data-del-opt]');
            if (addOpt) {
                const q = state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx];
                q.options.push({ label: 'Pilihan ' + (q.options.length + 1), value: 'option_' + (q.options.length + 1) });
                renderOptions();
            }
            if (delOpt) {
                const q = state.sections[state.selected.sectionIdx].questions[state.selected.questionIdx];
                q.options.splice(+delOpt.dataset.delOpt, 1);
                renderOptions();
            }
        });

        // Mode toggle
        document.getElementById('builder-mode-btn').addEventListener('click', function () {
            state.mode = 'builder';
            document.getElementById('builder-root').classList.remove('hidden');
            document.getElementById('preview-root').classList.add('hidden');
            this.classList.add('btn-primary'); this.classList.remove('bg-transparent', 'text-slate-600');
            document.getElementById('preview-mode-btn').classList.remove('btn-primary');
            document.getElementById('preview-mode-btn').classList.add('bg-transparent', 'text-slate-600');
        });
        document.getElementById('preview-mode-btn').addEventListener('click', function () {
            state.mode = 'preview';
            document.getElementById('builder-root').classList.add('hidden');
            document.getElementById('preview-root').classList.remove('hidden');
            this.classList.add('btn-primary'); this.classList.remove('bg-transparent', 'text-slate-600');
            document.getElementById('builder-mode-btn').classList.remove('btn-primary');
            document.getElementById('builder-mode-btn').classList.add('bg-transparent', 'text-slate-600');
            renderPreview();
        });

        // Serialize on submit
        document.getElementById('template-builder-form').addEventListener('submit', function () {
            // Strip transient ids and normalize options
            const clean = {
                sections: state.sections.map(s => ({
                    code: s.code || 'SECTION',
                    name: s.name_id || s.name || 'Section',
                    name_id: s.name_id || s.name || null,
                    name_en: s.name_en || null,
                    name_ms: s.name_ms || null,
                    description: s.description || null,
                    questions: s.questions.map(q => {
                        const out = {
                            code: q.code || 'FIELD',
                            label: q.label_id || q.label || 'Field',
                            label_id: q.label_id || q.label || null,
                            label_en: q.label_en || null,
                            label_ms: q.label_ms || null,
                            input_type: q.input_type,
                            required: !!q.required,
                        };
                        if (q.description) out.description = q.description;
                        if (q.placeholder) out.placeholder = q.placeholder;
                        if (['select', 'radio', 'checkbox'].includes(q.input_type)) {
                            out.options = (q.options || []).map(o => ({ label: o.label, value: o.value }));
                        }
                        return out;
                    }),
                })),
            };
            document.getElementById('definition').value = JSON.stringify(clean);
        });

        render();
    })();
    </script>
@endsection
