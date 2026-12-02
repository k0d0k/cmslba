<?php

namespace Modules\Resep\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Resep (Modular Native).
 *
 * Modul ini mendaftarkan sendiri route-nya (Routes/web.php) dan tidak memiliki
 * view tersendiri; CRUD memakai view bersama `admin.crud`. Migrasi tenant berada
 * di Modules/Resep/Database/Migrations/Tenant dan dijalankan ke database mitra
 * oleh App\Services\TenantService.
 */
class ResepServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
    }
}
