# Assessment Module

Modul Dynamic Medical Assessment untuk Laravel Modular Monolith. Semua tabel dan model memakai koneksi tenant.

## Isi
- Master kategori/template dan versi template yang immutable setelah diterbitkan.
- Builder section, pertanyaan, opsi, assessment pasien, jawaban, vital signs, diagnosis, rencana, dan lampiran.
- Menu admin `Assessment` di grup LBA, sebelum menu Pemeriksaan LBA.
- Form assessment dinamis dari template terbit dan dashboard pasien dengan tab Janji Temu, Assessment, Pemeriksaan LBA, dan Chat SINA.
- Relasi nullable `pelanggan_id` ber-FK ke `pelanggans.id`; kolom `patient_id` ULID lama tetap dipertahankan untuk kompatibilitas.

## Instalasi
`AssessmentServiceProvider` memuat route, sedangkan migrasi di `Database/Migrations/Tenant` dijalankan saat tenant diprovisikan. Provisioning juga mengisi kategori dan template `GENERAL-MCU`.

Untuk menerapkan migrasi dan mengisi template Assessment pada seluruh tenant yang sudah ada, jalankan `php artisan tenants:migrate`.

## Catatan integrasi
- `patient_id`, `branch_id`, `appointment_id`, `doctor_id`, `nurse_id`, dan kolom user tetap menyimpan ID lintas modul tanpa FK. `pelanggan_id` menjadi FK tenant yang aman menuju tabel Pelanggan aktual.
- Semua relasi internal modul menggunakan foreign ULID.
- Template yang sudah dipakai assessment harus diperlakukan immutable setelah published. Buat versi baru untuk perubahan pertanyaan.
- `assessment_answers.answer_value` menyimpan payload fleksibel; kolom bertipe disediakan untuk kebutuhan query numerik/boolean.
- Jika satu pertanyaan diulang dalam satu assessment, gunakan `group_instance` berbeda.
- `appointments.patient_id` char(26) lama dipertahankan; `appointments.pelanggan_id` ditambahkan sebagai FK bigint ke Pelanggan. Pembuatan janji temu mengisi keduanya.
- Tenant database adalah batas isolasi data; jangan mengandalkan `branch_id` sebagai pengganti isolasi tenant.
- Perlu validasi service agar template_id dan template_version_id memang saling berhubungan serta jawaban hanya mengacu ke pertanyaan dari versi template yang dipakai assessment.
