<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Commerce\Models\Product;
use Modules\Commerce\Models\Selling;
use Modules\Commerce\Models\SellingHeader;
use Modules\Commerce\Services\ReceiptService;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Modules\Pelanggan\Models\Pelanggan;

/**
 * Pengaturan template bukti transaksi (struk) printer termal.
 *
 * Form tunggal — disimpan pada tabel `settings` grup `receipt` melalui
 * ReceiptService. Template dipakai oleh kasir/POS saat mencetak bukti transaksi.
 *
 * Route didaftarkan oleh CommerceServiceProvider (Routes/web.php).
 */
class ReceiptTemplateController extends Controller
{
    protected string $menuKey = 'receipt_template';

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

    public function edit()
    {
        $this->authorizeAbility('view');

        $config = ReceiptService::config();
        $sample = $this->sampleHeader();

        return view('admin.commerce.receipt_template', [
            'canUpdate'    => $this->can('update'),
            'config'       => $config,
            'presets'      => ReceiptService::paperPresets(),
            'paperPreset'  => in_array((string) $config['paper_width'], ['58', '80'], true)
                ? (string) $config['paper_width']
                : 'custom',
            'receiptData'  => ReceiptService::viewData($sample),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeAbility('update');

        $data = $request->validate([
            'header_title'       => ['required', 'string', 'max:60'],
            'paper_preset'       => ['required', 'in:58,80,custom'],
            'paper_width_custom' => ['nullable', 'integer', 'min:30', 'max:120'],
            'font_size'          => ['required', 'numeric', 'min:6', 'max:16'],
            'footer_note'        => ['nullable', 'string', 'max:200'],
        ]);

        $width = $data['paper_preset'] === 'custom'
            ? (int) ($data['paper_width_custom'] ?? 58)
            : (int) $data['paper_preset'];

        $toggles = [
            'show_logo', 'show_mitra', 'show_cabang', 'show_cabang_phone',
            'show_date', 'show_invoice', 'show_customer',
            'show_subtotal', 'show_tax', 'show_discount', 'show_shipping',
            'show_grand_total', 'show_paid',
        ];

        $payload = [
            'header_title' => trim($data['header_title']),
            'paper_width'  => $width,
            'font_size'    => (float) $data['font_size'],
            'footer_note'  => $data['footer_note'] ?? null,
        ];

        foreach ($toggles as $toggle) {
            $payload[$toggle] = $request->boolean($toggle);
        }

        ReceiptService::save($payload);

        return redirect()->route('admin.receipt_template.index')->with('success', __('messages.updated'));
    }

    /** Contoh transaksi (tidak disimpan) untuk pratinjau di halaman pengaturan. */
    protected function sampleHeader(): SellingHeader
    {
        $header = new SellingHeader([
            'invoice_number'   => 'INV-' . now()->format('Ymd') . '-0001',
            'transaction_date' => now(),
            'subtotal'         => 90000,
            'discount'         => 5000,
            'tax'              => 9000,
            'shipping_cost'    => 10000,
            'grand_total'      => 104000,
            'paid_amount'      => 150000,
        ]);
        $header->setRelation('customer', new Pelanggan(['name' => 'Pelanggan Contoh']));

        $items = collect([
            ['name' => 'Contoh Produk A', 'qty' => 2, 'price' => 25000],
            ['name' => 'Contoh Produk B', 'qty' => 1, 'price' => 40000],
        ])->map(function (array $row) {
            $selling = new Selling([
                'qty'      => $row['qty'],
                'price'    => $row['price'],
                'subtotal' => $row['qty'] * $row['price'],
            ]);
            $selling->setRelation('product', new Product(['name' => $row['name']]));

            return $selling;
        });

        $header->setRelation('sellings', $items);

        return $header;
    }
}
