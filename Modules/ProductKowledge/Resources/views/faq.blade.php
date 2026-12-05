@extends('layouts.admin')

@section('title', $title)

@section('content')
    <style>
        .faq-chevron { transition: transform .2s ease; }
        details[open] > summary .faq-chevron { transform: rotate(90deg); }
        .faq-answer img { max-width: 100%; height: auto; }
        .faq-answer table { width: 100%; border-collapse: collapse; }
        .faq-answer table th,
        .faq-answer table td { border: 1px solid #e2e8f0; padding: .35rem .5rem; }
        .faq-answer h1, .faq-answer h2, .faq-answer h3 { font-weight: 600; margin: .75rem 0 .35rem; }
        .faq-answer p { margin: .35rem 0; }
        .faq-answer ul { list-style: disc; padding-left: 1.25rem; }
        .faq-answer ol { list-style: decimal; padding-left: 1.25rem; }
    </style>

    <div class="card max-w-4xl mx-auto">
        <div class="card-header flex items-center justify-between gap-3">
            <span>{{ $title }} &middot; Q&amp;A</span>
            <div class="flex items-center gap-2">
                <a href="{{ route($routeName . '.create') }}" class="btn btn-primary btn-sm">
                    <i data-lucide="plus"></i> {{ __('common.add') }}
                </a>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm">
                    <i data-lucide="table"></i> {{ __('common.data') }}
                </a>
            </div>
        </div>

        <div class="card-body space-y-4">
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="search" id="faq-search" class="form-control pl-9"
                       placeholder="{{ __('common.search') }} pertanyaan/ jawaban...">
            </div>

            <div id="faq-list" class="space-y-2">
                @forelse($records as $item)
                    <details class="faq-item border border-slate-200 rounded-lg overflow-hidden"
                             data-search="{{ \Illuminate\Support\Str::lower(strip_tags(($item->brand->name ?? '') . ' ' . $item->question . ' ' . $item->answer)) }}">
                        <summary class="flex items-center gap-3 px-4 py-3 cursor-pointer bg-slate-50 hover:bg-slate-100">
                            <i data-lucide="chevron-right" class="faq-chevron w-4 h-4 text-slate-400 shrink-0"></i>
                            <span class="font-medium text-slate-700">{{ $item->question ?: '-' }}</span>
                            @if($item->brand)
                                <span class="ml-auto badge badge-secondary shrink-0">{{ $item->brand->name }}</span>
                            @endif
                        </summary>
                        <div class="px-4 py-3 border-t border-slate-100">
                            <div class="faq-answer text-sm text-slate-700">{!! $item->answer !!}</div>

                            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-500">
                                @if($item->attachment)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($item->attachment) }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-teal-600 hover:underline">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> {{ __('common.download') }}
                                    </a>
                                @endif
                                @if($item->creator)
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="user" class="w-3.5 h-3.5"></i> {{ $item->creator->name }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </details>
                @empty
                    <p class="text-sm text-slate-400 text-center py-6">{{ __('datatables.empty_table') }}</p>
                @endforelse
            </div>

            <p id="faq-empty" class="hidden text-sm text-slate-400 text-center py-6">{{ __('datatables.zero_records') }}</p>
        </div>
    </div>

    <script>
        (function () {
            var input = document.getElementById('faq-search');
            var list = document.getElementById('faq-list');
            var empty = document.getElementById('faq-empty');
            if (!input || !list) return;

            var items = Array.prototype.slice.call(list.querySelectorAll('.faq-item'));

            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase();
                var visible = 0;

                items.forEach(function (el) {
                    var match = !q || (el.dataset.search || '').indexOf(q) !== -1;
                    el.classList.toggle('hidden', !match);
                    if (match) {
                        visible++;
                        // Saat mencari, buka jawaban yang cocok agar langsung terlihat.
                        if (q) el.setAttribute('open', 'open');
                    } else if (!q) {
                        el.removeAttribute('open');
                    }
                });

                empty.classList.toggle('hidden', visible !== 0);
            });
        })();
    </script>
@endsection
