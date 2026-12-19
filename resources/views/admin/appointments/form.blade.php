@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $action = $record ? route($routeName . '.update', $record->getRouteKey()) : route($routeName . '.store');
        $toPickerValue = function ($value, bool $withTime = false): string {
            if (blank($value)) {
                return '';
            }

            $outputFormat = $withTime ? 'Y-m-d\TH:i' : 'Y-m-d';
            if ($value instanceof \DateTimeInterface) {
                return \Illuminate\Support\Carbon::parse($value)->format($outputFormat);
            }

            $formats = $withTime
                ? ['!d/m/Y H:i', '!d/m/Y H:i:s', '!Y-m-d\TH:i', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d']
                : ['!d/m/Y', '!Y-m-d'];
            foreach ($formats as $format) {
                try {
                    $date = \Illuminate\Support\Carbon::createFromFormat($format, (string) $value);
                    if ($date) {
                        return $date->format($outputFormat);
                    }
                } catch (\Throwable) {
                    // Coba format masukan berikutnya.
                }
            }

            try {
                return \Illuminate\Support\Carbon::parse($value)->format($outputFormat);
            } catch (\Throwable) {
                return '';
            }
        };
    @endphp

    <div class="card w-full">
        <div class="card-header">{{ $record ? __('common.edit') : __('common.add') }} {{ $title }}</div>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="card-body space-y-4">
            @csrf
            @if($record)
                @method('PUT')
            @endif
            @if(!empty($redirectTo ?? request()->query('_redirect')))
                <input type="hidden" name="_redirect" value="{{ $redirectTo ?? request()->query('_redirect') }}">
            @endif

            @foreach($fields as $f)
                @php
                    $type = $f['type'] ?? 'string';
                @endphp

                @if($type === 'section')
                    <div class="pt-3 border-t border-slate-100 first:border-0 first:pt-0">
                        <h3 class="text-sm font-semibold text-slate-700">{{ $f['title'] ?? '' }}</h3>
                        @if(!empty($f['text']))
                            <p class="text-xs text-slate-400 mt-1">{{ $f['text'] }}</p>
                        @endif
                    </div>
                    @continue
                @endif

                @if(!empty($f['hide_in_form']))
                    @continue
                @endif

                @php
                    $name = $f['name'];
                    $value = old($name, optional($record)->{$name} ?? ($f['default'] ?? null));
                @endphp

                <div>
                    <label class="form-label" @if(in_array($type, ['date', 'datetime'], true)) for="{{ $name }}" @endif>
                        {{ $f['label'] ?? $name }}
                    </label>

                    @if($type === 'text')
                        <textarea name="{{ $name }}" rows="3" class="form-control">{{ $value }}</textarea>

                    @elseif($type === 'boolean')
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="{{ $name }}" value="1" class="form-check" @checked($value)>
                            {{ $f['label'] ?? $name }}
                        </label>

                    @elseif($type === 'select')
                        <select name="{{ $name }}" class="form-control" @disabled($f['disabled'] ?? false)>
                            <option value="">-</option>
                            @foreach($f['options'] ?? [] as $optKey => $optLabel)
                                <option value="{{ $optKey }}" @selected((string) $value === (string) $optKey)>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                        @if($f['disabled'] ?? false)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif

                    @elseif($type === 'relation')
                        @php
                            $relModel = $f['relation']['model'];
                            $relLabel = $f['relation']['label'] ?? 'name';
                            $relWith = $f['relation']['with'] ?? [];
                            $relOptionLabel = $f['relation']['option_label'] ?? null;
                            $useSelect2 = ($f['select2'] ?? ($f['relation']['select2'] ?? false)) && ! ($f['disabled'] ?? false);
                            // Relasi yang opsinya bergantung pada select lain (mis. Agenda -> Cabang).
                            $dependsOn = $f['depends_on'] ?? null;
                            $optionDepends = $f['option_depends'] ?? null;
                            $relQuery = class_exists($relModel) ? $relModel::query() : null;
                            if ($relQuery && !empty($relWith)) {
                                $relQuery->with($relWith);
                            }
                            // Callback opsional untuk membatasi pilihan relasi
                            // (mis. hanya user dengan role operator).
                            if ($relQuery && is_callable($f['relation']['query'] ?? null)) {
                                $relQuery = call_user_func($f['relation']['query'], $relQuery) ?: $relQuery;
                            }
                            $relRows = $relQuery ? $relQuery->get() : collect();
                        @endphp
                        <select name="{{ $name }}"
                                class="form-control {{ $useSelect2 ? 'js-select2' : '' }}"
                                @if($useSelect2) data-placeholder="{{ $f['label'] ?? $name }}" @endif
                                @if($dependsOn) data-depends-on="{{ $dependsOn }}" @endif
                                @disabled($f['disabled'] ?? false)>
                            <option value="">-</option>
                            @foreach($relRows as $row)
                                @php
                                    $optionText = is_callable($relOptionLabel) ? $relOptionLabel($row) : $row->{$relLabel};
                                @endphp
                                <option value="{{ $row->id }}"
                                        @if($dependsOn) data-depends="{{ is_callable($optionDepends) ? $optionDepends($row) : '' }}" @endif
                                        @selected((string) $value === (string) $row->id)>
                                    {{ $optionText }}
                                </option>
                            @endforeach
                        </select>
                        @if($f['disabled'] ?? false)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif

                    @elseif($type === 'image')
                        @if($value)
                            <div class="mb-2">
                                <button type="button" class="js-image-preview inline-block" data-full-src="{{ \Illuminate\Support\Facades\Storage::url($value) }}">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($value) }}" alt="" class="w-20 h-20 rounded-lg object-cover border border-slate-200 cursor-pointer hover:opacity-80">
                                </button>
                            </div>
                        @endif
                        <input type="file" name="{{ $name }}" accept="image/*" class="form-control">

                    @elseif($type === 'date')
                        <div class="appointment-date-picker">
                            <input id="{{ $name }}" type="date" name="{{ $name }}" lang="{{ app()->getLocale() }}"
                                   value="{{ $toPickerValue($value) }}"
                                   class="form-control appointment-date-input">
                            <button type="button" class="appointment-date-trigger" data-open-date-picker
                                    aria-label="{{ __('appointments.open_date_picker') }}">
                                <i data-lucide="calendar-days" aria-hidden="true"></i>
                            </button>
                        </div>

                    @elseif($type === 'datetime')
                        <div class="appointment-date-picker">
                            <input id="{{ $name }}" type="datetime-local" name="{{ $name }}" lang="{{ app()->getLocale() }}"
                                   step="60"
                                   value="{{ $toPickerValue($value, true) }}"
                                   class="form-control appointment-date-input">
                            <button type="button" class="appointment-date-trigger" data-open-date-picker
                                    aria-label="{{ __('appointments.open_date_picker') }}">
                                <i data-lucide="calendar-days" aria-hidden="true"></i>
                            </button>
                        </div>

                    @elseif($type === 'integer')
                        <input type="number" name="{{ $name }}" value="{{ $value }}" class="form-control">

                    @elseif($type === 'decimal')
                        <input type="number" step="0.01" name="{{ $name }}" value="{{ $value }}" class="form-control">

                    @elseif($type === 'email')
                        <input type="email" name="{{ $name }}" value="{{ $value }}" class="form-control">

                    @elseif($type === 'password')
                        <input type="password" name="{{ $name }}" value="" class="form-control" autocomplete="new-password">
                        @if($record && empty($f['hint']))
                            <p class="text-slate-400 text-xs mt-1">{{ __('common.keep_password_hint') }}</p>
                        @endif

                    @elseif($type === 'secret')
                        <input type="password" name="{{ $name }}" value="" class="form-control" autocomplete="new-password" placeholder="••••••••">

                    @else
                        <input type="text" name="{{ $name }}" value="{{ $value }}" class="form-control">
                    @endif

                    @if(!empty($f['hint']))
                        <p class="text-slate-400 text-xs mt-1">{{ $f['hint'] }}</p>
                    @endif

                    @error($name)
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>

    @if(session('swal_error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.Swal?.fire({
                    icon: 'warning',
                    title: @json(__('appointments.duplicate_title')),
                    text: @json(session('swal_error')),
                });
            });
        </script>
    @endif
@endsection
