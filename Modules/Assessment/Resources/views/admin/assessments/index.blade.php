@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $columns = [
            ['data' => 'assessment_number', 'name' => 'assessment_number'],
            ['data' => 'patient_name', 'name' => 'patient_name'],
            ['data' => 'template_name', 'name' => 'template_name'],
            ['data' => 'branch_name', 'name' => 'branch_name'],
            ['data' => 'assessment_date', 'name' => 'assessment_date'],
            ['data' => 'status', 'name' => 'status'],
        ];
        $headers = [
            __('assessment.number'),
            __('assessment.patient'),
            __('assessment.template'),
            __('common.branch'),
            __('assessment.date'),
            __('common.status'),
        ];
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

    {{-- Filter daftar assessment --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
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
                    <label class="form-label" for="assessment-start-date">{{ __('appointments.date_from') }}</label>
                    <div class="appointment-date-picker">
                        <input id="assessment-start-date" type="date" name="start_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['start_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="assessment-end-date">{{ __('appointments.date_to') }}</label>
                    <div class="appointment-date-picker">
                        <input id="assessment-end-date" type="date" name="end_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['end_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="filter"></i> {{ __('common.filter') }}</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="rotate-ccw"></i> {{ __('common.reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex flex-wrap items-center justify-between gap-3">
            <span>{{ $title }}</span>
            <div class="flex gap-2">
                @if($canManageTemplates)
                    <a class="btn btn-secondary btn-sm" href="{{ route('admin.assessments.templates') }}"><i data-lucide="layers-3"></i> {{ __('assessment.manage_templates') }}</a>
                @endif
                @if($canCreate)
                    <a class="btn btn-primary btn-sm" href="{{ route('admin.assessments.create') }}"><i data-lucide="plus"></i> {{ __('assessment.new_assessment') }}</a>
                @endif
            </div>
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
                        @foreach($headers as $h)
                            <th>{{ $h }}</th>
                        @endforeach
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection
