<?php

namespace Modules\Consultation\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Appointments\Models\AppointmentStatusHistory;
use Modules\Cabang\Models\Cabang;
use Modules\Consultation\Models\Consultation;
use Modules\Consultation\Models\ConsultationChannel;
use Modules\Consultation\Models\ConsultationStatus;
use Modules\Consultation\Models\ConsultationStatusHistory;
use Modules\Events\Models\Event;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\User\Models\User;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Konsultasi.
 *
 * Halaman index menampilkan janji temu dengan jenis layanan "Konsultasi"
 * beserta tombol "Mulai Konsultasi". Menekan tombol tersebut membuka form
 * konsultasi yang sudah terisi data pendaftar & jenis janji temu, lalu
 * menyimpan catatan konsultasi ke tabel `consultations`.
 *
 * Route didaftarkan oleh ConsultationServiceProvider (Routes/web.php).
 */
class ConsultationController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = Appointment::class;
    protected string $view = 'consultation::admin.consultations';
    protected string $routeName = 'admin.consultations';
    protected string $menuKey = 'consultations';
    protected bool $hasCabang = false;

    /** Nama jenis layanan yang diperlakukan sebagai konsultasi. */
    protected const CONSULTATION_SERVICE = 'Konsultasi';

    /** id jenis layanan "Konsultasi" pada master appointments_service_type (= 1). */
    protected const CONSULTATION_SERVICE_ID = 1;

    /** Nama status konsultasi "Sedang Berlangsung" pada master consultation_status. */
    protected const STATUS_IN_PROGRESS = 'Sedang Berlangsung';

    /** id status konsultasi "Terjadwal" (= 1) pada master consultation_status. */
    protected const STATUS_SCHEDULED_ID = 1;

    /** id status konsultasi "Sedang Berlangsung" (= 2) pada master consultation_status. */
    protected const STATUS_IN_PROGRESS_ID = 2;

    /** Nama status konsultasi "Selesai" pada master consultation_status. */
    protected const STATUS_DONE = 'Selesai';

    /** id status konsultasi "Selesai" (= 3) pada master consultation_status. */
    protected const STATUS_DONE_ID = 3;

    /** Nama status konsultasi "Pemeriksaan LBA" pada master consultation_status. */
    protected const STATUS_LBA = 'Pemeriksaan LBA';

    /** id status konsultasi "Pemeriksaan LBA" (= 4) pada master consultation_status. */
    protected const STATUS_LBA_ID = 4;

    /** id status konsultasi "Dibatalkan" (= 5) pada master consultation_status. */
    protected const STATUS_CANCELLED_ID = 5;

    /** id status janji temu "Hadir" (appointments_status). */
    protected const APPOINTMENT_STATUS_HADIR = 3;

    /** id status janji temu awal/terjadwal (appointments_status). */
    protected const APPOINTMENT_STATUS_SCHEDULED = 1;

    protected function title(): string
    {
        return __('consultation.title');
    }

    /**
     * Kolom tabel index (berbasis janji temu).
     */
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
            ['name' => 'booking_date', 'type' => 'datetime', 'label' => __('consultation.schedule')],
            ['name' => 'service_type_id', 'type' => 'relation', 'label' => __('appointments.service_type'),
                'relation' => ['name' => 'serviceType', 'model' => AppointmentServiceType::class, 'label' => 'name']],
            ['name' => 'staff_user_id', 'type' => 'relation', 'label' => __('common.staff'),
                'relation' => ['model' => User::class, 'label' => 'name_with_role']],
            ['name' => 'status_id', 'type' => 'relation', 'label' => __('common.status'),
                'relation' => ['name' => 'status', 'model' => \Modules\Appointments\Models\AppointmentStatus::class, 'label' => 'name']],
            ['name' => 'consultation_status', 'type' => 'text', 'label' => __('consultation.status'),
                'orderable' => false, 'searchable' => false],
        ];
    }

    /** Filter yang dikirim dari form index. Tanggal default = hari ini. */
    protected function filters(Request $request): array
    {
        $today = now()->toDateString();

        return [
            'mitra_uuid'             => $request->input('mitra_uuid'),
            'branch_id'              => $request->input('branch_id'),
            'consultation_status_id' => $request->input('consultation_status_id'),
            'start_date'             => $request->input('start_date', $today),
            'end_date'               => $request->input('end_date', $today),
        ];
    }

    /**
     * Query janji temu berjenis layanan Konsultasi (appointments.service_type_id = 1)
     * yang sudah dibatasi sesuai role pengguna + filter index (mitra, cabang,
     * rentang tanggal). Dipakai bersama oleh tabel DataTables & kartu ringkasan.
     */
    protected function baseFilteredQuery(array $filters)
    {
        $query = $this->applyAccessScope(Appointment::query())
            ->where('service_type_id', self::CONSULTATION_SERVICE_ID)
            ->when(! empty($filters['mitra_uuid']), fn ($q) => $q->where('mitra_uuid', $filters['mitra_uuid']))
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']));

        if (! empty($filters['start_date'])) {
            $query->where('booking_date', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('booking_date', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query;
    }

    /**
     * Rekap jumlah janji temu konsultasi per status consultation_status.
     * Janji temu yang belum memiliki konsultasi (belum dimulai) dihitung sebagai
     * "Terjadwal" agar total kartu selalu sama dengan jumlah baris tabel.
     */
    protected function statusSummary(array $filters): array
    {
        // Jumlah konsultasi per status untuk janji temu yang cocok filter.
        $counts = Consultation::query()
            ->whereIn('appointment_id', $this->baseFilteredQuery($filters)->select('appointments.id'))
            ->whereNotNull('status')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalAppointments = (int) $this->baseFilteredQuery($filters)->count();

        // Sisa janji temu tanpa konsultasi (atau status kosong) → Terjadwal.
        $counts[self::STATUS_SCHEDULED_ID] = (int) ($counts[self::STATUS_SCHEDULED_ID] ?? 0)
            + max(0, $totalAppointments - (int) $counts->sum());

        $rows = ConsultationStatus::orderBy('id')->get()->map(fn ($status) => [
            'id'    => $status->id,
            'name'  => $status->name,
            'total' => (int) ($counts[$status->id] ?? 0),
        ]);

        return [
            'rows'  => $rows,
            'total' => $totalAppointments,
        ];
    }

    /**
     * Query janji temu berjenis layanan Konsultasi (appointments.service_type_id = 1)
     * dengan semua status, dibatasi sesuai role pengguna + filter index.
     */
    protected function query()
    {
        $filters = $this->filters(request());

        $query = $this->baseFilteredQuery($filters)
            ->with(['patient', 'branch', 'serviceType', 'staffUser', 'status', 'consultation.consultationStatus']);

        // Filter dari kartu status (consultation_status). "Terjadwal" mencakup
        // janji temu yang belum memiliki konsultasi atau berstatus kosong.
        if (! empty($filters['consultation_status_id'])) {
            $statusId = (int) $filters['consultation_status_id'];

            if ($statusId === self::STATUS_SCHEDULED_ID) {
                $query->where(function ($q) use ($statusId) {
                    $q->whereDoesntHave('consultation')
                        ->orWhereHas('consultation', fn ($qq) => $qq->where(
                            fn ($r) => $r->whereNull('status')->orWhere('status', $statusId)
                        ));
                });
            } else {
                $query->whereHas('consultation', fn ($q) => $q->where('status', $statusId));
            }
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

        $mitra = $this->currentMitra();
        $filters = $this->filters(request());

        // Default filter: mitra yang login (bila ada).
        $filters['mitra_uuid'] = $filters['mitra_uuid'] ?: $mitra?->uuid;

        $summary = $this->statusSummary($filters);

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $filters,
            'statusCards'   => $summary['rows'],
            'statusTotal'   => $summary['total'],
            'filterMitras'  => $mitra ? collect([$mitra]) : collect(),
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
        $dt->addColumn('consultation_status', fn ($row) => optional(optional($row->consultation)->consultationStatus)->name ?: '-');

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
            $consultation = $row->consultation;

            // Tombol "Lihat Konsultasi" hanya muncul bila konsultasi sudah
            // Selesai (3), Pemeriksaan LBA (4), atau Dibatalkan (5);
            // selain itu "Mulai Konsultasi".
            if ($consultation && in_array((int) $consultation->status, [self::STATUS_DONE_ID, self::STATUS_LBA_ID, self::STATUS_CANCELLED_ID], true)) {
                return '<a href="' . route($this->routeName . '.review', $consultation->getRouteKey()) . '" class="btn btn-sm btn-secondary">'
                    . '<i data-lucide="eye"></i> ' . __('consultation.view') . '</a>';
            }

            return '<form method="POST" action="' . route($this->routeName . '.begin', $row->getRouteKey()) . '"'
                . ' class="js-confirm inline"'
                . ' data-title="' . e(__('consultation.confirm_start_title')) . '"'
                . ' data-confirm="' . e(__('consultation.confirm_start')) . '"'
                . ' data-confirm-text="' . e(__('consultation.confirm_start_yes')) . '">'
                . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                . '<button type="submit" class="btn btn-sm btn-primary">'
                . '<i data-lucide="message-square-plus"></i> ' . __('consultation.start') . '</button>'
                . '</form>';
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
    }

    /**
     * Form konsultasi (data pendaftar + jenis janji temu). Waktu mulai diisi
     * dari jadwal janji temu (`appointments.starts_at`) dan masih dapat diubah.
     */
    public function start($appointment)
    {
        $this->authorizeAbility('create');

        $appointment = Appointment::with(['patient', 'branch', 'serviceType', 'staffUser', 'event'])
            ->findOrFail($appointment);

        // Konsultasi yang sudah ada (untuk mode ubah via tombol "Ubah").
        $existing = Consultation::where('appointment_id', $appointment->id)->first();

        // Riwayat konsultasi pasien: perubahan status + hasil konsultasi sebelumnya.
        $histories = ConsultationStatusHistory::query()
            ->whereHas('consultation', fn ($q) => $q->where('patient_id', $appointment->patient_id))
            ->with(['consultation.consultationStatus'])
            ->orderByDesc('changed_at')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        // Waktu mulai: dari jadwal janji temu, dapat diubah pada form.
        $startedAt = $existing?->started_at ?: ($appointment->starts_at ?: now());

        // Agenda/event untuk pemilih "Lokasi / Event": mengikuti mitra aktif
        // (events.mitra_uuid) dan disaring per cabang pada form.
        $eventMitraUuid = $appointment->mitra_uuid ?: $this->currentMitra()?->uuid;
        $events = Event::query()
            ->where('is_active', true)
            ->when($eventMitraUuid, fn ($q) => $q->where('mitra_uuid', $eventMitraUuid))
            ->orderBy('name')
            ->get();

        // Status default pada form: konsultasi yang baru dimulai (Sedang
        // Berlangsung) diarahkan ke "Selesai" agar saat disimpan sesi langsung
        // ditutup. Status final yang sudah tersimpan (mis. Dibatalkan) tetap dipakai.
        $existingStatusId = (int) optional($existing)->status;
        $statusDefaultId = ($existingStatusId && $existingStatusId !== self::STATUS_IN_PROGRESS_ID)
            ? $existingStatusId
            : self::STATUS_DONE_ID;

        return view($this->view . '.form', [
            'title'           => __('consultation.start_title'),
            'routeName'       => $this->routeName,
            'appointment'     => $appointment,
            'patient'         => $appointment->patient,
            'existing'        => $existing,
            'cabangs'         => Cabang::orderBy('name')->get(),
            'events'          => $events,
            'staffs'          => $this->operatorOptions(),
            'serviceTypes'    => AppointmentServiceType::orderBy('name')->get(),
            'channels'        => ConsultationChannel::orderBy('name')->get(),
            'statuses'        => ConsultationStatus::orderBy('id')->get(),
            'histories'       => $histories,
            'startedAt'       => $startedAt,
            'defaultStatusId' => $statusDefaultId,
            'defaultBranch'   => session('active_cabang_id') ?: $appointment->branch_id,
            'redirectTo'      => request()->query('redirect'),
        ]);
    }

    /**
     * Halaman review konsultasi (read-only). Menampilkan detail konsultasi &
     * riwayat status. Tombol "Ubah" hanya muncul bila diakses dari alur simpan
     * (`?edit=1`); tautan "Lihat Konsultasi" pada tabel tidak menampilkannya.
     */
    public function review($consultation)
    {
        $this->authorizeAbility('view');

        $consultation = Consultation::with([
            'patient', 'branch', 'staffUser', 'consultationChannel', 'consultationStatus', 'serviceType',
            'appointment.event', 'appointment.status',
        ])->findOrFail($consultation);

        $histories = ConsultationStatusHistory::where('consultation_id', $consultation->id)
            ->orderByDesc('changed_at')
            ->orderByDesc('created_at')
            ->get();

        return view($this->view . '.review', [
            'title'        => __('consultation.review_title'),
            'routeName'    => $this->routeName,
            'consultation' => $consultation,
            'appointment'  => $consultation->appointment,
            'patient'      => $consultation->patient,
            'histories'    => $histories,
            'showEdit'     => request()->boolean('edit'),
            'selectedMitra' => $this->currentMitra(),
        ]);
    }

    /**
     * Mulai konsultasi langsung dari dashboard pasien. Memakai janji temu
     * berjenis layanan "Konsultasi" paling baru milik pasien; bila belum ada,
     * janji temu baru dibuat otomatis.
     */
    public function beginForPatient(Request $request, $patient)
    {
        $this->authorizeAbility('create');

        $patientModel = Pelanggan::where('slug', $patient)->firstOrFail();
        $appointment = $this->resolveAppointmentForPatient($patientModel);

        return $this->beginSession($appointment->getRouteKey());
    }

    /**
     * Janji temu Konsultasi terbaru milik pasien, atau janji temu baru bila
     * pasien belum memilikinya.
     */
    protected function resolveAppointmentForPatient(Pelanggan $patient): Appointment
    {
        $appointment = Appointment::query()
            ->where(fn ($q) => $q->where('pelanggan_id', $patient->id)
                ->orWhere('patient_id', (string) $patient->id))
            ->whereHas('serviceType', fn ($q) => $q->where('name', self::CONSULTATION_SERVICE))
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
            'service_type_id' => AppointmentServiceType::where('name', self::CONSULTATION_SERVICE)->value('id'),
            'status_id'       => self::APPOINTMENT_STATUS_SCHEDULED,
            'starts_at'       => now(),
            'ends_at'         => now(),
        ]);
    }

    /**
     * Mulai sesi konsultasi (dipanggil dari tombol "Mulai Konsultasi" pada index
     * setelah konfirmasi). Membuat/memperbarui catatan konsultasi dengan status
     * "Sedang Berlangsung" dan `started_at` saat ini, lalu membuka form konsultasi
     * agar detail lain (kanal, keluhan, ringkasan) dapat dilengkapi.
     */
    public function beginSession($appointment)
    {
        $this->authorizeAbility('create');

        $appointment = Appointment::findOrFail($appointment);

        $status = ConsultationStatus::find(self::STATUS_IN_PROGRESS_ID)
            ?? ConsultationStatus::firstOrCreate(['name' => self::STATUS_IN_PROGRESS]);

        $existing = Consultation::where('appointment_id', $appointment->id)->first();

        $consultation = Consultation::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'patient_id'    => $appointment->patient_id,
                'branch_id'     => $appointment->branch_id,
                'events_id'     => optional($existing)->events_id ?? $appointment->events_id,
                'staff_user_id' => $appointment->staff_user_id,
                'type'          => $appointment->service_type_id,
                'channel_id'    => optional($existing)->channel_id,
                'status'        => $status->id,
                'started_at'    => now(),
                'reason'        => optional($existing)->reason,
                'summary'       => optional($existing)->summary,
            ],
        );

        // Catat riwayat perubahan status konsultasi.
        ConsultationStatusHistory::create([
            'consultation_id' => $consultation->id,
            'from_status'     => optional(optional($existing)->consultationStatus)->name,
            'to_status'       => $status->name,
            'changed_by'      => auth()->id(),
            'note'            => null,
            'changed_at'      => now(),
        ]);

        // Pastikan janji temu ditandai Hadir (beserta riwayat statusnya).
        $this->markAppointmentHadir($appointment);

        return redirect()
            ->route($this->routeName . '.start', array_filter([
                'appointment' => $appointment->getRouteKey(),
                'redirect'    => $this->safeRedirectTarget(request()),
            ]))
            ->with('success', __('consultation.session_started'));
    }

    /**
     * Tandai janji temu sebagai Hadir dan catat perubahannya ke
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

    /**
     * Simpan konsultasi. Bila konsultasi untuk janji temu ini sudah ada, data
     * diperbarui (bukan dibuat ganda). Setelah tersimpan diarahkan ke halaman
     * review beserta tombol "Ubah".
     */
    public function store(Request $request)
    {
        $this->authorizeAbility('create');

        $data = $request->validate([
            'appointment_id' => ['required', 'string'],
            'branch_id'      => ['required', 'string'],
            'events_id'      => ['nullable', 'integer'],
            'staff_user_id'  => ['nullable', 'string'],
            'type'           => ['nullable'],
            'channel_id'     => ['required', 'integer'],
            'status'         => ['nullable', 'integer'],
            'started_at'     => ['nullable', 'date'],
            'reason'         => ['nullable', 'string', 'max:20000'],
            'summary'        => ['nullable', 'string', 'max:50000'],
        ]);

        abort_unless(
            ConsultationChannel::whereKey($data['channel_id'])->exists(),
            422,
            __('consultation.invalid_channel'),
        );

        if (! empty($data['events_id'])) {
            abort_unless(
                Event::whereKey($data['events_id'])->exists(),
                422,
                __('consultation.invalid_event'),
            );
        }

        $appointment = Appointment::findOrFail($data['appointment_id']);
        $existing = Consultation::where('appointment_id', $appointment->id)->first();
        $startedAt = ! empty($data['started_at'])
            ? Carbon::parse($data['started_at'])
            : ($existing?->started_at ?: ($appointment->starts_at ?: now()));

        // Status konsultasi: pakai pilihan pada form, default "Selesai" agar
        // sesi yang disimpan langsung ditutup.
        $status = ConsultationStatus::find($data['status'] ?? null)
            ?? ConsultationStatus::firstOrCreate(['name' => self::STATUS_DONE]);

        $consultation = Consultation::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'patient_id'    => $appointment->patient_id,
                'branch_id'     => $data['branch_id'],
                'events_id'     => $data['events_id'] ?? null,
                'staff_user_id' => $data['staff_user_id'] ?: $appointment->staff_user_id,
                'type'          => $data['type'] ?: $appointment->service_type_id,
                'channel_id'    => $data['channel_id'],
                'status'        => $status->id,
                'started_at'    => $startedAt,
                'ended_at'      => now(),
                'reason'        => $data['reason'] ?? null,
                'summary'       => $data['summary'] ?? null,
            ],
        );

        // Riwayat status + hasil konsultasi (ditampilkan di form konsultasi).
        ConsultationStatusHistory::create([
            'consultation_id' => $consultation->id,
            'from_status'     => optional(optional($existing)->consultationStatus)->name,
            'to_status'       => $status->name,
            'changed_by'      => auth()->id(),
            'note'            => $data['summary'] ?? null,
            'changed_at'      => now(),
        ]);

        // Tandai janji temu sebagai Hadir (beserta riwayat statusnya).
        $this->markAppointmentHadir($appointment);

        // Dari dashboard pasien: kembali ke dashboard setelah tersimpan.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', $existing ? __('messages.updated') : __('messages.created'));
        }

        // Tampilkan halaman review beserta tombol "Ubah".
        return redirect()
            ->route($this->routeName . '.review', ['consultation' => $consultation->getRouteKey(), 'edit' => 1])
            ->with('success', $existing ? __('messages.updated') : __('messages.created'));
    }

    /**
     * Pilihan petugas: user dengan role `operator` sesuai mitra yang login.
     */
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
