@php
    /**
     * Daftar distribusi dengan batang mendatar (CSS, tanpa pustaka JS),
     * dipakai untuk komposisi per jenis layanan / cabang / mitra.
     *
     * Parameter @include:
     *  - $items (array<string, int|float>) label => nilai
     *  - $color (string) warna batang (default warna tema)
     *  - $empty (string) teks saat tidak ada data
     */
    $items = $items ?? [];
    $color = $color ?? 'var(--color-primary)';
    $total = array_sum(array_map('floatval', array_values($items)));
@endphp

@if(empty($items) || $total <= 0)
    <p class="py-6 text-center text-sm text-slate-400">{{ $empty ?? __('messages.no_data') }}</p>
@else
    <div class="space-y-2.5">
        @foreach($items as $label => $value)
            @php
                $value = (float) $value;
                $pct = $total > 0 ? ($value / $total * 100) : 0;
                $width = $value > 0 ? max(2, round($pct, 2)) : 0;
            @endphp
            <div>
                <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                    <span class="min-w-0 truncate text-slate-600" title="{{ $label }}">{{ $label }}</span>
                    <span class="shrink-0 font-semibold text-slate-700">
                        {{ (int) round($value) }}
                        <span class="font-normal text-slate-400">({{ round($pct) }}%)</span>
                    </span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full" style="width: {{ $width }}%; background: {{ $color }}"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
