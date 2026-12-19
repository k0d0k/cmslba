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
        // Halaman ini mensyaratkan izin lihat; kolom aksi tetap diperlukan
        // untuk tautan detail meski pengguna tidak memiliki izin ubah/hapus.
        $hasActions = true;
        // Hanya filter terisi yang diteruskan ke endpoint DataTables.
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
        $filterQuery = $activeFilters;
        $activeStatusId = (string) ($filters['status_id'] ?? '');
        $palette = ['#087f80', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#7c5cff', '#64748b'];
        $toPickerDate = function ($value): string {
            if (blank($value)) {
                return '';
            }

            foreach (['!d/m/Y', '!Y-m-d'] as $format) {
                try {
                    $date = \Illuminate\Support\Carbon::createFromFormat($format, (string) $value);
                    if ($date) {
                        return $date->format('Y-m-d');
                    }
                } catch (\Throwable) {
                    // Coba format filter berikutnya.
                }
            }

            try {
                return \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return '';
            }
        };
    @endphp

    {{-- Filter dashboard status --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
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
                    <select name="cabang_id" class="form-control">
                        <option value="">{{ __('common.all_branches') }}</option>
                        @foreach($filterCabangs as $c)
                            <option value="{{ $c->id }}" @selected((string) ($filters['cabang_id'] ?? '') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">{{ __('events.title') }}</label>
                    <select name="events_id" class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($filterEvents as $e)
                            <option value="{{ $e->id }}" @selected((string) ($filters['events_id'] ?? '') === (string) $e->id)>{{ $e->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="appointment-start-date">{{ __('appointments.booking_date_from') }}</label>
                    <div class="appointment-date-picker">
                        <input id="appointment-start-date" type="date" name="start_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['start_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="appointment-end-date">{{ __('appointments.booking_date_to') }}</label>
                    <div class="appointment-date-picker">
                        <input id="appointment-end-date" type="date" name="end_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['end_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="lg:col-span-5 flex items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="filter"></i> {{ __('common.filter') }}</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="rotate-ccw"></i> {{ __('common.reset') }}</a>
                    <span class="text-xs text-slate-400 ml-auto">
                        {{ __('appointments.period') }}: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}
                    </span>
                </div>
            </form>
        </div>
    </div>

    {{-- Dashboard jumlah per status (klik kartu untuk menyaring tabel) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-4">
        @foreach($statusCards as $i => $card)
            @php $isActive = $activeStatusId === (string) $card['id']; @endphp
            <a href="{{ route($routeName . '.index', array_merge($filterQuery, ['status_id' => $card['id']])) }}"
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
                    <i data-lucide="calendar-check" class="w-3.5 h-3.5 shrink-0" style="color: var(--color-primary)"></i>
                    <span class="text-xs text-slate-500 truncate">{{ __('common.total') }}</span>
                </div>
                <div class="mt-1 text-2xl font-semibold" style="color: var(--color-primary)">{{ $statusTotal }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex items-center justify-between">
            <span>{{ $title }}</span>
            @if($canCreate)
                <a href="{{ route($routeName . '.create') }}" class="btn btn-primary btn-sm"><i data-lucide="plus"></i> {{ __('common.add') }}</a>
            @endif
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

    <div id="appointment-status-modal" class="modal-overlay" data-modal>
        <div class="modal-box w-full max-w-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-lg font-semibold text-slate-800">{{ __('appointments.status_modal_title') }}</h3>
                <button type="button" class="text-slate-400 hover:text-slate-600 text-xl leading-none" data-modal-close>&times;</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                @foreach([
                    __('common.patient') => 'patient',
                    __('appointments.starts_at') => 'starts-at',
                    __('appointments.ends_at') => 'ends-at',
                    __('events.title') => 'event',
                    __('common.branch') => 'branch',
                    __('common.staff') => 'staff',
                    __('appointments.service_type') => 'service',
                    __('common.status') => 'current-status',
                    __('appointments.next_status') => 'next-status',
                ] as $label => $key)
                    <div class="rounded-md bg-slate-50 p-3">
                        <div class="text-xs text-slate-500">{{ $label }}</div>
                        <div class="text-sm font-medium text-slate-800 mt-1" data-appointment-status-detail="{{ $key }}">-</div>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="#" data-appointment-status-form class="space-y-4">
                @csrf
                <input type="hidden" name="status_id" value="">
                <div>
                    <label class="form-label" for="appointment-status-note">{{ __('common.note') }}</label>
                    <textarea id="appointment-status-note" name="note" rows="3" maxlength="5000"
                              class="form-control" placeholder="{{ __('appointments.status_note_placeholder') }}"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" data-modal-close>{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> {{ __('appointments.status_confirm_button') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
