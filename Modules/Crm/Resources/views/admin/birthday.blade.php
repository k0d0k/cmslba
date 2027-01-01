@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        // Kolom: No. Pasien, Pasien, Telepon, Tanggal Lahir, Cabang, Pesan.
        $columns = [
            ['data' => 'patient_number', 'name' => 'patient_number'],
            ['data' => 'name', 'name' => 'name'],
            ['data' => 'phone', 'name' => 'phone', 'searchable' => false, 'orderable' => false],
            ['data' => 'birth_date_display', 'name' => 'birth_date_display', 'searchable' => false, 'orderable' => false],
            ['data' => 'branch', 'name' => 'branch', 'searchable' => false, 'orderable' => false],
            ['data' => 'message', 'name' => 'message', 'searchable' => false, 'orderable' => false],
        ];
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
    @endphp

    @include('crm::admin._filter')

    <div class="card">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="cake" aria-hidden="true"></i>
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
                        <th>{{ __('common.birthday') }}</th>
                        <th>{{ __('common.branch') }}</th>
                        <th>{{ __('crm.message') }}</th>
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection
