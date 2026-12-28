@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $action = $record ? route($routeName . '.update', $record->getRouteKey()) : route($routeName . '.store');

        // Blok Data Pendaftar & Informasi Janji Temu ditampilkan saat form
        // dibuka dari Antrian Resep (tombol "Buat Tiket"), meniru layout
        // halaman admin/consultations/{id}/review. Variabel ini hanya dikirim
        // oleh create(); pada edit()/create() tanpa janji temu nilainya null.
        $appointment = $appointment ?? null;
        $patient = $patient ?? null;
        $counter = $counter ?? null;

        $sexLabels = ['male' => __('consultation.sex_male'), 'female' => __('consultation.sex_female')];
        $fmt = fn ($value, string $format = 'd/m/Y') => $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : '-';

        $patientRows = [
            [__('common.name'), optional($patient)->name ?: '-'],
            [__('common.patient_number'), optional($patient)->patient_number ?: '-'],
            [__('common.sex'), $sexLabels[optional($patient)->sex] ?? (optional($patient)->sex ?: '-')],
            [__('common.birthday'), $fmt(optional($patient)->date_of_birth ?: optional($patient)->birth_date)],
            [__('common.phone'), optional($patient)->phone ?: '-'],
            [__('common.email'), optional($patient)->email ?: '-'],
            [__('common.address'), optional($patient)->address ?: '-'],
        ];

        $appointmentRows = [
            [__('consultation.schedule'), $fmt(optional($appointment)->booking_date ?: optional($appointment)->starts_at, 'd/m/Y H:i')],
            [__('common.branch'), optional(optional($appointment)->branch)->name ?: '-'],
            [__('appointments.service_type'), optional(optional($appointment)->serviceType)->name ?: '-'],
            [__('common.staff'), optional(optional($appointment)->staffUser)->name ?: '-'],
            [__('events.title'), optional(optional($appointment)->event)->name ?: '-'],
            [__('common.status'), optional(optional($appointment)->status)->name ?: '-'],
            [__('appointments.no_urut'), optional($appointment)->no_urut ?: '-'],
            [__('resep.no_urut'), optional($counter)->no_urut ?: '-'],
        ];
    @endphp

    {{-- ==================== Data Pendaftar & Informasi Janji Temu ====================
         Ditampilkan pada form create yang dibuka dari Antrian Resep. --}}
    @if($appointment)
        <div class="card max-w-4xl mb-4">
            <div class="card-header flex items-center gap-2">
                <i data-lucide="ticket" aria-hidden="true"></i>
                {{ __('resep.create_resep') }}
            </div>
            <div class="card-body">
                <div class="assessment-print-info">
                    <table>
                        <tbody>
                            <tr>
                                <td>
                                    <table>
                                        <tbody>
                                            <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.registrant') }}</th></tr>
                                            @foreach($patientRows as [$label, $value])
                                                <tr>
                                                    <th class="assessment-print-label">{{ $label }}</th>
                                                    <td class="assessment-print-colon">:</td>
                                                    <td>{{ $value }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </td>
                                <td>
                                    <table>
                                        <tbody>
                                            <tr><th colspan="3" class="assessment-print-section">{{ __('consultation.appointment_info') }}</th></tr>
                                            @foreach($appointmentRows as [$label, $value])
                                                <tr>
                                                    <th class="assessment-print-label">{{ $label }}</th>
                                                    <td class="assessment-print-colon">:</td>
                                                    <td>{{ $value }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- View kustom menu Resep (namespace resep::admin.resep) --}}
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

            {{-- Saat form dibuka dari dashboard pasien: setelah simpan kembali ke sana. --}}
            @if(!empty($redirectTo ?? null))
                <input type="hidden" name="_redirect" value="{{ $redirectTo }}">
            @endif

            {{-- Identitas terisi otomatis dari janji temu; field-nya disembunyikan
                 dari form sehingga nilai dikirim sebagai input tersembunyi. --}}
            @if($appointment)
                <input type="hidden" name="appointment_id" value="{{ $appointment->getKey() }}">
                <input type="hidden" name="pelanggan_id" value="{{ $appointment->pelanggan_id ?: $appointment->patient_id }}">
                {{-- Form dibuka dari Antrian Resep (Buat Resep): setelah simpan
                     langsung diarahkan kembali ke halaman Antrian Resep. --}}
                @unless($record)
                    <input type="hidden" name="_redirect" value="{{ route('admin.resep_queue.index') }}">
                @endunless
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

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b border-slate-300 text-slate-600">
                                        <th class="whitespace-nowrap p-2">No</th>
                                        <th class="whitespace-nowrap p-2">{{ __('common.brand') }}</th>
                                        <th class="whitespace-nowrap p-2">{{ __('resep.waktu_minum') }}</th>
                                        <th class="whitespace-nowrap p-2">{{ __('resep.saat_minum') }}</th>
                                        <th class="whitespace-nowrap p-2">{{ __('resep.dosis') }}</th>
                                        <th class="whitespace-nowrap p-2">{{ __('resep.satuan') }}</th>
                                        <th class="whitespace-nowrap p-2">{{ __('common.note') }}</th>
                                        <th class="whitespace-nowrap p-2">{{ __('common.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="detail-rows"></tbody>
                            </table>
                        </div>
                        <p id="detail-empty" class="hidden text-xs text-slate-400">{{ __('resep.no_obat') }}</p>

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
        window.__RESEP_DEFAULT_BRAND__ = @json($defaultBrandId ?? null);
        window.__RESEP_DETAILS__ = @json(array_values($details));
        window.__RESEP_WAKTU_MINUM__ = @json(__('resep.waktu_minum_options'));
        window.__RESEP_SAAT_MINUM__ = @json(__('resep.saat_minum_options'));
        window.__RESEP_SATUAN__ = @json(__('resep.satuan_options'));
        window.__RESEP_IS_CREATE__ = @json(!$record);

        (function () {
            var brands = Array.isArray(window.__RESEP_BRANDS__) ? window.__RESEP_BRANDS__ : [];
            var defaultBrand = (window.__RESEP_DEFAULT_BRAND__ == null) ? '' : window.__RESEP_DEFAULT_BRAND__;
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
                var html = '<option value="">Pilih Brand</option>';
                brands.forEach(function (brand) {
                    var sel = String(selected == null ? '' : selected) === String(brand.id) ? ' selected' : '';
                    html += '<option value="' + esc(brand.id) + '"' + sel + '>' + esc(brand.name) + '</option>';
                });
                return html;
            }

            function optionSelect(options, selected) {
                var html = '';
                Object.keys(options || {}).forEach(function (key) {
                    var sel = String(selected == null ? '' : selected) === String(key) ? ' selected' : '';
                    html += '<option value="' + esc(key) + '"' + sel + '>' + esc(options[key]) + '</option>';
                });
                return html;
            }

            function optionLabel(options, value) {
                return options && options[value] ? options[value] : (value || '-');
            }

            function brandLabel(value) {
                var brand = brands.find(function (item) {
                    return String(item.id) === String(value);
                });
                return brand ? brand.name : 'Brand';
            }

            function setRowMode(row, editing) {
                if (!editing) {
                    var brandField = row.querySelector('[name$="[brand_id]"]');
                    var waktuField = row.querySelector('[name$="[waktu_minum]"]');
                    var saatField = row.querySelector('[name$="[saat_minum]"]');
                    var dosisField = row.querySelector('[name$="[dosis]"]');
                    var satuanField = row.querySelector('[name$="[satuan]"]');
                    var noteField = row.querySelector('[name$="[note]"]');
                    row.querySelector('[data-display-brand]').textContent = brandLabel(brandField.value);
                    row.querySelector('[data-display-waktu]').textContent = optionLabel(waktuOptions, waktuField.value);
                    row.querySelector('[data-display-saat]').textContent = optionLabel(saatOptions, saatField.value);
                    row.querySelector('[data-display-dosis]').textContent = dosisField.value || '-';
                    row.querySelector('[data-display-satuan]').textContent = optionLabel(satuanOptions, satuanField.value);
                    row.querySelector('[data-display-note]').textContent = noteField.value || '-';
                }
                row.classList.toggle('is-editing', editing);
                row.querySelectorAll('.detail-display').forEach(function (el) {
                    el.classList.toggle('hidden', editing);
                });
                row.querySelectorAll('.detail-editor').forEach(function (el) {
                    el.classList.toggle('hidden', !editing);
                });
                var editButton = row.querySelector('[data-edit-detail]');
                if (editButton) {
                    editButton.textContent = editing ? 'Selesai' : 'Edit';
                }
            }

            function addRow(data) {
                data = data || {};
                var name = 'details[' + (seq++) + ']';
                var brand = (data.brand_id == null || data.brand_id === '') ? defaultBrand : data.brand_id;
                var waktu = data.waktu_minum || 'pagi';
                var saat = data.saat_minum || 'sebelum_makan';
                var dosis = data.dosis == null || data.dosis === '' ? 1 : data.dosis;
                var satuan = data.satuan || 'sachet';
                var row = document.createElement('tr');
                row.className = 'border-b align-top';
                row.setAttribute('data-detail-row', '');
                row.innerHTML =
                    '<td class="p-2 text-right" data-row-number></td>'
                    + '<td class="p-2">'
                    + '<span class="detail-display" data-display-brand>' + esc(brandLabel(brand)) + '</span>'
                    + '<select name="' + name + '[brand_id]" class="detail-editor form-control hidden">' + brandSelect(name, brand) + '</select>'
                    + '</td>'
                    + '<td class="whitespace-nowrap p-2">'
                    + '<span class="detail-display" data-display-waktu>' + esc(optionLabel(waktuOptions, waktu)) + '</span>'
                    + '<select name="' + name + '[waktu_minum]" class="detail-editor form-control hidden">' + optionSelect(waktuOptions, waktu) + '</select>'
                    + '</td>'
                    + '<td class="whitespace-nowrap p-2">'
                    + '<span class="detail-display" data-display-saat>' + esc(optionLabel(saatOptions, saat)) + '</span>'
                    + '<select name="' + name + '[saat_minum]" class="detail-editor form-control hidden">' + optionSelect(saatOptions, saat) + '</select>'
                    + '</td>'
                    + '<td class="p-2 text-right">'
                    + '<span class="detail-display" data-display-dosis>' + esc(dosis) + '</span>'
                    + '<input type="number" min="1" step="1" name="' + name + '[dosis]" value="' + esc(dosis) + '" class="detail-editor form-control hidden w-20">'
                    + '</td>'
                    + '<td class="p-2">'
                    + '<span class="detail-display" data-display-satuan>' + esc(optionLabel(satuanOptions, satuan)) + '</span>'
                    + '<select name="' + name + '[satuan]" class="detail-editor form-control hidden">' + optionSelect(satuanOptions, satuan) + '</select>'
                    + '</td>'
                    + '<td class="p-2">'
                    + '<span class="detail-display" data-display-note>' + esc(data.note || '-') + '</span>'
                    + '<input type="text" name="' + name + '[note]" value="' + esc(data.note) + '" class="detail-editor form-control hidden min-w-32">'
                    + '</td>'
                    + '<td class="whitespace-nowrap p-2">'
                    + '<div class="flex gap-1">'
                    + '<button type="button" class="btn btn-secondary btn-sm" data-edit-detail>Edit</button>'
                    + '<button type="button" class="btn btn-secondary btn-sm" data-copy-detail>Copy</button>'
                    + '<button type="button" class="btn btn-sm btn-danger" data-remove-detail>Del</button>'
                    + '</div></td>';

                container.appendChild(row);
                refreshRows();
                return row;
            }

            function refreshRows() {
                var rows = container.querySelectorAll('[data-detail-row]');
                rows.forEach(function (row, index) {
                    row.querySelector('[data-row-number]').textContent = index + 1;
                });
                if (emptyHint) emptyHint.classList.toggle('hidden', rows.length > 0);
            }

            addBtn.addEventListener('click', function () {
                setRowMode(addRow({ waktu_minum: 'pagi', saat_minum: 'sebelum_makan', dosis: 1, satuan: 'sachet' }), true);
            });

            container.addEventListener('click', function (e) {
                var row = e.target.closest('[data-detail-row]');
                if (!row) return;

                if (e.target.closest('[data-edit-detail]')) {
                    setRowMode(row, !row.classList.contains('is-editing'));
                    return;
                }

                if (e.target.closest('[data-copy-detail]')) {
                    var copied = {};
                    row.querySelectorAll('[name^="details["]').forEach(function (field) {
                        var match = field.name.match(/\[([^\]]+)\]$/);
                        if (match) copied[match[1]] = field.value;
                    });
                    var copy = addRow(copied);
                    setRowMode(copy, true);
                    return;
                }

                if (e.target.closest('[data-remove-detail]')) {
                    row.remove();
                    refreshRows();
                }
            });

            if (initial.length) {
                initial.forEach(function (row) { addRow(row); });
            } else if (window.__RESEP_IS_CREATE__) {
                ['pagi', 'siang', 'sore', 'malam'].forEach(function (waktu) {
                    addRow({ waktu_minum: waktu, saat_minum: 'sebelum_makan', dosis: 1, satuan: 'sachet' });
                });
            } else {
                refreshRows();
            }
        })();
    </script>
@endsection
