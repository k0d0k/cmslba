@extends('layouts.admin')

@section('title', 'Kasir')

@section('content')
    <style>
        @media print {
            body * { visibility: hidden !important; }
            #rc-print-area, #rc-print-area * { visibility: visible !important; }
            #rc-print-area { position: absolute; left: 0; top: 0; margin: 0 !important; padding: 0 !important; }
            .no-print { display: none !important; }
        }
    </style>
    <style id="rc-page-style"></style>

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

    {{-- ==================== Modal Bukti Transaksi ==================== --}}
    <div id="rc-modal" class="fixed inset-0 z-[95] hidden items-center justify-center bg-black/60 p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md flex flex-col max-h-[92vh]">
            <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200 no-print">
                <span class="font-semibold flex items-center gap-2"><i data-lucide="receipt-text"></i> Bukti Transaksi</span>
                <button type="button" data-rc-close class="btn btn-sm btn-secondary"><i data-lucide="x"></i></button>
            </div>

            <div class="px-4 py-3 border-b border-slate-100 no-print">
                <div class="text-xs text-slate-500">No. Inventaris</div>
                <div id="rc-invoice" class="font-bold text-lg text-teal-600">-</div>
            </div>

            <div class="flex-1 overflow-auto bg-slate-100 p-3">
                <div id="rc-print-area"></div>
            </div>

            <div class="px-4 py-3 border-t border-slate-200 flex flex-wrap gap-2 justify-end no-print">
                <button type="button" id="rc-print" class="btn btn-primary btn-sm">
                    <i data-lucide="printer"></i> Cetak ke Printer Termal
                </button>
                <button type="button" id="rc-pdf" class="btn btn-secondary btn-sm">
                    <i data-lucide="file-down"></i> Simpan PDF
                </button>
                <button type="button" data-rc-close class="btn btn-secondary btn-sm">
                    <i data-lucide="x"></i> Tutup
                </button>
            </div>
        </div>
    </div>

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
                rcModal: $('rc-modal'),
                rcInvoice: $('rc-invoice'),
                rcPrintArea: $('rc-print-area'),
                rcPrint: $('rc-print'),
                rcPdf: $('rc-pdf'),
                rcPageStyle: $('rc-page-style'),
            };

            let currentInvoice = '';
            let rcWidth = 58;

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

                    // Tampilkan modal bukti transaksi (no inventaris + cetak termal + PDF).
                    openReceipt(data.header_id, data.invoice_number);
                } catch (e) {
                    window.Swal?.fire({ icon: 'error', title: 'Gagal', text: e.message });
                } finally {
                    els.checkout.disabled = false;
                }
            }

            // ----- Bukti transaksi (modal) -----
            function openReceipt(id, invoice) {
                if (!els.rcModal || !id) return;
                currentInvoice = invoice || '';

                els.rcInvoice.textContent = invoice || '-';
                els.rcPrintArea.innerHTML = '<p class="text-center text-slate-400 py-6 text-sm">Memuat bukti transaksi...</p>';
                els.rcModal.classList.remove('hidden');
                els.rcModal.classList.add('flex');
                if (window.initIcons) window.initIcons(els.rcModal);

                fetch(CONFIG.receiptUrl.replace('__ID__', id), { headers: { 'Accept': 'text/html' } })
                    .then((r) => r.text())
                    .then((html) => {
                        els.rcPrintArea.innerHTML = html;
                        const receipt = els.rcPrintArea.querySelector('.thermal-receipt');
                        if (receipt) {
                            const w = parseFloat(getComputedStyle(receipt).getPropertyValue('--rc-width'));
                            if (w) rcWidth = w;
                        }
                        updatePageStyle();
                    })
                    .catch(() => {
                        els.rcPrintArea.innerHTML = '<p class="text-center text-red-500 py-6 text-sm">Gagal memuat bukti transaksi.</p>';
                    });
            }

            function closeReceipt() {
                if (!els.rcModal) return;
                els.rcModal.classList.add('hidden');
                els.rcModal.classList.remove('flex');
            }

            function updatePageStyle() {
                if (!els.rcPageStyle) return;
                const height = Math.max(150, Math.round(rcWidth * 4));
                els.rcPageStyle.textContent =
                    '@media print { @page { size: ' + rcWidth + 'mm ' + height + 'mm; margin: 0; } }';
            }

            function printReceipt() {
                if (!els.rcPrintArea.innerHTML.trim()) {
                    window.Swal?.fire({ icon: 'warning', title: 'Bukti transaksi belum siap' });
                    return;
                }
                updatePageStyle();
                window.print();
            }

            function loadHtml2Pdf() {
                if (window.html2pdf) return Promise.resolve(window.html2pdf);
                return new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js';
                    script.onload = () => resolve(window.html2pdf);
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            }

            async function saveReceiptPdf() {
                const el = els.rcPrintArea.querySelector('.thermal-receipt') || els.rcPrintArea;
                if (!el || !el.innerHTML.trim()) {
                    window.Swal?.fire({ icon: 'warning', title: 'Bukti transaksi belum siap' });
                    return;
                }

                const pxToMm = (px) => px * 0.264583;
                const height = Math.max(120, Math.ceil(pxToMm(el.getBoundingClientRect().height)) + 10);
                const filename = 'Bukti-Transaksi-' + (currentInvoice || 'transaksi') + '.pdf';

                els.rcPdf.disabled = true;
                try {
                    const html2pdf = await loadHtml2Pdf();
                    await html2pdf().set({
                        margin: 0,
                        filename: filename,
                        image: { type: 'jpeg', quality: 0.98 },
                        html2canvas: { scale: 3, backgroundColor: '#ffffff', useCORS: true },
                        jsPDF: { unit: 'mm', format: [rcWidth, height], orientation: 'portrait' },
                    }).from(el).save();
                } catch (e) {
                    // Fallback: dialog cetak (pilih "Save as PDF").
                    updatePageStyle();
                    window.print();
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
            els.paid.addEventListener('input', computeTotals);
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
