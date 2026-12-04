@php
    $activeRoute = request()->route()?->getName();
@endphp
@foreach($items as $item)
    @php
        $children = $item->children_tree ?? collect();
        $url = $item->resolveUrl();
        $isActive = $item->route_name && $activeRoute === $item->route_name;
        $hasChildren = $children->count() > 0;
        $icon = $item->icon ?: 'circle';
    @endphp

    @if($item->type === 'header')
        <div class="sidebar-group-label">{{ $item->label() }}</div>
    @elseif($item->type === 'group')
        @php $groupOpen = $item->hasActiveRoute($activeRoute); @endphp
        <div class="sidebar-group {{ $groupOpen ? 'is-open' : '' }}" data-sidebar-group="{{ $item->key }}">
            <button type="button" class="sidebar-group-toggle" data-sidebar-group-toggle aria-expanded="{{ $groupOpen ? 'true' : 'false' }}">
                <i data-lucide="{{ $icon }}"></i>
                <span>{{ $item->label() }}</span>
                <i data-lucide="chevron-down" class="sidebar-group-chevron"></i>
            </button>
            @if($hasChildren)
                <div class="sidebar-group-body">
                    @include('layouts.partials.menu-item', ['items' => $children, 'level' => $level + 1])
                </div>
            @endif
        </div>
    @else
        @if($url)
            <a href="{{ $url }}" target="{{ $item->target ?: '_self' }}"
               class="sidebar-link {{ $isActive ? 'active' : '' }}">
                <i data-lucide="{{ $icon }}"></i>
                <span>{{ $item->label() }}</span>
            </a>
        @else
            <span class="sidebar-link opacity-60">
                <i data-lucide="{{ $icon }}"></i>
                <span>{{ $item->label() }}</span>
            </span>
        @endif

        @if($hasChildren)
            <div class="sidebar-sub">
                @include('layouts.partials.menu-item', ['items' => $children, 'level' => $level + 1])
            </div>
        @endif
    @endif
@endforeach
