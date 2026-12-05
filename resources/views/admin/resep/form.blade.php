@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $action = $record ? route($routeName . '.update', $record->getRouteKey()) : route($routeName . '.store');
    @endphp

    {{-- View kustom menu Resep (namespace admin.resep) --}}
    <div class="card max-w-4xl">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="pill" aria-hidden="true"></i>
            {{ $record ? __('common.edit') : __('common.add') }} {{ $title }}
        </div>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="card-body space-y-4">
            @csrf
            @if($record)
                @method('PUT')
            @endif

            @foreach($fields as $f)
                @php
                    $type = $f['type'] ?? 'string';
                @endphp

                @if($type === 'section')
                    <div class="pt-3 border-t border-slate-100 first:border-0 first:pt-0">
                        <h3 class="text-sm font-semibold text-slate-700">{{ $f['title'] ?? '' }}</h3>
                        @if(!empty($f['text']))
                            <p class="text-xs text-slate-400 mt-1">{{ $f['text'] }}</p>
                        @endif
                    </div>
                    @continue
                @endif

                @if(!empty($f['hide_in_form']))
                    @continue
                @endif

                @php
                    $name = $f['name'];
                    $value = old($name, optional($record)->{$name} ?? ($f['default'] ?? null));
                @endphp

                <div>
                    <label class="form-label">{{ $f['label'] ?? $name }}</label>

                    @if($type === 'text')
                        <textarea name="{{ $name }}" rows="3" class="form-control">{{ $value }}</textarea>

                    @elseif($type === 'boolean')
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="{{ $name }}" value="1" class="form-check" @checked($value)>
                            {{ $f['label'] ?? $name }}
                        </label>

                    @elseif($type === 'select')
                        <select name="{{ $name }}" class="form-control" @disabled($f['disabled'] ?? false)>
                            <option value="">-</option>
                            @foreach($f['options'] ?? [] as $optKey => $optLabel)
                                <option value="{{ $optKey }}" @selected((string) $value === (string) $optKey)>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                        @if($f['disabled'] ?? false)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif

                    @elseif($type === 'relation')
                        @php
                            $relModel = $f['relation']['model'];
                            $relLabel = $f['relation']['label'] ?? 'name';
                            $relWith = $f['relation']['with'] ?? [];
                            $relQuery = class_exists($relModel) ? $relModel::query() : null;
                            if ($relQuery && !empty($relWith)) {
                                $relQuery->with($relWith);
                            }
                            if ($relQuery && is_callable($f['relation']['query'] ?? null)) {
                                $relQuery = call_user_func($f['relation']['query'], $relQuery) ?: $relQuery;
                            }
                            $relRows = $relQuery ? $relQuery->get() : collect();
                        @endphp
                        <select name="{{ $name }}" class="form-control">
                            <option value="">-</option>
                            @foreach($relRows as $row)
                                <option value="{{ $row->id }}" @selected((string) $value === (string) $row->id)>
                                    {{ $row->{$relLabel} }}
                                </option>
                            @endforeach
                        </select>

                    @elseif($type === 'date')
                        <input type="date" name="{{ $name }}"
                               value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '' }}"
                               class="form-control">

                    @elseif($type === 'datetime')
                        <input type="datetime-local" name="{{ $name }}"
                               value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '' }}"
                               class="form-control">

                    @elseif($type === 'integer')
                        <input type="number" name="{{ $name }}" value="{{ $value }}" class="form-control">

                    @elseif($type === 'decimal')
                        <input type="number" step="0.01" name="{{ $name }}" value="{{ $value }}" class="form-control">

                    @elseif($type === 'email')
                        <input type="email" name="{{ $name }}" value="{{ $value }}" class="form-control">

                    @else
                        <input type="text" name="{{ $name }}" value="{{ $value }}" class="form-control">
                    @endif

                    @if(!empty($f['hint']))
                        <p class="text-slate-400 text-xs mt-1">{{ $f['hint'] }}</p>
                    @endif

                    @error($name)
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Rincian Obat ditempatkan tepat setelah Diagnosis (sebelum Catatan). --}}
                @if(($f['name'] ?? null) === 'diagnosis')
                    <div class="rounded-lg border border-slate-200 p-3">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-700">{{ __('resep.obat') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('resep.obat_hint') }}</p>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" data-add-detail>
                                <i data-lucide="plus"></i> {{ __('resep.add_obat') }}
                            </button>
                        </div>

                        <div id="detail-rows" class="space-y-3"></div>
                        <p id="detail-empty" class="text-xs text-slate-400">{{ __('resep.no_obat') }}</p>

                        @error('details')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            @endforeach

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                @unless($record)
                    <button type="submit" name="_create_other" value="1" class="btn btn-secondary"><i data-lucide="plus"></i> {{ __('common.save_create_other') }}</button>
                @endunless
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>

    <script>
        window.__RESEP_BRANDS__ = @json($brands->map(fn ($brand) => ['id' => $brand->id, 'name' => $brand->name])->values());
        window.__RESEP_DETAILS__ = @json(array_values($details));
        window.__RESEP_WAKTU_MINUM__ = @json(__('resep.waktu_minum_options'));
        window.__RESEP_SAAT_MINUM__ = @json(__('resep.saat_minum_options'));
        window.__RESEP_SATUAN__ = @json(__('resep.satuan_options'));

        (function () {
            var brands = Array.isArray(window.__RESEP_BRANDS__) ? window.__RESEP_BRANDS__ : [];
            var waktuOptions = window.__RESEP_WAKTU_MINUM__ || {};
            var saatOptions = window.__RESEP_SAAT_MINUM__ || {};
            var satuanOptions = window.__RESEP_SATUAN__ || {};
            var initial = Array.isArray(window.__RESEP_DETAILS__)
                ? window.__RESEP_DETAILS__
                : Object.values(window.__RESEP_DETAILS__ || {});

            var container = document.getElementById('detail-rows');
            var emptyHint = document.getElementById('detail-empty');
            var addBtn = document.querySelector('[data-add-detail]');
            if (!container || !addBtn) return;

            // Penomoran monotonik agar name (details[idx][...]) tidak bertabrakan
            // ketika sebuah baris di tengah dihapus (PHP menerima key bersela).
            var seq = 0;

            function esc(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
            }

            function brandSelect(name, selected) {
                var html = '<option value="">-</option>';
                brands.forEach(function (brand) {
                    var sel = String(selected == null ? String(brand.id) : selected) === String(brand.id) ? ' selected' : '';
                    html += '<option value="' + esc(brand.id) + '"' + sel + '>' + esc(brand.name) + '</option>';
                });
                return html;
            }

            // Bangun <option> dari object {value: label} dengan pilihan terpilih.
            function optionSelect(options, selected) {
                var html = '';
                Object.keys(options || {}).forEach(function (key) {
                    var sel = String(selected == null ? '' : selected) === String(key) ? ' selected' : '';
                    html += '<option value="' + esc(key) + '"' + sel + '>' + esc(options[key]) + '</option>';
                });
                return html;
            }

            function addRow(data) {
                data = data || {};
                var name = 'details[' + (seq++) + ']';

                var row = document.createElement('div');
                row.className = 'detail-row rounded-lg border border-slate-200 p-3';
                row.setAttribute('data-detail-row', '');
                row.innerHTML =
                    '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">'
                    + '<div>'
                    + '<label class="form-label">{{ __('common.brand') }}</label>'
                    + '<select name="' + name + '[brand_id]" class="form-control">' + brandSelect(name, data.brand_id) + '</select>'
                    + '</div>'
                    + '<div>'
                    + '<label class="form-label">{{ __('resep.waktu_minum') }}</label>'
                    + '<select name="' + name + '[waktu_minum]" class="form-control">' + optionSelect(waktuOptions, data.waktu_minum || 'pagi') + '</select>'
                    + '</div>'
                    + '<div>'
                    + '<label class="form-label">{{ __('resep.saat_minum') }}</label>'
                    + '<select name="' + name + '[saat_minum]" class="form-control">' + optionSelect(saatOptions, data.saat_minum || 'sebelum_makan') + '</select>'
                    + '</div>'
                    + '<div>'
                    + '<label class="form-label">{{ __('resep.dosis') }}</label>'
                    + '<input type="number" name="' + name + '[dosis]" value="' + esc(data.dosis) + '" class="form-control">'
                    + '</div>'
                    + '<div>'
                    + '<label class="form-label">{{ __('resep.satuan') }}</label>'
                    + '<select name="' + name + '[satuan]" class="form-control">' + optionSelect(satuanOptions, data.satuan || 'sachet') + '</select>'
                    + '</div>'
                    + '<div class="sm:col-span-3">'
                    + '<label class="form-label">{{ __('common.note') }}</label>'
                    + '<input type="text" name="' + name + '[note]" value="' + esc(data.note) + '" class="form-control">'
                    + '</div>'
                    + '</div>'
                    + '<div class="mt-2 text-right">'
                    + '<button type="button" class="btn btn-sm btn-danger" data-remove-detail>'
                    + '<i data-lucide="trash-2"></i> {{ __('common.delete') }}</button>'
                    + '</div>';

                container.appendChild(row);
                refresh();
                if (window.lucide) lucide.createIcons();
            }

            function refresh() {
                var count = container.querySelectorAll('[data-detail-row]').length;
                if (emptyHint) emptyHint.classList.toggle('hidden', count > 0);
            }

            addBtn.addEventListener('click', function () {
                addRow({});
            });

            container.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-remove-detail]');
                if (!btn) return;
                var row = btn.closest('[data-detail-row]');
                if (row) row.remove();
                refresh();
            });

            // Baris awal dari data tersimpan / old input; sediakan satu baris
            // kosong bila belum ada agar pengguna langsung dapat mengisi obat.
            if (initial.length) {
                initial.forEach(function (row) { addRow(row); });
            } else {
                addRow({});
            }
        })();
    </script>
@endsection
