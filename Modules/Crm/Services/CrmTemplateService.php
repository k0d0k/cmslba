<?php

namespace Modules\Crm\Services;

use Illuminate\Support\Facades\Schema;
use Modules\Setting\Models\Setting;

/**
 * Template CRM — teks pengingat (ucapan ulang tahun, reminder janji temu,
 * reminder minum obat, reminder obat habis) beserta interval waktu.
 *
 * Teks tersedia dalam 3 bahasa (Indonesia, English, Melayu) dan interval waktu
 * dapat disesuaikan. Konfigurasi disimpan pada tabel `settings` grup `crm` di
 * database mitra (tenant) sehingga setiap mitra dapat menyesuaikan sendiri.
 */
class CrmTemplateService
{
    /** Grup penyimpanan setting pada tabel `settings`. */
    public const GROUP = 'crm';

    /** Koneksi database yang dipakai (database mitra). */
    public const CONNECTION = 'tenant';

    /** Bahasa yang didukung template. */
    public const LOCALES = ['id', 'en', 'ms'];

    /** Kunci jenis CRM (awalan field template & interval). */
    public const TYPES = ['birthday', 'appointment', 'medication', 'medication_out'];

    /**
     * Definisi setting beserta nilai default. Tipe default menentukan casting
     * saat dibaca (bool/int/float/string).
     */
    public static function defaults(): array
    {
        return [
            // 1. Ucapan Ulang Tahun (interval = hari sebelum ulang tahun; 0 = hari H).
            'birthday_template_id' => 'Selamat ulang tahun, {nama}! Semoga panjang umur dan sehat selalu. 🎉',
            'birthday_template_en' => 'Happy birthday, {nama}! Wishing you a long life and great health. 🎉',
            'birthday_template_ms' => 'Selamat hari lahir, {nama}! Semoga panjang umur dan sentiasa sihat. 🎉',
            'birthday_interval'    => 0,

            // 2. Reminder Janji Temu (interval = hari sebelum jadwal; H-1 = 1).
            'appointment_template_id' => 'Halo {nama}, mengingatkan janji temu Anda pada {tanggal} pukul {jam} di {cabang}. Mohon datang tepat waktu.',
            'appointment_template_en' => 'Hi {nama}, this is a reminder of your appointment on {tanggal} at {jam} at {cabang}. Please come on time.',
            'appointment_template_ms' => 'Hai {nama}, peringatan temujanji anda pada {tanggal} jam {jam} di {cabang}. Sila datang tepat pada masanya.',
            'appointment_interval'    => 1,

            // 3. Reminder Minum Obat (interval = hari setelah resep diserahkan; H+1 = 1).
            'medication_template_id' => 'Halo {nama}, jangan lupa minum obat sesuai anjuran. Semoga lekas sembuh.',
            'medication_template_en' => 'Hi {nama}, please remember to take your medicine as prescribed. Get well soon.',
            'medication_template_ms' => 'Hai {nama}, jangan lupa makan ubat mengikut nasihat. Semoga cepat sembuh.',
            'medication_interval'    => 1,

            // 4. Reminder Obat Habis (interval = hari setelah resep diserahkan; H-30 = 30).
            'medication_out_template_id' => 'Halo {nama}, obat Anda diperkirakan akan habis. Silakan lakukan pembelian ulang bila diperlukan.',
            'medication_out_template_en' => 'Hi {nama}, your medicine is expected to run out soon. Please consider a refill if needed.',
            'medication_out_template_ms' => 'Hai {nama}, ubat anda dijangka akan habis. Sila buat pembelian semula jika perlu.',
            'medication_out_interval'    => 30,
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

            Setting::put($key, $data[$key], self::GROUP, self::CONNECTION);
        }
    }

    /**
     * Ambil teks multi-bahasa mengikuti bahasa aktif, dengan fallback ke `en`
     * lalu `id`. Contoh: pick($config, 'birthday_template') → birthday_template_<locale>.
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

    /**
     * Susun pesan siap kirim untuk sebuah jenis CRM: pilih teks sesuai bahasa
     * aktif, lalu ganti placeholder ({nama}, {tanggal}, {jam}, {cabang}, {mitra}).
     */
    public static function message(array $config, string $type, array $vars = []): string
    {
        $text = self::pick($config, $type . '_template');

        return self::render($text, $vars);
    }

    /** Ganti placeholder pada sebuah teks template. */
    public static function render(string $text, array $vars): string
    {
        $replacements = [];
        foreach ($vars as $key => $value) {
            $replacements['{' . $key . '}'] = (string) $value;
        }

        // Placeholder yang tidak dikirim dikosongkan agar tidak tampil mentah.
        foreach (['nama', 'tanggal', 'jam', 'cabang', 'mitra'] as $key) {
            if (! isset($replacements['{' . $key . '}'])) {
                $replacements['{' . $key . '}'] = '';
            }
        }

        return trim(strtr($text, $replacements));
    }

    /** Interval (hari) untuk sebuah jenis CRM. */
    public static function interval(array $config, string $type): int
    {
        return (int) ($config[$type . '_interval'] ?? 0);
    }

    /** Cek keberadaan tabel `settings` pada koneksi tenant (di-cache per request). */
    protected static function hasSettingsTable(): bool
    {
        static $exists = null;

        return $exists ??= Schema::connection(self::CONNECTION)->hasTable('settings');
    }
}
