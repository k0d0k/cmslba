@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $tableFields = collect($fields)
            ->reject(fn ($f) => !empty($f['hide_in_table']) || ($f['type'] ?? null) === 'section' || empty($f['name']))
            ->values();
        $columns = $tableFields->map(function ($f) {
            $col = ['data' => $f['name'], 'name' => $f['name']];
            foreach (['orderable', 'searchable'] as $opt) {
                if (array_key_exists($opt, $f)) {
                    $col[$opt] = $f[$opt];
                }
            }

            return $col;
        })->all();
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
        $toPickerDate = function ($value): string {
            if (blank($value)) {
                return '';
            }

            try {
                return \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return '';
            }
        };
    @endphp

    {{-- Filter daftar antrian resep --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="form-label">{{ __('common.mitra') }}</label>
                    <select name="mitra_uuid" class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterMitras as $m)
                            <option value="{{ $m->uuid }}" @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $m->uuid)>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">{{ __('common.branch') }}</label>
                    <select name="branch_id" class="form-control">
                        <option value="">{{ __('common.all_branches') }}</option>
                        @foreach($filterCabangs as $c)
                            <option value="{{ $c->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="resep-start-date">{{ __('appointments.date_from') }}</label>
                    <div class="appointment-date-picker">
                        <input id="resep-start-date" type="date" name="start_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['start_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="resep-end-date">{{ __('appointments.date_to') }}</label>
                    <div class="appointment-date-picker">
                        <input id="resep-end-date" type="date" name="end_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['end_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="lg:col-span-4 flex items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="filter"></i> {{ __('common.filter') }}</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="rotate-ccw"></i> {{ __('common.reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span>{{ $title }}</span>
        </div>

        <div class="card-body !p-0">
            <table class="js-datatable w-full display"
                   data-dt-url="{{ route($routeName . '.data', $activeFilters) }}"
                   data-dt-columns='@json($columns)'
                   data-dt-hidden-columns='@json($hiddenColumns ?? [])'
                   data-dt-actions="1">
                <thead>
                    <tr>
                        <th>#</th>
                        @foreach($tableFields as $f)
                            <th>{{ $f['label'] ?? $f['name'] }}</th>
                        @endforeach
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection
