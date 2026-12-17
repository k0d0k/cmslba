@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $action = $record ? route($routeName . '.update', $record->getRouteKey()) : route($routeName . '.store');
        $val = fn ($name, $default = null) => old($name, optional($record)->{$name} ?? $default);

        $buyProducts = $products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'barcode' => $p->barcode,
            'price' => (float) $p->selling_price,
        ])->values();

        $buyItems = array_values($items);
    @endphp

    {{-- Form kustom Pembelian (namespace commerce) --}}
    <div class="card">
        <div class="card-header flex items-center gap-2">
            <i data-lucide="shopping-cart" aria-hidden="true"></i>
            {{ $record ? __('common.edit') : __('common.add') }} {{ $title }}
        </div>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="card-body space-y-5">
            @csrf
            @if($record)
                @method('PUT')
            @endif

            {{-- Header pembelian --}}
            <div class="grid grid-cols-1 gap-x-8 gap-y-4 md:grid-cols-2">
                <div>
                    <label class="form-label">{{ __('commerce.nomor_invoice') }}</label>
                    <input type="text" name="invoice_number" value="{{ $val('invoice_number') }}" class="form-control" required>
                    @error('invoice_number')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.supplier') }}</label>
                    <div class="flex gap-2">
                        <select name="supplier_id" id="supplier-select" class="form-control">
                            <option value="">-</option>
                            @foreach($suppliers as $supplierId => $supplierName)
                                <option value="{{ $supplierId }}" @selected((string) $val('supplier_id') === (string) $supplierId)>{{ $supplierName }}</option>
                            @endforeach
                        </select>
                        <button type="button" id="add-supplier" class="btn btn-success" title="{{ __('commerce.add_supplier') }}">
                            <i data-lucide="plus"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.tanggal_invoice') }}</label>
                    <input type="date" name="transaction_date"
                           value="{{ old('transaction_date', optional(optional($record)->transaction_date)->format('Y-m-d') ?: now()->format('Y-m-d')) }}"
                           class="form-control" required>
                    @error('transaction_date')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.tanggal_jatuh_tempo') }}</label>
                    <input type="date" name="due_date"
                           value="{{ old('due_date', optional(optional($record)->due_date)->format('Y-m-d')) }}"
                           class="form-control">
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.warehouse') }}</label>
                    <div class="flex gap-2">
                        <select name="gudang" id="gudang-select" class="form-control">
                            <option value="">-</option>
                            @foreach($gudangs as $gudangId => $gudangName)
                                <option value="{{ $gudangId }}" @selected((string) $val('gudang') === (string) $gudangId)>{{ $gudangName }}</option>
                            @endforeach
                        </select>
                        <button type="button" id="add-gudang" class="btn btn-success" title="{{ __('commerce.add_warehouse') }}">
                            <i data-lucide="plus"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.branch') }}</label>
                    <select name="cabang_id" class="form-control">
                        <option value="">-</option>
                        @foreach($cabangs as $cabangId => $cabangName)
                            <option value="{{ $cabangId }}" @selected((string) $val('cabang_id', $defaultCabangId ?? null) === (string) $cabangId)>{{ $cabangName }}</option>
                        @endforeach
                    </select>
                    @error('cabang_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.file') }}</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="btn btn-dark cursor-pointer">
                            <i data-lucide="upload"></i> {{ __('commerce.add_file') }}
                            <input type="file" name="file" id="file-input" class="hidden">
                        </label>
                        @if(optional($record)->file)
                            <a href="{{ \Illuminate\Support\Facades\Storage::url($record->file) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 text-xs text-teal-600 hover:underline">
                                <i data-lucide="external-link"></i> {{ basename($record->file) }}
                            </a>
                        @endif
                        <span id="file-name" class="text-xs text-slate-500"></span>
                    </div>
                    @error('file')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Pencarian & daftar barang --}}
            <div class="border-t border-slate-100 pt-4">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="form-label mb-0 w-24">{{ __('commerce.product') }}</label>
                    <input type="text" id="barcode-input" class="form-control max-w-xs" placeholder="{{ __('commerce.barcode_placeholder') }}">
                    <button type="button" id="find-product" class="btn btn-secondary">
                        <i data-lucide="search"></i> {{ __('commerce.search_item') }}
                    </button>
                    <button type="button" id="add-item" class="btn btn-success">
                        <i data-lucide="plus"></i> {{ __('commerce.add_item') }}
                    </button>
                </div>

                <div class="mt-3 overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="border-y border-slate-300 bg-slate-50 text-slate-600">
                                <th class="w-10 p-2">{{ __('commerce.col_no') }}</th>
                                <th class="min-w-52 p-2 text-left">{{ __('commerce.col_item_name') }}</th>
                                <th class="p-2">{{ __('commerce.col_note') }}</th>
                                <th class="p-2">{{ __('commerce.col_expired_date') }}</th>
                                <th class="p-2">{{ __('commerce.col_unit_price') }}</th>
                                <th class="p-2">{{ __('commerce.col_qty') }}</th>
                                <th class="p-2">{{ __('commerce.col_discount') }}</th>
                                <th class="p-2">{{ __('commerce.col_total_price') }}</th>
                                <th class="w-10 p-2"></th>
                            </tr>
                        </thead>
                        <tbody id="item-rows"></tbody>
                    </table>
                </div>

                @error('items')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                @error('items.*.product_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                @error('items.*.qty')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Ringkasan perhitungan --}}
            <div class="flex justify-end">
                <div class="w-full max-w-md space-y-2">
                    <div class="flex items-center justify-end gap-3">
                        <label class="w-40 text-right text-sm text-slate-600">{{ __('commerce.sub_total') }}</label>
                        <input type="text" id="subtotal-display" readonly class="form-control w-52 bg-slate-50 text-right" value="0">
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <label class="w-40 text-right text-sm text-slate-600">{{ __('commerce.discount') }}</label>
                        <div class="flex w-52 gap-1">
                            <select id="discount-type" name="discount_type" class="form-control w-20">
                                <option value="percent" @selected(old('discount_type', 'nominal') === 'percent')>%</option>
                                <option value="nominal" @selected(old('discount_type', 'nominal') === 'nominal')>Rp</option>
                            </select>
                            <input type="number" step="0.01" min="0" id="discount-value" name="discount_value"
                                   value="{{ old('discount_value', $val('discount', 0)) }}" class="form-control text-right">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <label class="w-40 text-right text-sm text-slate-600">{{ __('commerce.ppn') }}</label>
                        <div class="flex w-52 gap-1">
                            <select id="tax-type" name="tax_type" class="form-control w-20">
                                <option value="percent" @selected(old('tax_type', 'nominal') === 'percent')>%</option>
                                <option value="nominal" @selected(old('tax_type', 'nominal') === 'nominal')>Rp</option>
                            </select>
                            <input type="number" step="0.01" min="0" id="tax-value" name="tax_value"
                                   value="{{ old('tax_value', $val('tax', 0)) }}" class="form-control text-right">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <label class="w-40 text-right text-sm text-slate-600">{{ __('commerce.shipping_cost') }}</label>
                        <input type="number" step="0.01" min="0" id="shipping-cost" name="shipping_cost"
                               value="{{ old('shipping_cost', $val('shipping_cost', 0)) }}" class="form-control w-52 text-right">
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-2">
                        <label class="w-40 text-right text-sm font-semibold text-slate-700">{{ __('commerce.total') }}</label>
                        <input type="text" id="grand-display" readonly class="form-control w-52 bg-slate-50 text-right font-semibold" value="0">
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <label class="w-40 text-right text-sm text-slate-600">{{ __('commerce.paid_amount') }}</label>
                        <input type="text" inputmode="numeric" autocomplete="off" id="paid-amount-display"
                               class="form-control w-52 text-right">
                        <input type="hidden" id="paid-amount" name="paid_amount"
                               value="{{ old('paid_amount', $val('paid_amount', '')) }}">
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <span class="w-40 text-right text-sm text-slate-600">{{ __('commerce.payment_status') }}</span>
                        <span id="payment-status-display" class="w-52 text-right text-sm font-medium text-slate-700">{{ __('commerce.pay_unpaid') }}</span>
                    </div>
                </div>
            </div>

            {{-- Status & catatan --}}
            <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 md:grid-cols-2">
                <div>
                    <label class="form-label">{{ __('commerce.status') }}</label>
                    <select name="status" class="form-control">
                        @foreach(['draft' => __('commerce.status_draft'), 'posted' => __('commerce.status_posted'), 'cancelled' => __('commerce.status_cancelled')] as $key => $label)
                            <option value="{{ $key }}" @selected((string) $val('status', 'draft') === (string) $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">{{ __('commerce.notes') }}</label>
                    <textarea name="notes" rows="2" class="form-control">{{ $val('notes') }}</textarea>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                @unless($record)
                    <button type="submit" name="_create_other" value="1" class="btn btn-secondary">
                        <i data-lucide="plus"></i> {{ __('common.save_create_other') }}
                    </button>
                @endunless
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>

    {{-- Modal tambah supplier baru (tabel ecommerce_supplier) --}}
    <div id="supplier-modal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-lg">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <span class="font-semibold text-slate-700">{{ __('commerce.add_supplier') }}</span>
                <button type="button" data-modal-close class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>
            <form id="supplier-form" class="p-4 space-y-3">
                <div>
                    <label class="form-label">{{ __('commerce.supplier_name') }} <span class="text-red-500">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="form-label">{{ __('commerce.phone') }}</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">{{ __('commerce.email') }}</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">{{ __('commerce.pic') }}</label>
                        <input type="text" name="pic" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">{{ __('commerce.job_title') }}</label>
                        <input type="text" name="jobtitle" class="form-control">
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('commerce.notes') }}</label>
                    <textarea name="notes" rows="2" class="form-control"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" data-modal-close class="btn btn-secondary">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal tambah gudang baru (tabel ecommerce_storage) --}}
    <div id="gudang-modal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-lg">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <span class="font-semibold text-slate-700">{{ __('commerce.add_warehouse') }}</span>
                <button type="button" data-modal-close class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>
            <form id="gudang-form" class="p-4 space-y-3">
                <div>
                    <label class="form-label">{{ __('commerce.warehouse_name') }} <span class="text-red-500">*</span></label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="form-label">{{ __('commerce.location') }}</label>
                        <input type="text" name="location" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">{{ __('commerce.phone') }}</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">{{ __('commerce.pic') }}</label>
                        <input type="text" name="pic" class="form-control">
                    </div>
                </div>
                <div>
                    <label class="form-label">{{ __('commerce.notes') }}</label>
                    <textarea name="note" rows="2" class="form-control"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" data-modal-close class="btn btn-secondary">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> {{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        window.__BUY_PRODUCTS__ = @json($buyProducts);
        window.__BUY_ITEMS__ = @json($buyItems);
        window.__BUY_SATUAN__ = @json($satuanOptions);

        (function () {
            var PRODUCTS = Array.isArray(window.__BUY_PRODUCTS__) ? window.__BUY_PRODUCTS__ : [];
            var SATUAN = window.__BUY_SATUAN__ || {};
            var INITIAL = Array.isArray(window.__BUY_ITEMS__) ? window.__BUY_ITEMS__ : Object.values(window.__BUY_ITEMS__ || {});

            var tbody = document.getElementById('item-rows');
            if (!tbody) return;

            // Input "Dibayar": tampilan berformat ribuan + nilai asli tersembunyi.
            var paidDisplay = document.getElementById('paid-amount-display');
            var paidHidden = document.getElementById('paid-amount');

            var seq = 0;

            function esc(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;').replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
            function num(value) {
                var n = parseFloat(value);
                return isNaN(n) ? 0 : n;
            }
            function rp(value) {
                return (Math.round(num(value) * 100) / 100).toLocaleString('id-ID');
            }
            // Baca angka berformat (id-ID: titik ribuan, koma desimal).
            function parseMoney(value) {
                var s = String(value == null ? '' : value).trim();
                if (!s) return 0;
                s = s.replace(/[^0-9,.\-]/g, '').replace(/\./g, '').replace(',', '.');
                var n = parseFloat(s);
                return isNaN(n) ? 0 : n;
            }
            // Format angka dengan pemisah ribuan id-ID saat mengetik (100000 -> "100.000").
            function formatRibuan(value) {
                var digits = String(value == null ? '' : value).replace(/[^0-9]/g, '');
                return digits ? new Intl.NumberFormat('id-ID').format(parseInt(digits, 10)) : '';
            }
            function normalizeDate(value) {
                if (!value) return '';
                value = String(value);
                return value.indexOf('T') > -1 ? value.substring(0, 10) : value;
            }
            function productSelectHtml(selected) {
                var html = '<option value="">{{ __('commerce.select_product') }}</option>';
                PRODUCTS.forEach(function (p) {
                    var sel = String(selected) === String(p.id) ? ' selected' : '';
                    html += '<option value="' + esc(p.id) + '"' + sel + '>' + esc(p.name) + '</option>';
                });
                return html;
            }
            function satuanSelectHtml(selected) {
                var html = '';
                Object.keys(SATUAN).forEach(function (key) {
                    var sel = String(selected) === String(key) ? ' selected' : '';
                    html += '<option value="' + esc(key) + '"' + sel + '>' + esc(SATUAN[key]) + '</option>';
                });
                return html;
            }

            function addItem(product, data) {
                data = data || {};
                var name = 'items[' + (seq++) + ']';
                var pid = data.product_id || (product ? product.id : '');
                var price = (data.price != null && data.price !== '') ? data.price : (product ? product.price : '');
                var qty = (data.qty != null && data.qty !== '') ? data.qty : 1;
                var satuan = data.satuan || 'x1';
                var dtype = data.discount_type || 'nominal';
                var dval = (data.discount_value != null) ? data.discount_value : (data.discount != null ? data.discount : 0);
                var notes = data.notes || '';
                var expired = normalizeDate(data.expired_date);

                var tr = document.createElement('tr');
                tr.className = 'border-b border-slate-200 align-top';
                tr.setAttribute('data-item-row', '');
                tr.innerHTML =
                    '<td class="p-2 text-center" data-no></td>'
                    + '<td class="p-2"><select name="' + name + '[product_id]" class="item-product form-control">' + productSelectHtml(pid) + '</select></td>'
                    + '<td class="p-2"><input type="text" name="' + name + '[notes]" value="' + esc(notes) + '" class="form-control"></td>'
                    + '<td class="p-2"><input type="date" name="' + name + '[expired_date]" value="' + esc(expired) + '" class="form-control"></td>'
                    + '<td class="p-2">'
                        + '<input type="text" inputmode="decimal" value="' + ((price === '' || price == null) ? '' : esc(rp(price))) + '" class="item-price-text form-control w-28 text-right">'
                        + '<input type="hidden" name="' + name + '[price]" value="' + esc(price) + '" class="item-price">'
                    + '</td>'
                    + '<td class="p-2"><div class="flex gap-1">'
                        + '<select name="' + name + '[satuan]" class="item-satuan form-control w-32">' + satuanSelectHtml(satuan) + '</select>'
                        + '<input type="number" step="0.01" min="0" name="' + name + '[qty]" value="' + esc(qty) + '" class="item-qty form-control w-20">'
                    + '</div></td>'
                    + '<td class="p-2"><div class="flex gap-1">'
                        + '<select name="' + name + '[discount_type]" class="item-discount-type form-control w-16">'
                            + '<option value="percent"' + (dtype === 'percent' ? ' selected' : '') + '>%</option>'
                            + '<option value="nominal"' + (dtype === 'nominal' ? ' selected' : '') + '>Rp</option>'
                        + '</select>'
                        + '<input type="number" step="0.01" min="0" name="' + name + '[discount_value]" value="' + esc(dval) + '" class="item-discount-value form-control w-24">'
                    + '</div></td>'
                    + '<td class="p-2"><input type="text" readonly class="item-total form-control w-32 bg-slate-50 text-right" value="0"></td>'
                    + '<td class="p-2 text-center"><button type="button" class="btn btn-sm btn-danger" data-remove-item><i data-lucide="x"></i></button></td>';

                tbody.appendChild(tr);
                refreshNumbers();
                recalc();
                if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
                return tr;
            }

            function refreshNumbers() {
                tbody.querySelectorAll('[data-item-row]').forEach(function (row, index) {
                    row.querySelector('[data-no]').textContent = index + 1;
                });
            }

            function recalc() {
                var subtotal = 0;
                tbody.querySelectorAll('[data-item-row]').forEach(function (row) {
                    var priceText = row.querySelector('.item-price-text');
                    var priceHidden = row.querySelector('.item-price');
                    if (priceText && priceHidden) {
                        priceHidden.value = parseMoney(priceText.value);
                    }
                    var gross = num(priceHidden ? priceHidden.value : 0) * num(row.querySelector('.item-qty').value);
                    var dtype = row.querySelector('.item-discount-type').value;
                    var dval = num(row.querySelector('.item-discount-value').value);
                    var disc = dtype === 'percent' ? gross * dval / 100 : dval;
                    var total = Math.max(0, gross - disc);
                    row.querySelector('.item-total').value = rp(total);
                    subtotal += total;
                });

                document.getElementById('subtotal-display').value = rp(subtotal);

                var hdType = document.getElementById('discount-type').value;
                var hdVal = num(document.getElementById('discount-value').value);
                var hdisc = hdType === 'percent' ? subtotal * hdVal / 100 : hdVal;

                var htType = document.getElementById('tax-type').value;
                var htVal = num(document.getElementById('tax-value').value);
                var htax = htType === 'percent' ? subtotal * htVal / 100 : htVal;

                var ship = num(document.getElementById('shipping-cost').value);
                var grand = Math.max(0, subtotal - hdisc + htax + ship);
                document.getElementById('grand-display').value = rp(grand);

                // Isi otomatis "Dibayar" dengan total bila belum disentuh pengguna.
                if (paidDisplay && !paidDisplay.dataset.touched) {
                    paidDisplay.value = formatRibuan(grand ? Math.round(grand) : 0);
                }
                var paid = paidDisplay ? parseMoney(paidDisplay.value) : 0;
                if (paidHidden) paidHidden.value = paid;
                document.getElementById('payment-status-display').textContent =
                    (grand > 0 && paid >= grand) ? '{{ __('commerce.pay_paid') }}' : (paid > 0 ? '{{ __('commerce.pay_partial') }}' : '{{ __('commerce.pay_unpaid') }}');
            }

            function findProduct() {
                var input = document.getElementById('barcode-input');
                var q = (input.value || '').trim().toLowerCase();
                if (!q) return;

                var found = PRODUCTS.find(function (p) {
                    return (p.barcode && String(p.barcode).toLowerCase() === q)
                        || (p.sku && String(p.sku).toLowerCase() === q)
                        || (p.name && p.name.toLowerCase().indexOf(q) > -1);
                });

                if (found) {
                    addItem(found);
                    input.value = '';
                } else if (window.Swal) {
                    window.Swal.fire({ icon: 'warning', text: '{{ __('commerce.product_not_found') }}' });
                } else {
                    alert('{{ __('commerce.product_not_found') }}');
                }
            }

            // Tombol & input
            document.getElementById('add-item').addEventListener('click', function () { addItem(null); });
            document.getElementById('find-product').addEventListener('click', findProduct);
            document.getElementById('barcode-input').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); findProduct(); }
            });

            // Baris: perubahan produk (set harga default) & perhitungan ulang.
            tbody.addEventListener('change', function (e) {
                if (e.target.classList.contains('item-product')) {
                    var row = e.target.closest('[data-item-row]');
                    var product = PRODUCTS.find(function (p) { return String(p.id) === String(e.target.value); });
                    if (product) {
                        var priceEl = row.querySelector('.item-price');
                        var priceText = row.querySelector('.item-price-text');
                        if (priceEl) {
                            priceEl.value = product.price;
                            if (priceText) priceText.value = rp(product.price);
                        }
                    }
                }
                recalc();
            });
            // Rapikan format angka Harga Satuan saat kehilangan fokus.
            tbody.addEventListener('blur', function (e) {
                if (e.target.classList && e.target.classList.contains('item-price-text')) {
                    e.target.value = rp(parseMoney(e.target.value));
                    recalc();
                }
            }, true);
            tbody.addEventListener('input', recalc);
            tbody.addEventListener('click', function (e) {
                if (e.target.closest('[data-remove-item]')) {
                    e.target.closest('[data-item-row]').remove();
                    refreshNumbers();
                    recalc();
                }
            });

            // Ringkasan header.
            ['discount-type', 'discount-value', 'tax-type', 'tax-value', 'shipping-cost'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) { el.addEventListener('input', recalc); el.addEventListener('change', recalc); }
            });
            // "Dibayar": sisipkan pemisah ribuan otomatis saat mengetik.
            if (paidDisplay) {
                paidDisplay.addEventListener('input', function () {
                    var raw = this.value;
                    var digitsAfterCaret = raw.length - (this.selectionStart ?? raw.length);
                    var formatted = formatRibuan(raw);
                    this.value = formatted;
                    try {
                        var caret = Math.max(0, formatted.length - digitsAfterCaret);
                        this.setSelectionRange(caret, caret);
                    } catch (e) { /* abaikan bila bukan input teks */ }
                    this.dataset.touched = '1';
                    recalc();
                });
            }

            // File.
            document.getElementById('file-input').addEventListener('change', function () {
                var fn = document.getElementById('file-name');
                if (fn) fn.textContent = this.files.length ? this.files[0].name : '';
            });

            // Supplier / gudang baru: buka modal, simpan via AJAX, lalu tambahkan ke pilihan.
            var supplierModal = document.getElementById('supplier-modal');
            var gudangModal = document.getElementById('gudang-modal');

            function openModal(el) {
                if (!el) return;
                el.classList.remove('hidden');
                el.classList.add('flex');
                if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(el);
            }
            function closeModal(el) {
                if (!el) return;
                el.classList.add('hidden');
                el.classList.remove('flex');
            }

            function submitQuickForm(form, url, selectId, failText) {
                var payload = {};
                new FormData(form).forEach(function (value, key) { payload[key] = value; });
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                }).then(function (r) { return r.ok ? r.json() : Promise.reject(); })
                  .then(function (data) {
                      var select = document.getElementById(selectId);
                      var option = document.createElement('option');
                      option.value = data.id;
                      option.textContent = data.name;
                      option.selected = true;
                      select.appendChild(option);
                      form.reset();
                      closeModal(form.closest('#supplier-modal, #gudang-modal'));
                  })
                  .catch(function () {
                      if (window.Swal) { window.Swal.fire({ icon: 'error', text: failText }); }
                  });
            }

            document.getElementById('add-supplier').addEventListener('click', function () { openModal(supplierModal); });
            document.getElementById('add-gudang').addEventListener('click', function () { openModal(gudangModal); });

            document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
                btn.addEventListener('click', function () { closeModal(btn.closest('#supplier-modal, #gudang-modal')); });
            });
            // Modal bersifat statik: klik di luar form tidak menutup modal,
            // agar data yang sedang diisi tidak hilang karena salah klik.

            document.getElementById('supplier-form').addEventListener('submit', function (e) {
                e.preventDefault();
                submitQuickForm(this, '{{ route($routeName . ".supplier") }}', 'supplier-select', '{{ __('commerce.add_supplier_failed') }}');
            });
            document.getElementById('gudang-form').addEventListener('submit', function (e) {
                e.preventDefault();
                submitQuickForm(this, '{{ route($routeName . ".storage") }}', 'gudang-select', '{{ __('commerce.add_warehouse_failed') }}');
            });

            // Inisialisasi baris.
            var initialPaid = paidHidden ? paidHidden.value : '';
            if (INITIAL.length) {
                INITIAL.forEach(function (row) { addItem(null, row); });
            } else {
                addItem(null);
            }
            // Pertahankan nilai "Dibayar" yang sudah tersimpan saat mode edit / validasi gagal.
            if (initialPaid !== '' && initialPaid != null) {
                paidDisplay.value = formatRibuan(Math.round(num(initialPaid)));
                paidDisplay.dataset.touched = '1';
            }
            recalc();
        })();
    </script>
@endsection
