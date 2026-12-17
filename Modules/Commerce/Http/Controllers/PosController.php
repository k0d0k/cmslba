<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\Selling;
use Modules\Commerce\Models\SellingHeader;
use Modules\Commerce\Services\InventoryService;
use Modules\Commerce\Services\ReceiptService;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Modules\Pelanggan\Models\Pelanggan;

/**
 * Kasir / POS (Point of Sale).
 *
 * Menampilkan katalog produk dan keranjang belanja, lalu membuat transaksi
 * penjualan (ecommerce_selling_headers + ecommerce_sellings) dengan alokasi
 * stok FIFO saat checkout.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class PosController extends Controller
{
    protected string $menuKey = 'pos';

    protected function can(string $ability): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('admin_principal')) {
            return true;
        }
        $menu = Menu::where('key', $this->menuKey)->first();

        return $menu ? app(MenuService::class)->userCan($user, $menu, $ability) : false;
    }

    protected function authorizeAbility(string $ability): void
    {
        abort_unless($this->can($ability), 403, __('messages.forbidden'));
    }

    public function index()
    {
        $this->authorizeAbility('view');

        return view('admin.commerce.pos', [
            'canCheckout' => $this->can('create'),
            'customers'   => Pelanggan::query()->orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    /** Pencarian produk untuk katalog kasir (JSON). */
    public function products(Request $request)
    {
        $this->authorizeAbility('view');

        $q = trim((string) $request->query('q'));

        $query = Product::query()->where('is_active', true);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%");
            });
        }

        $rows = $query->orderBy('name')->limit(60)
            ->get(['id', 'name', 'sku', 'barcode', 'selling_price', 'stock', 'image'])
            ->map(function (Product $p) {
                $p->image_url = $p->image ? Storage::url($p->image) : null;

                return $p;
            });

        return response()->json($rows);
    }

    /** Simpan transaksi penjualan (checkout kasir). */
    public function checkout(Request $request, InventoryService $inventory)
    {
        $this->authorizeAbility('create');

        $data = $request->validate([
            'items'             => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty'        => ['required', 'numeric', 'min:0.01'],
            'items.*.price'      => ['required', 'numeric', 'min:0'],
            'discount'          => ['nullable', 'numeric', 'min:0'],
            'tax'               => ['nullable', 'numeric', 'min:0'],
            'paid_amount'       => ['nullable', 'numeric', 'min:0'],
            'payment_channel'   => ['nullable', 'in:cash,transfer,qr'],
            'customer_id'       => ['nullable', 'integer'],
            'notes'             => ['nullable', 'string'],
        ]);

        $header = DB::connection('tenant')->transaction(function () use ($data, $inventory) {
            $subtotal = 0.0;
            foreach ($data['items'] as $item) {
                $subtotal += (float) $item['qty'] * (float) $item['price'];
            }

            $discount = (float) ($data['discount'] ?? 0);
            $tax = (float) ($data['tax'] ?? 0);
            $grand = max(0, $subtotal - $discount + $tax);
            $paid = (float) ($data['paid_amount'] ?? $grand);
            $cabangId = $this->resolveCabangId();

            $header = SellingHeader::create([
                'invoice_number'   => $this->nextInvoiceNumber(),
                'customer_id'      => ($data['customer_id'] ?? null) ?: null,
                'cabang_id'        => $cabangId,
                'transaction_date' => now()->toDateString(),
                'subtotal'         => $subtotal,
                'discount'         => $discount,
                'tax'              => $tax,
                'grand_total'      => $grand,
                'paid_amount'      => $paid,
                'payment_status'   => $paid >= $grand ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                'payment_channel'  => $data['payment_channel'] ?? 'cash',
                'status'           => 'completed',
                'notes'            => $data['notes'] ?? null,
                'created_by'       => auth()->id(),
            ]);

            $userId = auth()->id();
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = (float) $item['qty'];
                $price = (float) $item['price'];

                $selling = Selling::create([
                    'selling_header_id' => $header->id,
                    'product_id'        => $product->id,
                    'qty'               => $qty,
                    'price'             => $price,
                    'discount'          => 0,
                    'tax'               => 0,
                    'subtotal'          => $qty * $price,
                ]);

                $inventory->sellFifo($product, $qty, $selling, $userId, $cabangId);
            }

            return $header;
        });

        return response()->json([
            'ok'             => true,
            'header_id'      => $header->id,
            'invoice_number' => $header->invoice_number,
            'grand_total'    => (float) $header->grand_total,
        ]);
    }

    /**
     * Render bukti transaksi (struk) untuk modal kasir setelah pembayaran.
     * HTML dirender dengan template bukti transaksi (ReceiptService).
     *
     * Parameter diambil sebagai id (bukan route-model binding) karena
     * koneksi `tenant` baru aktif setelah middleware ResolveTenant berjalan,
     * sedangkan implicit binding berjalan lebih dulu pada grup `web`.
     */
    public function receipt(int $header)
    {
        $this->authorizeAbility('view');

        $sellingHeader = SellingHeader::findOrFail($header);
        $sellingHeader->loadMissing(['sellings.product', 'customer']);

        $html = view('admin.commerce.partials.thermal_receipt', ReceiptService::viewData($sellingHeader))->render();

        return response($html, 200)->header('Content-Type', 'text/html');
    }

    /** Id cabang aktif (topbar) atau cabang bawaan user yang login. */
    protected function resolveCabangId(): ?int
    {
        return session('active_cabang_id') ?: auth()->user()?->cabang_id;
    }

    /** Nomor invoice berurutan harian, mis. INV-20261209-0001. */
    protected function nextInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $last = SellingHeader::query()
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
