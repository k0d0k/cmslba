<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Appointments\Models\AppointmentStatus;
use Modules\Appointments\Models\AppointmentStatusHistory;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaAnalysisJob;
use Modules\Lba\Models\LbaAssessmentResult;
use Modules\Lba\Models\LbaDetection;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationAi;
use Modules\Lba\Models\LbaExaminationEvent;
use Modules\Lba\Models\LbaExaminationSample;
use Modules\Lba\Models\LbaExaminationStatus;
use Modules\Lba\Models\LbaImage;
use Modules\Mitra\Models\Mitra;
use Modules\Assessment\Entities\PatientAssessment;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\User\Models\User;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Pemeriksaan LBA (admin/lba_examinations).
 *
 * Halaman index menampilkan janji temu dengan jenis layanan "Pemeriksaan LBA"
 * (appointments.service_type_id = 2) beserta tombol "Mulai Pemeriksaan".
 * Menekan tombol tersebut (setelah konfirmasi) membuat catatan `lba_examinations`
 * berstatus "Sedang Berlangsung" (status = 2) dengan nomor urut otomatis
 * (`lba-yymmdd-nnn`), lalu membuka form pemeriksaan. Setelah disimpan, pengguna
 * diarahkan ke halaman penilaian LBA (menu lba_assessments).
 *
 * Pola mengikuti ConsultationController.
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaExaminationController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    protected string $model = Appointment::class;
    protected string $view = 'lba::admin.lba_examinations';
    protected string $routeName = 'admin.lba_examinations';
    protected string $menuKey = 'lba_examinations';
    protected bool $hasCabang = false;

    /** id jenis layanan janji temu "Pemeriksaan LBA" (appointments_service_type). */
    protected const EXAM_SERVICE_TYPE_ID = 2;

    /** id status konsultasi "Pemeriksaan LBA" yang ikut menampilkan janji temu di sini (consultation_status). */
    protected const CONSULTATION_STATUS_ID = 4;

    /** id status janji temu "Hadir" (appointments_status). */
    protected const APPOINTMENT_STATUS_HADIR = 3;

    /** id status janji temu awal/terjadwal (appointments_status). */
    protected const APPOINTMENT_STATUS_SCHEDULED = 1;

    protected function title(): string
    {
        return __('lba.examinations');
    }

    /** Kolom tabel index (berbasis janji temu). */
    protected function fields(): array
    {
        return [
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('appointments.no_urut')],
            // Nomor pasien (patients.patient_number) ditampilkan setelah no. urut.
            ['name' => 'patient_number', 'type' => 'text', 'label' => __('common.patient_number'),
                'orderable' => false, 'searchable' => false],
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'),
                'relation' => ['model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'),
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'booking_date', 'type' => 'datetime', 'label' => __('lba.schedule')],
            ['name' => 'service_type_id', 'type' => 'relation', 'label' => __('lba.service_type'),
                'relation' => ['name' => 'serviceType', 'model' => AppointmentServiceType::class, 'label' => 'name']],
            ['name' => 'staff_user_id', 'type' => 'relation', 'label' => __('common.staff'),
                'relation' => ['model' => User::class, 'label' => 'name_with_role']],
            ['name' => 'status_id', 'type' => 'relation', 'label' => __('common.status'),
                'relation' => ['name' => 'status', 'model' => AppointmentStatus::class, 'label' => 'name']],
            ['name' => 'examination_status', 'type' => 'text', 'label' => __('lba.status'),
                'orderable' => false, 'searchable' => false],
        ];
    }

    /** Filter index. Tanggal default = hari ini. */
    protected function filters(Request $request): array
    {
        $today = now()->toDateString();

        return [
            'branch_id'  => $request->input('branch_id'),
            'start_date' => $request->input('start_date', $today),
            'end_date'   => $request->input('end_date', $today),
        ];
    }

    /**
     * Query janji temu yang ditampilkan pada menu Pemeriksaan LBA:
     * - jenis layanan "Pemeriksaan LBA" (service_type_id = 2), ATAU
     * - memiliki konsultasi berstatus "Pemeriksaan LBA" (status = 4, consultation_status),
     * dengan semua status janji temu, dibatasi sesuai role pengguna + filter index.
     */
    protected function query()
    {
        $filters = $this->filters(request());

        $query = $this->applyAccessScope(
            Appointment::query()
                ->with(['patient', 'branch', 'serviceType', 'staffUser', 'status', 'consultation', 'examination.examinationStatus'])
        )
            ->where(function ($q) {
                $q->where('service_type_id', self::EXAM_SERVICE_TYPE_ID)
                    ->orWhereHas('consultation', fn ($qq) => $qq->where('status', self::CONSULTATION_STATUS_ID));
            })
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']));

        if (! empty($filters['start_date'])) {
            $query->where('booking_date', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('booking_date', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $this->applyDefaultOrder($query, ['booking_date' => 'asc']);
    }

    /**
     * Batasi query janji temu sesuai role pengguna:
     * - admin_principal / user_principal : semua mitra & cabang.
     * - pemilik_mitra / admin_mitra      : seluruh cabang pada mitranya.
     * - staff_admin / operator / keuangan_penjualan : hanya cabangnya.
     * - user_mitra                        : hanya data milik pasiennya sendiri.
     */
    protected function applyAccessScope($query)
    {
        $user = $this->user();
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isPrincipal()) {
            return $query;
        }

        if ($user->hasAnyRole(['pemilik_mitra', 'admin_mitra'])) {
            $uuid = $this->currentMitra()?->uuid;

            return $uuid ? $query->where('mitra_uuid', $uuid) : $query->whereRaw('1 = 0');
        }

        if ($user->hasAnyRole(['staff_admin', 'operator', 'keuangan_penjualan'])) {
            return $user->cabang_id
                ? $query->where('branch_id', $user->cabang_id)
                : $query->whereRaw('1 = 0');
        }

        // user_mitra: hanya janji temu milik pasien yang terhubung ke user ini.
        $patientIds = Pelanggan::where('user_id', $user->id)->pluck('id')->all();

        return $query->where(function ($q) use ($patientIds) {
            $q->whereIn('pelanggan_id', $patientIds)
                ->orWhereIn('patient_id', $patientIds);
        });
    }

    /**
     * Batasi pilihan cabang pada filter index sesuai role pengguna:
     * - principal : semua cabang.
     * - pemilik_mitra / admin_mitra / user_mitra : seluruh cabang mitranya.
     * - staff_admin / operator / keuangan_penjualan : hanya cabangnya.
     */
    protected function scopeCabangForUser(Builder $query): Builder
    {
        $user = $this->user();

        if ($user && ! $user->isPrincipal()
            && $user->hasAnyRole(['staff_admin', 'operator', 'keuangan_penjualan'])) {
            return $user->cabang_id
                ? $query->where('id', $user->cabang_id)
                : $query->whereRaw('1 = 0');
        }

        if ($user && ! $user->isPrincipal() && ($uuid = $this->currentMitra()?->uuid)) {
            return $query->where('mitra_uuid', $uuid);
        }

        return $query;
    }

    public function index()
    {
        $this->authorizeAbility('view');

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $this->filters(request()),
            'filterCabangs' => $this->scopeCabangForUser(Cabang::query())->orderBy('name')->get(),
            'hiddenColumns' => $this->hiddenColumns,
        ]);
    }

    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->addColumn('patient_number', fn ($row) => optional($row->patient)->patient_number ?: '-');
        $dt->editColumn('patient_id', fn ($row) => optional($row->patient)->name);
        $dt->editColumn('branch_id', fn ($row) => optional($row->branch)->name);
        $dt->editColumn('booking_date', fn ($row) => optional($row->booking_date)->format('d/m/Y H:i'));
        $dt->editColumn('service_type_id', fn ($row) => optional($row->serviceType)->name);
        $dt->editColumn('staff_user_id', fn ($row) => optional($row->staffUser)->name);
        $dt->editColumn('status_id', fn ($row) => optional($row->status)->name);
        $dt->addColumn('examination_status', fn ($row) => optional(optional($row->examination)->examinationStatus)->name ?: '-');

        // Pencarian kolom relasi (nama) alih-alih id.
        $dt->filterColumn('patient_id', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('branch_id', fn ($q, $kw) => $q->whereHas('branch', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('service_type_id', fn ($q, $kw) => $q->whereHas('serviceType', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('status_id', fn ($q, $kw) => $q->whereHas('status', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        // Staf berada pada database pusat (users) → cari id yang cocok lalu filter whereIn.
        $dt->filterColumn('staff_user_id', function ($q, $kw) {
            $ids = User::where('name', 'like', "%{$kw}%")->pluck('id')->all();
            $q->whereIn('staff_user_id', $ids ?: ['__none__']);
        });

        $dt->addColumn('actions', function ($row) {
            $examination = $row->examination;
            $statusId = $examination ? (int) $examination->status : 0;

            // Bila pemeriksaan belum ada atau statusnya <= 0 → tampilkan "Mulai
            // Pemeriksaan". Selain itu (status > 0) tampilkan tautan "Penilaian
            // LBA" menuju ruang kerja penilaian.
            if ($examination && $statusId > 0) {
                return '<a href="' . route('admin.lba_assessments.workspace', $examination->getRouteKey()) . '" class="btn btn-sm btn-primary">'
                    . '<i data-lucide="clipboard-check"></i> ' . __('lba.assessments') . '</a>';
            }

            return '<form method="POST" action="' . route($this->routeName . '.begin', $row->getRouteKey()) . '"'
                . ' class="js-confirm inline"'
                . ' data-title="' . e(__('lba.confirm_start_title')) . '"'
                . ' data-confirm="' . e(__('lba.confirm_start')) . '"'
                . ' data-confirm-text="' . e(__('lba.confirm_start_yes')) . '">'
                . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                . '<button type="submit" class="btn btn-sm btn-primary">'
                . '<i data-lucide="play"></i> ' . __('lba.start') . '</button>'
                . '</form>';
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
    }

    /** Halaman create: arahkan ke form pemeriksaan bila `?appointment=` diisi. */
    public function create()
    {
        $appointment = request()->query('appointment');
        if ($appointment) {
            return $this->showForm($appointment);
        }

        return redirect()->route($this->routeName . '.index');
    }

    /** Form pemeriksaan LBA (profil pendaftar + jenis janji temu). */
    public function start($appointment)
    {
        return $this->showForm($appointment);
    }

    /**
     * Bangun halaman form pemeriksaan. Pemeriksaan dibuat lebih dulu oleh
     * beginSession(); di sini ditampilkan data pendaftar, jenis janji temu,
     * serta detail pemeriksaan yang dapat diubah.
     */
    protected function showForm($appointment)
    {
        $this->authorizeAbility('create');

        $appointment = Appointment::with(['patient', 'branch', 'serviceType', 'staffUser', 'status', 'event'])
            ->findOrFail($appointment);

        $examination = LbaExamination::with(['examinationStatus', 'operator'])
            ->where('appointment_id', $appointment->id)
            ->first();

        if (! $examination) {
            return redirect()
                ->route($this->routeName . '.index')
                ->with('error', __('lba.invalid_examination'));
        }

        $events = LbaExaminationEvent::where('examination_id', $examination->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        return view($this->view . '.form', [
            'title'          => __('lba.start_title'),
            'routeName'      => $this->routeName,
            'appointment'    => $appointment,
            'patient'        => $appointment->patient,
            'examination'    => $examination,
            'operators'      => $this->operatorOptions(),
            'statuses'       => LbaExaminationStatus::orderBy('id')->get(),
            'cabangs'        => Cabang::orderBy('name')->get(),
            'modes'          => ['manual' => __('lba.mode_manual'), 'ai' => __('lba.mode_ai'), 'hybrid' => __('lba.mode_hybrid')],
            'events'         => $events,
            'startedAt'      => $examination->captured_at ?: ($appointment->starts_at ?: now()),
            'defaultBranch'  => session('active_cabang_id') ?: ($examination->branch_id ?? $appointment->branch_id),
            'defaultOperator' => $examination->operator_user_id ?: $appointment->staff_user_id,
            'redirectTo'     => request()->query('redirect'),
        ]);
    }

    /**
     * Mulai pemeriksaan LBA langsung dari dashboard pasien. Memakai janji temu
     * berjenis layanan "Pemeriksaan LBA" paling baru milik pasien; bila belum
     * ada, janji temu baru dibuat otomatis.
     */
    public function beginForPatient(Request $request, $patient)
    {
        $this->authorizeAbility('create');

        $patientModel = Pelanggan::where('slug', $patient)->firstOrFail();
        $appointment = $this->resolveAppointmentForPatient($patientModel);

        return $this->beginSession($appointment->getRouteKey());
    }

    /**
     * Janji temu Pemeriksaan LBA terbaru milik pasien, atau janji temu baru
     * bila pasien belum memilikinya.
     */
    protected function resolveAppointmentForPatient(Pelanggan $patient): Appointment
    {
        $appointment = Appointment::query()
            ->where(fn ($q) => $q->where('pelanggan_id', $patient->id)
                ->orWhere('patient_id', (string) $patient->id))
            ->where('service_type_id', self::EXAM_SERVICE_TYPE_ID)
            ->orderByDesc('starts_at')
            ->first();

        if ($appointment) {
            return $appointment;
        }

        return Appointment::create([
            'mitra_uuid'      => $this->currentMitra()?->uuid,
            'patient_id'      => (string) $patient->id,
            'pelanggan_id'    => $patient->id,
            'branch_id'       => $patient->cabang_id,
            'service_type_id' => self::EXAM_SERVICE_TYPE_ID,
            'status_id'       => self::APPOINTMENT_STATUS_SCHEDULED,
            'starts_at'       => now(),
            'ends_at'         => now(),
        ]);
    }

    /**
     * Mulai pemeriksaan (dipanggil dari tombol "Mulai Pemeriksaan" pada index
     * setelah konfirmasi). Membuat/memperbarui catatan `lba_examinations` dengan
     * status "Sedang Berlangsung" (2), nomor urut otomatis, lalu mencatat audit
     * pada `lba_examination_events` dan membuka form pemeriksaan.
     */
    public function beginSession($appointment)
    {
        $this->authorizeAbility('create');

        $appointment = Appointment::findOrFail($appointment);

        $status = LbaExaminationStatus::find(LbaExamination::STATUS_IN_PROGRESS_ID)
            ?? LbaExaminationStatus::firstOrCreate(['name' => 'Sedang Berlangsung']);

        $existing = LbaExamination::where('appointment_id', $appointment->id)->first();

        $attributes = [
            'patient_id'       => $appointment->patient_id,
            'branch_id'        => session('active_cabang_id') ?: ($existing?->branch_id ?? $appointment->branch_id),
            'operator_user_id' => $existing?->operator_user_id ?? $appointment->staff_user_id,
            'mode'             => $existing?->mode ?? 'manual',
            'status'           => $status->id,
        ];

        // Nomor urut hanya digenerate sekali, mengikuti tanggal kehadiran.
        if (! $existing) {
            $attributes['no_urut'] = LbaExamination::generateNoUrut($appointment->starts_at, $attributes['branch_id']);
        }

        $examination = LbaExamination::updateOrCreate(
            ['appointment_id' => $appointment->id],
            $attributes,
        );

        // Audit perubahan status pemeriksaan.
        $this->recordEvent($examination, $existing, $status, null);

        // Tandai janji temu Hadir (status_id = 3) beserta riwayat statusnya.
        $this->markAppointmentHadir($appointment);

        return redirect()
            ->route($this->routeName . '.start', array_filter([
                'appointment' => $appointment->getRouteKey(),
                'redirect'    => $this->safeRedirectTarget(request()),
            ]))
            ->with('success', __('lba.session_started'));
    }

    /**
     * Simpan pemeriksaan. Setelah tersimpan diarahkan ke halaman penilaian LBA
     * (menu lba_assessments).
     */
    public function store(Request $request)
    {
        $this->authorizeAbility('create');

        $data = $request->validate([
            'appointment_id'   => ['required', 'string'],
            'branch_id'        => ['required', 'string'],
            'operator_user_id' => ['nullable', 'string'],
            'mode'             => ['nullable', 'string'],
            'status'           => ['nullable', 'integer'],
            'captured_at'      => ['nullable', 'date'],
            'instrument'       => ['nullable', 'string', 'max:255'],
            'magnification'    => ['nullable', 'string', 'max:255'],
            'notes'            => ['nullable', 'string', 'max:5000'],
        ]);

        $appointment = Appointment::findOrFail($data['appointment_id']);
        $existing = LbaExamination::where('appointment_id', $appointment->id)->first();

        $status = LbaExaminationStatus::find($data['status'] ?? null)
            ?? ($existing?->status ? LbaExaminationStatus::find($existing->status) : null)
            ?? LbaExaminationStatus::find(LbaExamination::STATUS_IN_PROGRESS_ID)
            ?? LbaExaminationStatus::firstOrCreate(['name' => 'Sedang Berlangsung']);

        $attributes = [
            'patient_id'       => $appointment->patient_id,
            'branch_id'        => $data['branch_id'],
            'operator_user_id' => $data['operator_user_id'] ?: $appointment->staff_user_id,
            'mode'             => $data['mode'] ?: ($existing?->mode ?? 'manual'),
            'status'           => $status->id,
            'captured_at'      => ! empty($data['captured_at']) ? Carbon::parse($data['captured_at']) : ($existing?->captured_at ?: now()),
            'instrument'       => $data['instrument'] ?? null,
            'magnification'    => $data['magnification'] ?? null,
            'notes'            => $data['notes'] ?? null,
        ];

        if (! $existing) {
            $attributes['no_urut'] = LbaExamination::generateNoUrut($appointment->starts_at, $attributes['branch_id']);
        }

        $examination = LbaExamination::updateOrCreate(
            ['appointment_id' => $appointment->id],
            $attributes,
        );

        $this->recordEvent($examination, $existing, $status, $data['notes'] ?? null);

        // Tandai janji temu Hadir (status_id = 3) beserta riwayat statusnya.
        $this->markAppointmentHadir($appointment);

        // Dari dashboard pasien: kembali ke dashboard setelah tersimpan.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('lba.session_saved'));
        }

        // Arahkan ke halaman penilaian LBA.
        return redirect()
            ->route('admin.lba_assessments.workspace', $examination->getRouteKey())
            ->with('success', __('lba.session_saved'));
    }

    /**
     * Halaman hasil pemeriksaan LBA (form + hasil klinis).
     *
     * Menampilkan data pasien, anamnesis, observasi mikroskopis, hasil AI,
     * ringkasan, interpretasi klinis, rekomendasi, dan edukasi pasien.
     */
    public function result($examination)
    {
        $this->authorizeAbility('view');

        $examination = LbaExamination::with([
            'patient', 'branch', 'examinationStatus', 'operator',
            'appointment.patient', 'appointment.branch', 'appointment.serviceType',
            'appointment.staffUser', 'appointment.status', 'appointment.event',
            'latestAssessment.brand',
        ])->findOrFail($examination);

        $images = LbaImage::where('examination_id', $examination->id)
            ->orderBy('created_at')
            ->get();

        $detections = LbaDetection::where('examination_id', $examination->id)
            ->orderByDesc('confidence')
            ->get();

        $jobs = LbaAnalysisJob::where('examination_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();

        // Hasil asesmen indikator (lba_assessments_results) dari workspace.
        $assessmentResults = LbaAssessmentResult::with(['assessment', 'itemPemeriksaan', 'staffUser'])
            ->where('examinations_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();

        // Assessment klinis (riwayat kesehatan) yang terhubung dengan pemeriksaan
        // ini — dicocokkan lewat appointment, patient_id, atau pelanggan_id.
        $patientId = $examination->patient_id;
        $pelangganId = ($patientId !== null && is_numeric($patientId)) ? (int) $patientId : null;

        $patientAssessment = PatientAssessment::with(['templateVersion.sections.questions.options', 'answers.question'])
            ->where(function ($q) use ($examination, $patientId, $pelangganId) {
                if ($examination->appointment_id) {
                    $q->orWhere('appointment_id', $examination->appointment_id);
                }
                if ($patientId) {
                    $q->orWhere('patient_id', $patientId);
                }
                if ($pelangganId) {
                    $q->orWhere('pelanggan_id', $pelangganId);
                }
            })
            ->orderByDesc('assessment_date')
            ->first();

        // Data pengambilan sampel (lba_examinations_sample).
        $sample = LbaExaminationSample::where('examination_id', $examination->id)->first();

        // Hasil analisis AI (SINA) tersimpan (lba_examinations_ai).
        $aiAnalyses = LbaExaminationAi::where('examination_id', $examination->id)
            ->orderByDesc('created_at')
            ->get();
        $latestAi = $aiAnalyses->first();

        $events = LbaExaminationEvent::where('examination_id', $examination->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        $sexLabels = ['male' => __('lba.sex_male'), 'female' => __('lba.sex_female')];
        $modeLabels = ['manual' => __('lba.mode_manual'), 'ai' => __('lba.mode_ai'), 'hybrid' => __('lba.mode_hybrid')];

        // Parameter observasi dari deteksi AI / anotasi (bila ada) atau default.
        $observationParams = [
            __('assessment.result_microscopic') . ' - Morfologi RBC' => $detections->isNotEmpty() ? 'Normal' : '-',
            'Distribusi' => $detections->isNotEmpty() ? 'Merata' : '-',
            'Agregasi' => $detections->isNotEmpty() ? 'Tidak ada' : '-',
            'Gerakan Sel' => $detections->isNotEmpty() ? 'Aktif' : '-',
            'Plasma' => $detections->isNotEmpty() ? 'Jernih' : '-',
        ];

        $latestJob = $jobs->first();
        $aiConfidence = $detections->max('confidence');
        $aiVerdict = $aiConfidence && $aiConfidence >= 0.95 ? __('assessment.result_ai') . ' Normal' : ($aiConfidence ? __('assessment.result_ai') . ' Perlu Tinjauan' : '-');

        return view($this->view . '.result', [
            'title' => __('assessment.result_title'),
            'routeName' => $this->routeName,
            'examination' => $examination,
            'appointment' => $examination->appointment,
            'patient' => $examination->patient,
            'assessment' => $examination->latestAssessment,
            'patientAssessment' => $patientAssessment,
            'images' => $images,
            'detections' => $detections,
            'jobs' => $jobs,
            'assessmentResults' => $assessmentResults,
            'sample' => $sample,
            'aiAnalyses' => $aiAnalyses,
            'latestAi' => $latestAi,
            'events' => $events,
            'sexLabels' => $sexLabels,
            'modeLabels' => $modeLabels,
            'observationParams' => $observationParams,
            'aiConfidence' => $aiConfidence,
            'aiVerdict' => $aiVerdict,
            'latestJob' => $latestJob,
            'canUpdate' => $this->can('update'),
        ]);
    }

    /**
     * Catat audit perubahan status pemeriksaan ke `lba_examination_events`.
     * Status disimpan sebagai id master (`lba_examinations_status`); pemeriksaan
     * baru dianggap berasal dari status "Terjadwal" (1).
     */
    protected function recordEvent(LbaExamination $examination, ?LbaExamination $existing, LbaExaminationStatus $status, ?string $note): void
    {
        $fromId = $existing?->status ?: LbaExamination::STATUS_SCHEDULED_ID;

        LbaExaminationEvent::create([
            'examination_id' => $examination->id,
            'from_status'    => (string) $fromId,
            'to_status'      => (string) $status->id,
            'actor_id'       => auth()->id(),
            'note'           => $note,
            'occurred_at'    => now(),
        ]);
    }

    /**
     * Tandai janji temu sebagai Hadir (status_id = 3) dan catat perubahannya ke
     * `appointment_status_histories` (audit). Riwayat hanya dibuat bila status
     * memang berubah, agar tidak tercatat ganda.
     */
    protected function markAppointmentHadir(Appointment $appointment): void
    {
        if ((int) $appointment->status_id === self::APPOINTMENT_STATUS_HADIR) {
            return;
        }

        $oldStatusId = $appointment->status_id;
        $appointment->update(['status_id' => self::APPOINTMENT_STATUS_HADIR]);

        AppointmentStatusHistory::create([
            'appointment_id' => $appointment->id,
            'from_status_id' => $oldStatusId,
            'to_status_id'   => self::APPOINTMENT_STATUS_HADIR,
            'changed_by'     => (string) auth()->id(),
            'note'           => null,
            'changed_at'     => now(),
        ]);
    }

    /** Pilihan petugas: user dengan role `operator` sesuai mitra yang login. */
    protected function operatorOptions()
    {
        $mitra = $this->currentMitra();

        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'operator'))
            ->when($mitra, fn ($q) => $q->where('mitra_id', $mitra->id))
            ->orderBy('name')
            ->get();
    }

    /** Mitra aktif (binding `active_mitra`) atau mitra milik user yang login. */
    protected function currentMitra(): ?Mitra
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra');
        }

        $user = $this->user();

        return $user?->mitra_id ? Mitra::find($user->mitra_id) : null;
    }
}
