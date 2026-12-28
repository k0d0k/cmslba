<?php

namespace Modules\Resep\Services;

use Illuminate\Support\Facades\Schema;
use Modules\Setting\Models\Setting;

/**
 * Template Resep (cetak A4) — 3 bahasa (Indonesia, English, Melayu).
 *
 * Konfigurasi disimpan pada tabel `settings` grup `resep_template` di database
 * mitra (tenant) — bukan database pusat — agar setiap mitra/tenant dapat
 * menyesuaikan tampilan resep cetaknya sendiri.
 *
 * Teks yang dapat diterjemahkan (judul, catatan header, catatan footer, ucapan
 * penutup) disimpan per bahasa (id/en/ms). Saat mencetak, nilai yang dipakai
 * mengikuti bahasa aktif aplikasi, dengan fallback ke `en` lalu `id`.
 */
class ResepTemplateService
{
    /** Grup penyimpanan setting pada tabel `settings`. */
    public const GROUP = 'resep_template';

    /** Koneksi database yang dipakai (database mitra). */
    public const CONNECTION = 'tenant';

    /** Bahasa yang didukung template. */
    public const LOCALES = ['id', 'en', 'ms'];

    /**
     * Definisi setting beserta nilai default. Tipe default menentukan casting
     * saat dibaca (bool/int/float/string).
     */
    public static function defaults(): array
    {
        return [
            // Judul dokumen per bahasa.
            'title_id' => 'RESEP',
            'title_en' => 'PRESCRIPTION',
            'title_ms' => 'PRESKRIPSI',

            // Bagian header (identitas mitra & cabang).
            'show_logo'    => true,
            'show_mitra'   => true,
            'show_cabang'  => true,
            'show_phone'   => true,
            'show_email'   => true,
            'show_address' => true,

            // Catatan pada header per bahasa (mis. slogan / info tambahan).
            'header_note_id' => '',
            'header_note_en' => '',
            'header_note_ms' => '',

            // Bagian isi resep.
            'show_diagnosis' => true,
            'show_note'      => true,

            // Teks laporan bebas (rich text / WYSIWYG) per bahasa, ditampilkan
            // di atas daftar obat. Bila kosong, bagian ini tidak dicetak.
            'report_html_id' => '',
            'report_html_en' => '',
            'report_html_ms' => '',

            // Catatan footer per bahasa (mis. ucapan penutup).
            'footer_note_id' => 'Semoga lekas sembuh.',
            'footer_note_en' => 'Get well soon.',
            'footer_note_ms' => 'Semoga cepat sembuh.',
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
     * Ambil teks multi-bahasa mengikuti bahasa aktif, dengan fallback ke `en`
     * lalu `id`. Contoh: pick($config, 'title') → title_<locale>.
     */
    public static function pick(array $config, string $prefix): string
    {
        $order = array_values(array_unique(array_merge(
            [app()->getLocale()],
            ['en', 'id', 'ms'],
        )));

        foreach ($order as $locale) {
            $key = $prefix . '_' . $locale;
            if (isset($config[$key]) && trim((string) $config[$key]) !== '') {
                return (string) $config[$key];
            }
        }

        return '';
    }

    /** Cek keberadaan tabel `settings` pada koneksi tenant (di-cache per request). */
    protected static function hasSettingsTable(): bool
    {
        static $exists = null;

        return $exists ??= Schema::connection(self::CONNECTION)->hasTable('settings');
    }
}
