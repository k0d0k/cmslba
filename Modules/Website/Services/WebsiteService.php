<?php

namespace Modules\Website\Services;

/**
 * Struktur & nilai bawaan konten website/frontpage.
 * Konten bersifat multi-bahasa (id, en, ms) + media bersama.
 */
class WebsiteService
{
    /** Bahasa yang tersedia untuk konten website. */
    public static function locales(): array
    {
        return [
            'id' => ['label' => 'Indonesia', 'flag' => 'ID'],
            'en' => ['label' => 'English',   'flag' => 'EN'],
            'ms' => ['label' => 'Malaysia',  'flag' => 'MS-MY'],
        ];
    }

    /** Pilihan template tampilan frontpage (warna soft, elegant, kekinian). */
    public static function templates(): array
    {
        return [
            'default'  => 'Teal Klinis (bawaan)',
            'lba'      => 'LBA Klinis (Front Page)',
            'sage'     => 'Sage Soft',
            'sand'     => 'Sand Elegant',
            'lavender' => 'Lavender Modern',
            'sky'      => 'Sky Calm',
            'rose'     => 'Rose Elegant',
        ];
    }

    /**
     * Bagian (section) modular untuk template "LBA Klinis (Front Page)".
     * Urutan array menentukan urutan tampil di frontpage & editor.
     *  - numbered : item ditampilkan bernomor (alur kerja)
     *  - has_tag  : item punya label/badge (Tersedia, dll.)
     *  - has_sub  : item punya baris kecil di atas judul
     *  - has_note : section punya catatan di bawah daftar item
     */
    public static function sections(): array
    {
        return [
            'platform'        => ['label' => __('website.sec_platform'),        'numbered' => false, 'has_tag' => true,  'has_sub' => true,  'has_note' => true],
            'workflow'        => ['label' => __('website.sec_workflow'),        'numbered' => true,  'has_tag' => false, 'has_sub' => false, 'has_note' => false],
            'analysis'        => ['label' => __('website.sec_analysis'),        'numbered' => false, 'has_tag' => true,  'has_sub' => false, 'has_note' => true],
            'architecture'    => ['label' => __('website.sec_architecture'),    'numbered' => false, 'has_tag' => false, 'has_sub' => false, 'has_note' => false],
            'clinical_review' => ['label' => __('website.sec_clinical_review'), 'numbered' => false, 'has_tag' => false, 'has_sub' => false, 'has_note' => false],
            'security'        => ['label' => __('website.sec_security'),        'numbered' => false, 'has_tag' => false, 'has_sub' => false, 'has_note' => false],
        ];
    }

    /** Kerangka kosong satu section. */
    public static function blankSection(): array
    {
        return ['eyebrow' => '', 'title' => '', 'subtitle' => '', 'note' => '', 'items' => []];
    }

    /** Kerangka kosong untuk satu bahasa. */
    public static function blankLocale(): array
    {
        return [
            'hero' => [
                'eyebrow'     => '',
                'title'       => '',
                'subtitle'    => '',
                'button_text' => '',
                'button_url'  => '',
                'image'       => '',
            ],
            'services' => [],
            'features' => [],
            'faq'      => [],
            'sections' => [
                'platform'        => self::blankSection(),
                'workflow'        => self::blankSection(),
                'analysis'        => self::blankSection(),
                'architecture'    => self::blankSection(),
                'clinical_review' => self::blankSection(),
                'security'        => self::blankSection(),
            ],
            'cta'      => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
            'contact'  => ['email' => '', 'phone' => '', 'address' => '', 'map_embed' => ''],
            'seo'      => ['title' => '', 'description' => '', 'og_image' => ''],
        ];
    }

    /**
     * Konten bawaan (contoh) untuk website platform. Dipakai saat website
     * platform belum dibuat / belum diisi, agar frontpage tetap tampil rapi.
     */
    public static function defaultContent(): array
    {
        $mk = function (string $locale) {
            $t = [
                'id' => [
                    'hero' => [
                        'eyebrow'  => 'Integrated Clinical Intelligence',
                        'title'    => 'Platform klinis terintegrasi untuk operasional laboratorium',
                        'subtitle' => 'Pendaftaran pasien, pemeriksaan mikroskopis digital, peninjauan oleh tenaga ahli, dan laporan privat yang terkontrol dalam satu sistem.',
                    ],
                    'services' => [
                        ['title' => 'Principal', 'description' => 'Tata kelola platform: mitra, brand, langganan, modul, dan hak akses fitur dari satu tempat.', 'tag' => 'Tersedia'],
                        ['title' => 'Klinik',    'description' => 'Operasional harian: pasien, jadwal, pemeriksaan LBA, peninjauan hasil, dan dompet token AI.', 'tag' => 'Tersedia'],
                        ['title' => 'Pasien',    'description' => 'Portal ramah seluler untuk melihat jadwal dan hasil pemeriksaan.', 'tag' => 'Sebagian tersedia'],
                    ],
                    'features' => [
                        ['title' => 'Gambar mikroskopis privat', 'description' => 'Gambar asli disimpan privat dan tidak pernah diubah atau dipublikasikan.'],
                        ['title' => 'Peninjauan oleh manusia',   'description' => 'Saran AI tidak pernah final; keputusan klinis tetap di tangan tenaga ahli.'],
                        ['title' => 'Basis data mitra terisolasi', 'description' => 'Setiap mitra bekerja dalam batas datanya sendiri.'],
                        ['title' => 'Multi-mitra & multi-brand', 'description' => 'Satu deployment melayani banyak organisasi klinik.'],
                    ],
                    'faq' => [
                        ['question' => 'Apakah saran AI bersifat diagnosis?', 'answer' => 'Tidak. Saran AI hanya ditampilkan untuk dipertimbangkan dan wajib diverifikasi oleh operator atau peninjau berkualifikasi.'],
                        ['question' => 'Bagaimana data mitra disimpan?', 'answer' => 'Setiap mitra memiliki database terpisah sehingga data saling terisolasi.'],
                    ],
                    'sections' => [
                        'platform' => [
                            'eyebrow'  => 'Platform',
                            'title'    => 'Satu platform, tiga ruang kerja',
                            'subtitle' => 'LBA Cloud menyatukan tata kelola platform, operasional klinik, dan layanan pasien dalam satu sistem yang konsisten — dengan peran, izin, dan modul yang terkendali.',
                            'note'     => 'Segera hadir: pemesanan mandiri pasien, konsultasi & SINA chat, katalog produk & dompet token pasien, serta integrasi pembayaran masih dalam pengembangan.',
                            'items'    => [
                                ['title' => 'Principal', 'tag' => 'Tersedia', 'subtitle' => 'Tata kelola platform', 'description' => 'Kelola mitra, brand, langganan, modul yang terpasang, dan hak akses fitur dari satu tempat.'],
                                ['title' => 'Klinik', 'tag' => 'Tersedia', 'subtitle' => 'Operasional harian', 'description' => 'Pasien, jadwal, pemeriksaan LBA, peninjauan hasil, dan dompet token AI dalam alur kerja harian.'],
                                ['title' => 'Pasien', 'tag' => 'Sebagian tersedia', 'subtitle' => 'Portal pasien', 'description' => 'Portal ramah seluler untuk melihat jadwal dan hasil pemeriksaan; fitur layanan mandiri bertahap.'],
                            ],
                        ],
                        'workflow' => [
                            'eyebrow'  => 'Alur kerja',
                            'title'    => 'Alur pemeriksaan LBA digital',
                            'subtitle' => 'Setiap langkah tercatat dan dapat diaudit, sementara keputusan klinis tetap di tangan tenaga ahli.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Pendaftaran & jadwal', 'tag' => '', 'subtitle' => '', 'description' => 'Pasien dan janji temu dicatat pada mitra dan cabang yang terverifikasi.'],
                                ['title' => 'Unggah gambar privat', 'tag' => '', 'subtitle' => '', 'description' => 'Gambar mikroskopis (JPEG, PNG, WebP) disimpan privat; gambar asli tidak pernah diubah atau dipublikasikan.'],
                                ['title' => 'Analisis manual', 'tag' => '', 'subtitle' => '', 'description' => 'Operator menandai observasi (titik, persegi panjang, poligon) langsung pada gambar asli di ruang kerja mikroskop.'],
                                ['title' => 'Saran AI (opsional)', 'tag' => '', 'subtitle' => '', 'description' => 'Jika gateway visi AI dikonfigurasi, saran observasi ditampilkan tanpa peninjauan — bukan diagnosis.'],
                                ['title' => 'Peninjauan & laporan privat', 'tag' => '', 'subtitle' => '', 'description' => 'Peninjau manusia menyetujui, lalu versi laporan PDF privat dibuat dengan checksum SHA-256.'],
                            ],
                        ],
                        'analysis' => [
                            'eyebrow'  => 'Kemampuan analisis',
                            'title'    => 'Manual, AI, dan Hybrid',
                            'subtitle' => 'Tiga mode kerja dengan satu alur persetujuan manusia. Mode AI hanya aktif bila gateway AI dikonfigurasi untuk lingkungan tersebut.',
                            'note'     => 'Catatan penting: saran AI tidak divalidasi dan bukan diagnosis. Seluruh hasil harus diverifikasi oleh operator atau peninjau berkualifikasi sebelum digunakan secara klinis.',
                            'items'    => [
                                ['title' => 'Manual', 'tag' => 'Tersedia', 'subtitle' => '', 'description' => 'Analisis sepenuhnya oleh operator dengan alat anotasi pada gambar asli — tanpa ketergantungan pada layanan AI.'],
                                ['title' => 'AI', 'tag' => 'Bergantung konfigurasi', 'subtitle' => '', 'description' => 'Gateway visi AI menghasilkan saran observasi yang ditampilkan untuk dipertimbangkan, bukan diagnosis.'],
                                ['title' => 'Hybrid', 'tag' => 'Tersedia', 'subtitle' => '', 'description' => 'Menggabungkan anotasi manual dan saran AI dalam satu pemeriksaan untuk mempercepat peninjauan.'],
                            ],
                        ],
                        'architecture' => [
                            'eyebrow'  => 'Arsitektur',
                            'title'    => 'Multi-mitra & multi-brand',
                            'subtitle' => 'Satu deployment melayani banyak organisasi klinik. Setiap mitra bekerja dalam batas datanya sendiri.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Brand', 'tag' => '', 'subtitle' => '', 'description' => 'Identitas komersial dan identitas laporan pada PDF pasien. Sebuah brand bukan mitra dan tidak menyimpan data klinis.'],
                                ['title' => 'Mitra (Tenant)', 'tag' => '', 'subtitle' => '', 'description' => 'Organisasi klinik independen dengan basis datanya sendiri yang terisolasi dan siklus hidupnya sendiri.'],
                                ['title' => 'Cabang', 'tag' => '', 'subtitle' => '', 'description' => 'Setiap mitra dapat memiliki beberapa cabang beserta staf dan perannya masing-masing.'],
                                ['title' => 'Isolasi data', 'tag' => '', 'subtitle' => '', 'description' => 'Koneksi ke basis data mitra dipilih dan diverifikasi sesuai konteks; tidak ada akses lintas mitra.'],
                            ],
                        ],
                        'clinical_review' => [
                            'eyebrow'  => 'Peninjauan klinis',
                            'title'    => 'Peninjauan klinis & laporan privat',
                            'subtitle' => 'Persetujuan adalah tindakan manusia, dan laporan pasien tetap privat.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Kotak masuk peninjau', 'tag' => '', 'subtitle' => '', 'description' => 'Penilaian yang dikirim masuk ke antrean peninjauan khusus untuk peran peninjau.'],
                                ['title' => 'Pemisahan tugas', 'tag' => '', 'subtitle' => '', 'description' => 'Operator tidak dapat menyetujui pekerjaannya sendiri; peninjau lain yang menandatangani.'],
                                ['title' => 'Laporan versi immutabel', 'tag' => '', 'subtitle' => '', 'description' => 'Persetujuan menghasilkan versi laporan PDF pertama yang tidak berubah, lengkap dengan checksum SHA-256.'],
                                ['title' => 'Penyimpanan privat', 'tag' => '', 'subtitle' => '', 'description' => 'Laporan disimpan privat dan hanya dapat diakses melalui tautan terautentikasi — tidak ada tautan publik.'],
                            ],
                        ],
                        'security' => [
                            'eyebrow'  => 'Keamanan & privasi',
                            'title'    => 'Keamanan platform & privasi data',
                            'subtitle' => 'Privasi pasien dirancang sejak awal — bukan ditambahkan kemudian.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Basis data terisolasi', 'tag' => '', 'subtitle' => '', 'description' => 'Setiap mitra menggunakan basis data terpisah dengan migrasi dan siklus hidupnya sendiri.'],
                                ['title' => 'Penyimpanan privat', 'tag' => '', 'subtitle' => '', 'description' => 'Gambar mikroskopis dan laporan disimpan privat, tanpa tautan penyimpanan publik.'],
                                ['title' => 'Persetujuan pemrosesan gambar', 'tag' => '', 'subtitle' => '', 'description' => 'Pemrosesan gambar memerlukan persetujuan pemrosesan gambar yang dicatat secara eksplisit.'],
                                ['title' => 'Kendali akses berbasis peran', 'tag' => '', 'subtitle' => '', 'description' => 'Izin peran dan entitlement modul membatasi setiap tindakan di seluruh ruang kerja.'],
                                ['title' => 'Jejak audit', 'tag' => '', 'subtitle' => '', 'description' => 'Perubahan status, keputusan peninjauan, dan aktivasi modul tercatat.'],
                                ['title' => 'Tanpa diagnosis otomatis', 'tag' => '', 'subtitle' => '', 'description' => 'Platform tidak menampilkan diagnosis AI atau tingkat risiko penyakit yang belum divalidasi.'],
                            ],
                        ],
                    ],
                    'cta' => [
                        'eyebrow'  => '',
                        'title'    => 'Siap memulai?',
                        'subtitle' => 'Masuk ke ruang kerja staf atau portal pasien LBA Cloud.',
                    ],
                    'seo' => [
                        'title'       => 'LBA Cloud — Integrated Clinical Intelligence',
                        'description' => 'Platform klinis terintegrasi untuk operasional laboratorium LBA.',
                    ],
                ],
                'en' => [
                    'hero' => [
                        'eyebrow'  => 'Integrated Clinical Intelligence',
                        'title'    => 'An integrated clinical platform for laboratory operations',
                        'subtitle' => 'Patient registration, digital microscopy review by experts, and controlled private reports — all in one system.',
                    ],
                    'services' => [
                        ['title' => 'Principal', 'description' => 'Platform governance: partners, brands, subscriptions, modules, and feature access in one place.', 'tag' => 'Available'],
                        ['title' => 'Clinic',    'description' => 'Daily operations: patients, scheduling, LBA examinations, result review, and AI token wallet.', 'tag' => 'Available'],
                        ['title' => 'Patient',   'description' => 'A mobile-friendly portal to view schedules and examination results.', 'tag' => 'Partially available'],
                    ],
                    'features' => [
                        ['title' => 'Private microscopy images', 'description' => 'Original images are stored privately and never altered or published.'],
                        ['title' => 'Human review',              'description' => 'AI suggestions are never final; clinical decisions remain with experts.'],
                        ['title' => 'Isolated partner databases', 'description' => 'Each partner works within its own data boundary.'],
                        ['title' => 'Multi-partner & multi-brand', 'description' => 'A single deployment serves many clinical organisations.'],
                    ],
                    'faq' => [
                        ['question' => 'Are AI suggestions a diagnosis?', 'answer' => 'No. AI suggestions are shown for consideration only and must be verified by a qualified operator or reviewer.'],
                        ['question' => 'How is partner data stored?', 'answer' => 'Each partner has a separate database, so data stays isolated.'],
                    ],
                    'sections' => [
                        'platform' => [
                            'eyebrow'  => 'Platform',
                            'title'    => 'One platform, three workspaces',
                            'subtitle' => 'LBA Cloud unites platform governance, clinic operations, and patient services in one consistent system — with controlled roles, permissions, and modules.',
                            'note'     => 'Coming soon: patient self-booking, consultation & SINA chat, product catalogue & patient token wallet, and payment integration are still in development.',
                            'items'    => [
                                ['title' => 'Principal', 'tag' => 'Available', 'subtitle' => 'Platform governance', 'description' => 'Manage partners, brands, subscriptions, installed modules, and feature access in one place.'],
                                ['title' => 'Clinic', 'tag' => 'Available', 'subtitle' => 'Daily operations', 'description' => 'Patients, scheduling, LBA examinations, result review, and the AI token wallet in the daily workflow.'],
                                ['title' => 'Patient', 'tag' => 'Partially available', 'subtitle' => 'Patient portal', 'description' => 'A mobile-friendly portal to view schedules and examination results; self-service features come in stages.'],
                            ],
                        ],
                        'workflow' => [
                            'eyebrow'  => 'Workflow',
                            'title'    => 'Digital LBA examination workflow',
                            'subtitle' => 'Every step is recorded and auditable, while clinical decisions remain with experts.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Registration & scheduling', 'tag' => '', 'subtitle' => '', 'description' => 'Patients and appointments are recorded for a verified partner and branch.'],
                                ['title' => 'Upload private images', 'tag' => '', 'subtitle' => '', 'description' => 'Microscopy images (JPEG, PNG, WebP) are stored privately; originals are never altered or published.'],
                                ['title' => 'Manual analysis', 'tag' => '', 'subtitle' => '', 'description' => 'Operators mark observations (point, rectangle, polygon) directly on the original image in the microscope workspace.'],
                                ['title' => 'AI suggestions (optional)', 'tag' => '', 'subtitle' => '', 'description' => 'If a vision AI gateway is configured, suggested observations are shown without review — not a diagnosis.'],
                                ['title' => 'Review & private report', 'tag' => '', 'subtitle' => '', 'description' => 'A human reviewer approves, then a private PDF report version is generated with a SHA-256 checksum.'],
                            ],
                        ],
                        'analysis' => [
                            'eyebrow'  => 'Analysis capabilities',
                            'title'    => 'Manual, AI, and Hybrid',
                            'subtitle' => 'Three working modes with a single human approval flow. AI mode is only active when an AI gateway is configured for that environment.',
                            'note'     => 'Important: AI suggestions are not validated and are not a diagnosis. All results must be verified by a qualified operator or reviewer before clinical use.',
                            'items'    => [
                                ['title' => 'Manual', 'tag' => 'Available', 'subtitle' => '', 'description' => 'Analysis entirely by the operator using annotation tools on the original image — with no dependence on AI services.'],
                                ['title' => 'AI', 'tag' => 'Configuration-dependent', 'subtitle' => '', 'description' => 'The vision AI gateway produces suggested observations shown for consideration, not a diagnosis.'],
                                ['title' => 'Hybrid', 'tag' => 'Available', 'subtitle' => '', 'description' => 'Combines manual annotation and AI suggestions in one examination to speed up review.'],
                            ],
                        ],
                        'architecture' => [
                            'eyebrow'  => 'Architecture',
                            'title'    => 'Multi-partner & multi-brand',
                            'subtitle' => 'A single deployment serves many clinical organisations. Each partner works within its own data boundary.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Brand', 'tag' => '', 'subtitle' => '', 'description' => 'Commercial identity and report identity on patient PDFs. A brand is not a partner and does not store clinical data.'],
                                ['title' => 'Partner (Tenant)', 'tag' => '', 'subtitle' => '', 'description' => 'An independent clinical organisation with its own isolated database and life cycle.'],
                                ['title' => 'Branch', 'tag' => '', 'subtitle' => '', 'description' => 'Each partner can have multiple branches along with their own staff and roles.'],
                                ['title' => 'Data isolation', 'tag' => '', 'subtitle' => '', 'description' => 'Connection to a partner database is selected and verified by context; there is no cross-partner access.'],
                            ],
                        ],
                        'clinical_review' => [
                            'eyebrow'  => 'Clinical review',
                            'title'    => 'Clinical review & private reports',
                            'subtitle' => 'Approval is a human action, and patient reports stay private.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Review inbox', 'tag' => '', 'subtitle' => '', 'description' => 'Submitted assessments enter a dedicated review queue for the reviewer role.'],
                                ['title' => 'Separation of duties', 'tag' => '', 'subtitle' => '', 'description' => 'Operators cannot approve their own work; a different reviewer signs off.'],
                                ['title' => 'Immutable report versions', 'tag' => '', 'subtitle' => '', 'description' => 'Approval produces the first immutable PDF report version, complete with a SHA-256 checksum.'],
                                ['title' => 'Private storage', 'tag' => '', 'subtitle' => '', 'description' => 'Reports are stored privately and accessible only via authenticated links — no public links.'],
                            ],
                        ],
                        'security' => [
                            'eyebrow'  => 'Security & privacy',
                            'title'    => 'Platform security & data privacy',
                            'subtitle' => 'Patient privacy is designed in from the start — not added later.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Isolated databases', 'tag' => '', 'subtitle' => '', 'description' => 'Each partner uses a separate database with its own migrations and life cycle.'],
                                ['title' => 'Private storage', 'tag' => '', 'subtitle' => '', 'description' => 'Microscopy images and reports are stored privately, with no public storage links.'],
                                ['title' => 'Image processing consent', 'tag' => '', 'subtitle' => '', 'description' => 'Image processing requires an image-processing consent that is explicitly recorded.'],
                                ['title' => 'Role-based access control', 'tag' => '', 'subtitle' => '', 'description' => 'Role permissions and module entitlements constrain every action across the workspaces.'],
                                ['title' => 'Audit trail', 'tag' => '', 'subtitle' => '', 'description' => 'Status changes, review decisions, and module activations are recorded.'],
                                ['title' => 'No automated diagnosis', 'tag' => '', 'subtitle' => '', 'description' => 'The platform does not show AI diagnoses or unvalidated disease risk levels.'],
                            ],
                        ],
                    ],
                    'cta' => [
                        'eyebrow'  => '',
                        'title'    => 'Ready to get started?',
                        'subtitle' => 'Sign in to the staff workspace or the LBA Cloud patient portal.',
                    ],
                    'seo' => [
                        'title'       => 'LBA Cloud — Integrated Clinical Intelligence',
                        'description' => 'An integrated clinical platform for LBA laboratory operations.',
                    ],
                ],
                'ms' => [
                    'hero' => [
                        'eyebrow'  => 'Integrated Clinical Intelligence',
                        'title'    => 'Platform klinikal bersepadu untuk operasi makmal',
                        'subtitle' => 'Pendaftaran pesakit, semakan mikroskopi digital oleh pakar, dan laporan peribadi yang terkawal dalam satu sistem.',
                    ],
                    'services' => [
                        ['title' => 'Principal', 'description' => 'Tadbir urus platform: rakan kongsi, brand, langganan, modul, dan akses ciri di satu tempat.', 'tag' => 'Tersedia'],
                        ['title' => 'Klinik',    'description' => 'Operasi harian: pesakit, jadual, pemeriksaan LBA, semakan keputusan, dan dompet token AI.', 'tag' => 'Tersedia'],
                        ['title' => 'Pesakit',   'description' => 'Portal mesra mudah alih untuk melihat jadual dan keputusan pemeriksaan.', 'tag' => 'Sebahagian tersedia'],
                    ],
                    'features' => [
                        ['title' => 'Imej mikroskop peribadi', 'description' => 'Imej asal disimpan secara peribadi dan tidak pernah diubah atau diterbitkan.'],
                        ['title' => 'Semakan oleh manusia',    'description' => 'Cadangan AI tidak pernah muktamad; keputusan klinikal kekal di tangan pakar.'],
                        ['title' => 'Pangkalan data rakan terasing', 'description' => 'Setiap rakan beroperasi dalam sempadan datanya sendiri.'],
                        ['title' => 'Pelbagai rakan & brand', 'description' => 'Satu penyebaran melayani banyak organisasi klinik.'],
                    ],
                    'faq' => [
                        ['question' => 'Adakah cadangan AI satu diagnosis?', 'answer' => 'Tidak. Cadangan AI hanya dipaparkan untuk pertimbangan dan mesti disahkan oleh operator atau penyemak yang berkelayakan.'],
                        ['question' => 'Bagaimana data rakan disimpan?', 'answer' => 'Setiap rakan mempunyai pangkalan data berasingan, jadi data kekal terasing.'],
                    ],
                    'sections' => [
                        'platform' => [
                            'eyebrow'  => 'Platform',
                            'title'    => 'Satu platform, tiga ruang kerja',
                            'subtitle' => 'LBA Cloud menyatukan tadbir urus platform, operasi klinik, dan perkhidmatan pesakit dalam satu sistem yang konsisten — dengan peranan, kebenaran, dan modul yang terkawal.',
                            'note'     => 'Akan datang: tempahan kendiri pesakit, konsultasi & SINA chat, katalog produk & dompet token pesakit, serta integrasi pembayaran masih dalam pembangunan.',
                            'items'    => [
                                ['title' => 'Principal', 'tag' => 'Tersedia', 'subtitle' => 'Tadbir urus platform', 'description' => 'Urus rakan kongsi, brand, langganan, modul yang dipasang, dan akses ciri di satu tempat.'],
                                ['title' => 'Klinik', 'tag' => 'Tersedia', 'subtitle' => 'Operasi harian', 'description' => 'Pesakit, jadual, pemeriksaan LBA, semakan keputusan, dan dompet token AI dalam aliran kerja harian.'],
                                ['title' => 'Pesakit', 'tag' => 'Sebahagian tersedia', 'subtitle' => 'Portal pesakit', 'description' => 'Portal mesra mudah alih untuk melihat jadual dan keputusan pemeriksaan; ciri layan diri secara berperingkat.'],
                            ],
                        ],
                        'workflow' => [
                            'eyebrow'  => 'Aliran kerja',
                            'title'    => 'Aliran pemeriksaan LBA digital',
                            'subtitle' => 'Setiap langkah direkod dan boleh diaudit, sementara keputusan klinikal kekal di tangan pakar.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Pendaftaran & jadual', 'tag' => '', 'subtitle' => '', 'description' => 'Pesakit dan janji temu direkod pada rakan kongsi dan cawangan yang disahkan.'],
                                ['title' => 'Muat naik imej peribadi', 'tag' => '', 'subtitle' => '', 'description' => 'Imej mikroskop (JPEG, PNG, WebP) disimpan secara peribadi; imej asal tidak pernah diubah atau diterbitkan.'],
                                ['title' => 'Analisis manual', 'tag' => '', 'subtitle' => '', 'description' => 'Operator menandakan pemerhatian (titik, segi empat, poligon) terus pada imej asal di ruang kerja mikroskop.'],
                                ['title' => 'Cadangan AI (pilihan)', 'tag' => '', 'subtitle' => '', 'description' => 'Jika gateway visi AI dikonfigurasikan, cadangan pemerhatian dipaparkan tanpa semakan — bukan diagnosis.'],
                                ['title' => 'Semakan & laporan peribadi', 'tag' => '', 'subtitle' => '', 'description' => 'Penyemak manusia meluluskan, kemudian versi laporan PDF peribadi dijana dengan checksum SHA-256.'],
                            ],
                        ],
                        'analysis' => [
                            'eyebrow'  => 'Keupayaan analisis',
                            'title'    => 'Manual, AI, dan Hybrid',
                            'subtitle' => 'Tiga mod kerja dengan satu aliran kelulusan manusia. Mod AI hanya aktif jika gateway AI dikonfigurasikan untuk persekitaran tersebut.',
                            'note'     => 'Nota penting: cadangan AI tidak disahkan dan bukan diagnosis. Semua keputusan mesti disahkan oleh operator atau penyemak berkelayakan sebelum digunakan secara klinikal.',
                            'items'    => [
                                ['title' => 'Manual', 'tag' => 'Tersedia', 'subtitle' => '', 'description' => 'Analisis sepenuhnya oleh operator dengan alat anotasi pada imej asal — tanpa pergantungan pada perkhidmatan AI.'],
                                ['title' => 'AI', 'tag' => 'Bergantung konfigurasi', 'subtitle' => '', 'description' => 'Gateway visi AI menghasilkan cadangan pemerhatian yang dipaparkan untuk pertimbangan, bukan diagnosis.'],
                                ['title' => 'Hybrid', 'tag' => 'Tersedia', 'subtitle' => '', 'description' => 'Menggabungkan anotasi manual dan cadangan AI dalam satu pemeriksaan untuk mempercepat semakan.'],
                            ],
                        ],
                        'architecture' => [
                            'eyebrow'  => 'Arkitektur',
                            'title'    => 'Pelbagai rakan & brand',
                            'subtitle' => 'Satu penyebaran melayani banyak organisasi klinik. Setiap rakan beroperasi dalam sempadan datanya sendiri.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Brand', 'tag' => '', 'subtitle' => '', 'description' => 'Identiti komersial dan identiti laporan pada PDF pesakit. Brand bukan rakan dan tidak menyimpan data klinikal.'],
                                ['title' => 'Rakan (Tenant)', 'tag' => '', 'subtitle' => '', 'description' => 'Organisasi klinik bebas dengan pangkalan datanya sendiri yang terasing dan kitaran hayatnya sendiri.'],
                                ['title' => 'Cawangan', 'tag' => '', 'subtitle' => '', 'description' => 'Setiap rakan boleh mempunyai beberapa cawangan bersama staf dan peranannya masing-masing.'],
                                ['title' => 'Pengasingan data', 'tag' => '', 'subtitle' => '', 'description' => 'Sambungan ke pangkalan data rakan dipilih dan disahkan mengikut konteks; tiada akses merentas rakan.'],
                            ],
                        ],
                        'clinical_review' => [
                            'eyebrow'  => 'Semakan klinikal',
                            'title'    => 'Semakan klinikal & laporan peribadi',
                            'subtitle' => 'Kelulusan adalah tindakan manusia, dan laporan pesakit kekal peribadi.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Peti masuk penyemak', 'tag' => '', 'subtitle' => '', 'description' => 'Penilaian yang dihantar masuk ke baris gilir semakan khusus untuk peranan penyemak.'],
                                ['title' => 'Pemisahan tugas', 'tag' => '', 'subtitle' => '', 'description' => 'Operator tidak boleh meluluskan kerjanya sendiri; penyemak lain yang menandatangani.'],
                                ['title' => 'Versi laporan tidak boleh ubah', 'tag' => '', 'subtitle' => '', 'description' => 'Kelulusan menghasilkan versi laporan PDF pertama yang tidak berubah, lengkap dengan checksum SHA-256.'],
                                ['title' => 'Penyimpanan peribadi', 'tag' => '', 'subtitle' => '', 'description' => 'Laporan disimpan secara peribadi dan hanya boleh diakses melalui pautan yang disahkan — tiada pautan awam.'],
                            ],
                        ],
                        'security' => [
                            'eyebrow'  => 'Keselamatan & privasi',
                            'title'    => 'Keselamatan platform & privasi data',
                            'subtitle' => 'Privasi pesakit direka sejak awal — bukan ditambah kemudian.',
                            'note'     => '',
                            'items'    => [
                                ['title' => 'Pangkalan data terasing', 'tag' => '', 'subtitle' => '', 'description' => 'Setiap rakan menggunakan pangkalan data berasingan dengan migrasi dan kitaran hayatnya sendiri.'],
                                ['title' => 'Penyimpanan peribadi', 'tag' => '', 'subtitle' => '', 'description' => 'Imej mikroskop dan laporan disimpan secara peribadi, tanpa pautan penyimpanan awam.'],
                                ['title' => 'Persetujuan pemprosesan imej', 'tag' => '', 'subtitle' => '', 'description' => 'Pemprosesan imej memerlukan persetujuan pemprosesan imej yang direkod secara eksplisit.'],
                                ['title' => 'Kawalan akses berasaskan peranan', 'tag' => '', 'subtitle' => '', 'description' => 'Kebenaran peranan dan entitlement modul mengekang setiap tindakan di seluruh ruang kerja.'],
                                ['title' => 'Jejak audit', 'tag' => '', 'subtitle' => '', 'description' => 'Perubahan status, keputusan semakan, dan pengaktifan modul direkod.'],
                                ['title' => 'Tiada diagnosis automatik', 'tag' => '', 'subtitle' => '', 'description' => 'Platform tidak memaparkan diagnosis AI atau tahap risiko penyakit yang belum disahkan.'],
                            ],
                        ],
                    ],
                    'cta' => [
                        'eyebrow'  => '',
                        'title'    => 'Sedia bermula?',
                        'subtitle' => 'Masuk ke ruang kerja staf atau portal pesakit LBA Cloud.',
                    ],
                    'seo' => [
                        'title'       => 'LBA Cloud — Integrated Clinical Intelligence',
                        'description' => 'Platform klinikal bersepadu untuk operasi makmal LBA.',
                    ],
                ],
            ];

            $base = self::blankLocale();
            $seed = $t[$locale] ?? [];

            return array_replace_recursive($base, $seed);
        };

        return [
            'locales' => ['id' => $mk('id'), 'en' => $mk('en'), 'ms' => $mk('ms')],
            'media'   => [],
        ];
    }
}
