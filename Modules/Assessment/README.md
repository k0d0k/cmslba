# LBA Assessment Module

Paket awal database Dynamic Medical Assessment untuk Laravel Modular Monolith.

## Isi
- 1 migration membuat 12 tabel.
- 12 Eloquent Models dengan ULID dan relationship.
- Seeder kategori dan template General Medical Check-Up.

## Instalasi
Salin folder `Entities`, `Database/Migrations`, dan `Database/Seeders` ke:
`Modules/Assessment/`

Pastikan namespace module sesuai PSR-4:
`Modules\\Assessment\\` => `Modules/Assessment/`

Jalankan:
```bash
php artisan migrate
php artisan db:seed --class="Modules\\Assessment\\Database\\Seeders\\AssessmentCategorySeeder"
php artisan db:seed --class="Modules\\Assessment\\Database\\Seeders\\GeneralAssessmentSeeder"
```

Jika migration module belum didaftarkan otomatis, daftarkan path migration melalui service provider/module loader yang digunakan proyek.

## Catatan integrasi
- `patient_id`, `branch_id`, `appointment_id`, `doctor_id`, `nurse_id`, dan kolom user tidak diberi FK karena tabel target berada di modul/koneksi lain. Tambahkan FK hanya jika tabel target berada pada database/koneksi yang sama dan nama tabelnya sudah dipastikan.
- Semua relasi internal modul menggunakan foreign ULID.
- Template yang sudah dipakai assessment harus diperlakukan immutable setelah published. Buat versi baru untuk perubahan pertanyaan.
- `assessment_answers.answer_value` menyimpan payload fleksibel; kolom bertipe disediakan untuk kebutuhan query numerik/boolean.
- Jika satu pertanyaan diulang dalam satu assessment, gunakan `group_instance` berbeda.
- Sesuaikan `patient_id` dan nama tabel eksternal dengan skema Patient/Appointment aktual proyek LBA.
- Tambahkan tenant scope atau koneksi tenant sesuai strategi tenancy proyek. Jangan mengandalkan `branch_id` sebagai pengganti isolasi tenant.
- Perlu validasi service agar template_id dan template_version_id memang saling berhubungan serta jawaban hanya mengacu ke pertanyaan dari versi template yang dipakai assessment.
