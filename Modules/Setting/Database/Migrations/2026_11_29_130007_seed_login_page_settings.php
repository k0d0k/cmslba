<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        if (! Schema::connection('central')->hasTable('settings')) {
            return;
        }

        $now = now();
        DB::connection('central')->table('settings')->insertOrIgnore([
            [
                'group' => 'app',
                'key' => 'login_background',
                'value' => 'radial-gradient(120% 90% at 100% 100%, rgba(8, 127, 128, .35) 0%, rgba(8, 127, 128, 0) 55%), radial-gradient(90% 70% at 0 0, rgba(8, 127, 128, .18) 0%, rgba(8, 127, 128, 0) 60%), linear-gradient(135deg, #102b3d 0%, #14283d 58%, #0b454e 100%)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'group' => 'app',
                'key' => 'login_greeting',
                'value' => "Integrated Clinical\nIntelligence",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'group' => 'app',
                'key' => 'login_description',
                'value' => 'Satu platform untuk operasional klinik yang aman dan terhubung — dari janji temu, pemeriksaan LBA, hingga hasil dan konsultasi',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        if (! Schema::connection('central')->hasTable('settings')) {
            return;
        }

        DB::connection('central')->table('settings')
            ->where('group', 'app')
            ->whereIn('key', ['login_background', 'login_greeting', 'login_description'])
            ->delete();
    }
};
