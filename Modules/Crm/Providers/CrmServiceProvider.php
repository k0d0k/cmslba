<?php

namespace Modules\Crm\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul CRM (Modular Native).
 *
 * Modul ini mendaftarkan route-nya (Routes/web.php) dan view-nya
 * (Resources/views → namespace `crm`). Berisi menu CRM: Ulang Tahun Pasien,
 * Reminder Janji Temu, Reminder Minum Obat, Reminder Obat Habis, serta
 * pengaturan Template & Interval. Modul ini tidak memiliki migrasi sendiri —
 * template disimpan pada tabel `settings` database mitra (tenant).
 */
class CrmServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'crm');
    }
}
