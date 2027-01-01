@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $localeLabels = ['id' => 'Indonesia', 'en' => 'English', 'ms' => 'Melayu'];
        // Bagian template: label judul, ikon, dan petunjuk interval.
        $sections = [
            'birthday' => [
                'label' => __('crm.birthday_title'),
                'icon'  => 'cake',
                'hint'  => __('crm.interval_hint_birthday'),
            ],
            'appointment' => [
                'label' => __('crm.appointment_title'),
                'icon'  => 'calendar-clock',
                'hint'  => __('crm.interval_hint_appointment'),
            ],
            'medication' => [
                'label' => __('crm.medication_title'),
                'icon'  => 'pill',
                'hint'  => __('crm.interval_hint_medication'),
            ],
            'medication_out' => [
                'label' => __('crm.medication_out_title'),
                'icon'  => 'package-x',
                'hint'  => __('crm.interval_hint_medication_out'),
            ],
        ];
    @endphp

    <div class="card mb-4">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="message-square-text" aria-hidden="true"></i>
            {{ $title }}
        </div>
        <div class="card-body">
            <p class="text-sm text-slate-500">{{ __('crm.placeholders') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route($routeName . '.update') }}">
        @csrf
        @method('PUT')

        @foreach($sections as $type => $section)
            <div class="card mb-4">
                <div class="card-header flex items-center gap-2">
                    <i data-lucide="{{ $section['icon'] }}" aria-hidden="true"></i>
                    {{ $section['label'] }}
                </div>
                <div class="card-body space-y-4">
                    {{-- Teks template 3 bahasa (id/en/ms). --}}
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                        @foreach($locales as $locale)
                            <div>
                                <label class="form-label" for="{{ $type }}-template-{{ $locale }}">
                                    {{ $localeLabels[$locale] ?? strtoupper($locale) }}
                                </label>
                                <textarea id="{{ $type }}-template-{{ $locale }}"
                                          name="{{ $type }}_template_{{ $locale }}" rows="4" maxlength="2000"
                                          class="form-control">{{ old($type . '_template_' . $locale, $config[$type . '_template_' . $locale] ?? '') }}</textarea>
                                @error($type . '_template_' . $locale)
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    {{-- Interval waktu (hari). --}}
                    <div>
                        <label class="form-label" for="{{ $type }}-interval">{{ __('crm.interval') }}</label>
                        <input id="{{ $type }}-interval" type="number" name="{{ $type }}_interval"
                               min="0" max="365" class="form-control max-w-[160px]"
                               value="{{ old($type . '_interval', $config[$type . '_interval'] ?? 0) }}">
                        <p class="text-xs text-slate-400 mt-1">{{ $section['hint'] }}</p>
                        @error($type . '_interval')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        @endforeach

        @if($canUpdate)
            <div class="mb-4">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save"></i> {{ __('common.save') }}
                </button>
            </div>
        @endif
    </form>
@endsection
