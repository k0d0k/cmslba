<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Commerce\Models\BuyingHeader;

/**
 * CRUD Pembelian (ecommerce_buying_headers) pada database mitra.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class BuyingController extends BaseCrudController
{
    protected string $model = BuyingHeader::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.buyings';
    protected string $menuKey = 'buyings';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return 'Pembelian';
    }

    protected function fields(): array
    {
        return [
            ['name' => 'invoice_number', 'type' => 'string', 'label' => 'No. Invoice', 'nullable' => false, 'unique' => true],
            ['name' => 'supplier_id', 'type' => 'integer', 'label' => 'ID Supplier', 'nullable' => true],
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
            ['name' => 'status', 'type' => 'select', 'label' => 'Status', 'nullable' => false, 'default' => 'draft',
                'options' => ['draft' => 'Draft', 'posted' => 'Diposting', 'cancelled' => 'Dibatalkan']],
            ['name' => 'notes', 'type' => 'text', 'label' => 'Catatan', 'nullable' => true],
        ];
    }
}
