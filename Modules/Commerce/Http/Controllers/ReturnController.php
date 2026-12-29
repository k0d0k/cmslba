<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Cabang\Models\Cabang;
use Modules\Commerce\Models\CommerceReturn;
use Modules\Commerce\Models\CommerceReturnHeader;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\Supplier;
use Modules\Commerce\Services\InventoryService;
use Modules\Pelanggan\Models\Pelanggan;

/**
 * CRUD Retur barang (ecommerce_return_header) pada database mitra.
 *
 * Layout & alur mengikuti modul Pembelian (admin.buyings). Perhitungan:
 *  - Total tiap baris  = qty × harga satuan − diskon baris
 *  - Sub Total header  = Σ Total Harga seluruh baris
 *  - Total (grand)     = Sub Total − Diskon + PPN + Biaya Kirim
 *
 * Tiap baris retur mengurangi stok (FIFO) dan mencatat mutasi `out` pada
 * ecommerce_stock_movements (lihat InventoryService::syncReturn()).
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class ReturnController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = CommerceReturnHeader::class;
    protected string $view = 'admin.crud';
    protected string $formView = 'commerce::return_form';
    protected string $routeName = 'admin.returns';
    protected string $menuKey = 'returns';
    protected bool $hasCabang = false;

    /** Tabel retur dapat difilter per cabang. */
    protected bool $filterByCabang = true;

    /** Kolom rincian barang (ecommerce_return) yang ikut ditampilkan di form. */
    private const ITEM_FIELDS = ['product_id', 'notes', 'price', 'qty', 'discount'];

    protected function title(): string
    {
        return __('commerce.returns');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'invoice_number', 'type' => 'string', 'label' => __('commerce.invoice_number'), 'nullable' => false, 'unique' => true],
            ['name' => 'customer_id', 'type' => 'relation', 'label' => __('commerce.customer'), 'nullable' => true,
                'relation' => ['model' => Pelanggan::class, 'label' => 'name']],
            ['name' => 'supplier_id', 'type' => 'relation', 'label' => __('commerce.supplier'), 'nullable' => true,
                'relation' => ['model' => Supplier::class, 'label' => 'name']],
            ['name' => 'cabang_id', 'type' => 'relation', 'label' => __('commerce.branch'), 'nullable' => true,
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'transaction_date', 'type' => 'date', 'label' => __('commerce.transaction_date'), 'nullable' => false],
            ['name' => 'due_date', 'type' => 'date', 'label' => __('commerce.due_date'), 'nullable' => true],
            ['name' => 'subtotal', 'type' => 'decimal', 'label' => __('commerce.subtotal'), 'nullable' => false, 'default' => 0],
            ['name' => 'discount', 'type' => 'decimal', 'label' => __('commerce.discount'), 'nullable' => false, 'default' => 0],
            ['name' => 'tax', 'type' => 'decimal', 'label' => __('commerce.ppn'), 'nullable' => false, 'default' => 0],
            ['name' => 'shipping_cost', 'type' => 'decimal', 'label' => __('commerce.shipping_cost'), 'nullable' => false, 'default' => 0],
            ['name' => 'grand_total', 'type' => 'decimal', 'label' => __('commerce.total'), 'nullable' => false, 'default' => 0],
            ['name' => 'paid_amount', 'type' => 'decimal', 'label' => __('commerce.paid_amount'), 'nullable' => false, 'default' => 0],
            ['name' => 'payment_status', 'type' => 'select', 'label' => __('commerce.payment_status'), 'nullable' => false, 'default' => 'unpaid',
                'options' => ['unpaid' => __('commerce.pay_unpaid'), 'partial' => __('commerce.pay_partial'), 'paid' => __('commerce.pay_paid')]],
            ['name' => 'payment_channel', 'type' => 'select', 'label' => __('commerce.payment_method'), 'nullable' => true,
                'options' => ['cash' => __('commerce.channel_cash'), 'transfer' => __('commerce.channel_transfer'), 'qr' => __('commerce.channel_qr')]],
            ['name' => 'status', 'type' => 'select', 'label' => __('commerce.status'), 'nullable' => false, 'default' => 'draft',
                'options' => ['draft' => __('commerce.status_draft'), 'posted' => __('commerce.status_posted'), 'cancelled' => __('commerce.status_cancelled')]],
            ['name' => 'notes', 'type' => 'text', 'label' => __('commerce.notes'), 'nullable' => true],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Form                                                              */
    /* ------------------------------------------------------------------ */

    public function create()
    {
        $this->authorizeAbility('create');

        return view($this->formView, $this->formData(null, old('items', [])));
    }

    public function edit($slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $record->load('returns');

        $items = old('items', $record->returns
            ->map(fn ($row) => $row->only(self::ITEM_FIELDS))
            ->all());

        return view($this->formView, $this->formData($record, $items));
    }

    /** Tampilan baca-saja (siap cetak) untuk sebuah retur. */
    public function show($slug)
    {
        $this->authorizeAbility('view');
        $record = ($this->model)::with(['customer', 'supplier', 'returns.product'])
            ->where($this->routeKeyName(), $slug)
            ->firstOrFail();

        return view('commerce::return_show', [
            'record'    => $record,
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'mitra'     => app()->bound('active_mitra') ? app('active_mitra') : null,
            'cabang'    => $this->currentCabang(),
        ]);
    }

    /** Tombol "Lihat" pada tabel retur (tampilan cetak). */
    protected function rowActionsBeforeUpdate($row): string
    {
        return '<a href="' . route($this->routeName . '.show', $row->getRouteKey()) . '" class="btn btn-sm btn-secondary"><i data-lucide="eye"></i> ' . __('common.view') . '</a>';
    }

    /** Tampilkan kolom aksi bagi pengguna yang hanya memiliki izin view. */
    protected function rowActionsVisibleToView(): bool
    {
        return true;
    }

    /** Retur yang sudah diposting/dibatalkan tidak dapat diubah. */
    protected function canEditRow($row): bool
    {
        return ! in_array($row->status, ['posted', 'cancelled'], true);
    }

    /** Retur yang sudah diposting/dibatalkan tidak dapat dihapus. */
    protected function canDeleteRow($row): bool
    {
        return ! in_array($row->status, ['posted', 'cancelled'], true);
    }

    /** Data yang dibutuhkan view form retur. */
    protected function formData(?CommerceReturnHeader $record, $items): array
    {
        return [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'record'    => $record,
            'items'     => array_values((array) $items),
            'products'  => $this->productOptions(),
            'customers' => $this->customerOptions(),
            'suppliers' => $this->supplierOptions(),
            'cabangs'   => $this->cabangOptions(),
            'defaultCabangId' => $this->resolveCabangId(),
        ];
    }

    /** Id cabang aktif (topbar) atau cabang bawaan user yang login. */
    protected function resolveCabangId(): ?int
    {
        return session('active_cabang_id') ?: $this->user()?->cabang_id;
    }

    /** Daftar cabang mitra (id => nama) untuk pilihan pada form. */
    protected function cabangOptions(): array
    {
        return Cabang::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Katalog produk aktif untuk picker pada form (tenant DB). */
    protected function productOptions()
    {
        return Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'barcode', 'purchase_price']);
    }

    /** Daftar pelanggan (id => nama) dari tabel pelanggans. */
    protected function customerOptions(): array
    {
        return Pelanggan::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /** Daftar supplier (id => nama) dari tabel ecommerce_supplier. */
    protected function supplierOptions(): array
    {
        return Supplier::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /* ------------------------------------------------------------------ */
    /*  Simpan                                                            */
    /* ------------------------------------------------------------------ */

    protected function rules(?int $ignoreId = null): array
    {
        return [
            'invoice_number' => ['required', 'string', 'max:100',
                function ($attribute, $value, $fail) use ($ignoreId) {
                    $q = CommerceReturnHeader::query()->where('invoice_number', $value);
                    if ($ignoreId) {
                        $q->where('id', '!=', $ignoreId);
                    }
                    if ($q->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                }],
            'customer_id'     => ['nullable', 'integer'],
            'supplier_id'     => ['nullable', 'integer'],
            'cabang_id'       => ['nullable', 'integer'],
            'transaction_date' => ['required', 'date'],
            'due_date'        => ['nullable', 'date'],
            'discount_type'   => ['nullable', 'in:percent,nominal'],
            'discount_value'  => ['nullable', 'numeric', 'min:0'],
            'tax_type'        => ['nullable', 'in:percent,nominal'],
            'tax_value'       => ['nullable', 'numeric', 'min:0'],
            'shipping_cost'   => ['nullable', 'numeric', 'min:0'],
            'paid_amount'     => ['nullable', 'numeric', 'min:0'],
            'payment_channel' => ['nullable', 'in:cash,transfer,qr'],
            'status'          => ['nullable', 'in:draft,posted,cancelled'],
            'notes'           => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Aturan validasi rincian barang (repeater `items`). */
    protected function itemRules(): array
    {
        return [
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.product_id'     => ['required', 'integer'],
            'items.*.qty'            => ['required', 'numeric', 'min:0.01'],
            'items.*.price'          => ['required', 'numeric', 'min:0'],
            'items.*.discount_type'  => ['nullable', 'in:percent,nominal'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes'          => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');
        $request->validate($this->rules() + $this->itemRules());

        DB::connection('tenant')->transaction(function () use ($request) {
            [$header, $lines] = $this->buildAttributes($request);
            $created = ($this->model)::create($header);
            $this->syncItems($created, $lines);

            // Baris retur -> pengurangan stok + mutasi `out` (FIFO).
            app(InventoryService::class)->syncReturn($created, auth()->id());
        });

        if ($request->boolean('_create_other')) {
            return redirect()->route($this->routeName . '.create')
                ->with('success', __('messages.created'));
        }

        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.created'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.created'));
    }

    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $request->validate($this->rules($record->id) + $this->itemRules());

        $inventory = app(InventoryService::class);

        DB::connection('tenant')->transaction(function () use ($record, $request, $inventory) {
            [$header, $lines] = $this->buildAttributes($request);
            $record->update($header);

            // Kembalikan stok lama sebelum baris diganti, lalu terapkan lagi.
            $inventory->reverseReturn($record);
            $this->syncItems($record, $lines);
            $inventory->syncReturn($record, auth()->id());
        });

        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.updated'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    /** Hapus retur beserta mutasi pengurangan stok turunannya. */
    public function destroy($slug)
    {
        $this->authorizeAbility('delete');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        $inventory = app(InventoryService::class);

        DB::connection('tenant')->transaction(function () use ($record, $inventory) {
            $inventory->reverseReturn($record);
            $record->returns()->delete();
            $record->delete();
        });

        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'message' => __('messages.deleted')]);
        }

        return back()->with('success', __('messages.deleted'));
    }

    /**
     * Hitung atribut header + baris rincian dari request.
     * Sub Total = Σ total baris; Total = Sub Total − Diskon + PPN + Biaya Kirim.
     *
     * @return array{0: array<string,mixed>, 1: array<int, array<string,mixed>>}
     */
    protected function buildAttributes(Request $request): array
    {
        $lines = $this->normalizedLines($request);
        $subtotal = round(array_sum(array_column($lines, 'subtotal')), 2);

        $discount = $this->resolveAmount($request->input('discount_type', 'nominal'), $request->input('discount_value', 0), $subtotal);
        $tax = $this->resolveAmount($request->input('tax_type', 'nominal'), $request->input('tax_value', 0), $subtotal);
        $shipping = round((float) $request->input('shipping_cost', 0), 2);
        $grand = round(max(0, $subtotal - $discount + $tax + $shipping), 2);
        $paid = $request->filled('paid_amount') ? round((float) $request->input('paid_amount'), 2) : $grand;

        $header = [
            'invoice_number'   => $request->input('invoice_number'),
            'customer_id'      => $request->filled('customer_id') ? (int) $request->input('customer_id') : null,
            'supplier_id'      => $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null,
            'cabang_id'        => $request->filled('cabang_id') ? (int) $request->input('cabang_id') : $this->resolveCabangId(),
            'transaction_date' => $request->input('transaction_date'),
            'due_date'         => $request->input('due_date') ?: null,
            'subtotal'         => $subtotal,
            'discount'         => $discount,
            'tax'              => $tax,
            'shipping_cost'    => $shipping,
            'grand_total'      => $grand,
            'paid_amount'      => $paid,
            'payment_status'   => $paid >= $grand ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            'payment_channel'  => $request->input('payment_channel') ?: null,
            'status'           => $request->input('status', 'draft'),
            'notes'            => $request->input('notes') ?: null,
            'created_by'       => auth()->id(),
        ];

        return [$header, $lines];
    }

    /**
     * Normalisasi baris rincian: hitung diskon & subtotal per baris.
     * Total baris = qty × harga − diskon baris.
     *
     * @return array<int, array<string,mixed>>
     */
    protected function normalizedLines(Request $request): array
    {
        $rows = (array) $request->input('items', []);
        $lines = [];

        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['product_id'])) {
                continue;
            }

            $qty = (float) ($row['qty'] ?? 0);
            $price = (float) ($row['price'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $gross = $qty * $price;
            $discount = $this->resolveAmount($row['discount_type'] ?? 'nominal', $row['discount_value'] ?? 0, $gross);

            $lines[] = [
                'product_id' => (int) $row['product_id'],
                'qty'        => $qty,
                'price'      => $price,
                'discount'   => $discount,
                'tax'        => 0,
                'subtotal'   => round(max(0, $gross - $discount), 2),
                'notes'      => ($row['notes'] ?? null) ?: null,
            ];
        }

        return $lines;
    }

    /** Ubah nilai diskon/pajak (persen atau nominal) menjadi nominal uang. */
    protected function resolveAmount(?string $type, $value, float $base): float
    {
        $value = (float) $value;
        if ($value <= 0) {
            return 0.0;
        }

        return $type === 'percent' ? round($base * $value / 100, 2) : round($value, 2);
    }

    /** Tulis ulang seluruh rincian barang milik sebuah header retur. */
    protected function syncItems(CommerceReturnHeader $header, array $lines): void
    {
        $header->returns()->delete();

        foreach ($lines as $line) {
            $line['return_header_id'] = $header->getKey();
            CommerceReturn::create($line);
        }
    }
}
