<?php

namespace Modules\Pelanggan\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Pelanggan (Modular Native).
 *
 * Modul ini mendaftarkan sendiri route-nya (Routes/web.php) dan view-nya
 * (Resources/views → namespace `pelanggan`) sehingga bersifat mandiri. Index
 * memakai view bersama 'admin.crud', sedangkan form & dashboard pasien memakai
 * view modul. Migrasi tenant berada di
 * Modules/Pelanggan/Database/Migrations/Tenant dan dijalankan ke database mitra
 * (tenant) oleh App\Services\TenantService.
 */
class PelangganServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'pelanggan');
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        
    }
}
