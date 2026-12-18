@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $tableFields = collect($fields)
            ->reject(fn ($f) => !empty($f['hide_in_table']) || ($f['type'] ?? null) === 'section' || empty($f['name']))
            ->values();
        $columns = $tableFields->map(fn ($f) => [
            'data' => $f['name'],
            'name' => $f['name'],
            'searchable' => ($f['searchable'] ?? true) && ($f['type'] ?? null) !== 'image',
        ])->all();
        $hasActions = $canUpdate || $canDelete || ($canViewActions ?? false);
    @endphp

    <div class="card">
        <div class="card-header flex items-center justify-between gap-3">
            <span>{{ $title }}</span>
            <div class="flex items-center gap-2">
                {!! $indexActions ?? '' !!}
                @if($canCreate)
                    <a href="{{ route($routeName . '.create') }}" class="btn btn-primary btn-sm"><i data-lucide="plus"></i> {{ __('common.add') }}</a>
                @endif
            </div>
        </div>

        <div class="card-body !p-0">
            <table class="js-datatable w-full display"
                   data-dt-url="{{ route($routeName . '.data') }}"
                   data-dt-columns='@json($columns)'
                   data-dt-hidden-columns='@json($hiddenColumns ?? [])'
                   data-dt-actions="{{ $hasActions ? '1' : '0' }}">
                <thead>
                    <tr>
                        <th>#</th>
                        @foreach($tableFields as $f)
                            <th>{{ $f['label'] ?? $f['name'] }}</th>
                        @endforeach
                        @if($hasActions)
                            <th>{{ __('common.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection
