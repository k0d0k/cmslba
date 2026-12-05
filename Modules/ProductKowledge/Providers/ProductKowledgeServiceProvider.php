<?php

namespace Modules\ProductKowledge\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul ProductKowledge (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan route-nya sendiri
 * (Routes/web.php) dan memakai view bersama 'admin.crud' sehingga tidak
 * memiliki view sendiri.
 */
class ProductKowledgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'productkowledge');
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
    }
}