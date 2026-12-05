<?php

namespace App\Services;

use Modules\Mitra\Models\Mitra;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Menangani database terpisah untuk setiap mitra (multi-tenant).
 *
 * Produksi (MySQL) : membuat database lbacloud_mitra_<uuid> (mendukung cPanel UAPI & SQL standar).
 * Sandbox (SQLite) : membuat file database/tenants/lbacloud_mitra_<uuid>.sqlite.
 */
class TenantService
{
    public function path(): string
    {
        return config('lbacloud.tenant_migration_path');
    }

    /**
     * Semua path migrasi untuk database mitra: folder inti (database/migrations/tenant)
     * digabung dengan subfolder `Tenant` milik setiap modul di Modules/.
     *
     * Konvensi Modular Native:
     *   Modules/<Nama>/Database/Migrations/*.php         -> migrasi pusat (central)
     *   Modules/<Nama>/Database/Migrations/Tenant/*.php  -> migrasi database mitra (tenant)
     */
    public function migrationPaths(): array
    {
        $paths = [];

        // Folder migrasi tenant inti (bila ada).
        $base = (string) $this->path();
        if (is_dir($base)) {
            $paths[] = $base;
        }

        // Migrasi tenant milik setiap modul.
        $moduleMigrations = glob(config('lbacloud.modules_path') . '/*/Database/Migrations/Tenant', GLOB_ONLYDIR) ?: [];
        foreach ($moduleMigrations as $dir) {
            $paths[] = $dir;
        }

        return array_values(array_unique($paths));
    }

    public function sqlitePath(Mitra $mitra): string
    {
        return database_path('tenants/' . $mitra->db_name . '.sqlite');
    }

    /** Aktifkan koneksi `tenant` ke database milik mitra tertentu. */
    public function connect(Mitra $mitra): void
    {
        $driver = config('database.connections.tenant.driver');

        $database = $driver === 'sqlite'
            ? $this->ensureSqlite($mitra)
            : $mitra->db_name;

        Config::set('database.connections.tenant.database', $database);
        DB::purge('tenant');
    }

    public function disconnect(): void
    {
        Config::set('database.connections.tenant.database', null);
        DB::purge('tenant');
    }

    protected function ensureSqlite(Mitra $mitra): string
    {
        $dir = database_path('tenants');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $this->sqlitePath($mitra);
        if (! file_exists($path)) {
            touch($path);
        }

        return $path;
    }

    /**
     * Provisioning mitra baru: buat database + jalankan migrasi khusus mitra.
     */
    public function provision(Mitra $mitra): void
    {
        $driver = config('database.connections.tenant.driver');

        if ($driver !== 'sqlite') {
            if ($this->useCpanelApi()) {
                $this->createDatabaseViaCpanel($mitra->db_name);
            } else {
                DB::connection('central')->statement(
                    "CREATE DATABASE IF NOT EXISTS `{$mitra->db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                );
            }
        }

        $this->connect($mitra);

        Artisan::call('migrate', [
            '--path'     => $this->migrationPaths(),
            '--realpath' => true,
            '--database' => 'tenant',
            '--force'    => true,
        ]);

        // Assessment menyediakan kategori dan satu template umum untuk tenant baru.
        Artisan::call('db:seed', [
            '--class' => \Modules\Assessment\Database\Seeders\AssessmentCategorySeeder::class,
            '--database' => 'tenant',
            '--force' => true,
        ]);
        Artisan::call('db:seed', [
            '--class' => \Modules\Assessment\Database\Seeders\GeneralAssessmentSeeder::class,
            '--database' => 'tenant',
            '--force' => true,
        ]);
        Artisan::call('db:seed', [
            '--class' => \Modules\Assessment\Database\Seeders\LbaClinicalAssessmentSeeder::class,
            '--database' => 'tenant',
            '--force' => true,
        ]);
    }

    /** Hapus database mitra (dipakai saat mitra dihapus). */
    public function drop(Mitra $mitra): void
    {
        $driver = config('database.connections.tenant.driver');

        if ($driver === 'sqlite') {
            $path = $this->sqlitePath($mitra);
            if (file_exists($path)) {
                @unlink($path);
            }
        } else {
            if ($this->useCpanelApi()) {
                $this->dropDatabaseViaCpanel($mitra->db_name);
            } else {
                DB::connection('central')->statement("DROP DATABASE IF EXISTS `{$mitra->db_name}`");
            }
        }
    }

    /**
     * Cek apakah konfigurasi cPanel UAPI aktif di .env.
     */
    protected function useCpanelApi(): bool
    {
        return ! empty(env('CPANEL_HOST'))
            && ! empty(env('CPANEL_USERNAME'))
            && ! empty(env('CPANEL_API_TOKEN'));
    }

    /**
     * Buat database dan berikan hak akses user MySQL melalui cPanel UAPI.
     */
    protected function createDatabaseViaCpanel(string $databaseName): void
    {
        $host       = env('CPANEL_HOST');
        $port       = env('CPANEL_PORT', 2083);
        $cpanelUser = env('CPANEL_USERNAME');
        $apiToken   = env('CPANEL_API_TOKEN');
        $dbUser     = config('database.connections.tenant.username', env('TENANT_DB_USERNAME'));

        $baseUrl = "https://{$host}:{$port}/execute/Mysql";
        $headers = [
            'Authorization' => "cpanel {$cpanelUser}:{$apiToken}",
        ];

        // 1. Buat database baru
        $createResponse = Http::withoutVerifying()
            ->withHeaders($headers)
            ->get("{$baseUrl}/create_database", [
                'name' => $databaseName,
            ]);

        if (! $createResponse->successful() || $createResponse->json('status') !== 1) {
            $errors = implode(', ', $createResponse->json('errors') ?? ['Gagal membuat database di cPanel']);
            throw new RuntimeException("cPanel UAPI create_database error ({$databaseName}): {$errors}");
        }

        // 2. Berikan hak akses penuh (ALL PRIVILEGES) ke user MySQL tenant
        $privResponse = Http::withoutVerifying()
            ->withHeaders($headers)
            ->get("{$baseUrl}/set_privileges_on_database", [
                'user'       => $dbUser,
                'database'   => $databaseName,
                'privileges' => 'ALL PRIVILEGES',
            ]);

        if (! $privResponse->successful() || $privResponse->json('status') !== 1) {
            $errors = implode(', ', $privResponse->json('errors') ?? ['Gagal mengatur hak akses database']);
            throw new RuntimeException("cPanel UAPI set_privileges error ({$databaseName}): {$errors}");
        }
    }

    /**
     * Hapus database melalui cPanel UAPI.
     */
    protected function dropDatabaseViaCpanel(string $databaseName): void
    {
        $host       = env('CPANEL_HOST');
        $port       = env('CPANEL_PORT', 2083);
        $cpanelUser = env('CPANEL_USERNAME');
        $apiToken   = env('CPANEL_API_TOKEN');

        $url = "https://{$host}:{$port}/execute/Mysql/delete_database";

        $response = Http::withoutVerifying()
            ->withHeaders([
                'Authorization' => "cpanel {$cpanelUser}:{$apiToken}",
            ])
            ->get($url, [
                'name' => $databaseName,
            ]);

        if (! $response->successful() || $response->json('status') !== 1) {
            $errors = implode(', ', $response->json('errors') ?? ['Gagal menghapus database di cPanel']);
            throw new RuntimeException("cPanel UAPI delete_database error ({$databaseName}): {$errors}");
        }
    }
}
