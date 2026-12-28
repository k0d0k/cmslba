import './bootstrap';
import $ from 'jquery';
import Sortable from 'sortablejs';
import Swal from 'sweetalert2';
import { createIcons, icons } from 'lucide';
import 'datatables.net-dt/css/dataTables.dataTables.css';
import 'datatables.net-responsive-dt/css/responsive.dataTables.css';
import 'sweetalert2/dist/sweetalert2.min.css';
import 'select2/dist/css/select2.min.css';

// Set jQuery ke window SEBELUM select2 dimuat agar UMD select2 menempel
// pada instance jQuery yang sama dengan $ (penting agar $.fn.select2 tersedia).
window.$ = window.jQuery = $;
window.Sortable = Sortable;
window.Swal = Swal;
// Seluruh koleksi ikon lucide (PascalCase) untuk icon picker.
window.lucideIcons = icons;

// Dynamic import select2 setelah jQuery global tersedia.
const select2Module = await import('select2');
const select2Factory = select2Module.default ?? select2Module;
if (typeof select2Factory === 'function') {
    select2Factory($);
}

/**
 * Ganti elemen <i data-lucide="nama-ikon"> menjadi SVG.
 * Bisa dipanggil ulang setelah konten dinamis dirender.
 */
function initIcons(root = document) {
    createIcons({ icons, attrs: { 'stroke-width': 1.75 }, root });
}

window.initIcons = initIcons;

function initSidebar() {
    const isDesktop = () => window.matchMedia('(min-width: 768px)').matches;
    const closeMobile = () => document.body.classList.remove('sidebar-open');

    // Tombol toggle: kolaps di desktop, buka overlay di mobile.
    document.querySelectorAll('[data-sidebar-toggle]').forEach((el) => {
        el.addEventListener('click', () => {
            if (isDesktop()) {
                document.body.classList.toggle('sidebar-collapsed');
            } else {
                document.body.classList.toggle('sidebar-open');
            }
        });
    });

    // Klik backdrop menutup sidebar mobile.
    document.getElementById('sidebar-backdrop')?.addEventListener('click', closeMobile);

    // Klik link di sidebar menutup overlay mobile.
    document.querySelectorAll('#sidebar a').forEach((link) => {
        link.addEventListener('click', () => {
            if (!isDesktop()) closeMobile();
        });
    });

    // Dropdown generik: tombol `[data-dropdown-toggle]` + panel `[data-dropdown]`.
    // Memakai event delegation agar tetap berfungsi pada konten dinamis
    // (mis. tombol aksi per baris DataTables yang dirender server-side).
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-dropdown-toggle]');
        if (toggle) {
            const target = document.getElementById(toggle.dataset.dropdownToggle);
            document.querySelectorAll('[data-dropdown]').forEach((d) => {
                if (d !== target) d.classList.add('hidden');
            });
            target?.classList.toggle('hidden');
            return;
        }

        // Klik di dalam panel dropdown: jangan tutup (mis. checkbox pemilih kolom).
        if (e.target.closest('[data-dropdown]')) return;

        // Klik di luar dropdown: tutup semua.
        document.querySelectorAll('[data-dropdown]').forEach((d) => d.classList.add('hidden'));
    });
}

/**
 * Grup menu sidebar bersifat collapse per group: setiap judul group dapat
 * dibuka/ditutup sendiri. Group yang memuat menu aktif otomatis terbuka;
 * status buka/tutup lainnya diingat lewat localStorage.
 */
function initSidebarCollapse() {
    const wrap = document.getElementById('sidebar-groups');
    if (!wrap) return;

    const groups = Array.from(wrap.querySelectorAll('[data-sidebar-group]'));
    if (!groups.length) return;

    const storeKey = 'sidebar-groups-open';
    let stored = {};
    try { stored = JSON.parse(localStorage.getItem(storeKey) || '{}') || {}; } catch (e) { stored = {}; }

    const setOpen = (group, isOpen) => {
        const toggle = group.querySelector(':scope > [data-sidebar-group-toggle]');
        group.classList.toggle('is-open', isOpen);
        toggle?.setAttribute('aria-expanded', String(isOpen));
    };

    // Render awal: buka group berisi menu aktif atau yang tersimpan terbuka.
    groups.forEach((group) => {
        const containsActive = !!group.querySelector('.sidebar-link.active');
        setOpen(group, containsActive || stored[group.dataset.sidebarGroup] === true);
    });

    wrap.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-sidebar-group-toggle]');
        if (!toggle || !wrap.contains(toggle)) return;

        const group = toggle.closest('[data-sidebar-group]');
        if (!group) return;

        const isOpen = !group.classList.contains('is-open');
        setOpen(group, isOpen);
        try {
            stored[group.dataset.sidebarGroup] = isOpen;
            localStorage.setItem(storeKey, JSON.stringify(stored));
        } catch (e) { /* abaikan */ }
    });
}

window.initSidebarCollapse = initSidebarCollapse;

function initDeletes() {
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-delete');
        if (!btn) return;

        const result = await window.Swal.fire({
            icon: 'warning',
            title: btn.dataset.title || 'Konfirmasi Hapus',
            text: btn.dataset.confirm || 'Yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: true,
        });
        if (!result.isConfirmed) return;

        try {
            const res = await fetch(btn.dataset.url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
                    'Accept': 'application/json',
                },
            });
            if (res.ok) {
                await window.Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: 'Data berhasil dihapus.',
                    timer: 1400,
                    showConfirmButton: false,
                });
                window.location.reload();
            } else {
                window.Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghapus data.' });
            }
        } catch (err) {
            window.Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menghapus data.' });
        }
    });
}

function initConfirmForms() {
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form.js-confirm');
        if (!form) return;
        // Sudah dikonfirmasi sebelumnya -> lanjutkan submit.
        if (form.dataset.confirmed === '1') return;

        e.preventDefault();
        const result = await window.Swal.fire({
            icon: form.dataset.icon || 'question',
            title: form.dataset.title || 'Konfirmasi',
            text: form.dataset.confirm || 'Yakin ingin melanjutkan?',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmText || 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: form.dataset.danger === '1' ? '#dc2626' : undefined,
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: true,
        });

        if (result.isConfirmed) {
            form.dataset.confirmed = '1';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    });
}

/**
 * Terjemahan kontrol DataTables. Diambil dari `window.LB.dt` yang dikirim
 * layout sesuai locale aktif, dengan fallback agar tetap aman bila kosong.
 */
function dataTablesLanguage() {
    const t = (window.LB && window.LB.dt) || {};

    return {
        search: '',
        searchPlaceholder: t.searchPlaceholder ?? 'Cari...',
        lengthMenu: t.lengthMenu ?? 'Tampilkan _MENU_ data',
        info: t.info ?? 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        infoEmpty: t.infoEmpty ?? 'Tidak ada data',
        infoFiltered: t.infoFiltered ?? '(difilter dari _MAX_ total data)',
        paginate: { previous: t.previous ?? 'Sebelumnya', next: t.next ?? 'Berikutnya' },
        zeroRecords: t.zeroRecords ?? 'Belum ada data',
        emptyTable: t.emptyTable ?? 'Belum ada data',
        processing: t.processing ?? 'Memuat...',
    };
}

/**
 * Tombol "Pilih Kolom" (column visibility) di kanan atas area DataTables.
 * Dibuat generik supaya tersedia otomatis pada semua tabel (.js-datatable).
 * Kolom nomor (#) dan kolom aksi tetap selalu tampil.
 */
function dataTableColumnTitle(dt, table, index, column) {
    const headerSources = [
        dt.column(index).header(),
        dt.table().container().querySelector('.dt-scroll-head thead tr:first-child')?.cells[index],
        table.tHead?.rows?.[0]?.cells[index],
    ];

    for (const source of headerSources) {
        if (!source) continue;
        const clone = source.cloneNode(true);
        clone.querySelectorAll('input, button, .dt-column-order').forEach((element) => element.remove());
        const title = clone.textContent.trim();
        if (title) return title;
    }

    const fallback = String(column.title || column.data || column.name || '')
        .replace(/[_\.]+/g, ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase())
        .trim();
    return fallback || `Kolom ${index}`;
}

function initColumnToggle(dt, table, columns, hiddenColumns = []) {
    if (!columns.length) return;

    const t = (window.LB && window.LB.dt) || {};
    const label = t.columns ?? 'Kolom';
    // Kolom yang disembunyikan default (ditentukan per modul via $hiddenColumns).
    const hidden = new Set(hiddenColumns);
    const items = [];
    for (let i = 1; i <= columns.length; i++) {
        const column = columns[i - 1] || {};
        items.push({
            idx: i,
            title: dataTableColumnTitle(dt, table, i, column),
            hidden: hidden.has(column.name) || hidden.has(column.data),
        });
    }

    const ddId = 'dt-colvis-' + Math.random().toString(36).slice(2, 8);

    const wrap = document.createElement('div');
    wrap.className = 'dt-colvis relative inline-block text-left ml-2';
    wrap.innerHTML = `
        <button type="button" class="btn btn-sm btn-secondary" data-dropdown-toggle="${ddId}" title="${label}">
            <i data-lucide="columns-3"></i><span class="hidden sm:inline">${label}</span>
        </button>
        <div id="${ddId}" data-dropdown class="hidden absolute right-0 mt-1 w-56 card p-2 z-40 max-h-72 overflow-auto text-left">
            <div class="flex items-center justify-between gap-2 px-2 pb-1.5 mb-1 border-b border-slate-100">
                <button type="button" class="js-colvis-all text-xs font-medium text-teal-600 hover:underline">${t.selectAll ?? 'Pilih semua'}</button>
                <button type="button" class="js-colvis-clear text-xs font-medium text-slate-500 hover:underline">${t.clear ?? 'Bersihkan'}</button>
            </div>
            ${items.map((it) => `
                <label class="flex items-center gap-2 px-2 py-1.5 rounded text-sm text-slate-600 hover:bg-slate-100 cursor-pointer">
                    <input type="checkbox" class="form-check js-colvis-toggle" data-col="${it.idx}"${it.hidden ? '' : ' checked'}>
                    <span class="truncate">${it.title}</span>
                </label>`).join('')}
        </div>`;

    // Terapkan kolom yang disembunyikan default: checkbox tidak tercentang harus
    // benar-benar menyembunyikan kolomnya (tanpa memicu request server baru).
    const anyHidden = items.some((it) => it.hidden);
    items.forEach((it) => {
        if (it.hidden) dt.column(it.idx).visible(false, false);
    });
    if (anyHidden) dt.columns.adjust();

    const checkboxes = Array.from(wrap.querySelectorAll('.js-colvis-toggle'));

    const setVisibility = (idx, visible) => {
        dt.column(idx).visible(visible, false);
        dt.columns.adjust();
    };

    const setAll = (visible) => {
        checkboxes.forEach((cb) => {
            cb.checked = visible;
            setVisibility(parseInt(cb.dataset.col, 10), visible);
        });
    };

    checkboxes.forEach((cb) => {
        cb.addEventListener('change', () => {
            setVisibility(parseInt(cb.dataset.col, 10), cb.checked);
        });
    });

    wrap.querySelector('.js-colvis-all')?.addEventListener('click', () => setAll(true));
    wrap.querySelector('.js-colvis-clear')?.addEventListener('click', () => setAll(false));

    // Sisipkan di sebelah kanan kotak pencarian (kanan atas area DataTables).
    const search = dt.table().container().querySelector('.dt-search');
    if (search && search.parentNode) {
        search.parentNode.appendChild(wrap);
    } else {
        dt.table().container().appendChild(wrap);
    }

    if (window.initIcons) window.initIcons(wrap);
}

async function initDataTables() {
    if (!document.querySelector('.js-datatable')) return;
    const { default: DataTable } = await import('datatables.net-dt');

    document.querySelectorAll('.js-datatable').forEach((table) => {
        // Catatan: DataTables v3 menggabungkan seluruh atribut data-* pada elemen
        // tabel ke opsi init-nya. Karena itu atribut konfigurasi kita memakai
        // prefiks "dt-" (data-dt-url / data-dt-columns / data-dt-actions) agar
        // tidak menimpa opsi bawaan seperti "columns".
        const url = table.dataset.dtUrl;
        let columns = [];
        try {
            columns = JSON.parse(table.dataset.dtColumns || '[]');
        } catch (e) {
            columns = [];
        }

        const hasActions = table.dataset.dtActions === '1';

        // Kolom yang disembunyikan default (per modul), dipisah koma atau JSON.
        let hiddenColumns = [];
        try {
            hiddenColumns = JSON.parse(table.dataset.dtHiddenColumns || '[]');
        } catch (e) {
            hiddenColumns = String(table.dataset.dtHiddenColumns || '')
                .split(',')
                .map((name) => name.trim())
                .filter(Boolean);
        }

        const cols = [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, width: '40px' },
            ...columns,
        ];
        if (hasActions) {
            cols.push({ data: 'actions', name: 'actions', orderable: false, searchable: false });
        }

        const dt = new DataTable(table, {
            processing: true,
            serverSide: true,
            autoWidth: false,
            // Tabel responsif dengan geser horizontal (bukan kolom yang dilipat),
            // sehingga kolom yang melebihi layar bisa digeser ke kiri/kanan.
            scrollX: true,
            ajax: url,
            columns: cols,
            order: [],
            pageLength: 10,
            // Rekonversi ikon lucide pada sel aksi setiap tabel selesai digambar.
            drawCallback: () => { if (window.initIcons) window.initIcons(table); },
            pagingType: 'simple_numbers',
            layout: {
                topStart: 'pageLength',
                topEnd: 'search',
                bottomStart: 'info',
                bottomEnd: 'paging',
            },
            language: dataTablesLanguage(),
        });

        // Tombol pemilih kolom di kanan atas (semua menu yang memakai DataTables).
        initColumnToggle(dt, table, columns, hiddenColumns);
    });
}

function initMenuSortable() {
    const el = document.getElementById('menu-tree');
    if (!el || !window.Sortable) return;

    const serialize = () => {
        const read = (list) => Array.from(list.children).map((li) => {
            const childList = li.querySelector(':scope > .submenu');
            return {
                id: li.dataset.id,
                children: childList ? read(childList) : [],
            };
        });
        return read(el);
    };

    const save = () => {
        fetch(el.dataset.reorderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
            },
            body: JSON.stringify({ tree: serialize() }),
        });
    };

    const make = (node) => window.Sortable.create(node, {
        group: 'menu',
        handle: '.drag-handle',
        animation: 150,
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onEnd: () => {
            node.querySelectorAll(':scope > li > .submenu').forEach((sub) => make(sub));
            save();
        },
    });

    make(el);
    el.querySelectorAll('.submenu').forEach((sub) => make(sub));
}

function initSelect2(root = document) {
    if (!window.$ || typeof window.$.fn?.select2 !== 'function') return;
    root.querySelectorAll('select.js-select2').forEach((el) => {
        const $el = window.$(el);
        if ($el.data('select2')) return; // sudah di-init
        $el.select2({
            width: '100%',
            placeholder: el.dataset.placeholder || 'Pilih...',
            allowClear: el.dataset.allowClear === '1',
            language: {
                noResults: () => 'Tidak ada data yang cocok',
                searching: () => 'Mencari...',
                inputTooShort: () => 'Ketik untuk mencari',
            },
        });

        // Jika select berada dalam form dengan data-submit-on-change, otomatis
        // submit form saat pilihan berubah (mis. picker mitra → ?mitra=slug).
        const form = el.closest('form');
        if (form && form.dataset.submitOnChange === '1') {
            $el.on('change', function () {
                form.requestSubmit();
            });
        }
    });
}

window.initSelect2 = initSelect2;

/**
 * Select yang opsinya bergantung pada select lain (mis. Agenda mengikuti Cabang).
 * Markup: `select[data-depends-on="branch_id"]` dengan tiap `<option data-depends="...">`
 * bernilai sama dengan value select pengendali. Opsi yang tidak cocok disembunyikan.
 */
function initDependentSelects(root = document) {
    root.querySelectorAll('select[data-depends-on]').forEach((select) => {
        const form = select.closest('form');
        if (!form) return;
        const controller = form.querySelector(`[name="${select.dataset.dependsOn}"]`);
        if (!controller) return;

        // Simpan seluruh opsi (kecuali opsi kosong) sebagai sumber acuan.
        const allOptions = Array.from(select.options).filter((opt) => opt.value);

        const apply = () => {
            const value = String(controller.value || '');
            const previous = select.value;
            // Bangun ulang daftar opsi agar benar-benar hanya menampilkan yang cocok.
            select.innerHTML = '';
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = '-';
            select.appendChild(empty);
            allOptions.forEach((opt) => {
                const key = String(opt.dataset.depends ?? '');
                if (value === '' || key === value) {
                    select.appendChild(opt);
                }
            });
            select.value = Array.from(select.options).some((o) => o.value === previous) ? previous : '';
            if (window.$ && window.$(select).data('select2')) {
                window.$(select).val(select.value).trigger('change.select2');
            }
        };

        controller.addEventListener('change', apply);
        apply();
    });
}

window.initDependentSelects = initDependentSelects;

/**
 * Modal preview gambar. Elemen pemicu cukup beri class `js-image-preview`
 * dan atribut `data-full-src` (URL gambar ukuran penuh). Bila tidak ada,
 * fallback ke `src` gambar pertama di dalam elemen tersebut.
 */
function initImagePreview() {
    const modal = document.getElementById('image-preview-modal');
    const img = document.getElementById('image-preview-img');
    const closeBtn = document.getElementById('image-preview-close');
    if (!modal || !img) return;

    const open = (src) => {
        if (!src) return;
        img.src = src;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };
    const close = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        img.src = '';
    };

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.js-image-preview');
        if (trigger) {
            e.preventDefault();
            const src = trigger.dataset.fullSrc || trigger.querySelector('img')?.src || trigger.src;
            open(src);
            return;
        }
        // Klik tombol tutup atau backdrop (bukan area gambar) -> tutup.
        if (e.target === closeBtn || closeBtn?.contains(e.target)) {
            close();
        } else if (e.target === modal) {
            close();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });
}

window.initImagePreview = initImagePreview;

/**
 * Pratinjau berkas gambar pada input file (mis. field `image` pada form CRUD).
 * Saat berkas dipilih, tampilkan gambar kecil berkas tersebut; klik gambar
 * membuka modal preview (memakai kelas `js-image-preview` yang sudah ada).
 */
function initFileImagePreview() {
    document.querySelectorAll('input[type="file"]').forEach((input) => {
        const accept = input.getAttribute('accept') || '';
        if (!accept.includes('image')) return;
        if (input.dataset.imagePreviewBound === '1') return;
        input.dataset.imagePreviewBound = '1';

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;

            const url = URL.createObjectURL(file);
            const container = input.parentElement;
            if (!container) return;

            let btn = container.querySelector('.js-image-preview');
            let img = btn ? btn.querySelector('img') : null;
            if (!btn || !img) {
                btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'js-image-preview inline-block mb-2';
                img = document.createElement('img');
                img.alt = '';
                img.className = 'w-20 h-20 rounded-lg object-cover border border-slate-200 cursor-pointer hover:opacity-80';
                btn.appendChild(img);
                container.insertBefore(btn, input);
            }

            btn.dataset.fullSrc = url;
            img.src = url;
        });
    });
}

window.initFileImagePreview = initFileImagePreview;

function initAppointmentStatusModal() {
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-modal-target="appointment-status-modal"]');
        if (!trigger) return;

        const modal = document.getElementById('appointment-status-modal');
        const form = modal?.querySelector('[data-appointment-status-form]');
        if (!modal || !form) return;

        form.action = trigger.dataset.statusUrl;
        form.elements.status_id.value = trigger.dataset.statusId;
        form.elements.note.value = '';

        modal.querySelectorAll('[data-appointment-status-detail]').forEach((element) => {
            const key = element.dataset.appointmentStatusDetail;
            element.textContent = trigger.getAttribute(`data-${key}`) || '-';
        });
    });
}

/**
 * Modal konfirmasi status resep (tombol Sudah Siap / Diserahkan / Dibatalkan
 * pada admin/resep). Mengisi aksi form (status via query string), menampilkan
 * status yang dipilih, serta nilai awal pengguna & tanggal dari data baris.
 */
function initResepStatusModal() {
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('.js-resep-status');
        if (!trigger) return;

        const modal = document.getElementById('resep-status-modal');
        const form = modal?.querySelector('[data-resep-status-form]');
        if (!modal || !form) return;

        // Status dibawa pada query string action (mis. .../status?status=ready)
        // sehingga tidak bergantung pada input tersembunyi yang bisa kosong.
        form.action = trigger.dataset.statusUrl || '#';

        const label = trigger.dataset.statusLabel || '-';
        const status = trigger.dataset.status || '';

        // Tampilkan status yang akan diterapkan (sesuai tombol yang diklik).
        const statusField = modal.querySelector('[data-resep-status-field]');
        if (statusField) statusField.value = label;

        const titleLabel = modal.querySelector('[data-resep-status-label]');
        if (titleLabel) titleLabel.textContent = label;

        // Info pasien & kunjungan dari data baris (JSON pada elemen pembungkus).
        const infoWrapper = trigger.closest('[data-resep-info-json]');
        if (infoWrapper) {
            let info = {};
            try { info = JSON.parse(infoWrapper.dataset.resepInfoJson || '{}') || {}; } catch (e) { info = {}; }
            modal.querySelectorAll('[data-resep-info]').forEach((el) => {
                el.textContent = info[el.dataset.resepInfo] || '-';
            });
        }

        // Hanya tampilkan grup field yang relevan dengan status.
        // "Sudah Siap" (ready) -> signed_by/signed_date.
        const signedFields = modal.querySelector('[data-resep-signed-fields]');
        if (signedFields) signedFields.classList.toggle('hidden', status !== 'ready');

        // "Diserahkan" (dispensed) -> dispensing_by/dispensing_date.
        const dispensingFields = modal.querySelector('[data-resep-dispensing-fields]');
        if (dispensingFields) dispensingFields.classList.toggle('hidden', status !== 'dispensed');

        // Catatan hanya relevan untuk "Diserahkan" & "Dibatalkan".
        const noteFields = modal.querySelector('[data-resep-note-fields]');
        if (noteFields) noteFields.classList.toggle('hidden', status !== 'dispensed' && status !== 'cancelled');
        const noteInput = modal.querySelector('#resep-status-note');
        if (noteInput) noteInput.value = '';

        // Isi nama pengguna (readonly) & tanggal dari data baris bila tersedia;
        // bila kosong, nilai default (user login & waktu sekarang) dipertahankan.
        const setValue = (selector, value) => {
            const el = modal.querySelector(selector);
            if (el && value) el.value = value;
        };
        setValue('#resep-signed-by', trigger.dataset.signedBy);
        setValue('#resep-signed-date', trigger.dataset.signedDate);
        setValue('#resep-dispensing-by', trigger.dataset.dispensingBy);
        setValue('#resep-dispensing-date', trigger.dataset.dispensingDate);
    });
}

window.initResepStatusModal = initResepStatusModal;

/**
 * Modal riwayat status resep (tombol "Riwayat" pada admin/resep). Mengambil
 * HTML riwayat dari endpoint data-history-url lalu menampilkannya di modal.
 */
function initResepHistoryModal() {
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('.js-resep-history');
        if (!trigger) return;

        const modal = document.getElementById('resep-history-modal');
        const body = modal?.querySelector('[data-resep-history-body]');
        if (!modal || !body) return;

        // Info pasien & kunjungan dari data baris (JSON pada elemen pembungkus).
        const infoWrapper = trigger.closest('[data-resep-info-json]');
        if (infoWrapper) {
            let info = {};
            try { info = JSON.parse(infoWrapper.dataset.resepInfoJson || '{}') || {}; } catch (e) { info = {}; }
            modal.querySelectorAll('[data-resep-info]').forEach((el) => {
                el.textContent = info[el.dataset.resepInfo] || '-';
            });
        }

        body.innerHTML = '';
        fetch(trigger.dataset.historyUrl, { headers: { Accept: 'application/json' } })
            .then((res) => res.json())
            .then((data) => {
                body.innerHTML = data.html || '';
                if (window.initIcons) window.initIcons(body);
            })
            .catch(() => { body.innerHTML = ''; });
    });
}

window.initResepHistoryModal = initResepHistoryModal;

/**
 * Modal generic (bukan image preview).
 *   - Pemicu: elemen dengan atribut `data-modal-target="<id-modal>"`
 *   - Penutup: elemen dengan `data-modal-close` (di dalam modal)
 *   - Modal terbuka = class `open` pada elemen dengan atribut `data-modal`
 */
function initModal() {
    document.addEventListener('click', (e) => {
        const openTrigger = e.target.closest('[data-modal-target]');
        if (openTrigger) {
            e.preventDefault();
            const id = openTrigger.dataset.modalTarget;
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('open');
            return;
        }

        const closeTrigger = e.target.closest('[data-modal-close]');
        if (closeTrigger) {
            e.preventDefault();
            closeTrigger.closest('[data-modal]')?.classList.remove('open');
            return;
        }

        // Klik backdrop (overlay) -> tutup.
        if (e.target.matches('[data-modal]')) {
            e.target.classList.remove('open');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-modal].open').forEach((m) => m.classList.remove('open'));
        }
    });
}

window.initModal = initModal;

/**
 * Icon picker: memilih ikon lewat grid + pencarian, tanpa perlu mengetik nama
 * ikon. Markup memakai partial `layouts.partials.icon-picker`:
 *   - `[data-icon-picker]`            : pembungkus (position: relative)
 *   - `[data-icon-picker-input]`      : input hidden yang nilainya dikirim form
 *   - `[data-icon-picker-toggle]`     : tombol pemicu
 *   - `[data-icon-picker-panel]`      : panel dropdown
 *   - `[data-icon-picker-search]`     : input pencarian
 *   - `[data-icon-picker-grid]`       : wadah grid ikon
 */
function initIconPickers(root = document) {
    const all = window.lucideIcons || {};

    const toPascal = (s) => s.split('-').map((w) => (w ? w.charAt(0).toUpperCase() + w.slice(1) : w)).join('');
    const toKebab = (s) => s
        .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
        .replace(/([A-Z]+)([A-Z][a-z])/g, '$1-$2')
        .toLowerCase();

    // Hanya ikon yang namanya bisa di-resolve balik oleh createIcons().
    const names = Object.keys(all)
        .map((name) => toKebab(name))
        .filter((kebab) => all[toPascal(kebab)])
        .sort();

    root.querySelectorAll('[data-icon-picker]').forEach((picker) => {
        if (picker.dataset.init === '1') return;
        picker.dataset.init = '1';

        const input = picker.querySelector('[data-icon-picker-input]');
        const toggle = picker.querySelector('[data-icon-picker-toggle]');
        const panel = picker.querySelector('[data-icon-picker-panel]');
        const search = picker.querySelector('[data-icon-picker-search]');
        const grid = picker.querySelector('[data-icon-picker-grid]');
        const label = picker.querySelector('[data-icon-picker-label]');
        const preview = picker.querySelector('[data-icon-picker-preview]');

        let rendered = false;

        const markSelected = () => {
            grid.querySelectorAll('.icon-picker-item').forEach((item) => {
                item.classList.toggle('is-selected', item.dataset.iconName === input.value);
            });
        };

        const render = () => {
            if (rendered) return;
            rendered = true;
            const frag = document.createDocumentFragment();
            names.forEach((name) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'icon-picker-item';
                btn.dataset.iconName = name;
                btn.title = name;
                btn.innerHTML = '<i data-lucide="' + name + '"></i>';
                frag.appendChild(btn);
            });
            grid.appendChild(frag);
            if (window.initIcons) window.initIcons(grid);
            markSelected();
        };

        const filter = () => {
            const q = search.value.trim().toLowerCase();
            let visible = 0;
            grid.querySelectorAll('.icon-picker-item').forEach((item) => {
                const match = !q || item.dataset.iconName.includes(q);
                item.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            let empty = grid.querySelector('.icon-picker-empty');
            if (!visible) {
                if (!empty) {
                    empty = document.createElement('div');
                    empty.className = 'icon-picker-empty';
                    empty.textContent = search.dataset.emptyText || 'Ikon tidak ditemukan';
                    grid.appendChild(empty);
                }
                empty.style.display = '';
            } else if (empty) {
                empty.style.display = 'none';
            }
        };

        const close = () => panel.classList.add('hidden');
        const open = () => {
            render();
            panel.classList.remove('hidden');
            search.value = '';
            filter();
            search.focus();
        };

        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            panel.classList.contains('hidden') ? open() : close();
        });

        search.addEventListener('input', filter);

        grid.addEventListener('click', (e) => {
            const item = e.target.closest('.icon-picker-item');
            if (!item) return;
            input.value = item.dataset.iconName;
            if (label) label.textContent = item.dataset.iconName;
            if (preview) {
                preview.innerHTML = '<i data-lucide="' + item.dataset.iconName + '"></i>';
                if (window.initIcons) window.initIcons(preview);
            }
            markSelected();
            close();
        });

        document.addEventListener('click', (e) => {
            if (!picker.contains(e.target)) close();
        });
    });
}

window.initIconPickers = initIconPickers;

/**
 * Komponen Visual WYSIWYG (TinyMCE) untuk textarea bertanda `.js-richtext`
 * (mis. field "Teks Laporan" pada Template Resep dan field "Jawaban" pada
 * Product Knowledge). Skrip TinyMCE dimuat dari CDN secara lazy — hanya saat
 * halaman memang memiliki editor — agar tidak membebani halaman lain. Bila CDN
 * gagal dimuat, otomatis memakai editor bawaan (lihat buildRichTextEditor).
 * Sebelum form dikirim, isi editor disinkronkan kembali ke textarea sehingga
 * nilainya ikut ter-submit.
 */
function initRichText() {
    const textareas = document.querySelectorAll('textarea.js-richtext');
    if (!textareas.length || window.__richTextBooted) return;
    window.__richTextBooted = true;

    // Cadangan: editor bawaan bila TinyMCE (CDN) tidak tersedia.
    const bootFallback = () => {
        if (window.__richTextFallbackBooted) return;
        window.__richTextFallbackBooted = true;
        textareas.forEach((textarea) => buildRichTextEditor(textarea));
    };

    const initEditors = () => {
        if (window.__richTextFallbackBooted) return;
        if (!window.tinymce) { bootFallback(); return; }
        window.tinymce.init({
            selector: 'textarea.js-richtext',
            license_key: 'gpl',
            height: 420,
            menubar: 'edit insert format table view',
            plugins: 'lists link image media table code fullscreen preview wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | '
                + 'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | '
                + 'link image media table | code fullscreen preview',
            branding: false,
            promotion: false,
            convert_urls: false,
            content_style: 'body { font-family: inherit; font-size: 14px; }',
            setup: (editor) => {
                editor.on('change keyup', () => editor.save());
            },
        });
    };

    if (window.tinymce) {
        initEditors();
        return;
    }

    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js';
    script.referrerPolicy = 'origin';
    script.onload = initEditors;
    script.onerror = bootFallback;
    document.head.appendChild(script);

    // Bila CDN tidak merespons dalam waktu wajar, aktifkan editor bawaan.
    window.setTimeout(() => { if (!window.tinymce) bootFallback(); }, 4000);
}

window.initRichText = initRichText;

/** Editor teks kaya bawaan (cadangan bila TinyMCE tidak dapat dimuat). */
function buildRichTextEditor(textarea) {
    if (textarea.dataset.richtextReady) return;
    textarea.dataset.richtextReady = '1';

    const wrapper = document.createElement('div');
    wrapper.className = 'richtext';

    const toolbar = document.createElement('div');
    toolbar.className = 'richtext-toolbar';

    const buttons = [
        { cmd: 'undo', label: 'undo', title: 'Batalkan' },
        { cmd: 'redo', label: 'redo', title: 'Ulangi' },
        { sep: true },
        { cmd: 'bold', label: 'B', title: 'Tebal', style: 'font-weight:700' },
        { cmd: 'italic', label: 'I', title: 'Miring', style: 'font-style:italic' },
        { cmd: 'underline', label: 'U', title: 'Garis bawah', style: 'text-decoration:underline' },
        { cmd: 'strikeThrough', label: 'S', title: 'Coret', style: 'text-decoration:line-through' },
        { sep: true },
        { cmd: 'formatBlock', value: 'h2', label: 'H2', title: 'Judul 2' },
        { cmd: 'formatBlock', value: 'h3', label: 'H3', title: 'Judul 3' },
        { cmd: 'formatBlock', value: 'p', label: 'Paragraf', title: 'Paragraf' },
        { cmd: 'formatBlock', value: 'blockquote', label: 'Kutipan', title: 'Kutipan' },
        { sep: true },
        { cmd: 'insertUnorderedList', label: '\u2022', title: 'Daftar butir' },
        { cmd: 'insertOrderedList', label: '1.', title: 'Daftar bernomor' },
        { sep: true },
        { cmd: 'createLink', label: 'Tautan', title: 'Sisipkan tautan' },
        { cmd: 'unlink', label: 'Putus', title: 'Hapus tautan' },
        { sep: true },
        { cmd: 'removeFormat', label: 'Bersih', title: 'Hapus format' },
    ];

    buttons.forEach((b) => {
        if (b.sep) {
            const sep = document.createElement('span');
            sep.className = 'richtext-sep';
            toolbar.appendChild(sep);
            return;
        }

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.dataset.cmd = b.cmd;
        if (b.value) btn.dataset.value = b.value;
        btn.title = b.title;
        btn.textContent = b.label;
        if (b.style) btn.setAttribute('style', b.style);
        toolbar.appendChild(btn);
    });

    const area = document.createElement('div');
    area.className = 'richtext-area';
    area.setAttribute('contenteditable', 'true');
    area.innerHTML = textarea.value || '';

    const sync = () => { textarea.value = area.innerHTML; };

    // Pertahankan seleksi di dalam area saat tombol toolbar ditekan.
    toolbar.addEventListener('mousedown', (e) => {
        if (e.target.closest('button[data-cmd]')) e.preventDefault();
    });

    toolbar.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-cmd]');
        if (!btn) return;

        const cmd = btn.dataset.cmd;
        const value = btn.dataset.value;

        area.focus();

        if (cmd === 'createLink') {
            const url = window.prompt('URL', 'https://');
            if (url) document.execCommand('createLink', false, url);
        } else if (cmd === 'removeFormat') {
            document.execCommand('removeFormat');
            document.execCommand('formatBlock', false, 'p');
        } else if (cmd === 'formatBlock') {
            document.execCommand('formatBlock', false, '<' + value + '>');
        } else {
            document.execCommand(cmd, false, value || null);
        }

        sync();
    });

    area.addEventListener('input', sync);
    area.addEventListener('blur', sync);

    const form = textarea.closest('form');
    if (form) form.addEventListener('submit', sync);

    textarea.style.display = 'none';
    textarea.parentNode.insertBefore(wrapper, textarea);
    wrapper.appendChild(toolbar);
    wrapper.appendChild(area);
}

/**
 * Editor website/frontpage: tab bahasa + baris berulang (layanan/fitur/FAQ/media).
 * Baris baru dikloning dari <template data-row-template> dengan placeholder
 * `__INDEX__` diganti nilai unik.
 */
function initWebsiteBuilder() {
    const form = document.getElementById('wt-form');
    if (!form) return;

    // Tab bahasa.
    form.querySelectorAll('[data-wt-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.wtTab;
            form.querySelectorAll('[data-wt-tab]').forEach((b) => b.classList.toggle('active', b === btn));
            form.querySelectorAll('[data-wt-panel]').forEach((p) => p.classList.toggle('active', p.dataset.wtPanel === code));
        });
    });

    // Tambah baris.
    form.querySelectorAll('[data-repeat-add]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const container = document.getElementById(btn.dataset.repeatAdd);
            const tpl = container?.querySelector('template[data-row-template]');
            const rows = container?.querySelector('[data-repeat-rows]');
            if (!tpl || !rows) return;

            const idx = 'r' + Date.now() + Math.floor(Math.random() * 1000);
            const wrap = document.createElement('div');
            wrap.innerHTML = tpl.innerHTML.replace(/__INDEX__/g, idx).trim();
            rows.appendChild(wrap.firstElementChild);
            if (window.initIcons) window.initIcons(rows);
        });
    });

    // Hapus baris (delegasi).
    form.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-repeat-remove]');
        if (btn) {
            btn.closest('[data-repeat-row]')?.remove();
        }
    });
}

function initAppointmentDatePickers() {
    if (!('showPicker' in HTMLInputElement.prototype)) return;

    document.documentElement.classList.add('supports-native-date-picker');
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-date-picker]');
        if (!trigger) return;

        const input = trigger.parentElement?.querySelector('input[type="date"], input[type="datetime-local"]');
        if (!input) return;

        try {
            input.showPicker();
        } catch {
            input.focus();
            input.click();
        }
    });
}

window.initWebsiteBuilder = initWebsiteBuilder;

function initPasswordToggles() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-password-toggle]');
        if (!button) return;

        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(reveal));
        button.setAttribute('aria-label', reveal ? button.dataset.hideLabel : button.dataset.showLabel);
        const label = button.querySelector('[data-password-toggle-label]');
        if (label) label.textContent = reveal ? button.dataset.hideLabel : button.dataset.showLabel;
        const icon = button.querySelector('[data-password-toggle-icon]');
        if (icon) {
            icon.innerHTML = `<i data-lucide="${reveal ? 'eye-off' : 'eye'}"></i>`;
            window.initIcons?.(icon);
        }
    });
}

/**
 * Efek suara "cling" singkat (mirip bel) memakai Web Audio API.
 * Dipakai antara lain saat menambahkan produk ke daftar belanjaan pada
 * Kasir/POS. AudioContext dibuat lazily agar patuh pada kebijakan autoplay
 * browser (dipicu oleh interaksi pengguna).
 */
let clingCtx = null;
function playCling() {
    try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;

        clingCtx = clingCtx || new Ctx();
        if (clingCtx.state === 'suspended') clingCtx.resume();

        const now = clingCtx.currentTime;
        // Dua nada tinggi berurutan memberi nuansa "cling".
        [1568, 2093].forEach((freq, index) => {
            const start = now + index * 0.06;
            const osc = clingCtx.createOscillator();
            const gain = clingCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, start);
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(0.25, start + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.35);
            osc.connect(gain).connect(clingCtx.destination);
            osc.start(start);
            osc.stop(start + 0.4);
        });
    } catch (e) {
        /* abaikan bila audio tidak tersedia */
    }
}

window.playCling = playCling;

// Jalankan inisialisasi. Karena select2 dimuat via dynamic import (await),
// module ini selesai setelah DOM siap; jadi jalankan langsung bila document
// sudah loaded, selain itu tunggu DOMContentLoaded. Tambah fallback window.load
// dan retry agar select2 tetap ter-init walau timing load bervariasi.
function boot() {
    initIcons();
    initSidebar();
    initSidebarCollapse();
    initDeletes();
    initConfirmForms();
    initDataTables();
    initMenuSortable();
    initSelect2();
    initDependentSelects();
    initImagePreview();
    initFileImagePreview();
    initAppointmentStatusModal();
    initResepStatusModal();
    initResepHistoryModal();
    initModal();
    initPasswordToggles();
    initIconPickers();
    initRichText();
    initAppointmentDatePickers();
    initWebsiteBuilder();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
window.addEventListener('load', () => initSelect2());
// Retry select2 beberapa kali untuk berjaga-jaga.
let retries = 0;
const retrySelect2 = () => {
    initSelect2();
    if (retries++ < 5) setTimeout(retrySelect2, 400);
};
setTimeout(retrySelect2, 300);
