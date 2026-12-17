<?php

namespace Modules\ProductKowledge\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul ProductKowledge (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan route-nya sendiri
 * (Routes/web.php), view-nya (Resources/views → namespace `product_knowledge`)
 * dan migrasinya. Index memakai view bersama 'admin.crud', sedangkan tampilan
 * Q&A memakai view modul.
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
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'product_knowledge');
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
    }
}