<?php

namespace Modules\Assessment\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Assessment\Entities\AssessmentCategory;
use Modules\Assessment\Entities\AssessmentTemplate;
use Modules\Assessment\Entities\AssessmentTemplateVersion;
use Modules\Assessment\Entities\AssessmentSection;
use Modules\Assessment\Entities\AssessmentQuestion;
use Modules\Assessment\Entities\AssessmentOption;

class GeneralAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        DB::connection('tenant')->transaction(function () {
            $category = AssessmentCategory::where('code', 'GENERAL')->firstOrFail();

            $template = AssessmentTemplate::firstOrCreate(
                ['code' => 'GENERAL-MCU'],
                [
                    'category_id' => $category->id,
                    'name' => 'General Medical Check-Up',
                    'description' => 'Template pemeriksaan kesehatan umum.',
                    'status' => 'published',
                    'is_default' => true,
                    'published_at' => now(),
                ]
            );

            $version = AssessmentTemplateVersion::firstOrCreate(
                ['template_id' => $template->id, 'version' => 1],
                ['status' => 'published', 'effective_from' => now()->toDateString(), 'published_at' => now()]
            );

            $sections = [
                [
                    'code' => 'ANAMNESIS',
                    'name' => 'Anamnesis',
                    'name_en' => 'Anamnesis',
                    'name_ms' => 'Anamnesis',
                    'questions' => [
                        ['code' => 'CHIEF_COMPLAINT', 'label' => 'Keluhan utama', 'label_en' => 'Chief complaint', 'label_ms' => 'Aduan utama', 'input_type' => 'textarea', 'data_type' => 'string', 'required' => true],
                        ['code' => 'MEDICAL_HISTORY', 'label' => 'Riwayat penyakit', 'label_en' => 'Medical history', 'label_ms' => 'Sejarah penyakit', 'input_type' => 'textarea', 'data_type' => 'string'],
                        ['code' => 'ALLERGY_HISTORY', 'label' => 'Riwayat alergi', 'label_en' => 'Allergy history', 'label_ms' => 'Sejarah alahan', 'input_type' => 'textarea', 'data_type' => 'string'],
                        ['code' => 'SMOKING', 'label' => 'Apakah pasien merokok?', 'label_en' => 'Does the patient smoke?', 'label_ms' => 'Adakah pesakit merokok?', 'input_type' => 'radio', 'data_type' => 'string',
                            'options' => [['label' => 'Ya', 'value' => 'yes'], ['label' => 'Tidak', 'value' => 'no']]],
                    ],
                ],
                [
                    'code' => 'PHYSICAL',
                    'name' => 'Pemeriksaan Fisik',
                    'name_en' => 'Physical Examination',
                    'name_ms' => 'Pemeriksaan Fizikal',
                    'questions' => [
                        ['code' => 'GENERAL_CONDITION', 'label' => 'Keadaan umum', 'label_en' => 'General condition', 'label_ms' => 'Keadaan umum', 'input_type' => 'select', 'data_type' => 'string',
                            'options' => [['label' => 'Baik', 'value' => 'good'], ['label' => 'Sedang', 'value' => 'moderate'], ['label' => 'Lemah', 'value' => 'poor']]],
                        ['code' => 'HEAD_NECK', 'label' => 'Kepala dan leher', 'label_en' => 'Head and neck', 'label_ms' => 'Kepala dan leher', 'input_type' => 'textarea', 'data_type' => 'string'],
                        ['code' => 'HEART', 'label' => 'Pemeriksaan jantung', 'label_en' => 'Cardiac examination', 'label_ms' => 'Pemeriksaan jantung', 'input_type' => 'textarea', 'data_type' => 'string'],
                        ['code' => 'LUNGS', 'label' => 'Pemeriksaan paru', 'label_en' => 'Lung examination', 'label_ms' => 'Pemeriksaan paru', 'input_type' => 'textarea', 'data_type' => 'string'],
                        ['code' => 'ABDOMEN', 'label' => 'Pemeriksaan abdomen', 'label_en' => 'Abdominal examination', 'label_ms' => 'Pemeriksaan abdomen', 'input_type' => 'textarea', 'data_type' => 'string'],
                    ],
                ],
                [
                    'code' => 'PLAN',
                    'name' => 'Kesimpulan dan Rencana',
                    'name_en' => 'Conclusion and Plan',
                    'name_ms' => 'Kesimpulan dan Rancangan',
                    'questions' => [
                        ['code' => 'CLINICAL_IMPRESSION', 'label' => 'Kesan klinis', 'label_en' => 'Clinical impression', 'label_ms' => 'Kesan klinikal', 'input_type' => 'textarea', 'data_type' => 'string'],
                        ['code' => 'RECOMMENDATION', 'label' => 'Rekomendasi', 'label_en' => 'Recommendation', 'label_ms' => 'Cadangan', 'input_type' => 'textarea', 'data_type' => 'string'],
                    ],
                ],
            ];

            foreach ($sections as $sectionIndex => $sectionData) {
                $section = AssessmentSection::updateOrCreate(
                    ['template_version_id' => $version->id, 'code' => $sectionData['code']],
                    [
                        'name' => $sectionData['name'],
                        'name_id' => $sectionData['name'],
                        'name_en' => $sectionData['name_en'] ?? null,
                        'name_ms' => $sectionData['name_ms'] ?? null,
                        'sort_order' => $sectionIndex + 1,
                    ]
                );

                foreach ($sectionData['questions'] as $questionIndex => $questionData) {
                    $question = AssessmentQuestion::updateOrCreate(
                        ['section_id' => $section->id, 'code' => $questionData['code']],
                        [
                            'label' => $questionData['label'],
                            'label_id' => $questionData['label'],
                            'label_en' => $questionData['label_en'] ?? null,
                            'label_ms' => $questionData['label_ms'] ?? null,
                            'input_type' => $questionData['input_type'],
                            'data_type' => $questionData['data_type'],
                            'is_required' => $questionData['required'] ?? false,
                            'is_active' => true,
                            'sort_order' => $questionIndex + 1,
                        ]
                    );

                    foreach (($questionData['options'] ?? []) as $optionIndex => $option) {
                        AssessmentOption::firstOrCreate(
                            ['question_id' => $question->id, 'value' => $option['value']],
                            ['label' => $option['label'], 'sort_order' => $optionIndex + 1]
                        );
                    }
                }
            }
        });
    }
}
