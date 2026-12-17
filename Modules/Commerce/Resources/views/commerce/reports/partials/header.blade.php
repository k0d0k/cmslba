{{-- Header mitra pada laporan --}}
<header class="appointment-report-header">
    <div class="appointment-report-logo">
        @if($selectedMitra?->logo)
            <img src="{{ \Illuminate\Support\Facades\Storage::url($selectedMitra->logo) }}"
                 alt="{{ $selectedMitra->name }}">
        @else
            <span>{{ $selectedMitra?->name ?? __('common.mitra') }}</span>
        @endif
    </div>

    <div class="appointment-report-mitra">
        <strong>{{ $selectedMitra?->name ?? __('common.mitra') }}</strong>
        @if($selectedMitra?->address)
            <span>{{ $selectedMitra->address }}</span>
        @endif
        <span>
            {{ $selectedMitra?->phone ?? '' }}
            @if($selectedMitra?->phone && $selectedMitra?->email) &middot; @endif
            {{ $selectedMitra?->email ?? '' }}
        </span>
    </div>
</header>
