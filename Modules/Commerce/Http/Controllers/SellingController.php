<?php

namespace Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Modules\Cabang\Models\Cabang;
use Modules\Commerce\Models\SellingHeader;

/**
 * CRUD Penjualan (ecommerce_selling_headers) pada database mitra.
 *
 * Aturan transaksi:
 *  - Status "Selesai" (completed) + Lunas  => tidak dapat diubah.
 *  - Status "Selesai" (completed) + belum lunas => dapat diubah, tidak dapat dihapus.
 *  - Hapus hanya diperbolehkan bila transaksi bertanggal hari ini.
 *
 * Penambahan transaksi diarahkan ke halaman Kasir (admin/pos).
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
            ['name' => 'cabang_id', 'type' => 'relation', 'label' => 'Cabang', 'nullable' => true,
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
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

    /* ------------------------------------------------------------------ */
    /*  Aturan akses baris                                                */
    /* ------------------------------------------------------------------ */

    /** Selesai + lunas tidak dapat diubah lagi. */
    protected function canEditRow($row): bool
    {
        return ! ($row->status === 'completed' && $row->payment_status === 'paid');
    }

    /** Hapus hanya bila transaksi bertanggal hari ini dan belum "Selesai". */
    protected function canDeleteRow($row): bool
    {
        if ($row->status === 'completed') {
            return false;
        }

        return $row->transaction_date && $row->transaction_date->isToday();
    }

    /** Tombol "Lihat" pada tabel penjualan (tampilan cetak). */
    protected function rowActionsBeforeUpdate($row): string
    {
        return '<a href="' . route($this->routeName . '.show', $row->getRouteKey()) . '" class="btn btn-sm btn-secondary"><i data-lucide="eye"></i> ' . __('common.view') . '</a>';
    }

    /** Tampilkan kolom aksi bagi pengguna yang hanya memiliki izin view. */
    protected function rowActionsVisibleToView(): bool
    {
        return true;
    }

    /** Tambah penjualan selalu lewat halaman Kasir (POS). */
    public function create()
    {
        $this->authorizeAbility('create');

        return redirect()->route('admin.pos.index');
    }

    /** Tampilan baca-saja (siap cetak) untuk sebuah penjualan. */
    public function show($slug)
    {
        $this->authorizeAbility('view');
        $record = ($this->model)::with(['customer', 'sellings.product'])
            ->where($this->routeKeyName(), $slug)
            ->firstOrFail();

        return view('admin.commerce.selling_show', [
            'record'    => $record,
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'mitra'     => app()->bound('active_mitra') ? app('active_mitra') : null,
            'cabang'    => $this->currentCabang(),
        ]);
    }

    public function edit($slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        if (! $this->canEditRow($record)) {
            return redirect()->route($this->routeName . '.index')
                ->with('error', 'Transaksi selesai & lunas tidak dapat diubah.');
        }

        return view($this->formView ?: $this->view . '.form', [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'record'    => $record,
        ]);
    }

    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        if (! $this->canEditRow($record)) {
            return redirect()->route($this->routeName . '.index')
                ->with('error', 'Transaksi selesai & lunas tidak dapat diubah.');
        }

        $request->validate($this->rules($record->id));
        $record->update($this->values($request));

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    public function destroy($slug)
    {
        $this->authorizeAbility('delete');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        if (! $this->canDeleteRow($record)) {
            if (request()->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Transaksi ini tidak dapat dihapus.'], 422);
            }

            return back()->with('error', 'Transaksi ini tidak dapat dihapus.');
        }

        $record->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'message' => __('messages.deleted')]);
        }

        return back()->with('success', __('messages.deleted'));
    }
}
