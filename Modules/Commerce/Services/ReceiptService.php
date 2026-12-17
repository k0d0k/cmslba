<?php

namespace Modules\Commerce\Services;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Cabang\Models\Cabang;
use Modules\Commerce\Models\SellingHeader;
use Modules\Setting\Models\Setting;

/**
 * Template bukti transaksi (struk) untuk printer termal.
 *
 * Konfigurasi disimpan pada tabel `settings` grup `receipt` **di database
 * mitra (tenant)** — bukan database pusat — agar setiap mitra memiliki
 * pengaturan struknya sendiri. Data dinamis (mitra, cabang, pelanggan,
 * no invoice, baris transaksi) diambil dari transaksi penjualan.
 */
class ReceiptService
{
    /** Grup penyimpanan setting pada tabel `settings`. */
    public const GROUP = 'receipt';

    /** Koneksi database yang dipakai untuk pengaturan struk (database mitra). */
    public const CONNECTION = 'tenant';

    /**
     * Definisi setting beserta nilai default.
     * Tipe nilai default menentukan cara casting saat dibaca.
     */
    public static function defaults(): array
    {
        return [
            'header_title'      => __('commerce.rt_default_header'),
            'paper_width'       => 58,   // lebar kertas (mm): 58 / 80 / custom
            'font_size'         => 9,    // ukuran huruf (pt)
            // Bagian header.
            'show_logo'         => true,
            'show_mitra'        => true,
            'show_cabang'       => true,
            'show_cabang_phone' => true,
            'show_date'         => true,
            'show_invoice'      => true,
            'show_customer'     => true,
            // Bagian footer.
            'show_subtotal'     => true,
            'show_tax'          => true,
            'show_discount'     => true,
            'show_shipping'     => true,
            'show_grand_total'  => true,
            'show_paid'         => true,
            'footer_note'       => __('commerce.rt_default_footer'),
        ];
    }

    /** Opsi preset ukuran kertas printer termal (lebar mm). */
    public static function paperPresets(): array
    {
        return [
            '58'     => '58 mm (2")',
            '80'     => '80 mm (3")',
            'custom' => __('commerce.rt_paper_custom'),
        ];
    }

    /** Baca konfigurasi template dari tabel settings tenant (fallback ke default). */
    public static function config(): array
    {
        $config = [];
        $hasTable = self::hasSettingsTable();

        foreach (self::defaults() as $key => $default) {
            $raw = $hasTable
                ? Setting::get($key, null, self::GROUP, self::CONNECTION)
                : null;

            if ($raw === null) {
                $config[$key] = $default;
            } elseif (is_bool($default)) {
                $config[$key] = filter_var($raw, FILTER_VALIDATE_BOOLEAN);
            } elseif (is_int($default)) {
                $config[$key] = (int) $raw;
            } elseif (is_float($default)) {
                $config[$key] = (float) $raw;
            } else {
                $config[$key] = (string) $raw;
            }
        }

        // Normalisasi lebar kertas agar tetap dalam rentang wajar printer termal.
        $config['paper_width'] = min(120, max(30, (int) $config['paper_width']));
        $config['font_size'] = min(16, max(6, (float) $config['font_size']));

        return $config;
    }

    /** Simpan konfigurasi template ke tabel settings tenant. */
    public static function save(array $data): void
    {
        foreach (self::defaults() as $key => $default) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            if (is_bool($default)) {
                $value = $value ? '1' : '0';
            }

            Setting::put($key, $value, self::GROUP, self::CONNECTION);
        }
    }

    /**
     * Data siap-render untuk view partial `commerce::partials.thermal_receipt`.
     *
     * @return array{header: ?SellingHeader, config: array, mitra: mixed, cabang: ?Cabang, logoUrl: ?string, customer: mixed}
     */
    public static function viewData(?SellingHeader $header): array
    {
        $mitra = app()->bound('active_mitra') ? app('active_mitra') : null;

        // Logo: utamakan logo mitra, fallback ke logo aplikasi (setting `app`).
        $logoUrl = null;
        if ($mitra && $mitra->logo) {
            $logoUrl = Storage::url($mitra->logo);
        }
        if (! $logoUrl && self::hasSettingsTable()) {
            $appLogo = Setting::get('logo', null, 'app', self::CONNECTION);
            $logoUrl = $appLogo ? Storage::url($appLogo) : null;
        }

        return [
            'header'   => $header,
            'config'   => self::config(),
            'mitra'    => $mitra,
            'cabang'   => self::resolveCabang(),
            'logoUrl'  => $logoUrl,
            'customer' => $header?->customer,
        ];
    }

    /** Cabang aktif (session) atau cabang pertama pada database mitra. */
    protected static function resolveCabang(): ?Cabang
    {
        $id = session('active_cabang_id');
        if ($id) {
            $cabang = Cabang::find($id);
            if ($cabang) {
                return $cabang;
            }
        }

        return Cabang::query()->orderBy('name')->first();
    }

    /** Cek keberadaan tabel `settings` pada koneksi tenant (di-cache per request). */
    protected static function hasSettingsTable(): bool
    {
        static $exists = null;

        return $exists ??= Schema::connection(self::CONNECTION)->hasTable('settings');
    }
}
