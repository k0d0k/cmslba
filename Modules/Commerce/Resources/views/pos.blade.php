@extends('layouts.admin')

@section('title', __('commerce.pos'))

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-4">

        {{-- ==================== Katalog Produk ==================== --}}
        <div class="card flex flex-col min-h-[70vh]">
            <div class="card-header flex items-center gap-2">
                <i data-lucide="search"></i>
                <input type="search" id="pos-search" class="form-control" autocomplete="off"
                       placeholder="{{ __('commerce.pos_search_placeholder') }}">
            </div>
            <div class="card-body overflow-auto">
                <div id="pos-products" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3"></div>
                <p id="pos-products-empty" class="hidden text-center text-slate-400 py-10">{{ __('commerce.pos_product_not_found') }}</p>
            </div>
        </div>

        {{-- ==================== Keranjang ==================== --}}
        <div class="card flex flex-col min-h-[70vh]">
            <div class="card-header flex items-center justify-between">
                <span class="flex items-center gap-2"><i data-lucide="shopping-cart"></i> {{ __('commerce.cart') }}</span>
                <button type="button" id="pos-clear" class="btn btn-sm btn-secondary">
                    <i data-lucide="trash-2"></i> {{ __('commerce.clear') }}
                </button>
            </div>

            <div id="pos-cart" class="card-body flex-1 overflow-auto space-y-2"></div>

            <div class="border-t border-slate-200 p-4 space-y-3">
                @if($canChooseCabang)
                    <div>
                        <label class="form-label" for="pos-cabang">{{ __('commerce.branch') }}</label>
                        <select id="pos-cabang" class="form-control">
                            @foreach($cabangs as $cabang)
                                <option value="{{ $cabang->id }}"
                                    @selected((string) $defaultCabangId === (string) $cabang->id)>
                                    {{ $cabang->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="form-label">{{ __('commerce.customer') }}</label>
                    <select id="pos-customer" class="form-control js-select2" data-placeholder="{{ __('commerce.customer_search_placeholder') }}">
                        <option value="0">{{ __('commerce.general') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">
                                {{ $customer->name }}@if($customer->patient_number) — {{ $customer->patient_number }}@endif@if($customer->phone) — {{ $customer->phone }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- No. Resep (opsional): bila diisi, resep ditandai "Ditebus"
                     setelah transaksi disimpan. --}}
                <div>
                    <label class="form-label" for="pos-no-resep">{{ __('commerce.pos_no_resep') }}</label>
                    <input type="text" id="pos-no-resep" class="form-control" autocomplete="off"
                           placeholder="RES-YYYYMMDD-000">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">{{ __('commerce.subtotal') }}</span>
                    <span id="pos-subtotal" class="font-semibold">Rp 0</span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label">{{ __('commerce.discount') }}</label>
                        <input type="number" min="0" step="1" id="pos-discount" class="form-control" value="0">
                    </div>
                    <div>
                        <label class="form-label">{{ __('commerce.tax') }}</label>
                        <input type="number" min="0" step="1" id="pos-tax" class="form-control" value="0">
                    </div>
                </div>

                <div class="flex items-center justify-between text-base">
                    <span class="font-semibold text-slate-700">{{ __('commerce.total') }}</span>
                    <span id="pos-total" class="font-bold text-teal-600 text-lg">Rp 0</span>
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.payment_method_full') }}</label>
                    <select id="pos-channel" class="form-control">
                        <option value="cash">{{ __('commerce.channel_cash') }}</option>
                        <option value="transfer">{{ __('commerce.channel_transfer') }}</option>
                        <option value="qr">{{ __('commerce.channel_qr') }}</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.amount_paid') }}</label>
                    <input type="text" inputmode="numeric" autocomplete="off" id="pos-paid" class="form-control" value="0">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">{{ __('commerce.change') }}</span>
                    <span id="pos-change" class="font-semibold">Rp 0</span>
                </div>

                <button type="button" id="pos-checkout" class="btn btn-success w-full justify-center !py-3"
                        @disabled(!$canCheckout)>
                    <i data-lucide="check-circle"></i> {{ __('commerce.pay') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Toast notifikasi ringan --}}
    <div id="pos-toast" class="fixed bottom-5 right-5 z-[90] hidden">
        <div class="rounded-lg bg-slate-900 text-white text-sm px-4 py-2 shadow-lg flex items-center gap-2">
            <i data-lucide="check"></i>
            <span id="pos-toast-text"></span>
        </div>
    </div>

    {{-- ==================== Modal Bukti Transaksi ==================== --}}
    <div id="rc-modal" class="fixed inset-0 z-[95] hidden items-center justify-center bg-black/60 p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md flex flex-col max-h-[92vh]">
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200">
                <span class="font-semibold flex items-center gap-2"><i data-lucide="receipt-text"></i> {{ __('commerce.receipt') }}</span>
                <button type="button" data-rc-close class="btn btn-sm btn-secondary"><i data-lucide="x"></i></button>
            </div>

            <div class="px-4 py-3 border-b border-slate-100">
                <div class="text-xs text-slate-500">{{ __('commerce.inventory_no') }}</div>
                <div id="rc-invoice" class="font-bold text-lg text-teal-600">-</div>
            </div>

            <div class="flex-1 overflow-auto bg-slate-100 p-3">
                <div id="rc-print-area"></div>
            </div>

            <div class="px-4 py-3 border-t border-slate-200 flex flex-wrap gap-2 justify-end">
                <button type="button" id="rc-print" class="btn btn-primary btn-sm">
                    <i data-lucide="printer"></i> {{ __('commerce.print_thermal') }}
                </button>
                <button type="button" id="rc-pdf" class="btn btn-secondary btn-sm">
                    <i data-lucide="file-down"></i> {{ __('commerce.save_pdf') }}
                </button>
                <button type="button" data-rc-close class="btn btn-secondary btn-sm">
                    <i data-lucide="x"></i> {{ __('common.close') }}
                </button>
            </div>
        </div>
    </div>

    @include('commerce::partials.receipt_actions')

    <script>
        (function () {
            const CONFIG = {
                productsUrl: @json(route('admin.pos.products')),
                checkoutUrl: @json(route('admin.pos.checkout')),
                receiptUrl: @json(route('admin.pos.receipt', ['header' => '__ID__'])),
                csrf: document.querySelector('meta[name=csrf-token]')?.content,
                canCheckout: @json((bool) $canCheckout),
            };

            const rupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(n) || 0);
            // Pisahkan ribuan otomatis (id-ID): "100000" -> "100.000".
            const parseMoney = (v) => {
                const digits = String(v == null ? '' : v).replace(/[^0-9]/g, '');
                return digits ? parseInt(digits, 10) : 0;
            };
            const formatRibuan = (v) => {
                const digits = String(v == null ? '' : v).replace(/[^0-9]/g, '');
                return digits ? new Intl.NumberFormat('id-ID').format(parseInt(digits, 10)) : '';
            };
            const $ = (id) => document.getElementById(id);

            let cart = []; // { id, name, price, qty, stock }
            let toastTimer = null;

            const els = {
                products: $('pos-products'),
                empty: $('pos-products-empty'),
                search: $('pos-search'),
                cart: $('pos-cart'),
                cabang: $('pos-cabang'),
                customer: $('pos-customer'),
                noResep: $('pos-no-resep'),
                subtotal: $('pos-subtotal'),
                discount: $('pos-discount'),
                tax: $('pos-tax'),
                total: $('pos-total'),
                channel: $('pos-channel'),
                paid: $('pos-paid'),
                change: $('pos-change'),
                checkout: $('pos-checkout'),
                clear: $('pos-clear'),
                toast: $('pos-toast'),
                toastText: $('pos-toast-text'),
                rcModal: $('rc-modal'),
                rcInvoice: $('rc-invoice'),
                rcPrintArea: $('rc-print-area'),
                rcPrint: $('rc-print'),
                rcPdf: $('rc-pdf'),
            };

            let currentInvoice = '';

            function toast(message) {
                els.toastText.textContent = message;
                els.toast.classList.remove('hidden');
                if (window.initIcons) window.initIcons(els.toast);
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => els.toast.classList.add('hidden'), 1800);
            }

            function renderProducts(rows) {
                els.products.innerHTML = '';
                els.empty.classList.toggle('hidden', rows.length > 0);

                rows.forEach((p) => {
                    const card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'text-left border border-slate-200 rounded-lg p-3 hover:border-teal-500 hover:shadow transition bg-white';
                    const thumb = p.image_url
                        ? '<img src="' + escapeHtml(p.image_url) + '" alt="" class="w-full h-24 object-cover rounded-md mb-2 border border-slate-100">'
                        : '<div class="w-full h-24 rounded-md mb-2 bg-slate-100 flex items-center justify-center text-slate-300"><i data-lucide="image"></i></div>';
                    card.innerHTML =
                        thumb +
                        '<div class="font-semibold text-sm text-slate-700 line-clamp-2 min-h-[2.5rem]">' + escapeHtml(p.name) + '</div>' +
                        '<div class="text-xs text-slate-400 mt-1">' + escapeHtml(p.sku || '') + '</div>' +
                        '<div class="flex items-center justify-between mt-2">' +
                            '<span class="text-teal-600 font-semibold text-sm">' + rupiah(p.selling_price) + '</span>' +
                            '<span class="badge bg-slate-100 text-slate-500">' + Number(p.stock) + '</span>' +
                        '</div>';
                    card.addEventListener('click', () => addToCart(p));
                    els.products.appendChild(card);
                });

                if (window.initIcons) window.initIcons(els.products);
            }

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (c) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[c]));
            }

            async function loadProducts(q = '') {
                const url = CONFIG.productsUrl + (q ? '?q=' + encodeURIComponent(q) : '');
                try {
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    renderProducts(await res.json());
                } catch (e) {
                    renderProducts([]);
                }
            }

            function addToCart(product) {
                const existing = cart.find((c) => c.id === product.id);
                if (existing) {
                    existing.qty += 1;
                } else {
                    cart.push({
                        id: product.id,
                        name: product.name,
                        price: Number(product.selling_price) || 0,
                        qty: 1,
                        stock: Number(product.stock) || 0,
                    });
                }

                // Efek suara "cling" saat produk masuk daftar belanjaan.
                if (typeof window.playCling === 'function') {
                    window.playCling();
                }
                toast(product.name + ' {{ __('commerce.added') }}');
                renderCart();
            }

            function changeQty(id, delta) {
                const item = cart.find((c) => c.id === id);
                if (!item) return;
                item.qty += delta;
                if (item.qty <= 0) {
                    cart = cart.filter((c) => c.id !== id);
                }
                renderCart();
            }

            function removeItem(id) {
                cart = cart.filter((c) => c.id !== id);
                renderCart();
            }

            function renderCart() {
                els.cart.innerHTML = '';

                if (!cart.length) {
                    els.cart.innerHTML = '<p class="text-center text-slate-400 py-10 text-sm">{{ __('commerce.cart_empty') }}</p>';
                }

                cart.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center gap-2 border border-slate-100 rounded-lg p-2';
                    row.innerHTML =
                        '<div class="flex-1 min-w-0">' +
                            '<div class="text-sm font-medium text-slate-700 truncate">' + escapeHtml(item.name) + '</div>' +
                            '<div class="text-xs text-slate-400">' + rupiah(item.price) + '</div>' +
                        '</div>' +
                        '<div class="flex items-center gap-1">' +
                            '<button type="button" class="btn btn-sm btn-secondary" data-dec="' + item.id + '">-</button>' +
                            '<span class="w-8 text-center text-sm font-semibold">' + item.qty + '</span>' +
                            '<button type="button" class="btn btn-sm btn-secondary" data-inc="' + item.id + '">+</button>' +
                        '</div>' +
                        '<div class="w-20 text-right text-sm font-semibold">' + rupiah(item.price * item.qty) + '</div>' +
                        '<button type="button" class="btn btn-sm btn-danger" data-del="' + item.id + '">' +
                            '<i data-lucide="x"></i></button>';

                    els.cart.appendChild(row);
                });

                if (window.initIcons) window.initIcons(els.cart);
                computeTotals();
            }

            function computeTotals() {
                const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
                const discount = Number(els.discount.value) || 0;
                const tax = Number(els.tax.value) || 0;
                const total = Math.max(0, subtotal - discount + tax);
                const paid = parseMoney(els.paid.value);

                els.subtotal.textContent = rupiah(subtotal);
                els.total.textContent = rupiah(total);
                els.change.textContent = rupiah(Math.max(0, paid - total));

                // Tombol "Bayar" aktif hanya bila jumlah bayar sudah mencukupi total.
                els.checkout.disabled = !(CONFIG.canCheckout && cart.length > 0 && paid >= total);
            }

            async function checkout() {
                if (!CONFIG.canCheckout) return;
                if (!cart.length) {
                    window.Swal?.fire({ icon: 'warning', title: '{{ __('commerce.cart_empty_title') }}', text: '{{ __('commerce.cart_empty_text') }}' });
                    return;
                }

                // Pembayaran harus mencukupi total sebelum transaksi disimpan.
                const currentSubtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
                const currentTotal = Math.max(0, currentSubtotal - (Number(els.discount.value) || 0) + (Number(els.tax.value) || 0));
                if (parseMoney(els.paid.value) < currentTotal) {
                    window.Swal?.fire({ icon: 'warning', title: '{{ __('commerce.payment_short_title') }}', text: '{{ __('commerce.payment_short_text') }}' });
                    return;
                }

                const payload = {
                    items: cart.map((c) => ({ product_id: c.id, qty: c.qty, price: c.price })),
                    customer_id: Number(els.customer.value) || 0,
                    no_resep: (els.noResep?.value || '').trim(),
                    discount: Number(els.discount.value) || 0,
                    tax: Number(els.tax.value) || 0,
                    paid_amount: parseMoney(els.paid.value),
                    payment_channel: els.channel.value,
                };

                // Sertakan cabang bila user (Pemilik/Admin Mitra) memilihnya.
                if (els.cabang) {
                    payload.cabang_id = Number(els.cabang.value) || null;
                }

                els.checkout.disabled = true;
                try {
                    const res = await fetch(CONFIG.checkoutUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CONFIG.csrf,
                        },
                        body: JSON.stringify(payload),
                    });

                    if (!res.ok) {
                        const err = await res.json().catch(() => ({}));
                        throw new Error(err.message || '{{ __('commerce.save_transaction_failed') }}');
                    }

                    const data = await res.json();

                    cart = [];
                    if (window.$ && window.$(els.customer).data('select2')) {
                        window.$(els.customer).val('0').trigger('change');
                    } else {
                        els.customer.value = '0';
                    }
                    els.discount.value = 0;
                    els.tax.value = 0;
                    els.paid.value = '0';
                    if (els.noResep) els.noResep.value = '';
                    renderCart();
                    loadProducts(els.search.value.trim());

                    // Tampilkan modal bukti transaksi (no inventaris + cetak termal + PDF).
                    openReceipt(data.header_id, data.invoice_number);
                } catch (e) {
                    window.Swal?.fire({ icon: 'error', title: '{{ __('commerce.failed') }}', text: e.message });
                } finally {
                    // Perbarui status tombol (mis. nonaktif lagi bila keranjang kosong).
                    computeTotals();
                }
            }

            // ----- Bukti transaksi (modal) -----
            function openReceipt(id, invoice) {
                if (!els.rcModal || !id) return;
                currentInvoice = invoice || '';

                els.rcInvoice.textContent = invoice || '-';
                els.rcPrintArea.innerHTML = '<p class="text-center text-slate-400 py-6 text-sm">{{ __('commerce.loading_receipt') }}</p>';
                els.rcModal.classList.remove('hidden');
                els.rcModal.classList.add('flex');
                if (window.initIcons) window.initIcons(els.rcModal);

                fetch(CONFIG.receiptUrl.replace('__ID__', id), { headers: { 'Accept': 'text/html' } })
                    .then((r) => r.text())
                    .then((html) => {
                        els.rcPrintArea.innerHTML = html;
                    })
                    .catch(() => {
                        els.rcPrintArea.innerHTML = '<p class="text-center text-red-500 py-6 text-sm">{{ __('commerce.receipt_load_failed') }}</p>';
                    });
            }

            function closeReceipt() {
                if (!els.rcModal) return;
                els.rcModal.classList.add('hidden');
                els.rcModal.classList.remove('flex');
            }

            function receiptElement() {
                return els.rcPrintArea.querySelector('.thermal-receipt') || els.rcPrintArea;
            }

            function printReceipt() {
                if (!els.rcPrintArea.innerHTML.trim()) {
                    window.Swal?.fire({ icon: 'warning', title: '{{ __('commerce.receipt_not_ready') }}' });
                    return;
                }
                window.ReceiptActions.printReceipt(receiptElement());
            }

            async function saveReceiptPdf() {
                const el = receiptElement();
                if (!el || !el.innerHTML.trim()) {
                    window.Swal?.fire({ icon: 'warning', title: '{{ __('commerce.receipt_not_ready') }}' });
                    return;
                }

                els.rcPdf.disabled = true;
                try {
                    await window.ReceiptActions.savePdf(el, '{{ __('commerce.pdf_filename') }}-' + (currentInvoice || 'transaksi') + '.pdf');
                } catch (e) {
                    // Fallback: dialog cetak (pilih "Save as PDF").
                    window.ReceiptActions.printReceipt(el);
                } finally {
                    els.rcPdf.disabled = false;
                }
            }

            // ----- Event -----
            let searchTimer = null;
            els.search.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => loadProducts(els.search.value.trim()), 250);
            });

            els.cart.addEventListener('click', (e) => {
                const inc = e.target.closest('[data-inc]');
                const dec = e.target.closest('[data-dec]');
                const del = e.target.closest('[data-del]');
                if (inc) changeQty(Number(inc.dataset.inc), 1);
                else if (dec) changeQty(Number(dec.dataset.dec), -1);
                else if (del) removeItem(Number(del.dataset.del));
            });

            els.discount.addEventListener('input', computeTotals);
            els.tax.addEventListener('input', computeTotals);
            // Jumlah Bayar: sisipkan pemisah ribuan otomatis saat mengetik.
            els.paid.addEventListener('input', () => {
                const raw = els.paid.value;
                const digitsAfterCaret = raw.length - (els.paid.selectionStart ?? raw.length);
                const formatted = formatRibuan(raw);
                els.paid.value = formatted;
                try {
                    const caret = Math.max(0, formatted.length - digitsAfterCaret);
                    els.paid.setSelectionRange(caret, caret);
                } catch (e) { /* abaikan bila bukan tipe input teks */ }
                computeTotals();
            });
            els.clear.addEventListener('click', () => { cart = []; renderCart(); });
            els.checkout.addEventListener('click', checkout);

            // Bukti transaksi: cetak termal / simpan PDF / tutup modal.
            if (els.rcPrint) els.rcPrint.addEventListener('click', printReceipt);
            if (els.rcPdf) els.rcPdf.addEventListener('click', saveReceiptPdf);
            if (els.rcModal) {
                els.rcModal.querySelectorAll('[data-rc-close]').forEach((btn) => btn.addEventListener('click', closeReceipt));
                els.rcModal.addEventListener('click', (e) => { if (e.target === els.rcModal) closeReceipt(); });
            }
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && els.rcModal && !els.rcModal.classList.contains('hidden')) closeReceipt();
            });

            // Muat produk pertama kali.
            loadProducts();
            renderCart();
        })();
    </script>
@endsection
