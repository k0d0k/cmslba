<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Cabang\Models\Cabang;
use Modules\Commerce\Models\BuyingHeader;
use Modules\Commerce\Models\CommerceReturnHeader;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\SellingHeader;
use Modules\Mitra\Models\Mitra;
use Modules\User\Models\User;

/**
 * Laporan-laporan modul Commerce (Perdagangan).
 *
 * Enam laporan yang mengikuti pola admin/appointments/report:
 *  1. Laporan Pembelian        (ecommerce_buying_headers + ecommerce_buyings)
 *  2. Laporan Penjualan        (ecommerce_selling_headers + ecommerce_sellings)
 *  3. Laporan Retur Pembelian  (ecommerce_return_header + ecommerce_return)
 *  4. Barang Paling Laris      (agregat qty penjualan per produk)
 *  5. Stok Barang Akan Habis   (produk dengan stok <= ambang batas)
 *  6. Laporan Laba/Rugi        (rincian penjualan per produk + harga beli)
 *  7. Barang Kadaluarsa        (ecommerce_buyings.expired_date per produk)
 *
 * Filter: mitra (tenant aktif), cabang, staff (pembuat transaksi),
 * periode tanggal, dan (khusus stok habis) jumlah minimal stok.
 */
class ReportController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $menuKey = 'commerce_reports';

    /* ------------------------------------------------------------------ */
    /*  Helpers filter                                                    */
    /* ------------------------------------------------------------------ */

    /** Mitra aktif (binding `active_mitra`) atau mitra milik user login. */
    protected function currentMitra(): ?Mitra
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra');
        }

        $user = $this->user();

        return $user?->mitra_id ? Mitra::find($user->mitra_id) : null;
    }

    /**
     * Validasi & kumpulkan filter bersama dari request.
     *
     * @return array{mitra_uuid:?string, cabang_id:?int, staff_user_id:?int, start_date:string, end_date:string, min_stock:?float, expired_days:int, with_invoice_detail:bool}
     */
    protected function collectFilters(Request $request): array
    {
        $request->validate([
            'mitra_uuid'   => ['nullable', 'string'],
            'cabang_id'    => ['nullable', 'integer'],
            'staff_user_id' => ['nullable', 'integer'],
            'start_date'   => ['nullable', 'date_format:Y-m-d'],
            'end_date'     => ['nullable', 'date_format:Y-m-d'],
            'min_stock'    => ['nullable', 'numeric', 'min:0'],
            'expired_days' => ['nullable', 'integer', 'min:1'],
            'with_invoice_detail' => ['nullable', 'boolean'],
        ]);

        $activeMitra = $this->currentMitra();

        $filters = [
            'mitra_uuid'    => $activeMitra?->uuid ?: $request->input('mitra_uuid'),
            'cabang_id'     => $request->input('cabang_id') ? (int) $request->input('cabang_id') : null,
            'staff_user_id' => $request->input('staff_user_id') ? (int) $request->input('staff_user_id') : null,
            'start_date'    => $request->input('start_date') ?: now()->toDateString(),
            'end_date'      => $request->input('end_date') ?: now()->toDateString(),
            'min_stock'     => $request->input('min_stock') !== null ? (float) $request->input('min_stock') : null,
            'expired_days'  => $request->input('expired_days') !== null && $request->input('expired_days') !== ''
                ? max(1, (int) $request->input('expired_days'))
                : 30,
            'with_invoice_detail' => $request->boolean('with_invoice_detail'),
        ];

        return $filters;
    }

    /**
     * Daftar id user yang menjadi kriteria staff. Dipakai untuk memfilter
     * `created_by` pada transaksi.
     *
     * @return array<int,int>|null  null = tidak ada filter staff
     */
    protected function staffUserIds(array $filters): ?array
    {
        if (! $filters['staff_user_id']) {
            return null;
        }

        return [(int) $filters['staff_user_id']];
    }

    /** Opsi filter yang dipakai seluruh laporan. */
    protected function filterOptions(array $filters): array
    {
        $activeMitra = $this->currentMitra();

        $cabangs = Cabang::query()
            ->when($filters['mitra_uuid'], fn ($q, $uuid) => $q->where('mitra_uuid', $uuid))
            ->orderBy('name')
            ->get();

        // Filter staff hanya menampilkan role Keuangan & Penjualan (role 8).
        $staff = User::query()
            ->role('keuangan_penjualan')
            ->when($activeMitra?->id, fn ($q, $id) => $q->where('mitra_id', $id))
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'filterMitras' => $activeMitra ? collect([$activeMitra]) : Mitra::orderBy('name')->get(),
            'filterCabangs' => $cabangs,
            'filterStaff'   => $staff,
        ];
    }

    /** Range Carbon untuk filter tanggal. */
    protected function range(array $filters): array
    {
        return [
            Carbon::parse($filters['start_date'])->startOfDay(),
            Carbon::parse($filters['end_date'])->endOfDay(),
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  1. Laporan Pembelian                                              */
    /* ------------------------------------------------------------------ */

    public function buyingReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        [$start, $end] = $this->range($filters);
        $staffIds = $this->staffUserIds($filters);

        $query = BuyingHeader::query()
            ->with(['supplier', 'storage', 'buyings.product'])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->when($staffIds !== null, fn ($q) => $q->whereIn('created_by', $staffIds))
            ->orderBy('transaction_date')
            ->orderBy('invoice_number');

        $headers = $query->get();

        $grandTotal = $headers->sum('grand_total');
        $totalPaid  = $headers->sum('paid_amount');

        return view('commerce::reports.buying', [
            'title'      => __('commerce.report_buying'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
            'headers'    => $headers,
            'grandTotal' => $grandTotal,
            'totalPaid'  => $totalPaid,
        ] + $this->filterOptions($filters));
    }

    /* ------------------------------------------------------------------ */
    /*  2. Laporan Penjualan                                              */
    /* ------------------------------------------------------------------ */

    public function sellingReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        [$start, $end] = $this->range($filters);
        $staffIds = $this->staffUserIds($filters);

        $query = SellingHeader::query()
            ->with(['customer', 'sellings.product', 'sellings.fifo'])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->when($staffIds !== null, fn ($q) => $q->whereIn('created_by', $staffIds))
            ->orderBy('transaction_date')
            ->orderBy('invoice_number');

        $headers = $query->get();

        return view('commerce::reports.selling', [
            'title'      => __('commerce.report_selling'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
        ] + $this->sellingLinesData($headers) + $this->filterOptions($filters));
    }

    /* ------------------------------------------------------------------ */
    /*  2b. Laporan Laba/Rugi                                             */
    /* ------------------------------------------------------------------ */

    public function profitLossReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        [$start, $end] = $this->range($filters);
        $staffIds = $this->staffUserIds($filters);

        $query = SellingHeader::query()
            ->with(['customer', 'sellings.product', 'sellings.fifo'])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->when($staffIds !== null, fn ($q) => $q->whereIn('created_by', $staffIds))
            ->orderBy('transaction_date')
            ->orderBy('invoice_number');

        $headers = $query->get();

        return view('commerce::reports.profit_loss', [
            'title'      => __('commerce.report_profit_loss'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
        ] + $this->sellingLinesData($headers) + $this->filterOptions($filters));
    }

    /**
     * Susun baris rincian penjualan (per produk) + total untuk laporan
     * Penjualan & Laba/Rugi.
     *
     * Tiap baris merepresentasikan satu produk pada satu invoice.
     *  - Total     = Subtotal - Diskon + PPN (per baris)
     *  - Harga Beli = unit_cost batch stok (ecommerce_stock_batches) hasil alokasi FIFO
     *  - Total Beli = Qty × unit_cost batch (Σ qty × unit_cost tiap alokasi FIFO)
     *  - Laba/Rugi  = Total - Total Beli
     *
     * Total header (Ongkir & Dibayar) dijumlahkan sekali per invoice.
     *
     * @return array<string,mixed>
     */
    protected function sellingLinesData($headers): array
    {
        $lines = [];
        $no = 0;

        foreach ($headers as $header) {
            foreach ($header->sellings as $line) {
                $qty      = (float) $line->qty;
                $subtotal = (float) $line->subtotal;
                $discount = (float) $line->discount;
                $tax      = (float) $line->tax;
                $total    = max(0, $subtotal - $discount + $tax);

                // Harga pokok bersumber dari batch stok (ecommerce_stock_batches.unit_cost)
                // melalui alokasi FIFO penjualan (ecommerce_selling_fifo).
                $allocations = $line->fifo;
                if ($allocations->isNotEmpty()) {
                    $totalCost = (float) $allocations->sum('total_cost');
                    $costPrice = $qty > 0 ? $totalCost / $qty : 0.0;
                } else {
                    // Penjualan tanpa alokasi batch (data lama): pakai harga beli produk.
                    $costPrice = (float) (optional($line->product)->purchase_price ?? 0);
                    $totalCost = $qty * $costPrice;
                }
                $profit    = $total - $totalCost;

                $lines[] = [
                    'no'             => ++$no,
                    'invoice_number' => $header->invoice_number,
                    'transaction_date' => $header->transaction_date,
                    'customer'       => optional($header->customer)->name ?? __('commerce.general'),
                    'product'        => optional($line->product)->name ?? ('#' . $line->product_id),
                    'qty'            => $qty,
                    'subtotal'       => $subtotal,
                    'discount'       => $discount,
                    'tax'            => $tax,
                    'shipping'       => (float) $header->shipping_cost,
                    'total'          => $total,
                    'paid'           => (float) $header->paid_amount,
                    'payment_channel' => $header->payment_channel,
                    'cost_price'     => $costPrice,
                    'total_cost'     => $totalCost,
                    'profit'         => $profit,
                ];
            }
        }

        return [
            'lines'          => $lines,
            'totalQty'       => array_sum(array_column($lines, 'qty')),
            'totalSubtotal'  => array_sum(array_column($lines, 'subtotal')),
            'totalDiscount'  => array_sum(array_column($lines, 'discount')),
            'totalTax'       => array_sum(array_column($lines, 'tax')),
            'totalNet'       => array_sum(array_column($lines, 'total')),
            'totalCost'      => array_sum(array_column($lines, 'total_cost')),
            'totalProfit'    => array_sum(array_column($lines, 'profit')),
            'totalShipping'  => $headers->sum('shipping_cost'),
            'totalPaid'      => $headers->sum('paid_amount'),
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  3. Laporan Retur Pembelian                                        */
    /* ------------------------------------------------------------------ */

    public function returnReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        [$start, $end] = $this->range($filters);
        $staffIds = $this->staffUserIds($filters);

        $query = CommerceReturnHeader::query()
            ->with(['customer', 'supplier', 'returns.product'])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->when($staffIds !== null, fn ($q) => $q->whereIn('created_by', $staffIds))
            ->orderBy('transaction_date')
            ->orderBy('invoice_number');

        $headers = $query->get();

        $grandTotal = $headers->sum('grand_total');
        $totalPaid  = $headers->sum('paid_amount');

        return view('commerce::reports.return', [
            'title'      => __('commerce.report_return'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
            'headers'    => $headers,
            'grandTotal' => $grandTotal,
            'totalPaid'  => $totalPaid,
        ] + $this->filterOptions($filters));
    }

    /* ------------------------------------------------------------------ */
    /*  4. Barang Paling Laris                                            */
    /* ------------------------------------------------------------------ */

    public function bestSellingReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        [$start, $end] = $this->range($filters);
        $staffIds = $this->staffUserIds($filters);

        // Ambil id header penjualan dalam periode (dan filter cabang/staff bila ada).
        $headerIds = SellingHeader::query()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->when($staffIds !== null, fn ($q) => $q->whereIn('created_by', $staffIds))
            ->pluck('id');

        // Agregat qty & subtotal per produk dari baris penjualan.
        $rows = DB::connection('tenant')
            ->table('ecommerce_sellings as s')
            ->join('ecommerce_products as p', 'p.id', '=', 's.product_id')
            ->whereIn('s.selling_header_id', $headerIds)
            ->select(
                'p.id as product_id',
                'p.sku',
                'p.name',
                DB::raw('SUM(s.qty) as total_qty'),
                DB::raw('SUM(s.subtotal) as total_subtotal'),
            )
            ->groupBy('p.id', 'p.sku', 'p.name')
            ->orderByDesc('total_qty')
            ->get();

        $totalQty = $rows->sum('total_qty');
        $totalSubtotal = $rows->sum('total_subtotal');

        return view('commerce::reports.best_selling', [
            'title'      => __('commerce.report_best_selling'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
            'rows'       => $rows,
            'totalQty'   => $totalQty,
            'totalSubtotal' => $totalSubtotal,
        ] + $this->filterOptions($filters));
    }

    /* ------------------------------------------------------------------ */
    /*  7. Barang Kadaluarsa                                              */
    /* ------------------------------------------------------------------ */

    public function expiredReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        $staffIds = $this->staffUserIds($filters);

        // Interval hari (default 30): tampilkan barang yang akan kadaluarsa
        // dalam N hari ke depan (hari ini s/d hari ini + N).
        $days = (int) ($filters['expired_days'] ?? 30);
        $start = now()->startOfDay();
        $end = now()->copy()->addDays($days)->endOfDay();

        // Baris pembelian yang memiliki tanggal kadaluarsa (expired_date) dalam
        // rentang interval, difilter cabang/staff dari header pembeliannya.
        $rows = DB::connection('tenant')
            ->table('ecommerce_buyings as b')
            ->join('ecommerce_buying_headers as h', 'h.id', '=', 'b.buying_header_id')
            ->join('ecommerce_products as p', 'p.id', '=', 'b.product_id')
            ->whereNull('h.deleted_at')
            ->whereNotNull('b.expired_date')
            ->whereBetween('b.expired_date', [$start->toDateString(), $end->toDateString()])
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('h.cabang_id', $id))
            ->when($staffIds !== null, fn ($q) => $q->whereIn('h.created_by', $staffIds))
            ->select(
                'p.id as product_id',
                'p.sku',
                'p.name',
                'b.expired_date',
                'b.qty',
                'b.subtotal',
            )
            ->orderBy('b.expired_date')
            ->orderBy('p.name')
            ->get();

        $totalQty = $rows->sum('qty');
        $totalSubtotal = $rows->sum('subtotal');

        return view('commerce::reports.expired', [
            'title'      => __('commerce.report_expired'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
            'rows'       => $rows,
            'days'       => $days,
            'totalQty'   => $totalQty,
            'totalSubtotal' => $totalSubtotal,
        ] + $this->filterOptions($filters));
    }

    /* ------------------------------------------------------------------ */
    /*  5. Stok Barang Akan Habis                                         */
    /* ------------------------------------------------------------------ */

    public function lowStockReport(Request $request)
    {
        $this->authorizeAbility('view');

        $filters = $this->collectFilters($request);
        [$start, $end] = $this->range($filters);

        // Ambang batas stok: dari input `min_stock`, fallback ke kolom
        // `min_stock` produk. Bila keduanya tidak ada, default 0.
        $threshold = $filters['min_stock'];

        $query = Product::query()
            ->where(function ($q) use ($threshold) {
                if ($threshold !== null) {
                    $q->where('stock', '<=', $threshold);
                } else {
                    $q->whereColumn('stock', '<=', 'min_stock');
                }
            })
            // Filter tanggal: produk yang diubah dalam periode (opsional).
            ->when($request->filled('start_date') || $request->filled('end_date'),
                fn ($q) => $q->whereBetween('updated_at', [$start, $end])
            )
            ->orderBy('stock')
            ->orderBy('name');

        $products = $query->get();

        return view('commerce::reports.low_stock', [
            'title'      => __('commerce.report_low_stock'),
            'filters'    => $filters,
            'rangeStart' => $start,
            'rangeEnd'   => $end,
            'selectedMitra' => $this->currentMitra(),
            'reportingUserName' => auth()->user()?->name,
            'products'   => $products,
            'threshold'  => $threshold,
        ] + $this->filterOptions($filters));
    }
}
