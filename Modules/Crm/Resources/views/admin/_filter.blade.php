{{--
    Filter bersama untuk halaman CRM: Mitra, Cabang, dan (opsional) Bulan.
    Parameter: $routeName, $filters, $filterMitras, $filterCabangs, $showMonth.
--}}
@php
    $showMonth = $showMonth ?? false;
@endphp
<div class="card mb-4">
    <div class="card-body">
        <form method="GET"
              action="{{ route($routeName . '.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">

            {{-- Filter Mitra --}}
            <div>
                <label class="form-label" for="crm-mitra">{{ __('common.mitra') }}</label>
                <select id="crm-mitra" name="mitra_uuid" class="form-control">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach($filterMitras as $mitra)
                        <option value="{{ $mitra->uuid }}"
                            @selected((string) ($filters['mitra_uuid'] ?? '') === (string) $mitra->uuid)>
                            {{ $mitra->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Cabang --}}
            <div>
                <label class="form-label" for="crm-cabang">{{ __('common.branch') }}</label>
                <select id="crm-cabang" name="cabang_id" class="form-control">
                    <option value="">{{ __('common.all_branches') }}</option>
                    @foreach($filterCabangs as $cabang)
                        <option value="{{ $cabang->id }}"
                            @selected((string) ($filters['cabang_id'] ?? '') === (string) $cabang->id)>
                            {{ $cabang->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if($showMonth)
                {{-- Filter Bulan --}}
                <div>
                    <label class="form-label" for="crm-month">{{ __('crm.month') }}</label>
                    <select id="crm-month" name="month" class="form-control">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}"
                                @selected((int) ($filters['month'] ?? now()->month) === $m)>
                                {{ __('crm.month_' . $m) }}
                            </option>
                        @endfor
                    </select>
                </div>
            @endif

            {{-- Tombol --}}
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i data-lucide="filter" aria-hidden="true"></i> {{ __('common.filter') }}
                </button>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i> {{ __('common.reset') }}
                </a>
            </div>
        </form>
    </div>
</div>
