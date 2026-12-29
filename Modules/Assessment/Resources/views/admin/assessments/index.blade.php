@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $columns = [
            ['data' => 'assessment_number', 'name' => 'assessment_number'],
            ['data' => 'patient_number', 'name' => 'patient_number', 'orderable' => false],
            ['data' => 'patient_name', 'name' => 'patient_name'],
            ['data' => 'template_name', 'name' => 'template_name'],
            ['data' => 'branch_name', 'name' => 'branch_name'],
            ['data' => 'assessment_date', 'name' => 'assessment_date'],
            ['data' => 'status', 'name' => 'status'],
        ];
        $headers = [
            __('assessment.number'),
            __('common.patient_number'),
            __('assessment.patient'),
            __('assessment.template'),
            __('common.branch'),
            __('assessment.date'),
            __('common.status'),
        ];
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
    @endphp

    {{-- Filter daftar assessment --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                <div>
                    <label class="form-label">{{ __('common.branch') }}</label>
                    <select name="branch_id" class="form-control">
                        <option value="">{{ __('common.all_branches') }}</option>
                        @foreach($filterCabangs as $c)
                            <option value="{{ $c->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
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
