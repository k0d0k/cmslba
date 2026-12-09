@extends('layouts.admin')

@section('title', 'Kasir')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-4">

        {{-- ==================== Katalog Produk ==================== --}}
        <div class="card flex flex-col min-h-[70vh]">
            <div class="card-header flex items-center gap-2">
                <i data-lucide="search"></i>
                <input type="search" id="pos-search" class="form-control" autocomplete="off"
                       placeholder="Cari produk / scan barcode...">
            </div>
            <div class="card-body overflow-auto">
                <div id="pos-products" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3"></div>
                <p id="pos-products-empty" class="hidden text-center text-slate-400 py-10">Produk tidak ditemukan.</p>
            </div>
        </div>

        {{-- ==================== Keranjang ==================== --}}
        <div class="card flex flex-col min-h-[70vh]">
            <div class="card-header flex items-center justify-between">
                <span class="flex items-center gap-2"><i data-lucide="shopping-cart"></i> Keranjang</span>
                <button type="button" id="pos-clear" class="btn btn-sm btn-secondary">
                    <i data-lucide="trash-2"></i> Kosongkan
                </button>
            </div>

            <div id="pos-cart" class="card-body flex-1 overflow-auto space-y-2"></div>

            <div class="border-t border-slate-200 p-4 space-y-3">
                <div>
                    <label class="form-label">Pelanggan</label>
                    <select id="pos-customer" class="form-control js-select2" data-placeholder="Cari pelanggan...">
                        <option value="0">Umum</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">
                                {{ $customer->name }}@if($customer->phone) — {{ $customer->phone }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Subtotal</span>
                    <span id="pos-subtotal" class="font-semibold">Rp 0</span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="form-label">Diskon</label>
                        <input type="number" min="0" step="1" id="pos-discount" class="form-control" value="0">
                    </div>
                    <div>
                        <label class="form-label">Pajak</label>
                        <input type="number" min="0" step="1" id="pos-tax" class="form-control" value="0">
                    </div>
                </div>

                <div class="flex items-center justify-between text-base">
                    <span class="font-semibold text-slate-700">Total</span>
                    <span id="pos-total" class="font-bold text-teal-600 text-lg">Rp 0</span>
                </div>

                <div>
                    <label class="form-label">Metode Bayar</label>
                    <select id="pos-channel" class="form-control">
                        <option value="cash">Tunai</option>
                        <option value="transfer">Transfer</option>
                        <option value="qr">QRIS</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">Jumlah Bayar</label>
                    <input type="number" min="0" step="1" id="pos-paid" class="form-control" value="0">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Kembalian</span>
                    <span id="pos-change" class="font-semibold">Rp 0</span>
                </div>

                <button type="button" id="pos-checkout" class="btn btn-success w-full justify-center !py-3"
                        @disabled(!$canCheckout)>
                    <i data-lucide="check-circle"></i> Bayar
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

    <script>
        (function () {
            const CONFIG = {
                productsUrl: @json(route('admin.pos.products')),
                checkoutUrl: @json(route('admin.pos.checkout')),
                csrf: document.querySelector('meta[name=csrf-token]')?.content,
                canCheckout: @json((bool) $canCheckout),
            };

            const rupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(n) || 0);
            const $ = (id) => document.getElementById(id);

            let cart = []; // { id, name, price, qty, stock }
            let toastTimer = null;

            const els = {
                products: $('pos-products'),
                empty: $('pos-products-empty'),
                search: $('pos-search'),
                cart: $('pos-cart'),
                customer: $('pos-customer'),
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
            };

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
                toast(product.name + ' ditambahkan');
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
                    els.cart.innerHTML = '<p class="text-center text-slate-400 py-10 text-sm">Keranjang masih kosong.</p>';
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
                const paid = Number(els.paid.value) || 0;

                els.subtotal.textContent = rupiah(subtotal);
                els.total.textContent = rupiah(total);
                els.change.textContent = rupiah(Math.max(0, paid - total));
            }

            async function checkout() {
                if (!CONFIG.canCheckout) return;
                if (!cart.length) {
                    window.Swal?.fire({ icon: 'warning', title: 'Keranjang kosong', text: 'Tambahkan produk terlebih dahulu.' });
                    return;
                }

                const payload = {
                    items: cart.map((c) => ({ product_id: c.id, qty: c.qty, price: c.price })),
                    customer_id: Number(els.customer.value) || 0,
                    discount: Number(els.discount.value) || 0,
                    tax: Number(els.tax.value) || 0,
                    paid_amount: Number(els.paid.value) || 0,
                    payment_channel: els.channel.value,
                };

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
                        throw new Error(err.message || 'Gagal menyimpan transaksi.');
                    }

                    const data = await res.json();
                    await window.Swal?.fire({
                        icon: 'success',
                        title: 'Pembayaran berhasil',
                        html: 'Invoice <b>' + escapeHtml(data.invoice_number) + '</b><br>Total ' + rupiah(data.grand_total),
                        timer: 2000,
                        showConfirmButton: false,
                    });

                    cart = [];
                    if (window.$ && window.$(els.customer).data('select2')) {
                        window.$(els.customer).val('0').trigger('change');
                    } else {
                        els.customer.value = '0';
                    }
                    els.discount.value = 0;
                    els.tax.value = 0;
                    els.paid.value = 0;
                    renderCart();
                    loadProducts(els.search.value.trim());
                } catch (e) {
                    window.Swal?.fire({ icon: 'error', title: 'Gagal', text: e.message });
                } finally {
                    els.checkout.disabled = false;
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
            els.paid.addEventListener('input', computeTotals);
            els.clear.addEventListener('click', () => { cart = []; renderCart(); });
            els.checkout.addEventListener('click', checkout);

            // Muat produk pertama kali.
            loadProducts();
            renderCart();
        })();
    </script>
@endsection
