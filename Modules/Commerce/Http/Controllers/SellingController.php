<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Commerce\Models\SellingHeader;

/**
 * CRUD Penjualan (ecommerce_selling_headers) pada database mitra.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class SellingController extends BaseCrudController
{
    protected string $model = SellingHeader::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.sellings';
    protected string $menuKey = 'sellings';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'Penjualan';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'invoice_number', 'type' => 'string', 'label' => 'No. Invoice', 'nullable' => false, 'unique' => true],
            ['name' => 'customer_id', 'type' => 'integer', 'label' => 'ID Pelanggan', 'nullable' => true],
            ['name' => 'transaction_date', 'type' => 'date', 'label' => 'Tanggal', 'nullable' => false],
            ['name' => 'due_date', 'type' => 'date', 'label' => 'Jatuh Tempo', 'nullable' => true],
            ['name' => 'subtotal', 'type' => 'decimal', 'label' => 'Subtotal', 'nullable' => false, 'default' => 0],
            ['name' => 'discount', 'type' => 'decimal', 'label' => 'Diskon', 'nullable' => false, 'default' => 0],
            ['name' => 'tax', 'type' => 'decimal', 'label' => 'Pajak', 'nullable' => false, 'default' => 0],
            ['name' => 'shipping_cost', 'type' => 'decimal', 'label' => 'Biaya Kirim', 'nullable' => false, 'default' => 0],
            ['name' => 'grand_total', 'type' => 'decimal', 'label' => 'Total', 'nullable' => false, 'default' => 0],
            ['name' => 'paid_amount', 'type' => 'decimal', 'label' => 'Dibayar', 'nullable' => false, 'default' => 0],
            ['name' => 'payment_status', 'type' => 'select', 'label' => 'Status Bayar', 'nullable' => false, 'default' => 'unpaid',
                'options' => ['unpaid' => 'Belum Bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas']],
            ['name' => 'payment_channel', 'type' => 'select', 'label' => 'Metode', 'nullable' => true,
                'options' => ['cash' => 'Tunai', 'transfer' => 'Transfer', 'qr' => 'QRIS']],
            ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'nullable' => false, 'default' => 'draft',
                'options' => ['draft' => 'Draft', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan']],
            ['name' => 'notes', 'type' => 'text', 'label' => 'Catatan', 'nullable' => true],
        ];
    }
}
