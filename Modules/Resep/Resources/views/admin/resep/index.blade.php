@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        // Kolom tabel resep: No. Pasien, Pasien, Cabang, No Antrian, Jadwal,
        // Jenis Layanan, No Resep, dan Status Resep.
        $columns = [
            ['data' => 'patient_number', 'name' => 'patient_number', 'searchable' => false, 'orderable' => false],
            ['data' => 'pelanggan_id', 'name' => 'pelanggan_id'],
            ['data' => 'branch_id', 'name' => 'branch_id', 'searchable' => false, 'orderable' => false],
            ['data' => 'appointment_id', 'name' => 'appointment_id'],
            ['data' => 'booking_date', 'name' => 'booking_date', 'searchable' => false, 'orderable' => false],
            ['data' => 'service_type_id', 'name' => 'service_type_id', 'searchable' => false, 'orderable' => false],
            ['data' => 'resep_no_urut', 'name' => 'resep_no_urut', 'searchable' => false, 'orderable' => false],
            ['data' => 'status', 'name' => 'status'],
        ];
        $activeFilters = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
        $filterQuery = array_diff_key($activeFilters, array_flip(['status']));
        $activeStatus = (string) ($filters['status'] ?? '');
        $palette = ['#087f80', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#7c5cff', '#64748b'];
    @endphp

    {{-- Kartu ringkasan jumlah resep per status (klik untuk menyaring tabel) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-4">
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
                    <i data-lucide="clipboard-list" class="w-3.5 h-3.5 shrink-0" style="color: var(--color-primary)"></i>
                    <span class="text-xs text-slate-500 truncate">{{ __('common.total') }}</span>
                </div>
                <div class="mt-1 text-2xl font-semibold" style="color: var(--color-primary)">{{ $statusTotal }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex items-center justify-between gap-3">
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
                   data-dt-actions="1">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('resep.patient_number') }}</th>
                        <th>{{ __('common.patient') }}</th>
                        <th>{{ __('common.branch') }}</th>
                        <th>{{ __('resep.queue_no') }}</th>
                        <th>{{ __('consultation.schedule') }}</th>
                        <th>{{ __('resep.service_type') }}</th>
                        <th>{{ __('resep.no_urut') }}</th>
                        <th>{{ __('resep.status') }}</th>
                        <th>{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Modal konfirmasi status resep (Sudah Siap / Diambil / Dibatalkan) --}}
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

                {{-- Catatan status: ditampilkan untuk "Diserahkan" & "Dibatalkan"
                     agar diketahui siapa/alasan penyerahan atau pembatalan. --}}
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

    {{-- Modal riwayat status resep (tombol "Riwayat" pada tiap baris) --}}
    <div id="resep-history-modal" class="modal-overlay" data-modal>
        <div class="modal-box w-full max-w-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-lg font-semibold text-slate-800">{{ __('resep.history_title') }}</h3>
                <button type="button" class="text-slate-400 hover:text-slate-600 text-xl leading-none" data-modal-close>&times;</button>
            </div>

            {{-- Info pasien & kunjungan (diisi dari data baris oleh JS). --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-2 rounded-lg bg-slate-50 p-3 text-sm mb-4">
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

            <div data-resep-history-body class="max-h-[60vh] overflow-y-auto pr-1">
                <p class="text-sm text-slate-400">{{ __('resep.history_empty') }}</p>
            </div>

            <div class="flex justify-end gap-2 mt-4">
                <button type="button" class="btn btn-secondary" data-modal-close>{{ __('common.close') }}</button>
            </div>
        </div>
    </div>
@endsection
