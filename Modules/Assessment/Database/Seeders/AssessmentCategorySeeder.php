<?php

namespace Modules\Assessment\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Assessment\Entities\AssessmentCategory;

class AssessmentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'GENERAL', 'name' => 'General Medical Check-Up', 'icon' => 'stethoscope'],
            ['code' => 'CARDIO', 'name' => 'Cardiovascular Assessment', 'icon' => 'heart-pulse'],
            ['code' => 'RESP', 'name' => 'Respiratory Assessment', 'icon' => 'activity'],
            ['code' => 'NEURO', 'name' => 'Neurological Assessment', 'icon' => 'brain'],
            ['code' => 'DENTAL', 'name' => 'Dental Assessment', 'icon' => 'smile'],
            ['code' => 'PHYSIO', 'name' => 'Physiotherapy Assessment', 'icon' => 'accessibility'],
        ];

        foreach ($rows as $row) {
            AssessmentCategory::updateOrCreate(
                ['code' => $row['code']],
                [...$row, 'is_active' => true]
            );
        }
    }
}
