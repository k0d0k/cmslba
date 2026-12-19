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
        $hasActions = $canUpdate || $canDelete;
    @endphp

    {{-- View kustom menu LBA (namespace lba::admin.lba) --}}
    <div class="card">
        <div class="card-header flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i data-lucide="microscope" aria-hidden="true"></i>
                {{ $title }}
            </span>
            @if($canCreate)
                <a href="{{ route($routeName . '.create') }}" class="btn btn-primary btn-sm">
                    <i data-lucide="plus"></i> {{ __('common.add') }}
                </a>
            @endif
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
