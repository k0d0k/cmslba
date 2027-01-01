@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        // Kolom: No. Pasien, Pasien, Telepon, Tanggal Diserahkan, Cabang, Obat, Pesan.
        $columns = [
            ['data' => 'patient_number', 'name' => 'patient_number', 'searchable' => false, 'orderable' => false],
            ['data' => 'patient_name', 'name' => 'patient_name'],
            ['data' => 'patient_phone', 'name' => 'patient_phone'],
            ['data' => 'dispensing_date', 'name' => 'dispensing_date', 'searchable' => false, 'orderable' => false],
            ['data' => 'branch', 'name' => 'branch', 'searchable' => false, 'orderable' => false],
            ['data' => 'medicine', 'name' => 'medicine', 'searchable' => false, 'orderable' => false],
            ['data' => 'message', 'name' => 'message', 'searchable' => false, 'orderable' => false],
        ];
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
    @endphp

    @include('crm::admin._filter')

    <div class="card mb-4">
        <div class="card-body flex items-center gap-2 text-sm text-slate-600">
            <i data-lucide="info" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
            <span>{{ __('crm.interval_note_medication_out', ['days' => $interval]) }}</span>
            <a href="{{ route('admin.crm.template.index') }}" class="ml-auto whitespace-nowrap underline text-slate-500 hover:text-slate-700">
                {{ __('crm.template_link') }}
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="package-x" aria-hidden="true"></i>
            <span>{{ $title }}</span>
        </div>
        <div class="card-body !p-0">
            <table class="js-datatable w-full display"
                   data-dt-url="{{ route($routeName . '.data', $activeFilters) }}"
                   data-dt-columns='@json($columns)'
                   data-dt-hidden-columns='@json([])'
                   data-dt-actions="1">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('common.patient_number') }}</th>
                        <th>{{ __('common.patient') }}</th>
                        <th>{{ __('common.phone') }}</th>
                        <th>{{ __('crm.dispensing_date') }}</th>
                        <th>{{ __('common.branch') }}</th>
                        <th>{{ __('crm.medicine') }}</th>
                        <th>{{ __('crm.message') }}</th>
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection
