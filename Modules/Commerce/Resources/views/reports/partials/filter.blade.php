{{-- Filter laporan Commerce (tidak ikut dicetak) --}}
<div class="card mb-4 appointment-report-no-print">
    <div class="card-body">
        <form method="GET" action="{{ $filterRoute }}"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-end">

            {{-- Mitra --}}
            <div>
                <label class="form-label" for="report-mitra">{{ __('common.mitra') }}</label>
                <select id="report-mitra" name="mitra_uuid" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterMitras as $mitra)
                        <option value="{{ $mitra->uuid }}"
                            @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $mitra->uuid)>
                            {{ $mitra->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Cabang --}}
            <div>
                <label class="form-label" for="report-cabang">{{ __('common.branch') }}</label>
                <select id="report-cabang" name="cabang_id" class="form-control">
                    <option value="">{{ __('common.all_branches') }}</option>
                    @foreach($filterCabangs as $cabang)
                        <option value="{{ $cabang->id }}"
                            @selected((string) ($filters['cabang_id'] ?? '') === (string) $cabang->id)>
                            {{ $cabang->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Staff --}}
            <div>
                <label class="form-label" for="report-staff">{{ __('common.staff') }}</label>
                <select id="report-staff" name="staff_user_id" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterStaff as $staff)
                        <option value="{{ $staff->id }}"
                            @selected((string) ($filters['staff_user_id'] ?? '') === (string) $staff->id)>
                            {{ $staff->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if($withDateRange ?? true)
                {{-- Tanggal Mulai --}}
                <div>
                    <label class="form-label" for="report-start-date">{{ __('appointments.date_from') }}</label>
                    <div class="appointment-date-picker">
                        <input id="report-start-date" type="date" name="start_date"
                            lang="{{ app()->getLocale() }}"
                            value="{{ $filters['start_date'] ?? '' }}"
                            class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- Tanggal Selesai --}}
                <div>
                    <label class="form-label" for="report-end-date">{{ __('appointments.date_to') }}</label>
                    <div class="appointment-date-picker">
                        <input id="report-end-date" type="date" name="end_date"
                            lang="{{ app()->getLocale() }}"
                            value="{{ $filters['end_date'] ?? '' }}"
                            class="form-control appointment-date-input">
                        <button type="button" class="appointment-date-trigger" data-open-date-picker
                                aria-label="{{ __('appointments.open_date_picker') }}">
                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            @endif

            {{-- Interval Hari (khusus laporan barang kadaluarsa) --}}
            @if(!empty($withExpiredDays))
                <div>
                    <label class="form-label" for="report-expired-days">{{ __('commerce.report_filter_expired_days') }}</label>
                    <input id="report-expired-days" type="number" step="1" min="1" name="expired_days"
                        value="{{ $filters['expired_days'] ?? 30 }}"
                        placeholder="{{ __('commerce.report_example_days') }}"
                        class="form-control">
                </div>
            @endif

            {{-- Jumlah Minimal Stok (khusus laporan stok habis) --}}
            @if(!empty($withMinStock))
                <div>
                    <label class="form-label" for="report-min-stock">{{ __('commerce.report_filter_min_stock') }}</label>
                    <input id="report-min-stock" type="number" step="0.01" min="0" name="min_stock"
                        value="{{ $filters['min_stock'] ?? '' }}"
                        placeholder="{{ __('commerce.report_example_qty') }}"
                        class="form-control">
                </div>
            @endif

            {{-- Tampilkan rincian per invoice (khusus laporan pembelian/penjualan/retur) --}}
            @if(!empty($withInvoiceDetail))
                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-3">
                    <input type="hidden" name="with_invoice_detail" value="0">
                    <input id="report-invoice-detail" type="checkbox" name="with_invoice_detail" value="1"
                        class="h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary"
                        @checked(!empty($filters['with_invoice_detail']))>
                    <label class="form-label mb-0 cursor-pointer" for="report-invoice-detail">
                        {{ __('commerce.report_show_invoice_detail') }}
                    </label>
                </div>
            @endif

            {{-- Tombol --}}
            <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i data-lucide="filter" aria-hidden="true"></i> {{ __('common.filter') }}
                </button>
                <a href="{{ $filterRoute }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i> {{ __('common.reset') }}
                </a>
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <i data-lucide="printer" aria-hidden="true"></i> {{ __('appointments.print_report') }}
                </button>
                <span class="ml-auto text-xs text-slate-500">
                    {{ __('appointments.period') }}:
                    {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}
                </span>
            </div>
        </form>

    </div>
</div>
