<?php

namespace Modules\Role\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleMenuSeeder extends Seeder
{
    public function run(): void
    {
        $rows = array (
  0 => 
  array (
    'id' => 1,
    'name' => 'admin_principal',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  1 => 
  array (
    'id' => 2,
    'name' => 'user_principal',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  2 => 
  array (
    'id' => 3,
    'name' => 'pemilik_mitra',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  3 => 
  array (
    'id' => 4,
    'name' => 'admin_mitra',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  4 => 
  array (
    'id' => 5,
    'name' => 'user_mitra',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  5 => 
  array (
    'id' => 6,
    'name' => 'staff_admin',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  6 => 
  array (
    'id' => 7,
    'name' => 'operator',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
  7 => 
  array (
    'id' => 8,
    'name' => 'keuangan_penjualan',
    'guard_name' => 'web',
    'created_at' => '2026-11-23 14:42:03',
    'updated_at' => '2026-11-23 14:42:03',
  ),
);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                DB::table('roles')->updateOrInsert(
                    ['id' => $row['id']],
                    $row
                );
            }
        });
    }
}
