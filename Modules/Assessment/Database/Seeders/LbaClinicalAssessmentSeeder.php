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
                        ['code' => 'CHIEF_COMPLAINT', 'label' => 'Keluhan utama pasien', 'label_en' => 'Patient chief complaint', 'label_ms' => 'Aduan utama pesakit', 'input_type' => 'textarea', 'required' => true],
                        ['code' => 'CURRENT_HISTORY', 'label' => 'Riwayat keluhan saat ini', 'label_en' => 'History of present complaint', 'label_ms' => 'Sejarah aduan semasa', 'input_type' => 'textarea'],
                        ['code' => 'MEDICAL_HISTORY', 'label' => 'Riwayat penyakit atau kondisi kesehatan', 'label_en' => 'Medical history or health conditions', 'label_ms' => 'Sejarah penyakit atau keadaan kesihatan', 'input_type' => 'textarea'],
                        ['code' => 'MEDICATION_HISTORY', 'label' => 'Obat atau suplemen yang sedang digunakan', 'label_en' => 'Current medications or supplements', 'label_ms' => 'Ubat atau suplemen yang sedang digunakan', 'input_type' => 'textarea'],
                        ['code' => 'ALLERGY_HISTORY', 'label' => 'Riwayat alergi', 'label_en' => 'Allergy history', 'label_ms' => 'Sejarah alahan', 'input_type' => 'textarea'],
                        ['code' => 'RELEVANT_LAB_HISTORY', 'label' => 'Riwayat pemeriksaan laboratorium yang relevan', 'label_en' => 'Relevant laboratory test history', 'label_ms' => 'Sejarah ujian makmal yang berkaitan', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'SAMPLE_REVIEW',
                    'name' => 'Pengambilan dan Persiapan Sampel',
                    'name_en' => 'Sample Collection and Preparation',
                    'name_ms' => 'Pengambilan dan Penyediaan Sampel',
                    'description' => 'Catatan prosedur pengambilan dan persiapan preparat. Detail operasional dapat pula disimpan pada entitas pemeriksaan LBA.',
                    'questions' => [
                        ['code' => 'SAMPLE_TYPE', 'label' => 'Jenis sampel', 'label_en' => 'Sample type', 'label_ms' => 'Jenis sampel', 'input_type' => 'select', 'required' => true,
                            'options' => [
                                ['label' => 'Darah kapiler', 'value' => 'capillary_blood'],
                                ['label' => 'Lainnya / sesuai protokol', 'value' => 'other'],
                            ]],
                        ['code' => 'COLLECTION_SITE', 'label' => 'Lokasi pengambilan sampel', 'label_en' => 'Sample collection site', 'label_ms' => 'Lokasi pengambilan sampel', 'input_type' => 'text'],
                        ['code' => 'SAMPLE_COLLECTION_NOTES', 'label' => 'Catatan pengambilan dan persiapan sampel', 'label_en' => 'Sample collection and preparation notes', 'label_ms' => 'Nota pengambilan dan penyediaan sampel', 'input_type' => 'textarea'],
                        ['code' => 'SLIDE_PREPARATION', 'label' => 'Catatan persiapan slide/preparat', 'label_en' => 'Slide/preparation notes', 'label_ms' => 'Nota penyediaan slaid/preparat', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'MICROSCOPIC_OBSERVATION',
                    'name' => 'Observasi Mikroskopis oleh Operator',
                    'name_en' => 'Microscopic Observation by Operator',
                    'name_ms' => 'Pemerhatian Mikroskopik oleh Operator',
                    'description' => 'Deskripsi kualitatif atas apa yang terlihat pada bidang pandang; bukan diagnosis penyakit.',
                    'questions' => [
                        ['code' => 'OBSERVATION_AREA', 'label' => 'Bidang pandang atau area yang diamati', 'label_en' => 'Field of view or observed area', 'label_ms' => 'Bidang pandangan atau kawasan yang diperhati', 'input_type' => 'text'],
                        ['code' => 'RBC_VISUAL_DESCRIPTION', 'label' => 'Deskripsi visual sel darah merah yang terlihat', 'label_en' => 'Visual description of observed red blood cells', 'label_ms' => 'Penerangan visual sel darah merah yang dilihat', 'input_type' => 'textarea'],
                        ['code' => 'CELL_DISTRIBUTION_DESCRIPTION', 'label' => 'Deskripsi distribusi atau pengelompokan sel yang terlihat', 'label_en' => 'Description of observed cell distribution or grouping', 'label_ms' => 'Penerangan taburan atau pengelompokan sel yang dilihat', 'input_type' => 'textarea'],
                        ['code' => 'VISIBLE_STRUCTURE_DESCRIPTION', 'label' => 'Deskripsi struktur lain yang terlihat', 'label_en' => 'Description of other observed structures', 'label_ms' => 'Penerangan struktur lain yang dilihat', 'input_type' => 'textarea'],
                        ['code' => 'MOTION_OBSERVATION', 'label' => 'Catatan pergerakan yang teramati (bila relevan dengan metode capture)', 'label_en' => 'Notes on observed motion (when relevant to the capture method)', 'label_ms' => 'Nota pergerakan yang diperhati (jika berkaitan dengan kaedah tangkapan)', 'input_type' => 'textarea'],
                        ['code' => 'OPERATOR_OBSERVATION', 'label' => 'Catatan observasi operator', 'label_en' => 'Operator observation notes', 'label_ms' => 'Nota pemerhatian operator', 'input_type' => 'textarea', 'required' => true],
                    ],
                ],
                [
                    'code' => 'IMAGE_QUALITY_REVIEW',
                    'name' => 'Penilaian Kualitas Dokumentasi',
                    'name_en' => 'Documentation Quality Assessment',
                    'name_ms' => 'Penilaian Kualiti Dokumentasi',
                    'description' => 'Penilaian kelayakan visual dokumentasi. File foto/video dan metadata teknis disimpan pada modul LBA.',
                    'questions' => [
                        ['code' => 'FOCUS_QUALITY', 'label' => 'Kualitas fokus gambar', 'label_en' => 'Image focus quality', 'label_ms' => 'Kualiti fokus imej', 'input_type' => 'select',
                            'options' => [
                                ['label' => 'Jelas', 'value' => 'clear'],
                                ['label' => 'Cukup', 'value' => 'acceptable'],
                                ['label' => 'Tidak fokus', 'value' => 'out_of_focus'],
                                ['label' => 'Tidak dapat dinilai', 'value' => 'not_assessable'],
                            ]],
                        ['code' => 'ILLUMINATION_QUALITY', 'label' => 'Kualitas pencahayaan', 'label_en' => 'Illumination quality', 'label_ms' => 'Kualiti pencahayaan', 'input_type' => 'select',
                            'options' => [
                                ['label' => 'Memadai', 'value' => 'adequate'],
                                ['label' => 'Terlalu terang', 'value' => 'overexposed'],
                                ['label' => 'Terlalu gelap', 'value' => 'underexposed'],
                                ['label' => 'Tidak merata', 'value' => 'uneven'],
                            ]],
                        ['code' => 'IMAGE_ARTIFACTS', 'label' => 'Artefak atau gangguan visual yang ditemukan', 'label_en' => 'Artifacts or visual disturbances found', 'label_ms' => 'Artifak atau gangguan visual yang ditemui', 'input_type' => 'textarea'],
                        ['code' => 'IMAGE_QUALITY_STATUS', 'label' => 'Kesimpulan kualitas dokumentasi', 'label_en' => 'Documentation quality conclusion', 'label_ms' => 'Kesimpulan kualiti dokumentasi', 'input_type' => 'select',
                            'options' => [
                                ['label' => 'Layak ditinjau', 'value' => 'reviewable'],
                                ['label' => 'Perlu dokumentasi ulang', 'value' => 'retake_required'],
                                ['label' => 'Tidak dapat dinilai', 'value' => 'not_assessable'],
                            ]],
                        ['code' => 'RETAKE_NOTES', 'label' => 'Catatan jika perlu pengambilan ulang', 'label_en' => 'Notes if a retake is needed', 'label_ms' => 'Nota jika perlu pengambilan semula', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'AI_REVIEW',
                    'name' => 'Peninjauan Hasil Analisis AI',
                    'name_en' => 'AI Analysis Result Review',
                    'name_ms' => 'Semakan Hasil Analisis AI',
                    'description' => 'Catatan peninjauan operator/klinisi terhadap keluaran AI. Hasil mentah, confidence, model dan status job disimpan pada tabel AI khusus.',
                    'questions' => [
                        ['code' => 'AI_OUTPUT_REVIEWED', 'label' => 'Apakah keluaran AI telah ditinjau oleh petugas?', 'label_en' => 'Has the AI output been reviewed by staff?', 'label_ms' => 'Adakah output AI telah disemak oleh petugas?', 'input_type' => 'radio',
                            'options' => [
                                ['label' => 'Ya', 'value' => 'yes'],
                                ['label' => 'Belum', 'value' => 'no'],
                                ['label' => 'Tidak tersedia', 'value' => 'not_available'],
                            ]],
                        ['code' => 'AI_REVIEWER_NOTES', 'label' => 'Catatan peninjau terhadap keluaran AI', 'label_en' => 'Reviewer notes on the AI output', 'label_ms' => 'Nota penyemak terhadap output AI', 'input_type' => 'textarea'],
                        ['code' => 'AI_DISCREPANCY_NOTES', 'label' => 'Catatan perbedaan antara keluaran AI dan observasi operator', 'label_en' => 'Notes on discrepancies between AI output and operator observation', 'label_ms' => 'Nota perbezaan antara output AI dan pemerhatian operator', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'CLINICAL_REVIEW',
                    'name' => 'Review Klinis',
                    'name_en' => 'Clinical Review',
                    'name_ms' => 'Semakan Klinikal',
                    'description' => 'Penilaian oleh tenaga kesehatan berwenang dengan mempertimbangkan anamnesis dan pemeriksaan tervalidasi.',
                    'questions' => [
                        ['code' => 'CLINICAL_REVIEW_NOTES', 'label' => 'Catatan review klinis', 'label_en' => 'Clinical review notes', 'label_ms' => 'Nota semakan klinikal', 'input_type' => 'textarea'],
                        ['code' => 'FURTHER_TEST_REQUIRED', 'label' => 'Apakah diperlukan pemeriksaan lanjutan yang tervalidasi?', 'label_en' => 'Is a validated follow-up test required?', 'label_ms' => 'Adakah ujian susulan yang disahkan diperlukan?', 'input_type' => 'radio',
                            'options' => [
                                ['label' => 'Ya', 'value' => 'yes'],
                                ['label' => 'Tidak', 'value' => 'no'],
                                ['label' => 'Belum dapat ditentukan', 'value' => 'undetermined'],
                            ]],
                        ['code' => 'FURTHER_TEST_NOTES', 'label' => 'Jenis pemeriksaan lanjutan atau alasan', 'label_en' => 'Type of follow-up test or reason', 'label_ms' => 'Jenis ujian susulan atau sebab', 'input_type' => 'textarea'],
                        ['code' => 'REVIEW_LIMITATIONS', 'label' => 'Keterbatasan pemeriksaan dan interpretasi', 'label_en' => 'Examination and interpretation limitations', 'label_ms' => 'Batasan pemeriksaan dan tafsiran', 'input_type' => 'textarea'],
                    ],
                ],
                [
                    'code' => 'PLAN_AND_EDUCATION',
                    'name' => 'Edukasi dan Rencana Tindak Lanjut',
                    'name_en' => 'Education and Follow-up Plan',
                    'name_ms' => 'Pendidikan dan Rancangan Susulan',
                    'description' => 'Informasi edukasi dan tindak lanjut yang ditetapkan oleh tenaga kesehatan.',
                    'questions' => [
                        ['code' => 'PATIENT_EDUCATION', 'label' => 'Edukasi yang diberikan kepada pasien', 'label_en' => 'Education provided to the patient', 'label_ms' => 'Pendidikan yang diberikan kepada pesakit', 'input_type' => 'textarea'],
                        ['code' => 'FOLLOW_UP_PLAN', 'label' => 'Rencana tindak lanjut', 'label_en' => 'Follow-up plan', 'label_ms' => 'Rancangan susulan', 'input_type' => 'textarea'],
                        ['code' => 'FOLLOW_UP_DATE', 'label' => 'Tanggal kontrol atau tindak lanjut (jika ada)', 'label_en' => 'Follow-up or control date (if any)', 'label_ms' => 'Tarikh kawalan atau susulan (jika ada)', 'input_type' => 'date'],
                        ['code' => 'FINAL_NOTES', 'label' => 'Catatan akhir', 'label_en' => 'Final notes', 'label_ms' => 'Nota akhir', 'input_type' => 'textarea'],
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
                    $question = AssessmentQuestion::updateOrCreate(
                        [
                            'section_id' => $section->id,
                            'code' => $questionData['code'],
                        ],
                        [
                            'label' => $questionData['label'],
                            'label_id' => $questionData['label'],
                            'label_en' => $questionData['label_en'] ?? null,
                            'label_ms' => $questionData['label_ms'] ?? null,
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
