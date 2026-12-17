<?php

namespace Modules\Commerce\Services;

use Illuminate\Validation\ValidationException;
use Modules\Commerce\Models\Buying;
use Modules\Commerce\Models\BuyingHeader;
use Modules\Commerce\Models\CommerceReturn;
use Modules\Commerce\Models\CommerceReturnHeader;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\Selling;
use Modules\Commerce\Models\SellingFifo;
use Modules\Commerce\Models\StockBatch;
use Modules\Commerce\Models\StockMovement;

/**
 * Layanan inventaris e-commerce.
 *
 * Menjaga konsistensi stok berbasis batch (ecommerce_stock_batches):
 *  - Pembelian  -> membuat batch stok + mutasi `in` (balance_after = stok terkini).
 *  - Penjualan  -> mengalokasikan batch tertua lebih dulu (FIFO) ke
 *                  ecommerce_selling_fifo + mutasi `out`.
 *  - Penyesuaian manual -> restock (in) atau koreksi (out) tanpa dokumen.
 *
 * Stok produk selalu disinkronkan sebagai jumlah `qty_remaining` seluruh batch.
 */
class InventoryService
{
    /* ------------------------------------------------------------------ */
    /*  Penjualan (FIFO)                                                  */
    /* ------------------------------------------------------------------ */

    /**
     * Alokasi stok keluar untuk satu baris penjualan (FIFO).
     *
     * @return float Total harga pokok (HPP) yang dialokasikan.
     */
    public function sellFifo(Product $product, float $qty, Selling $selling, ?int $userId = null, ?int $cabangId = null): float
    {
        if ($qty <= 0) {
            return 0.0;
        }

        $remaining = $qty;
        $totalCost = 0.0;
        $balance = (float) $product->stock;

        // Batch aktif paling tua lebih dulu (FIFO).
        $batches = $this->fifoBatches((int) $product->id);

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (float) $batch->qty_remaining);
            if ($take <= 0) {
                continue;
            }

            $unitCost = (float) $batch->unit_cost;
            $lineCost = $take * $unitCost;

            SellingFifo::create([
                'selling_id'     => $selling->id,
                'stock_batch_id' => $batch->id,
                'qty'            => $take,
                'unit_cost'      => $unitCost,
                'total_cost'     => $lineCost,
            ]);

            $this->consumeBatch($batch, $take);
            $balance -= $take;

            StockMovement::create([
                'product_id'     => $product->id,
                'stock_batch_id' => $batch->id,
                'cabang_id'      => $cabangId,
                'reference_type' => Selling::class,
                'reference_id'   => $selling->id,
                'movement_type'  => 'out',
                'qty'            => $take,
                'unit_cost'      => $unitCost,
                'balance_after'  => $balance,
                'created_by'     => $userId,
            ]);

            $totalCost += $lineCost;
            $remaining -= $take;
        }

        // Pastikan seluruh qty teralokasi ke batch (cegah stok minus/oversell).
        if ($remaining > 0) {
            throw ValidationException::withMessages([
                'qty' => 'Stok tidak mencukupi untuk produk ' . $product->name . '.',
            ]);
        }

        $product->stock = $balance;
        $product->save();

        return $totalCost;
    }

    /* ------------------------------------------------------------------ */
    /*  Pembelian (batch & mutasi otomatis)                               */
    /* ------------------------------------------------------------------ */

    /**
     * Pastikan pembelian belum pernah dipakai penjualan sehingga aman
     * untuk diubah atau dihapus.
     */
    public function assertPurchaseReversible(BuyingHeader $header): void
    {
        $buyingIds = $header->buyings()->pluck('id');
        if ($buyingIds->isEmpty()) {
            return;
        }

        $batchIds = StockBatch::whereIn('buying_id', $buyingIds)->pluck('id');
        if ($batchIds->isEmpty()) {
            return;
        }

        if (SellingFifo::whereIn('stock_batch_id', $batchIds)->exists()) {
            throw ValidationException::withMessages([
                'items' => 'Pembelian ini sudah dipakai pada penjualan sehingga tidak dapat diubah atau dihapus.',
            ]);
        }
    }

    /**
     * Hapus batch & mutasi milik sebuah pembelian (dipakai sebelum
     * baris pembelian ditulis ulang / dokumen dihapus).
     */
    public function reversePurchase(BuyingHeader $header): void
    {
        $buyingIds = $header->buyings()->pluck('id');
        if ($buyingIds->isEmpty()) {
            return;
        }

        $batches = StockBatch::whereIn('buying_id', $buyingIds)->get();
        if ($batches->isEmpty()) {
            return;
        }

        $batchIds = $batches->pluck('id');
        $productIds = $batches->pluck('product_id')->unique();

        StockMovement::whereIn('stock_batch_id', $batchIds)->delete();
        StockBatch::whereIn('id', $batchIds)->delete();

        foreach ($productIds as $productId) {
            $this->recalcProductStock((int) $productId);
        }
    }

    /**
     * Buat/segarkan batch stok + mutasi `in` untuk tiap baris pembelian
     * (ecommerce_buyings). Satu baris pembelian = satu batch (relasi
     * ecommerce_stock_batches.buying_id).
     */
    public function syncPurchase(BuyingHeader $header, ?int $userId = null): void
    {
        foreach ($header->buyings()->get() as $line) {
            $batch = StockBatch::firstOrNew(['buying_id' => $line->id]);
            $isNew = ! $batch->exists;

            $batch->product_id   = $line->product_id;
            $batch->cabang_id    = $header->cabang_id;
            $batch->batch_number = $batch->batch_number ?: $this->makeBatchNumber('PUR', (int) $line->id);
            $batch->received_at  = $header->transaction_date
                ? \Illuminate\Support\Carbon::parse($header->transaction_date)->startOfDay()
                : now();
            $batch->qty_in       = (float) $line->qty;
            $batch->unit_cost    = (float) $line->price;

            // Sisa batch = qty masuk dikurangi yang sudah terjual (bila ada).
            $consumed = $batch->exists
                ? (float) SellingFifo::where('stock_batch_id', $batch->id)->sum('qty')
                : 0.0;
            $batch->qty_remaining = max(0, (float) $line->qty - $consumed);
            $batch->status = $batch->qty_remaining > 0 ? 'active' : 'depleted';
            $batch->save();

            if ($isNew) {
                StockMovement::create([
                    'product_id'     => $line->product_id,
                    'stock_batch_id' => $batch->id,
                    'cabang_id'      => $header->cabang_id,
                    'reference_type' => Buying::class,
                    'reference_id'   => $line->id,
                    'movement_type'  => 'in',
                    'qty'            => (float) $line->qty,
                    'unit_cost'      => (float) $line->price,
                    'balance_after'  => $this->recalcProductStock((int) $line->product_id),
                    'notes'          => 'Pembelian ' . $header->invoice_number,
                    'created_by'     => $userId,
                ]);
            } else {
                $this->recalcProductStock((int) $line->product_id);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Retur barang (pengurangan stok FIFO)                              */
    /* ------------------------------------------------------------------ */

    /**
     * Kurangi stok untuk tiap baris retur (ecommerce_return) dengan alokasi
     * FIFO dan catat mutasi `out` (reference = baris retur) sehingga stok
     * berkurang saat ada barang diretur.
     */
    public function syncReturn(CommerceReturnHeader $header, ?int $userId = null): void
    {
        foreach ($header->returns()->get() as $line) {
            $product = Product::find($line->product_id);
            if (! $product) {
                continue;
            }

            $remaining = (float) $line->qty;
            $balance = (float) $product->stock;

            foreach ($this->fifoBatches((int) $line->product_id) as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $take = min($remaining, (float) $batch->qty_remaining);
                if ($take <= 0) {
                    continue;
                }

                $unitCost = (float) $batch->unit_cost;
                $this->consumeBatch($batch, $take);
                $balance -= $take;

                StockMovement::create([
                    'product_id'     => $line->product_id,
                    'stock_batch_id' => $batch->id,
                    'cabang_id'      => $header->cabang_id,
                    'reference_type' => CommerceReturn::class,
                    'reference_id'   => $line->id,
                    'movement_type'  => 'out',
                    'qty'            => $take,
                    'unit_cost'      => $unitCost,
                    'balance_after'  => $balance,
                    'notes'          => 'Retur ' . $header->invoice_number,
                    'created_by'     => $userId,
                ]);

                $remaining -= $take;
            }

            if ($remaining > 0) {
                throw ValidationException::withMessages([
                    'items' => 'Stok tidak mencukupi untuk produk ' . $product->name . '.',
                ]);
            }

            $product->stock = $balance;
            $product->save();
        }
    }

    /**
     * Batalkan pengurangan stok sebuah retur: kembalikan sisa tiap batch
     * sesuai mutasi tercatat lalu hapus mutasinya.
     */
    public function reverseReturn(CommerceReturnHeader $header): void
    {
        foreach ($header->returns()->get() as $line) {
            $movements = StockMovement::query()
                ->where('reference_type', CommerceReturn::class)
                ->where('reference_id', $line->id)
                ->get();

            $productIds = [];

            foreach ($movements as $movement) {
                if ($movement->stock_batch_id) {
                    $batch = StockBatch::find($movement->stock_batch_id);
                    if ($batch) {
                        $batch->qty_remaining = (float) $batch->qty_remaining + (float) $movement->qty;
                        $batch->status = 'active';
                        $batch->save();
                    }
                }

                $productIds[(int) $movement->product_id] = true;
                $movement->delete();
            }

            foreach (array_keys($productIds) as $productId) {
                $this->recalcProductStock($productId);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Penyesuaian manual (restock / koreksi)                            */
    /* ------------------------------------------------------------------ */

    /** Restock manual: buat batch baru + mutasi `in` tanpa dokumen pembelian. */
    public function adjustIn(Product $product, float $qty, float $unitCost = 0, ?string $notes = null, ?int $userId = null, ?int $cabangId = null): StockBatch
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'Qty harus lebih besar dari 0.']);
        }

        $batch = StockBatch::create([
            'product_id'    => $product->id,
            'buying_id'     => null,
            'cabang_id'     => $cabangId,
            'batch_number'  => $this->makeBatchNumber('ADJ', (int) $product->id),
            'received_at'   => now(),
            'qty_in'        => $qty,
            'qty_remaining' => $qty,
            'unit_cost'     => $unitCost,
            'status'        => 'active',
        ]);

        StockMovement::create([
            'product_id'     => $product->id,
            'stock_batch_id' => $batch->id,
            'cabang_id'      => $cabangId,
            'reference_type' => 'manual',
            'reference_id'   => $batch->id,
            'movement_type'  => 'in',
            'qty'            => $qty,
            'unit_cost'      => $unitCost,
            'balance_after'  => $this->recalcProductStock((int) $product->id),
            'notes'          => $notes,
            'created_by'     => $userId,
        ]);

        return $batch;
    }

    /** Koreksi stok keluar manual (FIFO) tanpa dokumen penjualan. */
    public function adjustOut(Product $product, float $qty, ?string $notes = null, ?int $userId = null, ?int $cabangId = null): float
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'Qty harus lebih besar dari 0.']);
        }

        $remaining = $qty;
        $totalCost = 0.0;
        $balance = (float) $product->stock;

        foreach ($this->fifoBatches((int) $product->id) as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (float) $batch->qty_remaining);
            if ($take <= 0) {
                continue;
            }

            $unitCost = (float) $batch->unit_cost;
            $this->consumeBatch($batch, $take);
            $balance -= $take;

            StockMovement::create([
                'product_id'     => $product->id,
                'stock_batch_id' => $batch->id,
                'cabang_id'      => $cabangId,
                'reference_type' => 'manual',
                'reference_id'   => $batch->id,
                'movement_type'  => 'out',
                'qty'            => $take,
                'unit_cost'      => $unitCost,
                'balance_after'  => $balance,
                'notes'          => $notes,
                'created_by'     => $userId,
            ]);

            $totalCost += $take * $unitCost;
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw ValidationException::withMessages(['qty' => 'Stok tidak mencukupi untuk penyesuaian keluar.']);
        }

        $product->stock = $balance;
        $product->save();

        return $totalCost;
    }

    /* ------------------------------------------------------------------ */
    /*  Helper                                                            */
    /* ------------------------------------------------------------------ */

    /** Batch aktif yang masih bersisa, urut FIFO (tertua lebih dulu). */
    protected function fifoBatches(int $productId)
    {
        return StockBatch::query()
            ->where('product_id', $productId)
            ->where('status', 'active')
            ->where('qty_remaining', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /** Kurangi sisa batch dan tandai habis bila sudah nol. */
    protected function consumeBatch(StockBatch $batch, float $qty): void
    {
        $batch->qty_remaining = (float) $batch->qty_remaining - $qty;
        if ($batch->qty_remaining <= 0) {
            $batch->qty_remaining = 0;
            $batch->status = 'depleted';
        }
        $batch->save();
    }

    /** Stok produk = jumlah sisa seluruh batch (nilai balik = saldo terkini). */
    protected function recalcProductStock(int $productId): float
    {
        $balance = (float) StockBatch::where('product_id', $productId)->sum('qty_remaining');
        Product::whereKey($productId)->update(['stock' => $balance]);

        return $balance;
    }

    /** Nomor batch unik, mis. PUR-000123 / ADJ-20261209153000-812. */
    protected function makeBatchNumber(string $prefix, int $seed): string
    {
        if ($prefix === 'ADJ') {
            return 'ADJ-' . now()->format('YmdHis') . '-' . $seed . '-' . random_int(100, 999);
        }

        return $prefix . '-' . str_pad((string) $seed, 6, '0', STR_PAD_LEFT);
    }
}
