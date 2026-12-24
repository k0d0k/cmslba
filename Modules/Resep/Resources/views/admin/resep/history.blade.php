@php
    // Kelas badge per status (badge yang tersedia: secondary/success/warning).
    $badgeClasses = [
        'draft'     => 'badge-secondary',
        'ready'     => 'badge-secondary',
        'dispensed' => 'badge-success',
        'cancelled' => 'badge-warning',
    ];
@endphp

@if($histories->isEmpty())
    <p class="text-sm text-slate-400">{{ __('resep.history_empty') }}</p>
@else
    <ol class="relative border-l border-slate-200 ml-2 space-y-4">
        @foreach($histories as $history)
            <li class="ml-4">
                <span class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full" style="background: var(--color-primary)"></span>
                <div class="flex items-center gap-2 flex-wrap">
                    @if($history['from_label'])
                        <span class="text-xs text-slate-400">{{ $history['from_label'] }}</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-slate-400"></i>
                    @endif
                    <span class="badge {{ $badgeClasses[$history['to_status']] ?? 'badge-secondary' }}">{{ $history['to_label'] }}</span>
                    <span class="text-xs text-slate-500">{{ $history['changed_at'] ?: '-' }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-0.5">{{ __('common.user') }}: {{ $history['changed_by'] ?: '-' }}</div>
                @if($history['note'])
                    <div class="text-sm text-slate-600 mt-1">{{ $history['note'] }}</div>
                @endif
            </li>
        @endforeach
    </ol>
@endif
