<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Cabang\Models\Cabang;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\StockBatch;
use Modules\Commerce\Models\StockMovement;
use Modules\Commerce\Services\InventoryService;

/**
 * Daftar pergerakan stok (ecommerce_stock_movements) pada database mitra.
 *
 * Baris mutasi yang sudah ada bersifat baca-saja (view + export), namun
 * pengguna dapat menambah penyesuaian stok secara manual:
 *  - tipe `in`  -> restock (membuat batch stok baru tanpa dokumen pembelian),
 *  - tipe `out` -> koreksi keluar dengan alokasi FIFO.
 * `balance_after` selalu dihitung otomatis (total pembelian − total penjualan).
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class StockMovementController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = StockMovement::class;
    protected string $view = 'admin.crud';
    protected string $formView = 'commerce::stock_movement_form';
    protected string $routeName = 'admin.stock_movements';
    protected string $menuKey = 'stock_movements';
    protected bool $hasCabang = false;

    /** Tabel mutasi stok dapat difilter per cabang. */
    protected bool $filterByCabang = true;

    protected function title(): string
    {
        return __('commerce.stock_movements');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'product_id', 'type' => 'relation', 'label' => __('commerce.product'), 'nullable' => false,
                'relation' => ['model' => Product::class, 'label' => 'name']],
            ['name' => 'stock_batch_id', 'type' => 'relation', 'label' => __('commerce.stock_batch'), 'nullable' => true,
                'relation' => ['model' => StockBatch::class, 'label' => 'batch_number']],
            ['name' => 'cabang_id', 'type' => 'relation', 'label' => __('commerce.branch'), 'nullable' => true,
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'movement_type', 'type' => 'select', 'label' => __('commerce.movement_type'), 'nullable' => false,
                'options' => ['in' => __('commerce.movement_in'), 'out' => __('commerce.movement_out')]],
            ['name' => 'qty', 'type' => 'decimal', 'label' => __('commerce.qty'), 'nullable' => false, 'default' => 0],
            ['name' => 'unit_cost', 'type' => 'decimal', 'label' => __('commerce.unit_price'), 'nullable' => false, 'default' => 0],
            ['name' => 'balance_after', 'type' => 'decimal', 'label' => __('commerce.balance_after'), 'nullable' => false, 'default' => 0],
            ['name' => 'reference_type', 'type' => 'string', 'label' => __('commerce.reference_type'), 'nullable' => false],
            ['name' => 'reference_id', 'type' => 'integer', 'label' => __('commerce.reference_id'), 'nullable' => false],
            ['name' => 'notes', 'type' => 'text', 'label' => __('commerce.notes'), 'nullable' => true],
            ['name' => 'created_at', 'type' => 'datetime', 'label' => __('commerce.time'), 'nullable' => true],
        ];
    }

    /** Baris mutasi yang sudah tercatat tidak dapat diubah/dihapus. */
    protected function canEditRow($row): bool
    {
        return false;
    }

    protected function canDeleteRow($row): bool
    {
        return false;
    }

    public function create()
    {
        $this->authorizeAbility('create');

        return view($this->formView, [
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'products'  => Product::query()->orderBy('name')->get(['id', 'name', 'sku']),
            'cabangs'   => Cabang::query()->orderBy('name')->pluck('name', 'id')->all(),
            'defaultCabangId' => $this->resolveCabangId(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');

        $data = $request->validate([
            'product_id'    => ['required', 'integer'],
            'cabang_id'     => ['nullable', 'integer'],
            'movement_type' => ['required', 'in:in,out'],
            'qty'           => ['required', 'numeric', 'min:0.01'],
            'unit_cost'     => ['nullable', 'numeric', 'min:0'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::whereKey($data['product_id'])->firstOrFail();
        $inventory = app(InventoryService::class);
        $userId = auth()->id();
        $cabangId = $request->filled('cabang_id') ? (int) $request->input('cabang_id') : $this->resolveCabangId();

        DB::connection('tenant')->transaction(function () use ($data, $product, $inventory, $userId, $cabangId) {
            if ($data['movement_type'] === 'in') {
                $inventory->adjustIn(
                    $product,
                    (float) $data['qty'],
                    (float) ($data['unit_cost'] ?? 0),
                    $data['notes'] ?? null,
                    $userId,
                    $cabangId,
                );
            } else {
                $inventory->adjustOut($product, (float) $data['qty'], $data['notes'] ?? null, $userId, $cabangId);
            }
        });

        if ($request->boolean('_create_other')) {
            return redirect()->route($this->routeName . '.create')
                ->with('success', __('messages.created'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.created'));
    }

    /** Id cabang aktif (topbar) atau cabang bawaan user yang login. */
    protected function resolveCabangId(): ?int
    {
        return session('active_cabang_id') ?: $this->user()?->cabang_id;
    }
}
