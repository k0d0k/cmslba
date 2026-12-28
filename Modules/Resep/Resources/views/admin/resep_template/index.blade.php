@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $localeLabels = ['id' => 'Indonesia', 'en' => 'English', 'ms' => 'Melayu'];
        $toggleFields = [
            'show_logo'      => __('resep.template_show_logo'),
            'show_mitra'     => __('resep.template_show_mitra'),
            'show_cabang'    => __('resep.template_show_cabang'),
            'show_phone'     => __('resep.template_show_phone'),
            'show_email'     => __('resep.template_show_email'),
            'show_address'   => __('resep.template_show_address'),
            'show_diagnosis' => __('resep.template_show_diagnosis'),
            'show_note'      => __('resep.template_show_note'),
        ];
    @endphp

    <style>
        @media print {
            footer { display: none !important; }
            .template-editor-no-print { display: none !important; }
        }
    </style>

    <div class="card mb-4 template-editor-no-print">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="receipt-text" aria-hidden="true"></i>
            {{ $title }}
        </div>
        <div class="card-body">
            <p class="text-sm text-slate-500">{{ __('resep.template_hint') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route($routeName . '.update') }}" class="template-editor-no-print">
        @csrf
        @method('PUT')

        {{-- Teks judul & catatan per bahasa (id/en/ms). --}}
        <div class="card mb-4">
            <div class="card-header">{{ __('resep.template_texts') }}</div>
            <div class="card-body space-y-4">
                @foreach($locales as $locale)
                    <div class="rounded-lg border border-slate-200 p-3">
                        <h3 class="text-sm font-semibold text-slate-700 mb-2">{{ $localeLabels[$locale] ?? strtoupper($locale) }}</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="form-label" for="title-{{ $locale }}">{{ __('resep.template_field_title') }}</label>
                                <input id="title-{{ $locale }}" type="text" name="title_{{ $locale }}" maxlength="80"
                                       class="form-control" value="{{ old('title_' . $locale, $config['title_' . $locale] ?? '') }}">
                                @error('title_' . $locale)
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="form-label" for="report-html-{{ $locale }}">{{ __('resep.template_field_report') }}</label>
                                <textarea id="report-html-{{ $locale }}" name="report_html_{{ $locale }}" rows="6"
                                          class="form-control js-richtext">{{ old('report_html_' . $locale, $config['report_html_' . $locale] ?? '') }}</textarea>
                                <p class="text-xs text-slate-400 mt-1">{{ __('resep.template_field_report_hint') }}</p>
                            </div>
                            <div>
                                <label class="form-label" for="header-note-{{ $locale }}">{{ __('resep.template_field_header_note') }}</label>
                                <input id="header-note-{{ $locale }}" type="text" name="header_note_{{ $locale }}" maxlength="255"
                                       class="form-control" value="{{ old('header_note_' . $locale, $config['header_note_' . $locale] ?? '') }}">
                            </div>
                            <div>
                                <label class="form-label" for="footer-note-{{ $locale }}">{{ __('resep.template_field_footer_note') }}</label>
                                <input id="footer-note-{{ $locale }}" type="text" name="footer_note_{{ $locale }}" maxlength="255"
                                       class="form-control" value="{{ old('footer_note_' . $locale, $config['footer_note_' . $locale] ?? '') }}">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Bagian yang ditampilkan pada lembar cetak. --}}
        <div class="card mb-4">
            <div class="card-header">{{ __('resep.template_sections') }}</div>
            <div class="card-body grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($toggleFields as $key => $label)
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="{{ $key }}" value="1" class="form-check"
                               @checked(old($key, !empty($config[$key])))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>

        @if($canUpdate)
            <div class="flex items-center gap-2 mb-4">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                <button type="button" class="btn btn-secondary" onclick="window.print()"><i data-lucide="printer"></i> {{ __('resep.print') }}</button>
            </div>
        @endif
    </form>

    {{-- Pratinjau lembar A4 (mengikuti nilai yang tersimpan). --}}
    <div class="card mb-4">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="eye" aria-hidden="true"></i>
            {{ __('resep.template_preview') }}
        </div>
        <div class="card-body overflow-x-auto bg-slate-100">
            <div class="appointment-report-wrapper" style="max-width: 210mm; margin: 0 auto; background: #fff;">
                @include('resep::admin.resep._print_sheet', [
                    'config'            => $preview['config'],
                    'resep'             => $preview['resep'],
                    'mitra'             => $preview['mitra'],
                    'cabang'            => $preview['cabang'],
                    'assessmentResults' => $preview['assessmentResults'],
                    'totalIndicators'   => $preview['totalIndicators'],
                    'examinationNoUrut' => $preview['examinationNoUrut'] ?? null,
                    'examinationCapturedAt' => $preview['examinationCapturedAt'] ?? null,
                ])
            </div>
        </div>
    </div>
@endsection
