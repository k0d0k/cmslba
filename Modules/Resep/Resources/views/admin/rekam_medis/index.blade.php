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
    @endphp

    {{-- Filter daftar rekam medis: cabang dalam mitra pengguna yang login. --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="flex flex-wrap items-end gap-3">
                {{-- Pertahankan status resep terpilih saat filter lain di-submit. --}}
                <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
                <div style="min-width: 16rem;">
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
