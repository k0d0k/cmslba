<?php

namespace Modules\ItemPemeriksaan\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemPemeriksaanSeeder extends Seeder
{
    public function run(): void
    {
        $rows = array (
  0 => 
  array (
    'id' => 1,
    'name' => 'ASTHMA,PARU PARU,TBC',
    'is_active' => 1,
    'slug' => 'asthmaparu-parutbc',
    'created_at' => '2026-12-04 11:58:27',
    'updated_at' => '2026-12-04 11:58:27',
  ),
  1 => 
  array (
    'id' => 2,
    'name' => 'ASAM URAT (GOUT)',
    'is_active' => 1,
    'slug' => 'asam-urat-gout',
    'created_at' => '2026-12-04 11:58:44',
    'updated_at' => '2026-12-04 11:58:44',
  ),
  2 => 
  array (
    'id' => 3,
    'name' => 'AMBEIEN (WASIR)',
    'is_active' => 1,
    'slug' => 'ambeien-wasir',
    'created_at' => '2026-12-04 11:59:02',
    'updated_at' => '2026-12-04 11:59:02',
  ),
  3 => 
  array (
    'id' => 4,
    'name' => 'ALERGI BATERI  (BASOFIL)',
    'is_active' => 1,
    'slug' => 'alergi-bateri-basofil',
    'created_at' => '2026-12-04 11:59:22',
    'updated_at' => '2026-12-04 11:59:22',
  ),
  4 => 
  array (
    'id' => 5,
    'name' => 'DARAH RENDAH/ DARAH TINGGI',
    'is_active' => 1,
    'slug' => 'darah-rendah-darah-tinggi',
    'created_at' => '2026-12-04 11:59:39',
    'updated_at' => '2026-12-04 11:59:39',
  ),
  5 => 
  array (
    'id' => 6,
    'name' => 'AGREGRASI (DEGENERATIF)',
    'is_active' => 1,
    'slug' => 'agregrasi-degeneratif',
    'created_at' => '2026-12-04 11:59:48',
    'updated_at' => '2026-12-04 11:59:48',
  ),
  6 => 
  array (
    'id' => 7,
    'name' => 'DIABETES (GULA) BIBIT GULA',
    'is_active' => 1,
    'slug' => 'diabetes-gula-bibit-gula',
    'created_at' => '2026-12-04 12:00:20',
    'updated_at' => '2026-12-04 12:00:20',
  ),
  7 => 
  array (
    'id' => 8,
    'name' => 'AGREGRASI TROMBOSIT',
    'is_active' => 1,
    'slug' => 'agregrasi-trombosit',
    'created_at' => '2026-12-04 12:03:03',
    'updated_at' => '2026-12-04 12:03:03',
  ),
  8 => 
  array (
    'id' => 9,
    'name' => 'RACUN DARAH (HEMOLISIS)',
    'is_active' => 1,
    'slug' => 'racun-darah-hemolisis',
    'created_at' => '2026-12-04 12:03:12',
    'updated_at' => '2026-12-04 12:03:12',
  ),
  9 => 
  array (
    'id' => 10,
    'name' => 'INFEKSI / RADANG / SINUSITIS',
    'is_active' => 1,
    'slug' => 'infeksi-radang-sinusitis',
    'created_at' => '2026-12-04 12:03:19',
    'updated_at' => '2026-12-04 12:03:19',
  ),
  10 => 
  array (
    'id' => 11,
    'name' => 'JANTUNG / PEMBENGKAKAN',
    'is_active' => 1,
    'slug' => 'jantung-pembengkakan',
    'created_at' => '2026-12-04 12:03:26',
    'updated_at' => '2026-12-04 12:03:26',
  ),
  11 => 
  array (
    'id' => 12,
    'name' => 'KOLESTROL (LDL)',
    'is_active' => 1,
    'slug' => 'kolestrol-ldl',
    'created_at' => '2026-12-04 12:03:38',
    'updated_at' => '2026-12-04 12:03:38',
  ),
  12 => 
  array (
    'id' => 13,
    'name' => 'KEPUTIHAN / KEWANITAAN /PROSTAT',
    'is_active' => 1,
    'slug' => 'keputihan-kewanitaan-prostat',
    'created_at' => '2026-12-04 12:03:47',
    'updated_at' => '2026-12-04 12:03:47',
  ),
  13 => 
  array (
    'id' => 14,
    'name' => 'TRIGLISERIDA',
    'is_active' => 1,
    'slug' => 'trigliserida',
    'created_at' => '2026-12-04 12:03:54',
    'updated_at' => '2026-12-04 12:03:54',
  ),
  14 => 
  array (
    'id' => 15,
    'name' => 'LEUKIMIA / LUPUS/LEUKOSIT',
    'is_active' => 1,
    'slug' => 'leukimia-lupusleukosit',
    'created_at' => '2026-12-04 12:04:04',
    'updated_at' => '2026-12-04 12:04:04',
  ),
  15 => 
  array (
    'id' => 16,
    'name' => 'REGENERASI SEL',
    'is_active' => 1,
    'slug' => 'regenerasi-sel',
    'created_at' => '2026-12-04 12:04:14',
    'updated_at' => '2026-12-04 12:04:14',
  ),
  16 => 
  array (
    'id' => 17,
    'name' => 'PARASIT /HERPES/ EXIM',
    'is_active' => 1,
    'slug' => 'parasit-herpes-exim',
    'created_at' => '2026-12-04 12:04:24',
    'updated_at' => '2026-12-04 12:04:24',
  ),
  17 => 
  array (
    'id' => 18,
    'name' => 'PENCERNAAN,LIMPA,LAMBUNG',
    'is_active' => 1,
    'slug' => 'pencernaanlimpalambung',
    'created_at' => '2026-12-04 12:04:33',
    'updated_at' => '2026-12-04 12:04:33',
  ),
  18 => 
  array (
    'id' => 19,
    'name' => 'USUS 12 JARI,USUS BESAR,LIVER',
    'is_active' => 1,
    'slug' => 'usus-12-jariusus-besarliver',
    'created_at' => '2026-12-04 12:04:43',
    'updated_at' => '2026-12-04 12:04:43',
  ),
  19 => 
  array (
    'id' => 20,
    'name' => 'STRESS GINJAL (DEHIDRASI)',
    'is_active' => 1,
    'slug' => 'stress-ginjal-dehidrasi',
    'created_at' => '2026-12-04 12:04:51',
    'updated_at' => '2026-12-04 12:04:51',
  ),
  20 => 
  array (
    'id' => 21,
    'name' => 'REMATIK (KRAM,KESEMUTAN)',
    'is_active' => 1,
    'slug' => 'rematik-kramkesemutan',
    'created_at' => '2026-12-04 12:04:59',
    'updated_at' => '2026-12-04 12:04:59',
  ),
  21 => 
  array (
    'id' => 22,
    'name' => 'CANCER,TUMOR,LIPOMA',
    'is_active' => 1,
    'slug' => 'cancertumorlipoma',
    'created_at' => '2026-12-04 12:05:06',
    'updated_at' => '2026-12-04 12:05:06',
  ),
  22 => 
  array (
    'id' => 23,
    'name' => 'RADIKAL BEBAS(POIKILOTOSITE)',
    'is_active' => 1,
    'slug' => 'radikal-bebaspoikilotosite',
    'created_at' => '2026-12-04 12:05:14',
    'updated_at' => '2026-12-04 12:05:14',
  ),
  23 => 
  array (
    'id' => 24,
    'name' => 'KERACUNAN, DARAH KOTOR',
    'is_active' => 1,
    'slug' => 'keracunan-darah-kotor',
    'created_at' => '2026-12-04 12:05:22',
    'updated_at' => '2026-12-04 12:05:22',
  ),
  24 => 
  array (
    'id' => 25,
    'name' => 'MIGRAIN / VERTIGO',
    'is_active' => 1,
    'slug' => 'migrain-vertigo',
    'created_at' => '2026-12-04 12:05:28',
    'updated_at' => '2026-12-04 12:05:28',
  ),
  25 => 
  array (
    'id' => 26,
    'name' => 'KURANG ZAT BESI (MIKROSITE)',
    'is_active' => 1,
    'slug' => 'kurang-zat-besi-mikrosite',
    'created_at' => '2026-12-04 12:05:37',
    'updated_at' => '2026-12-04 12:05:37',
  ),
  26 => 
  array (
    'id' => 27,
    'name' => 'PLAK PENYUMBATAN (STROKE)',
    'is_active' => 1,
    'slug' => 'plak-penyumbatan-stroke',
    'created_at' => '2026-12-04 12:05:47',
    'updated_at' => '2026-12-04 12:05:47',
  ),
  27 => 
  array (
    'id' => 28,
    'name' => 'PELENGKETAN (DARAH) KENTAL',
    'is_active' => 1,
    'slug' => 'pelengketan-darah-kental',
    'created_at' => '2026-12-04 12:05:59',
    'updated_at' => '2026-12-04 12:05:59',
  ),
  28 => 
  array (
    'id' => 29,
    'name' => 'RED CRYSTAL (TENGGOROKAN)',
    'is_active' => 1,
    'slug' => 'red-crystal-tenggorokan',
    'created_at' => '2026-12-04 12:06:06',
    'updated_at' => '2026-12-04 12:06:06',
  ),
  29 => 
  array (
    'id' => 30,
    'name' => 'GETAH BENIH KELENJAR (YEAST)',
    'is_active' => 1,
    'slug' => 'getah-benih-kelenjar-yeast',
    'created_at' => '2026-12-04 12:06:14',
    'updated_at' => '2026-12-04 12:06:14',
  ),
);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                // Kolom `short` belum diisi pada data awal; default sementara memakai id.
                $row['short'] ??= (string) $row['id'];
                // Terjemahan bahasa Indonesia diisi dari nama lama.
                $row['name_id'] ??= $row['name'];

                DB::table('item_pemeriksaans')->updateOrInsert(
                    ['id' => $row['id']],
                    $row
                );
            }
        });
    }
}
