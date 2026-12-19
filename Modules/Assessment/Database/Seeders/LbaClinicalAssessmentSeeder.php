<?php

namespace Modules\Assessment\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Assessment\Entities\AssessmentCategory;
use Modules\Assessment\Entities\AssessmentOption;
use Modules\Assessment\Entities\AssessmentQuestion;
use Modules\Assessment\Entities\AssessmentSection;
use Modules\Assessment\Entities\AssessmentTemplate;
use Modules\Assessment\Entities\AssessmentTemplateVersion;

/**
 * Template Assessment Klinis LBA (Live Blood Analysis).
 *
 * Mencakup anamnesis, pengambilan sampel, observasi mikroskopis,
 * penilaian kualitas dokumentasi, peninjauan hasil AI, review klinis,
 * serta edukasi dan rencana tindak lanjut.
 */
class LbaClinicalAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        DB::connection('tenant')->transaction(function (): void {
            $category = AssessmentCategory::updateOrCreate(
                ['code' => 'LBA'],
                [
                    'name' => 'Live Blood Analysis',
                    'description' => 'Kategori assessment untuk dokumentasi dan peninjauan observasi mikroskopis darah hidup.',
                    'icon' => 'microscope',
                    'is_active' => true,
                ]
            );

            $template = AssessmentTemplate::firstOrCreate(
                ['code' => 'LBA-CLINICAL-01'],
                [
                    'category_id' => $category->id,
                    'name' => 'Live Blood Analysis - Clinical Assessment',
                    'description' => 'Formulir anamnesis, dokumentasi observasi mikroskopis, peninjauan hasil AI, dan review klinis LBA.',
                    'status' => 'published',
                    'is_default' => true,
                    'published_at' => now(),
                ]
            );

            // Versi yang sudah dibuat tidak ditimpa saat seeder dijalankan ulang.
            // Buat versi baru jika struktur template perlu diubah setelah dipakai.
            $version = AssessmentTemplateVersion::firstOrCreate(
                ['template_id' => $template->id, 'version' => 1],
                [
                    'status' => 'published',
                    'effective_from' => now()->toDateString(),
                    'published_at' => now(),
                ]
            );

            $sections = [
                [
                    'code' => 'ANAMNESIS',
                    'name' => 'Anamnesis dan Riwayat Kesehatan',
                    'name_en' => 'Anamnesis and Health History',
                    'name_ms' => 'Anamnesis dan Sejarah Kesihatan',
                    'description' => 'Informasi keluhan dan riwayat kesehatan yang disampaikan pasien.',
                    'questions' => [
                        ['code' => 'CHIEF_COMPLAINT', 'label' => 'Keluhan utama pasien', 'input_type' => 'textarea', 'required' => true],
                        ['code' => 'CURRENT_HISTORY', 'label' => 'Riwayat keluhan saat ini', 'input_type' => 'textarea'],
                        ['code' => 'MEDICAL_HISTORY', 'label' => 'Riwayat penyakit atau kondisi kesehatan', 'input_type' => 'textarea'],
                        ['code' => 'MEDICATION_HISTORY', 'label' => 'Obat atau suplemen yang sedang digunakan', 'input_type' => 'textarea'],
                        ['code' => 'ALLERGY_HISTORY', 'label' => 'Riwayat alergi', 'input_type' => 'textarea'],
                        ['code' => 'RELEVANT_LAB_HISTORY', 'label' => 'Riwayat pemeriksaan laboratorium yang relevan', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'SAMPLE_REVIEW',
                    'name' => 'Pengambilan dan Persiapan Sampel',
                    'name_en' => 'Sample Collection and Preparation',
                    'name_ms' => 'Pengambilan dan Penyediaan Sampel',
                    'description' => 'Catatan prosedur pengambilan dan persiapan preparat. Detail operasional dapat pula disimpan pada entitas pemeriksaan LBA.',
                    'questions' => [
                        ['code' => 'SAMPLE_TYPE', 'label' => 'Jenis sampel', 'input_type' => 'select', 'required' => true,
                            'options' => [
                                ['label' => 'Darah kapiler', 'value' => 'capillary_blood'],
                                ['label' => 'Lainnya / sesuai protokol', 'value' => 'other'],
                            ]],
                        ['code' => 'COLLECTION_SITE', 'label' => 'Lokasi pengambilan sampel', 'input_type' => 'text'],
                        ['code' => 'SAMPLE_COLLECTION_NOTES', 'label' => 'Catatan pengambilan dan persiapan sampel', 'input_type' => 'textarea'],
                        ['code' => 'SLIDE_PREPARATION', 'label' => 'Catatan persiapan slide/preparat', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'MICROSCOPIC_OBSERVATION',
                    'name' => 'Observasi Mikroskopis oleh Operator',
                    'name_en' => 'Microscopic Observation by Operator',
                    'name_ms' => 'Pemerhatian Mikroskopik oleh Operator',
                    'description' => 'Deskripsi kualitatif atas apa yang terlihat pada bidang pandang; bukan diagnosis penyakit.',
                    'questions' => [
                        ['code' => 'OBSERVATION_AREA', 'label' => 'Bidang pandang atau area yang diamati', 'input_type' => 'text'],
                        ['code' => 'RBC_VISUAL_DESCRIPTION', 'label' => 'Deskripsi visual sel darah merah yang terlihat', 'input_type' => 'textarea'],
                        ['code' => 'CELL_DISTRIBUTION_DESCRIPTION', 'label' => 'Deskripsi distribusi atau pengelompokan sel yang terlihat', 'input_type' => 'textarea'],
                        ['code' => 'VISIBLE_STRUCTURE_DESCRIPTION', 'label' => 'Deskripsi struktur lain yang terlihat', 'input_type' => 'textarea'],
                        ['code' => 'MOTION_OBSERVATION', 'label' => 'Catatan pergerakan yang teramati (bila relevan dengan metode capture)', 'input_type' => 'textarea'],
                        ['code' => 'OPERATOR_OBSERVATION', 'label' => 'Catatan observasi operator', 'input_type' => 'textarea', 'required' => true],
                    ],
                ],
                [
                    'code' => 'IMAGE_QUALITY_REVIEW',
                    'name' => 'Penilaian Kualitas Dokumentasi',
                    'name_en' => 'Documentation Quality Assessment',
                    'name_ms' => 'Penilaian Kualiti Dokumentasi',
                    'description' => 'Penilaian kelayakan visual dokumentasi. File foto/video dan metadata teknis disimpan pada modul LBA.',
                    'questions' => [
                        ['code' => 'FOCUS_QUALITY', 'label' => 'Kualitas fokus gambar', 'input_type' => 'select',
                            'options' => [
                                ['label' => 'Jelas', 'value' => 'clear'],
                                ['label' => 'Cukup', 'value' => 'acceptable'],
                                ['label' => 'Tidak fokus', 'value' => 'out_of_focus'],
                                ['label' => 'Tidak dapat dinilai', 'value' => 'not_assessable'],
                            ]],
                        ['code' => 'ILLUMINATION_QUALITY', 'label' => 'Kualitas pencahayaan', 'input_type' => 'select',
                            'options' => [
                                ['label' => 'Memadai', 'value' => 'adequate'],
                                ['label' => 'Terlalu terang', 'value' => 'overexposed'],
                                ['label' => 'Terlalu gelap', 'value' => 'underexposed'],
                                ['label' => 'Tidak merata', 'value' => 'uneven'],
                            ]],
                        ['code' => 'IMAGE_ARTIFACTS', 'label' => 'Artefak atau gangguan visual yang ditemukan', 'input_type' => 'textarea'],
                        ['code' => 'IMAGE_QUALITY_STATUS', 'label' => 'Kesimpulan kualitas dokumentasi', 'input_type' => 'select',
                            'options' => [
                                ['label' => 'Layak ditinjau', 'value' => 'reviewable'],
                                ['label' => 'Perlu dokumentasi ulang', 'value' => 'retake_required'],
                                ['label' => 'Tidak dapat dinilai', 'value' => 'not_assessable'],
                            ]],
                        ['code' => 'RETAKE_NOTES', 'label' => 'Catatan jika perlu pengambilan ulang', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'AI_REVIEW',
                    'name' => 'Peninjauan Hasil Analisis AI',
                    'name_en' => 'AI Analysis Result Review',
                    'name_ms' => 'Semakan Hasil Analisis AI',
                    'description' => 'Catatan peninjauan operator/klinisi terhadap keluaran AI. Hasil mentah, confidence, model dan status job disimpan pada tabel AI khusus.',
                    'questions' => [
                        ['code' => 'AI_OUTPUT_REVIEWED', 'label' => 'Apakah keluaran AI telah ditinjau oleh petugas?', 'input_type' => 'radio',
                            'options' => [
                                ['label' => 'Ya', 'value' => 'yes'],
                                ['label' => 'Belum', 'value' => 'no'],
                                ['label' => 'Tidak tersedia', 'value' => 'not_available'],
                            ]],
                        ['code' => 'AI_REVIEWER_NOTES', 'label' => 'Catatan peninjau terhadap keluaran AI', 'input_type' => 'textarea'],
                        ['code' => 'AI_DISCREPANCY_NOTES', 'label' => 'Catatan perbedaan antara keluaran AI dan observasi operator', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'CLINICAL_REVIEW',
                    'name' => 'Review Klinis',
                    'name_en' => 'Clinical Review',
                    'name_ms' => 'Semakan Klinikal',
                    'description' => 'Penilaian oleh tenaga kesehatan berwenang dengan mempertimbangkan anamnesis dan pemeriksaan tervalidasi.',
                    'questions' => [
                        ['code' => 'CLINICAL_REVIEW_NOTES', 'label' => 'Catatan review klinis', 'input_type' => 'textarea'],
                        ['code' => 'FURTHER_TEST_REQUIRED', 'label' => 'Apakah diperlukan pemeriksaan lanjutan yang tervalidasi?', 'input_type' => 'radio',
                            'options' => [
                                ['label' => 'Ya', 'value' => 'yes'],
                                ['label' => 'Tidak', 'value' => 'no'],
                                ['label' => 'Belum dapat ditentukan', 'value' => 'undetermined'],
                            ]],
                        ['code' => 'FURTHER_TEST_NOTES', 'label' => 'Jenis pemeriksaan lanjutan atau alasan', 'input_type' => 'textarea'],
                        ['code' => 'REVIEW_LIMITATIONS', 'label' => 'Keterbatasan pemeriksaan dan interpretasi', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'PLAN_AND_EDUCATION',
                    'name' => 'Edukasi dan Rencana Tindak Lanjut',
                    'name_en' => 'Education and Follow-up Plan',
                    'name_ms' => 'Pendidikan dan Rancangan Susulan',
                    'description' => 'Informasi edukasi dan tindak lanjut yang ditetapkan oleh tenaga kesehatan.',
                    'questions' => [
                        ['code' => 'PATIENT_EDUCATION', 'label' => 'Edukasi yang diberikan kepada pasien', 'input_type' => 'textarea'],
                        ['code' => 'FOLLOW_UP_PLAN', 'label' => 'Rencana tindak lanjut', 'input_type' => 'textarea'],
                        ['code' => 'FOLLOW_UP_DATE', 'label' => 'Tanggal kontrol atau tindak lanjut (jika ada)', 'input_type' => 'date'],
                        ['code' => 'FINAL_NOTES', 'label' => 'Catatan akhir', 'input_type' => 'textarea'],
                    ],
                ],
            ];

            foreach ($sections as $sectionIndex => $sectionData) {
                $section = AssessmentSection::updateOrCreate(
                    [
                        'template_version_id' => $version->id,
                        'code' => $sectionData['code'],
                    ],
                    [
                        'name' => $sectionData['name'],
                        'name_id' => $sectionData['name'],
                        'name_en' => $sectionData['name_en'] ?? null,
                        'name_ms' => $sectionData['name_ms'] ?? null,
                        'description' => $sectionData['description'] ?? null,
                        'sort_order' => $sectionIndex + 1,
                        'is_repeatable' => false,
                    ]
                );

                foreach ($sectionData['questions'] as $questionIndex => $questionData) {
                    $question = AssessmentQuestion::firstOrCreate(
                        [
                            'section_id' => $section->id,
                            'code' => $questionData['code'],
                        ],
                        [
                            'label' => $questionData['label'],
                            'description' => $questionData['description'] ?? null,
                            'input_type' => $questionData['input_type'],
                            'data_type' => $questionData['data_type'] ?? 'string',
                            'unit' => $questionData['unit'] ?? null,
                            'placeholder' => $questionData['placeholder'] ?? null,
                            'validation_rules' => $questionData['validation_rules'] ?? null,
                            'is_required' => $questionData['required'] ?? false,
                            'is_active' => true,
                            'sort_order' => $questionIndex + 1,
                        ]
                    );

                    foreach (($questionData['options'] ?? []) as $optionIndex => $optionData) {
                        AssessmentOption::firstOrCreate(
                            [
                                'question_id' => $question->id,
                                'value' => $optionData['value'],
                            ],
                            [
                                'label' => $optionData['label'],
                                'sort_order' => $optionIndex + 1,
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }
        });
    }
}
