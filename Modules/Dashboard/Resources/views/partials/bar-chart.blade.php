@php
    /**
     * Grafik batang vertikal sederhana berbasis CSS (tanpa pustaka JS),
     * dipakai untuk tren bulanan pada dashboard.
     *
     * Parameter @include:
     *  - $series (array<string, int|float>) label => nilai
     *  - $color  (string) warna batang (default warna tema)
     *  - $height (int)    tinggi area plot dalam px (default 180)
     *  - $empty  (string) teks saat tidak ada data
     */
    $series = $series ?? [];
    $color = $color ?? 'var(--color-primary)';
    $height = (int) ($height ?? 180);
    // Tinggi batang dihitung dalam px agar pasti, menyisakan ruang label nilai.
    $plot = max(24, $height - 24);
    $max = 0;
    foreach ($series as $value) {
        $max = max($max, (float) $value);
    }
    $hasData = $max > 0;
@endphp

@if(! $hasData)
    <p class="py-10 text-center text-sm text-slate-400">{{ $empty ?? __('messages.no_data') }}</p>
@else
    <div class="w-full">
        <div class="flex items-end gap-1" style="height: {{ $height }}px">
            @foreach($series as $label => $value)
                @php
                    $value = (float) $value;
                    $barPx = $max > 0 ? (int) round(($value / $max) * $plot) : 0;
                    if ($value > 0 && $barPx < 4) {
                        $barPx = 4;
                    }
                @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end" title="{{ $label }}: {{ (int) round($value) }}">
                    <span class="mb-1 text-[10px] font-semibold text-slate-500">{{ (int) round($value) }}</span>
                    <div class="w-full rounded-t" style="height: {{ $barPx }}px; background: {{ $color }}"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-1.5 flex gap-1 border-t border-slate-100 pt-1">
            @foreach($series as $label => $value)
                <div class="min-w-0 flex-1 text-center text-[9px] leading-[1.15] text-slate-400 break-words" title="{{ $label }}">{{ $label }}</div>
            @endforeach
        </div>
    </div>
@endif
