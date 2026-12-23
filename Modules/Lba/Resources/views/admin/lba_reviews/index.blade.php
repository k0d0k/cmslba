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
        // Hanya filter terisi yang diteruskan ke endpoint DataTables.
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
        // Filter dasar untuk tautan kartu: mitra & cabang saja (status dan
        // periode ditentukan per-kartu, periode otomatis dari created_at).
        $filterQuery = array_diff_key($activeFilters, array_flip(['status_id', 'start_date', 'end_date']));
        $activeStatusId = (string) ($filters['status_id'] ?? '');
        $palette = ['#087f80', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#7c5cff', '#64748b'];
    @endphp

    {{-- Filter daftar review LBA: mitra & cabang (periode terisi otomatis dari kartu status) --}}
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
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="filter"></i> {{ __('common.filter') }}</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="rotate-ccw"></i> {{ __('common.reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Dashboard jumlah per status (klik kartu untuk menyaring tabel + auto-isi periode) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-4">
        @foreach($statusCards as $i => $card)
            @php
                $isActive = $activeStatusId === (string) $card['id'];
                $cardQuery = array_filter(array_merge($filterQuery, [
                    'status_id'  => $card['id'],
                    'start_date' => $card['start'] ?: ($filters['start_date'] ?? ''),
                    'end_date'   => $card['end'] ?: ($filters['end_date'] ?? ''),
                ]), fn ($v) => $v !== null && $v !== '');
            @endphp
            <a href="{{ route($routeName . '.index', $cardQuery) }}"
               class="card block transition hover:shadow-md"
               title="{{ $card['name'] }}"
               @if($isActive) style="box-shadow: 0 0 0 2px var(--color-primary);" @endif>
                <div class="card-body">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $palette[$i % count($palette)] }}"></span>
                        <span class="text-xs text-slate-500 truncate" title="{{ $card['name'] }}">{{ $card['name'] }}</span>
                    </div>
                    <div class="mt-1 text-2xl font-semibold text-slate-700">{{ $card['total'] }}</div>
                </div>
            </a>
        @endforeach
        <div class="card">
            <div class="card-body">
                <div class="flex items-center gap-2">
                    <i data-lucide="clipboard-check" class="w-3.5 h-3.5 shrink-0" style="color: var(--color-primary)"></i>
                    <span class="text-xs text-slate-500 truncate">{{ __('common.total') }}</span>
                </div>
                <div class="mt-1 text-2xl font-semibold" style="color: var(--color-primary)">{{ $statusTotal }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="flex items-center gap-2">
                <i data-lucide="list-todo" aria-hidden="true"></i>
                {{ $title }}
            </span>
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
