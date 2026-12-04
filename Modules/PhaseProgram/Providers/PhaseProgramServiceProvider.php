<?php

namespace Modules\PhaseProgram\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul PhaseProgram (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan route-nya sendiri
 * (Routes/web.php) dan memakai view bersama 'admin.crud' sehingga tidak
 * memiliki view sendiri.
 */
class PhaseProgramServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
    }
}