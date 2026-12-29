<?php

namespace Modules\Resep\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Cabang\Models\Cabang;
use Modules\Consultation\Models\Consultation;
use Modules\Lba\Models\LbaAssessmentResult;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationAi;
use Modules\Resep\Models\PatientResep;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Rekam Medis (admin/rekam_medis) — Group Operasional Klinik, di bawah Resep.
 *
 * Layout & isi mengikuti menu Antrian Resep (admin/antrian-resep), dengan dua
 * perbedaan:
 *   1. Hanya menampilkan janji temu yang RESEP-nya sudah berstatus bukan `draft`
 *      (ready / dispensed / cancelled).
 *   2. Menyediakan tombol "Print Rekam Medis" per baris, yang mencetak lembar
 *      resep (sama dengan admin/resep/{id}/print) ditambah data konsultasi,
 *      pemeriksaan LBA, asesmen LBA, hasil analisis AI, dan gambar pemeriksaan
 *      LBA — masing-masing hanya bila datanya ada.
 *
 * Route didaftarkan oleh ResepServiceProvider (Routes/web.php).
 */
class RekamMedisController extends ResepQueueController
{
    protected string $view = 'resep::admin.rekam_medis';
    protected string $routeName = 'admin.rekam_medis';
    protected string $menuKey = 'rekam_medis';

    protected function title(): string
    {
        return __('resep.rekam_medis_title');
    }

    /**
     * Hanya status resep selain `draft` yang relevan untuk rekam medis, sehingga
     * kartu ringkasan tidak menampilkan status "Dibuat" (draft).
     */
    protected function statusOptions(): array
    {
        $options = parent::statusOptions();
        unset($options['draft']);

        return $options;
    }

    /**
     * Filter daftar Rekam Medis: hanya cabang (dalam mitra pengguna yang login)
     * dan status resep. Tanpa filter periode tanggal; mitra selalu mengikuti
     * mitra pengguna yang sedang login (lihat applyAccessScope()).
     */
    protected function filters(Request $request): array
    {
        return [
            'mitra_uuid' => $this->currentMitra()?->uuid,
            'branch_id'  => $request->input('branch_id'),
            'status'     => $request->input('status'),
        ];
    }

    /**
     * Halaman daftar Rekam Medis. Tanpa kartu ringkasan status, sehingga tidak
     * ada query rekap tambahan (tidak seperti Antrian Resep).
     */
    public function index()
    {
        $this->authorizeAbility('view');

        $mitra = $this->currentMitra();
        $filters = $this->filters(request());
        $filters['mitra_uuid'] = $filters['mitra_uuid'] ?: $mitra?->uuid;

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $filters,
            'hiddenColumns' => $this->hiddenColumns,
            'filterCabangs' => $this->scopeCabangForUser(Cabang::query())->orderBy('name')->get(),
        ]);
    }

    /**
     * Query janji temu yang layak ditampilkan pada Rekam Medis: sama seperti
     * Antrian Resep, namun hanya yang resep-nya sudah bukan `draft`.
     */
    protected function baseFilteredQuery(array $filters)
    {
        $query = parent::baseFilteredQuery($filters);

        return $query->whereIn('appointments.id', PatientResep::query()
            ->select('appointment_id')
            ->whereNotNull('appointment_id')
            ->where('status', '!=', 'draft'));
    }

    /**
     * Tabel data Rekam Medis. Kolom sama dengan Antrian Resep; kolom aksi hanya
     * menyediakan tombol "Print Rekam Medis" (tanpa tombol perubahan status).
     * Kartu ringkasan & query memakai implementasi induk (status non-draft).
     */
    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->addColumn('patient_number', fn ($row) => optional($row->patient)->patient_number ?: '-');
        $dt->editColumn('patient_id', fn ($row) => optional($row->patient)->name);
        $dt->editColumn('branch_id', fn ($row) => optional($row->branch)->name);
        $dt->editColumn('booking_date', fn ($row) => optional($row->booking_date)->format('d/m/Y H:i'));
        $dt->editColumn('service_type_id', fn ($row) => optional($row->serviceType)->name);

        $statusOptions = $this->statusOptions();
        $dt->editColumn('resep_status', fn ($row) => $row->resep_status
            ? ($statusOptions[$row->resep_status] ?? $row->resep_status)
            : '-');
        $dt->editColumn('resep_no_urut', fn ($row) => $row->resep_no_urut ?: '-');

        // Pencarian kolom relasi (nama) alih-alih id.
        $dt->filterColumn('patient_id', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('branch_id', fn ($q, $kw) => $q->whereHas('branch', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('service_type_id', fn ($q, $kw) => $q->whereHas('serviceType', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));

        // Aksi: hanya tombol "Print Rekam Medis" (resep sudah bukan draft).
        $dt->addColumn('actions', function ($row) {
            if (empty($row->resep_uuid)) {
                return '-';
            }

            return '<a href="' . route('admin.rekam_medis.print', $row->resep_uuid) . '" target="_blank" class="btn btn-sm btn-secondary">'
                . '<i data-lucide="printer"></i> ' . __('resep.print_rekam_medis') . '</a>';
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
    }

    /**
     * Cetak Rekam Medis (A4). Laporan mandiri siap cetak: header identitas
     * mitra & cabang (logo, telepon, email, alamat), data pasien, data janji
     * temu, data resep, ditambah data asesmen LBA (konsultasi, pemeriksaan LBA,
     * hasil asesmen indikator, gambar pemeriksaan, dan hasil analisis AI) bila
     * datanya ada.
     */
    public function print($slug)
    {
        $this->authorizeAbility('view');

        $record = PatientResep::with([
            'details.brand',
            'pelanggan',
            'signedBy', 'dispensingBy',
            'counter',
            'appointment.patient', 'appointment.branch', 'appointment.status', 'appointment.serviceType',
            'statusHistories' => fn ($q) => $q->with('changedBy')->orderBy('changed_at')->orderBy('created_at'),
        ])->where('uuid', $slug)->firstOrFail();

        $appointment = $record->appointment;
        $patient = $record->pelanggan ?: optional($appointment)->patient;
        $appointmentId = $record->appointment_id;

        // Pemeriksaan LBA terkait janji temu resep ini (bila ada).
        $examination = $appointmentId
            ? LbaExamination::with(['images', 'sample', 'operator', 'latestAssessment.brand'])
                ->where('appointment_id', $appointmentId)
                ->first()
            : null;

        // Konsultasi terkait janji temu resep ini (bila ada).
        $consultation = $appointmentId
            ? Consultation::where('appointment_id', $appointmentId)->first()
            : null;

        // Hasil asesmen indikator (halaman "Hasil Asesmen Indikator").
        $assessmentResults = $examination
            ? LbaAssessmentResult::with(['itemPemeriksaan', 'staffUser'])
                ->where('examinations_id', $examination->getKey())
                ->orderByDesc('created_at')
                ->get()
            : collect();

        // Asesmen LBA & hasil analisis AI (hanya bila ada pemeriksaan).
        // Analisis AI yang ditampilkan hanya yang berstatus aktif.
        $assessment = $examination ? $examination->latestAssessment : null;
        $aiAnalyses = $examination
            ? $examination->aiAnalyses()->where('status', LbaExaminationAi::STATUS_ACTIVE)->get()
            : collect();
        $lbaImages = $examination ? $examination->images : collect();

        return view('resep::admin.rekam_medis.print', [
            'routeName'         => $this->routeName,
            'title'             => __('resep.print_rekam_medis'),
            'resep'             => $record,
            'appointment'       => $appointment,
            'patient'           => $patient,
            'mitra'             => $this->currentMitra(),
            'cabang'            => $this->currentCabang(),
            'assessmentResults' => $assessmentResults,
            // Komponen asesmen LBA.
            'consultation'      => $consultation,
            'examination'       => $examination,
            'assessment'        => $assessment,
            'aiAnalyses'        => $aiAnalyses,
            'lbaImages'         => $lbaImages,
        ]);
    }
}
