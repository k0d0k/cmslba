@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        // Kolom tabel pelanggan: Cabang ditempatkan pada urutan pertama
        // (sebelum Foto), diikuti field lain sesuai definisi controller.
        $tableFields = collect($fields)
            ->reject(fn ($f) => !empty($f['hide_in_table']) || ($f['type'] ?? null) === 'section' || empty($f['name']))
            ->values();

        $cabangField = $tableFields->firstWhere('name', 'cabang_id');
        $tableFields = $tableFields->reject(fn ($f) => ($f['name'] ?? null) === 'cabang_id')->values();
        if ($cabangField) {
            $tableFields = collect([$cabangField])->merge($tableFields);
        }

        $columns = $tableFields->map(fn ($f) => [
            'data' => $f['name'],
            'name' => $f['name'],
            'searchable' => ($f['searchable'] ?? true) && ($f['type'] ?? null) !== 'image',
        ])->all();
        $hasActions = $canUpdate || $canDelete || ($canViewActions ?? false);
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
    @endphp

    {{-- Filter daftar pelanggan (per cabang) --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="form-label">{{ __('common.branch') }}</label>
                    <select name="cabang_id" class="form-control">
                        <option value="">{{ __('common.all_branches') }}</option>
                        @foreach($filterCabangs as $c)
                            <option value="{{ $c->id }}" @selected((string) ($filters['cabang_id'] ?? '') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 flex items-center gap-2">
                    <button type="submit" class="btn btn-primary"><i data-lucide="search"></i> {{ __('common.filter') }}</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary">{{ __('common.reset') }}</a>
                </div>
            </form>
        </div>
    </div>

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
                   data-dt-url="{{ route($routeName . '.data', $activeFilters) }}"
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
