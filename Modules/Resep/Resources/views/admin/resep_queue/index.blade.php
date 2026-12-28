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
        // Filter dasar untuk tautan kartu: pertahankan mitra/cabang/periode, tanpa status.
        $filterQuery = array_diff_key($activeFilters, array_flip(['status']));
        $activeStatus = (string) ($filters['status'] ?? '');
        $palette = ['#087f80', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#7c5cff', '#64748b'];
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

    {{-- Filter daftar antrian resep --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route($routeName . '.index') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">
                {{-- Pertahankan status resep terpilih saat filter lain di-submit. --}}
                <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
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
                    <label class="form-label" for="resep-start-date">{{ __('appointments.date_from') }}</label>
                    <div class="appointment-date-picker">
                        <input id="resep-start-date" type="date" name="start_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['start_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="resep-end-date">{{ __('appointments.date_to') }}</label>
                    <div class="appointment-date-picker">
                        <input id="resep-end-date" type="date" name="end_date" lang="{{ app()->getLocale() }}"
                               value="{{ $toPickerDate($filters['end_date'] ?? null) }}" class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="lg:col-span-3 flex items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="filter"></i> {{ __('common.filter') }}</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="rotate-ccw"></i> {{ __('common.reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Kartu ringkasan jumlah antrian per status resep (klik untuk menyaring tabel) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mb-4">
        @foreach($statusCards as $i => $card)
            @php
                $isActive = $activeStatus === (string) $card['key'];
                $cardQuery = array_merge($filterQuery, ['status' => $card['key']]);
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
                    <i data-lucide="list-ordered" class="w-3.5 h-3.5 shrink-0" style="color: var(--color-primary)"></i>
                    <span class="text-xs text-slate-500 truncate">{{ __('common.total') }}</span>
                </div>
                <div class="mt-1 text-2xl font-semibold" style="color: var(--color-primary)">{{ $statusTotal }}</div>
            </div>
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

    {{-- Modal konfirmasi status resep (Sudah Siap / Diserahkan / Dibatalkan),
         sama seperti pada halaman admin/resep. --}}
    <div id="resep-status-modal" class="modal-overlay" data-modal>
        <div class="modal-box w-full max-w-lg">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-lg font-semibold text-slate-800">
                    {{ __('resep.status_confirm_title') }} &ndash;
                    <span data-resep-status-label>-</span>
                </h3>
                <button type="button" class="text-slate-400 hover:text-slate-600 text-xl leading-none" data-modal-close>&times;</button>
            </div>

            <form method="POST" action="#" data-resep-status-form class="space-y-4">
                @csrf

                {{-- Status yang akan diterapkan, mengikuti tombol yang diklik.
                     Nilainya juga dibawa pada query string action (lihat
                     data-status-url), sehingga tidak bergantung input tersembunyi. --}}
                <div>
                    <label class="form-label" for="resep-status-display">{{ __('common.status') }}</label>
                    <input id="resep-status-display" type="text" readonly data-resep-status-field
                           class="form-control bg-slate-50 text-slate-600" value="">
                </div>

                {{-- Info pasien & kunjungan (diisi dari data baris oleh JS). --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2 rounded-lg bg-slate-50 p-3 text-sm">
                    <div>
                        <div class="text-xs text-slate-400">{{ __('resep.visit_no') }}</div>
                        <div class="font-medium text-slate-700" data-resep-info="no_kunjungan">-</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">{{ __('resep.visit_date') }}</div>
                        <div class="font-medium text-slate-700" data-resep-info="tgl_kunjungan">-</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">{{ __('resep.service_type') }}</div>
                        <div class="font-medium text-slate-700" data-resep-info="jenis_layanan">-</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">{{ __('resep.patient_number') }}</div>
                        <div class="font-medium text-slate-700" data-resep-info="no_pasien">-</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">{{ __('resep.patient_name') }}</div>
                        <div class="font-medium text-slate-700" data-resep-info="nama_pasien">-</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-400">{{ __('resep.patient_birth_date') }}</div>
                        <div class="font-medium text-slate-700" data-resep-info="tgl_lahir">-</div>
                    </div>
                </div>

                {{-- Status "Sudah Siap": ditandatangani oleh user yang login (signed_by)
                     & tanggal penyiapan (signed_date). --}}
                <div data-resep-signed-fields class="grid grid-cols-1 sm:grid-cols-2 gap-3 hidden">
                    <div>
                        <label class="form-label" for="resep-signed-by">{{ __('resep.signed_by') }}</label>
                        <input id="resep-signed-by" type="text" class="form-control bg-slate-50 text-slate-600"
                               value="{{ auth()->user()?->name }}" readonly>
                    </div>
                    <div>
                        <label class="form-label" for="resep-signed-date">{{ __('resep.signed_date') }}</label>
                        <input id="resep-signed-date" type="datetime-local" name="signed_date"
                               class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}">
                    </div>
                </div>

                {{-- Status "Diserahkan": diserahkan oleh user yang login (dispensing_by)
                     & tanggal penyerahan (dispensing_date). --}}
                <div data-resep-dispensing-fields class="grid grid-cols-1 sm:grid-cols-2 gap-3 hidden">
                    <div>
                        <label class="form-label" for="resep-dispensing-by">{{ __('resep.dispensing_by') }}</label>
                        <input id="resep-dispensing-by" type="text" class="form-control bg-slate-50 text-slate-600"
                               value="{{ auth()->user()?->name }}" readonly>
                    </div>
                    <div>
                        <label class="form-label" for="resep-dispensing-date">{{ __('resep.dispensing_date') }}</label>
                        <input id="resep-dispensing-date" type="datetime-local" name="dispensing_date"
                               class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}">
                    </div>
                </div>

                {{-- Catatan status: ditampilkan untuk "Diserahkan" & "Dibatalkan". --}}
                <div data-resep-note-fields class="hidden">
                    <label class="form-label" for="resep-status-note">{{ __('common.note') }}</label>
                    <textarea id="resep-status-note" name="note" rows="2" maxlength="5000"
                              class="form-control" placeholder="{{ __('resep.status_note_placeholder') }}"></textarea>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" data-modal-close>{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> {{ __('resep.status_confirm_button') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
