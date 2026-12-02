<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\TenantService;
use Modules\Mitra\Models\Mitra;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tenants:migrate', function (TenantService $tenantService) {
    $mitras = Mitra::query()->orderBy('id')->get();
    foreach ($mitras as $mitra) {
        $this->line("Migrating tenant {$mitra->name} ({$mitra->db_name})...");
        $tenantService->connect($mitra);

        try {
            $exitCode = Artisan::call('migrate', [
                '--path' => $tenantService->migrationPaths(),
                '--realpath' => true,
                '--database' => 'tenant',
                '--force' => true,
            ]);
            $this->output->write(Artisan::output());
            if ($exitCode !== 0) {
                $this->error("Migration tenant {$mitra->name} gagal.");
                return 1;
            }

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
            $this->info("Assessment templates seeded for {$mitra->name}.");
        } finally {
            $tenantService->disconnect();
        }
    }

    return 0;
})->purpose('Jalankan seluruh migrasi tenant dan seed template Assessment bawaan');
