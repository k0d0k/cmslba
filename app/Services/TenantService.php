<?php

namespace App\Services;

use Modules\Mitra\Models\Mitra;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

class TenantService
{
    public function path(): string
    {
        return config('lbacloud.tenant_migration_path');
    }

    /**
     * Mengambil seluruh folder migrasi tenant.
     */
    public function migrationPaths(): array
    {
        $paths = [];

        $base = (string) $this->path();

        if ($base !== '' && is_dir($base)) {
            $paths[] = $base;
        }

        $modulesPath = config('lbacloud.modules_path');

        if ($modulesPath && is_dir($modulesPath)) {
            $moduleMigrations = glob(
                rtrim($modulesPath, '/') . '/*/Database/Migrations/Tenant',
                GLOB_ONLYDIR
            ) ?: [];

            foreach ($moduleMigrations as $dir) {
                $paths[] = $dir;
            }
        }

        return array_values(array_unique($paths));
    }

    public function sqlitePath(Mitra $mitra): string
    {
        return database_path('tenants/' . $mitra->db_name . '.sqlite');
    }

    /**
     * Mengaktifkan koneksi tenant.
     */
    public function connect(Mitra $mitra): void
    {
        $driver = config('database.connections.tenant.driver');

        $database = $driver === 'sqlite'
            ? $this->ensureSqlite($mitra)
            : $mitra->db_name;

        Config::set('database.connections.tenant.database', $database);

        DB::purge('tenant');
        DB::reconnect('tenant');
    }

    /**
     * Memutus koneksi tenant.
     */
    public function disconnect(): void
    {
        DB::purge('tenant');

        Config::set('database.connections.tenant.database', null);
    }

    /**
     * Membuat file database SQLite jika belum tersedia.
     */
    protected function ensureSqlite(Mitra $mitra): string
    {
        $dir = database_path('tenants');

        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0775, true);
        }

        $path = $this->sqlitePath($mitra);

        if (! File::exists($path)) {
            File::put($path, '');
        }

        return $path;
    }

    /**
     * Provisioning database tenant.
     *
     * Aman dijalankan berulang kali (idempotent).
     */
    public function provision(Mitra $mitra): void
    {
        $databaseName = (string) $mitra->db_name;

        $this->validateDatabaseName($databaseName);

        $driver = config('database.connections.tenant.driver');

        try {
            // 1. Membuat database jika belum tersedia.
            if ($driver !== 'sqlite') {
                if ($this->useCpanelApi()) {
                    $this->createDatabaseViaCpanel($databaseName);
                } else {
                    DB::connection('central')->statement(
                        "CREATE DATABASE IF NOT EXISTS `{$databaseName}`
                         CHARACTER SET utf8mb4
                         COLLATE utf8mb4_unicode_ci"
                    );
                }
            }

            // 2. Mengaktifkan koneksi tenant.
            $this->connect($mitra);

            // 3. Menjalankan seluruh migrasi tenant.
            $migrationPaths = $this->migrationPaths();

            if (! empty($migrationPaths)) {
                $this->runArtisanOrFail('migrate', [
                    '--path'     => $migrationPaths,
                    '--realpath' => true,
                    '--database' => 'tenant',
                    '--force'    => true,
                ]);
            }

            // 4. Seeder master assessment.
            $seeders = [
                \Modules\Assessment\Database\Seeders\AssessmentCategorySeeder::class,
                \Modules\Assessment\Database\Seeders\GeneralAssessmentSeeder::class,
                \Modules\Assessment\Database\Seeders\LbaClinicalAssessmentSeeder::class,
            ];

            foreach ($seeders as $seeder) {
                if (! class_exists($seeder)) {
                    throw new RuntimeException(
                        "Seeder tenant tidak ditemukan: {$seeder}"
                    );
                }

                $this->runArtisanOrFail('db:seed', [
                    '--class'    => $seeder,
                    '--database' => 'tenant',
                    '--force'    => true,
                ]);
            }

        } catch (Throwable $e) {
            // Bersihkan koneksi jika provisioning gagal.
            $this->disconnect();

            throw $e;
        }
    }

    /**
     * Menjalankan perintah Artisan dan memeriksa hasilnya.
     */
    protected function runArtisanOrFail(string $command, array $arguments): void
    {
        $exitCode = Artisan::call($command, $arguments);

        if ($exitCode !== 0) {
            $output = trim(Artisan::output());

            throw new RuntimeException(
                "Gagal menjalankan Artisan {$command}: " .
                ($output ?: 'Terjadi kesalahan tanpa output.')
            );
        }
    }

    /**
     * Validasi nama database untuk keamanan SQL.
     */
    protected function validateDatabaseName(string $databaseName): void
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $databaseName)) {
            throw new RuntimeException(
                "Nama database tenant tidak valid: {$databaseName}"
            );
        }
    }

    /**
     * Memeriksa apakah integrasi cPanel aktif.
     */
    protected function useCpanelApi(): bool
    {
        return ! empty(env('CPANEL_HOST'))
            && ! empty(env('CPANEL_USERNAME'))
            && ! empty(env('CPANEL_API_TOKEN'));
    }

    /**
     * Membuat database jika belum ada dan memastikan privilege user.
     */
    protected function createDatabaseViaCpanel(string $databaseName): void
    {
        $this->validateDatabaseName($databaseName);

        $host = trim((string) env('CPANEL_HOST'));
        $host = preg_replace('#^https?://#i', '', $host);
        $host = rtrim($host, '/');

        $port = (int) env('CPANEL_PORT', 2083);

        $cpanelUser = env('CPANEL_USERNAME');
        $apiToken = env('CPANEL_API_TOKEN');

        $dbUser = config(
            'database.connections.tenant.username',
            env('TENANT_DB_USERNAME')
        );

        if (empty($dbUser)) {
            throw new RuntimeException(
                'TENANT_DB_USERNAME belum dikonfigurasi.'
            );
        }

        $baseUrl = "https://{$host}:{$port}/execute/Mysql";

        $headers = [
            'Authorization' => "cpanel {$cpanelUser}:{$apiToken}",
        ];

        $http = Http::withHeaders($headers)
            ->acceptJson()
            ->timeout(30)
            ->connectTimeout(10);

        // 1. Periksa database yang sudah ada.
        $listResponse = $http->get(
            "{$baseUrl}/list_databases"
        );

        $this->checkCpanelResponse(
            $listResponse,
            'list_databases',
            $databaseName
        );

        $databaseList = $listResponse->json('data') ?? [];

        $exists = collect($databaseList)->contains(
            function ($item) use ($databaseName) {
                if (is_string($item)) {
                    return $item === $databaseName;
                }

                if (is_array($item)) {
                    return ($item['database'] ?? null) === $databaseName;
                }

                return false;
            }
        );

        // 2. Buat database hanya jika belum ada.
        if (! $exists) {
            $createResponse = $http->get(
                "{$baseUrl}/create_database",
                [
                    'name' => $databaseName,
                ]
            );

            $this->checkCpanelResponse(
                $createResponse,
                'create_database',
                $databaseName
            );
        }

        // 3. Pastikan user tenant memiliki ALL PRIVILEGES.
        // Tetap dijalankan meskipun database sudah ada.
        $privResponse = $http->get(
            "{$baseUrl}/set_privileges_on_database",
            [
                'user'       => $dbUser,
                'database'   => $databaseName,
                'privileges' => 'ALL PRIVILEGES',
            ]
        );

        $this->checkCpanelResponse(
            $privResponse,
            'set_privileges_on_database',
            $databaseName
        );
    }

    /**
     * Validasi response cPanel UAPI.
     */
    protected function checkCpanelResponse(
        $response,
        string $action,
        string $databaseName
    ): void {
        if (! $response->successful()) {
            throw new RuntimeException(
                "cPanel UAPI {$action} HTTP error ({$databaseName}): " .
                $response->status() . ' ' . $response->body()
            );
        }

        if ((int) $response->json('status') !== 1) {
            $errors = $response->json('errors') ?? [];

            if (is_array($errors)) {
                $errors = implode(', ', $errors);
            }

            throw new RuntimeException(
                "cPanel UAPI {$action} error ({$databaseName}): " .
                ($errors ?: 'Operasi gagal.')
            );
        }
    }

    /**
     * Menghapus database tenant.
     */
    public function drop(Mitra $mitra): void
    {
        $databaseName = (string) $mitra->db_name;

        $this->validateDatabaseName($databaseName);

        $driver = config('database.connections.tenant.driver');

        if ($driver === 'sqlite') {
            $path = $this->sqlitePath($mitra);

            if (File::exists($path)) {
                File::delete($path);
            }

            return;
        }

        if ($this->useCpanelApi()) {
            $this->dropDatabaseViaCpanel($databaseName);
        } else {
            DB::connection('central')->statement(
                "DROP DATABASE IF EXISTS `{$databaseName}`"
            );
        }
    }

    /**
     * Menghapus database melalui cPanel UAPI.
     */
    protected function dropDatabaseViaCpanel(string $databaseName): void
    {
        $this->validateDatabaseName($databaseName);

        $host = trim((string) env('CPANEL_HOST'));
        $host = preg_replace('#^https?://#i', '', $host);
        $host = rtrim($host, '/');

        $port = (int) env('CPANEL_PORT', 2083);

        $cpanelUser = env('CPANEL_USERNAME');
        $apiToken = env('CPANEL_API_TOKEN');

        $url = "https://{$host}:{$port}/execute/Mysql/delete_database";

        $response = Http::withHeaders([
            'Authorization' => "cpanel {$cpanelUser}:{$apiToken}",
        ])
            ->acceptJson()
            ->timeout(30)
            ->connectTimeout(10)
            ->get($url, [
                'name' => $databaseName,
            ]);

        $this->checkCpanelResponse(
            $response,
            'delete_database',
            $databaseName
        );
    }
}
