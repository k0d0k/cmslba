<?php

namespace Modules\Commerce\Services;

use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\Selling;
use Modules\Commerce\Models\SellingFifo;
use Modules\Commerce\Models\StockBatch;
use Modules\Commerce\Models\StockMovement;

/**
 * Layanan inventaris e-commerce: alokasi stok keluar dengan metode FIFO
 * (First In First Out) berbasis ecommerce_stock_batches.
 *
 * Setiap alokasi menghasilkan baris ecommerce_selling_fifo dan
 * ecommerce_stock_movements (movement_type = out), lalu memperbarui
 * sisa batch dan stok produk.
 */
class InventoryService
{
    /**
     * Alokasi stok keluar untuk satu baris penjualan (FIFO).
     *
     * @return float Total harga pokok (HPP) yang dialokasikan.
     */
    public function sellFifo(Product $product, float $qty, Selling $selling, ?int $userId = null): float
    {
        if ($qty <= 0) {
            return 0.0;
        }

        $remaining = $qty;
        $totalCost = 0.0;
        $balance = (float) $product->stock;

        // Batch aktif paling tua lebih dulu (FIFO).
        $batches = StockBatch::query()
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->where('qty_remaining', '>', 0)
            ->orderBy('received_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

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

            $batch->qty_remaining = (float) $batch->qty_remaining - $take;
            if ($batch->qty_remaining <= 0) {
                $batch->status = 'depleted';
            }
            $batch->save();

            $balance -= $take;

            StockMovement::create([
                'product_id'     => $product->id,
                'stock_batch_id' => $batch->id,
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

        $product->stock = $balance;
        $product->save();

        return $totalCost;
    }

    /**
     * Catat stok masuk (pembelian) dan buat batch stok baru.
     */
    public function receiveBatch(Product $product, int $buyingId, float $qty, float $unitCost, ?string $batchNumber = null, ?int $userId = null): StockBatch
    {
        $batch = StockBatch::create([
            'product_id'    => $product->id,
            'buying_id'     => $buyingId,
            'batch_number'  => $batchNumber ?: ('BATCH-' . now()->format('YmdHis') . '-' . $product->id),
            'received_at'   => now(),
            'qty_in'        => $qty,
            'qty_remaining' => $qty,
            'unit_cost'     => $unitCost,
            'status'        => 'active',
        ]);

        $product->stock = (float) $product->stock + $qty;
        $product->save();

        StockMovement::create([
            'product_id'     => $product->id,
            'stock_batch_id' => $batch->id,
            'reference_type' => StockBatch::class,
            'reference_id'   => $batch->id,
            'movement_type'  => 'in',
            'qty'            => $qty,
            'unit_cost'      => $unitCost,
            'balance_after'  => $product->stock,
            'created_by'     => $userId,
        ]);

        return $batch;
    }
}
