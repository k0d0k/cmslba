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
        /* Sorotan hasil pencarian. */
        .faq-hl { background: #fef08a; color: inherit; font-weight: 700; border-radius: .15rem; padding: 0 .1rem; }
    </style>

    <div class="card nw-full">
        <div class="card-header flex items-center justify-between gap-3">
            <span>{{ $title }} &middot; {{ __('product_knowledge.q_and_a') }}</span>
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
                       placeholder="{{ __('product_knowledge.search_placeholder') }}">
            </div>

            <div id="faq-list" class="space-y-2">
                @forelse($records as $item)
                    @php($brandLabel = optional($item->brand)->name ?: __('product_knowledge.general_info'))
                    <details class="faq-item border border-slate-200 rounded-lg overflow-hidden"
                             data-search="{{ \Illuminate\Support\Str::lower(strip_tags($brandLabel . ' ' . $item->question . ' ' . $item->answer)) }}">
                        <summary class="flex items-center gap-3 px-4 py-3 cursor-pointer bg-slate-50 hover:bg-slate-100">
                            <i data-lucide="chevron-right" class="faq-chevron w-4 h-4 text-slate-400 shrink-0"></i>
                            <span class="faq-question font-medium text-slate-700">{{ $item->question ?: '-' }}</span>
                            <span class="ml-auto badge badge-secondary shrink-0">{{ $brandLabel }}</span>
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

            // Simpan HTML asli tiap bagian agar dapat dipulihkan saat pencarian
            // dibersihkan (sebelum/sesudah penyorotan).
            items.forEach(function (el) {
                el._qEl = el.querySelector('.faq-question');
                el._aEl = el.querySelector('.faq-answer');
                el._qHtml = el._qEl ? el._qEl.innerHTML : '';
                el._aHtml = el._aEl ? el._aEl.innerHTML : '';
            });

            var escapeRegExp = function (s) {
                return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            };

            // Sorot seluruh kemunculan kata kunci di dalam teks (tanpa merusak
            // markup HTML) dengan menelusuri text node dan membungkus kecocokan
            // memakai <mark class="faq-hl">.
            var highlight = function (root, html, query) {
                if (!root) return;
                root.innerHTML = html;
                if (!query) return;

                var re = new RegExp(escapeRegExp(query), 'gi');
                var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
                var nodes = [];
                var node;
                while ((node = walker.nextNode())) {
                    re.lastIndex = 0;
                    if (re.test(node.nodeValue)) nodes.push(node);
                }

                nodes.forEach(function (textNode) {
                    var text = textNode.nodeValue;
                    var frag = document.createDocumentFragment();
                    var last = 0;
                    var m;
                    re.lastIndex = 0;
                    while ((m = re.exec(text)) !== null) {
                        if (m.index > last) {
                            frag.appendChild(document.createTextNode(text.slice(last, m.index)));
                        }
                        var mark = document.createElement('mark');
                        mark.className = 'faq-hl';
                        mark.textContent = m[0];
                        frag.appendChild(mark);
                        last = m.index + m[0].length;
                        if (m.index === re.lastIndex) re.lastIndex++;
                    }
                    if (last < text.length) {
                        frag.appendChild(document.createTextNode(text.slice(last)));
                    }
                    textNode.parentNode.replaceChild(frag, textNode);
                });
            };

            input.addEventListener('input', function () {
                var raw = input.value.trim();
                var q = raw.toLowerCase();
                var visible = 0;

                items.forEach(function (el) {
                    var match = !q || (el.dataset.search || '').indexOf(q) !== -1;

                    el.classList.toggle('hidden', !match);
                    highlight(el._qEl, el._qHtml, raw);
                    highlight(el._aEl, el._aHtml, raw);

                    if (!q) {
                        el.removeAttribute('open');
                    } else if (match) {
                        // Saat mencari, buka jawaban yang cocok agar langsung terlihat.
                        el.setAttribute('open', 'open');
                    }

                    if (match) visible++;
                });

                empty.classList.toggle('hidden', visible !== 0);
            });
        })();
    </script>
@endsection
