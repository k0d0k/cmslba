<?php

namespace Modules\Appointments\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Appointments\Models\AppointmentStatus;
use Modules\Appointments\Models\AppointmentStatusHistory;
use Modules\Cabang\Models\Cabang;
use Modules\Events\Models\Event;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;

/**
 * CRUD Janji Temu (Appointments) pada database mitra.
 *
 * View: Modules/Appointments/Resources/views/admin/appointments (index & form khusus modul).
 * Route didaftarkan oleh AppointmentsServiceProvider (Routes/web.php).
 */
class AppointmentController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = ['branch_id','event_id','starts_at','ends_at'];
    protected string $model = Appointment::class;
    protected string $view = 'appointments::admin.appointments';
    protected string $routeName = 'admin.appointments';
    protected string $menuKey = 'appointments';
    protected bool $hasCabang = false;
    protected ?Collection $statusOptionsForActions = null;

    /** Format tanggal yang dipakai pada input & tampilan tabel (dd/mm/yyyy). */
    public const INPUT_DATETIME_FORMAT = 'd/m/Y H:i';
    public const INPUT_DATE_FORMAT = 'd/m/Y';

    /** id status janji temu awal "Terjadwal" (= 1) pada master appointments_status. */
    protected const STATUS_SCHEDULED_ID = 1;

    protected function title(): string
    {
        return __('common.appointment');
    }

    protected function fields(): array
    {
        return [
            // mitra_uuid disembunyikan pada form (auto mitra aktif) & pada tabel index.
            ['name' => 'mitra_uuid', 'type' => 'relation', 'label' => __('common.mitra'), 'nullable' => true,
                'hide_in_form' => true, 'hide_in_table' => true,
                'relation' => ['name' => 'mitra', 'model' => Mitra::class, 'label' => 'name']],
            // Nomor urut pendaftaran (dibuat otomatis oleh model saat data dibuat).
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('appointments.no_urut'), 'nullable' => true,
                'hide_in_form' => true],
            // Nomor pasien (patients.patient_number) ditampilkan setelah no. urut.
            // Kolom tampilan-saja: tidak dikirim/disimpan dari form (lihat values()).
            ['name' => 'patient_number', 'type' => 'relation', 'label' => __('common.patient_number'), 'nullable' => true,
                'hide_in_form' => true, 'orderable' => false, 'searchable' => false,
                'relation' => ['name' => 'patient', 'model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'patient_number']],
            // Pasien: select2 dengan pencarian nama; label "Nama, (Nomor Tanggal lahir)".
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'), 'nullable' => false,
                'select2' => true,
                'relation' => ['model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'name',
                    'option_label' => fn ($row) => $this->patientOptionLabel($row)]],
            // Pilihan cabang dibatasi sesuai role pengguna yang login.
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'), 'nullable' => false,
                'relation' => ['model' => Cabang::class, 'label' => 'name',
                    'query' => fn (Builder $query) => $this->scopeCabangForUser($query)]],
            // Agenda mengikuti cabang yang dipilih (opsi difilter sesuai cabang).
            ['name' => 'events_id', 'type' => 'relation', 'label' => __('events.title'), 'nullable' => true,
                'depends_on' => 'branch_id', 'option_depends' => fn ($row) => $row->cabang_id,
                'relation' => ['name' => 'event', 'model' => Event::class, 'label' => 'name']],
            // Staf: akun role `operator` pada mitra & cabang yang login.
            ['name' => 'staff_user_id', 'type' => 'relation', 'label' => __('common.staff'), 'nullable' => true,
                'relation' => ['model' => \Modules\User\Models\User::class, 'label' => 'name_with_role', 'with' => ['roles'],
                    'query' => fn (Builder $query) => $this->scopeStaff($query),
                    'search_query' => fn (Builder $query) => $this->scopeStaffToMitra($query)]],
            // Tanggal booking: default tanggal & jam saat ini (dibuat).
            ['name' => 'booking_date', 'type' => 'datetime', 'label' => __('appointments.booking_date'), 'nullable' => false,
                'format' => self::INPUT_DATETIME_FORMAT, 'input_format' => self::INPUT_DATETIME_FORMAT,
                'placeholder' => 'dd/mm/yyyy HH:MM', 'default' => now()->format(self::INPUT_DATETIME_FORMAT)],
            // starts_at & ends_at disembunyikan pada form; diisi saat konsultasi/
            // pemeriksaan LBA dimulai.
            ['name' => 'starts_at', 'type' => 'datetime', 'label' => __('appointments.starts_at'), 'nullable' => true,
                'hide_in_form' => true,
                'format' => self::INPUT_DATETIME_FORMAT, 'input_format' => self::INPUT_DATETIME_FORMAT,
                'placeholder' => 'dd/mm/yyyy HH:MM'],
            ['name' => 'ends_at', 'type' => 'datetime', 'label' => __('appointments.ends_at'), 'nullable' => true,
                'hide_in_form' => true,
                'format' => self::INPUT_DATETIME_FORMAT, 'input_format' => self::INPUT_DATETIME_FORMAT,
                'placeholder' => 'dd/mm/yyyy HH:MM'],
            ['name' => 'service_type_id', 'type' => 'relation', 'label' => __('appointments.service_type'), 'nullable' => false,
                'relation' => ['name' => 'serviceType', 'model' => AppointmentServiceType::class, 'label' => 'name']],
            ['name' => 'status_id', 'type' => 'relation', 'label' => __('common.status'), 'nullable' => true,
                'hide_in_form' => true,
                'relation' => ['name' => 'status', 'model' => AppointmentStatus::class, 'label' => 'name'],'default' => 1],
            ['name' => 'notes', 'type' => 'text', 'label' => __('common.note'), 'nullable' => true],
        ];
    }

    public function create()
    {
        $this->authorizeAbility('create');
        $fields = $this->fields();
        $patientId = request()->query('patient_id');
        $redirectTo = request()->query('_redirect');
        if ($patientId) {
            // Dari dashboard pasien: kunci pasien ke pelanggans.id terpilih
            // (tanpa pilihan pasien lain) dan default cabang mengikuti pasien.
            $patient = Pelanggan::find($patientId);
            foreach ($fields as &$field) {
                if (($field['name'] ?? null) === 'patient_id') {
                    $field['default'] = $patientId;
                    $field['disabled'] = true;
                    // Batasi pilihan relasi hanya ke pasien ini.
                    $field['relation']['query'] = fn (Builder $query) => $query->whereKey($patientId);
                }
                if (($field['name'] ?? null) === 'branch_id' && $patient && $patient->cabang_id) {
                    $field['default'] = $patient->cabang_id;
                }
            }
            unset($field);
        }

        return view($this->formView ?: $this->view . '.form', [
            'fields' => $fields,
            'routeName' => $this->routeName,
            'title' => $this->title(),
            'record' => null,
            'redirectTo' => $redirectTo,
        ]);
    }

    protected function values(Request $request): array
    {
        $data = parent::values($request);

        // mitra_uuid selalu mengikuti mitra yang sedang aktif (tidak dari input form).
        $data['mitra_uuid'] = $this->currentMitra()?->uuid;

        // no_urut dikelola otomatis oleh model (dibuat saat data disimpan).
        unset($data['no_urut']);

        // patient_number hanya kolom tampilan (diambil dari relasi pasien),
        // bukan kolom pada tabel appointments — jangan ikut disimpan.
        unset($data['patient_number']);

        // `patient_id` lama tetap dipertahankan (char(26)); `pelanggan_id`
        // menjadi FK bertipe bigint ke pelanggans.id untuk relasi yang konsisten.
        $data['pelanggan_id'] = $data['patient_id'] ?? null;

        // Status disembunyikan pada form (create & edit), jadi tidak dikirim dari
        // form edit. Jangan hapus status lama saat field ini kosong.
        if (blank($request->input('status_id'))) {
            unset($data['status_id']);
        }

        return $data;
    }

    public function store(Request $request)
    {
        $this->normalizeDates($request);

        // Status tidak dikirim dari form create (disembunyikan); default "Terjadwal".
        // Dikirim sebagai string agar lolos aturan validasi relasi (`string`).
        if (! $request->filled('status_id')) {
            $request->merge(['status_id' => (string) self::STATUS_SCHEDULED_ID]);
        }

        // Cegah jadwal ganda: pasien + booking_date (tanggal saja) + jenis layanan sama.
        if ($existing = $this->findDuplicateSchedule($request)) {
            return back()
                ->withInput()
                ->with('swal_error', $this->duplicateScheduleMessage($request, $existing));
        }

        return parent::store($request);
    }

    /**
     * Janji temu baru: catat status awalnya ke `appointment_status_histories`
     * (from_status_id kosong) agar perubahan status teraudit sejak awal.
     */
    protected function afterStore(Model $record, Request $request): void
    {
        if (! $record instanceof Appointment || blank($record->status_id)) {
            return;
        }

        AppointmentStatusHistory::create([
            'appointment_id' => $record->id,
            'from_status_id' => null,
            'to_status_id'   => $record->status_id,
            'changed_by'     => (string) $this->user()?->id,
            'changed_at'     => now(),
        ]);
    }

    /**
     * Janji temu yang sudah terdaftar untuk pasien yang sama (pelanggan_id/
     * patient_id) dengan tanggal (booking_date) & jenis layanan (service_type_id)
     * yang sama; null bila tidak ada.
     */
    protected function findDuplicateSchedule(Request $request): ?Appointment
    {
        $bookingDate = $request->input('booking_date');
        $serviceTypeId = $request->input('service_type_id');
        $patientId = $request->input('pelanggan_id') ?: $request->input('patient_id');

        if (blank($bookingDate) || blank($serviceTypeId) || blank($patientId)) {
            return null;
        }

        return Appointment::query()
            ->where(function ($q) use ($patientId) {
                $q->where('pelanggan_id', $patientId)
                    ->orWhere('patient_id', $patientId);
            })
            ->whereDate('booking_date', Carbon::parse($bookingDate)->toDateString())
            ->where('service_type_id', $serviceTypeId)
            ->first();
    }

    /** Pesan SweetAlert saat jadwal ganda terdeteksi. */
    protected function duplicateScheduleMessage(Request $request, Appointment $existing): string
    {
        $patient = $request->filled('patient_id') ? Pelanggan::find($request->input('patient_id')) : null;
        $patientLabel = $patient
            ? trim(($patient->patient_number ?: $patient->id) . ' ' . $patient->name)
            : '-';

        return __('appointments.duplicate_schedule', [
            'patient' => $patientLabel,
            'date'    => Carbon::parse($request->input('booking_date'))->format('d/m/Y'),
            'number'  => $existing->no_urut ?: $existing->id,
        ]);
    }

    /**
     * Halaman index: dashboard jumlah per status + filter.
     *
     * Signature dibuat sama dengan BaseCrudController::index() (tanpa
     * parameter) agar kompatibel; request diambil lewat helper request().
     */
    public function index()
    {
        $this->authorizeAbility('view');

        $mitra = $this->currentMitra();
        $filters = $this->filters(request());

        // Default filter: mitra yang login + rentang hari ini (dd/mm/yyyy).
        $filters['mitra_uuid'] = $filters['mitra_uuid'] ?: $mitra?->uuid;
        $filters['start_date'] = $filters['start_date'] ?: now()->format(self::INPUT_DATE_FORMAT);
        $filters['end_date']   = $filters['end_date'] ?: now()->format(self::INPUT_DATE_FORMAT);

        $summary = $this->statusSummary($filters);

        return view($this->view . '.index', [
            'fields'      => $this->fields(),
            'routeName'   => $this->routeName,
            'title'       => $this->title(),
            'canCreate'   => $this->can('create'),
            'canUpdate'   => $this->can('update'),
            'canDelete'   => $this->can('delete'),
            'filters'     => $filters,
            'hiddenColumns' => $this->hiddenColumns,
            'statusCards' => $summary['rows'],
            'statusTotal' => $summary['total'],
            'rangeStart'  => $summary['start'],
            'rangeEnd'    => $summary['end'],
            // Mitra hanya menampilkan mitra yang sedang login.
            'filterMitras'  => $mitra ? collect([$mitra]) : collect(),
            'filterCabangs' => $this->scopeCabangForUser(Cabang::query())->orderBy('name')->get(),
            // Event mengikuti mitra & cabang yang dipilih.
            'filterEvents'  => Event::query()
                ->when($mitra?->uuid, fn ($q, $uuid) => $q->where('mitra_uuid', $uuid))
                ->when(! empty($filters['cabang_id']), fn ($q) => $q->where('cabang_id', $filters['cabang_id']))
                ->orderBy('name')->get(),
        ]);
    }

    public function show($slug)
    {
        $this->authorizeAbility('view');
        $record = $this->accessibleAppointments()
            ->with([
                'patient', 'branch', 'event', 'staffUser', 'status', 'serviceType',
                'statusHistories.fromStatus', 'statusHistories.toStatus', 'statusHistories.changedBy',
            ])
            ->where($this->routeKeyName(), $slug)
            ->firstOrFail();

        return view($this->view . '.show', [
            'record' => $record,
            'routeName' => $this->routeName,
            'title' => $this->title(),
            'canUpdate' => $this->can('update'),
        ]);
    }

    public function changeStatus(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $data = $request->validate([
            'status_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $newStatus = AppointmentStatus::findOrFail((int) $data['status_id']);

        DB::connection('tenant')->transaction(function () use ($slug, $newStatus, $data) {
            $record = $this->accessibleAppointments()
                ->where($this->routeKeyName(), $slug)
                ->lockForUpdate()
                ->firstOrFail();
            $oldStatusId = $record->status_id;
            if ((int) $oldStatusId === (int) $newStatus->id) {
                return;
            }

            $record->update(['status_id' => $newStatus->id]);
            AppointmentStatusHistory::create([
                'appointment_id' => $record->id,
                'from_status_id' => $oldStatusId,
                'to_status_id' => $newStatus->id,
                'changed_by' => (string) $this->user()?->id,
                'note' => blank($data['note'] ?? null) ? null : trim($data['note']),
                'changed_at' => now(),
            ]);
        });

        return back()->with('success', __('appointments.status_updated'));
    }

    protected function accessibleAppointments()
    {
        $query = Appointment::query();
        if ($uuid = $this->currentMitra()?->uuid) {
            $query->where('mitra_uuid', $uuid);
        }

        return $this->applyAccessScope($query);
    }

    /**
     * Batasi query janji temu sesuai role pengguna:
     * - admin_principal / user_principal : semua mitra & cabang.
     * - pemilik_mitra / admin_mitra      : seluruh cabang pada mitranya.
     * - staff_admin / operator / keuangan_penjualan : hanya cabangnya.
     * - user_mitra                        : hanya data miliknya sendiri.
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
            return $query; // sudah dibatasi per mitra oleh applyFilters/accessibleAppointments.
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

    /** Filter yang dikirim dari form/querystring index. */
    protected function filters(Request $request): array
    {
        return [
            'mitra_uuid' => $request->input('mitra_uuid'),
            'cabang_id'  => $request->input('cabang_id'),
            'events_id'  => $request->input('events_id'),
            'status_id'  => $request->input('status_id'),
            'start_date' => $request->input('start_date'),
            'end_date'   => $request->input('end_date'),
        ];
    }

    /** Terapkan filter mitra/cabang/event dan rentang tanggal pada query. */
    protected function applyFilters($query, array $filters)
    {
        // Jika mitra aktif tersedia, abaikan mitra dari querystring agar tidak
        // dapat membaca appointment tenant lain dengan mengubah URL.
        $mitraUuid = $this->currentMitra()?->uuid ?: ($filters['mitra_uuid'] ?? null);
        $query = $query
            ->when(! empty($mitraUuid), fn ($q) => $q->where('mitra_uuid', $mitraUuid))
            ->when(! empty($filters['cabang_id']), fn ($q) => $q->where('branch_id', $filters['cabang_id']))
            ->when(! empty($filters['events_id']), fn ($q) => $q->where('events_id', $filters['events_id']));

        if ($start = $this->parseRangeDate($filters['start_date'] ?? null, false)) {
            $query->where('booking_date', '>=', $start);
        }
        if ($end = $this->parseRangeDate($filters['end_date'] ?? null, true)) {
            $query->where('booking_date', '<=', $end);
        }

        return $query;
    }

    /** Query DataTables: relasi bawaan + filter dari querystring. */
    protected function query()
    {
        $filters = $this->filters(request());
        $query = $this->applyFilters($this->applyAccessScope(parent::query()), $filters);

        // Filter status (dipakai saat kartu status pada dashboard diklik).
        if (! empty($filters['status_id'])) {
            $query->where('status_id', $filters['status_id']);
        }

        return $query;
    }

    /**
     * Rekap jumlah janji temu per status. Bila start/end date tidak diisi,
     * otomatis memakai rentang hari ini.
     */
    protected function statusSummary(array $filters): array
    {
        $start = $this->parseRangeDate($filters['start_date'] ?? null, false) ?? now()->startOfDay();
        $end   = $this->parseRangeDate($filters['end_date'] ?? null, true) ?? now()->endOfDay();

        $counts = $this->applyFilters($this->applyAccessScope(Appointment::query()), $filters)
            ->whereBetween('booking_date', [$start, $end])
            ->select('status_id', DB::raw('count(*) as total'))
            ->groupBy('status_id')
            ->pluck('total', 'status_id');

        $rows = AppointmentStatus::orderBy('id')->get()->map(fn ($status) => [
            'id'    => $status->id,
            'name'  => $status->name,
            'total' => (int) ($counts[$status->id] ?? 0),
        ]);

        return [
            'rows'  => $rows,
            'total' => (int) $counts->sum(),
            'start' => $start,
            'end'   => $end,
        ];
    }

    /**
     * Setiap perubahan status dicatat ke tabel appointment_status_histories.
     */
    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = $this->accessibleAppointments()->where($this->routeKeyName(), $slug)->firstOrFail();
        $oldStatusId = $record->status_id;

        $this->normalizeDates($request);
        $request->validate($this->rules());
        $record->update($this->values($request));

        if ((int) $record->status_id !== (int) $oldStatusId) {
            AppointmentStatusHistory::create([
                'appointment_id'  => $record->id,
                'from_status_id'  => $oldStatusId,
                'to_status_id'    => $record->status_id,
                'changed_by'      => (string) $this->user()?->id,
                'changed_at'      => now(),
            ]);
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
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

    /** Cabang yang sedang dipilih di topbar, atau cabang bawaan user login. */
    protected function currentCabangId(): ?int
    {
        if ($id = session('active_cabang_id')) {
            return (int) $id;
        }

        $user = $this->user();

        return ($user && ! $user->isPrincipal() && $user->cabang_id) ? (int) $user->cabang_id : null;
    }

    /** Batasi pilihan cabang pada mitra yang login. */
    protected function scopeCabang(Builder $query): Builder
    {
        if ($uuid = $this->currentMitra()?->uuid) {
            $query->where('mitra_uuid', $uuid);
        }

        return $query;
    }

    /**
     * Batasi pilihan cabang sesuai role pengguna:
     * - principal / pemilik mitra / admin mitra / user mitra : semua cabang mitra.
     * - staff admin / operator / keuangan : hanya cabangnya.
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

        return $this->scopeCabang($query);
    }

    /** Label pilihan pasien pada select2: "Nama, (Nomor Tanggal lahir)". */
    protected function patientOptionLabel(Pelanggan $row): string
    {
        $number = $row->patient_number ?: $row->id;
        $birth = $row->date_of_birth ?: $row->birth_date;
        $birthText = $birth ? Carbon::parse($birth)->format('d/m/Y') : '-';

        return $row->name . ', (' . $number . ' ' . $birthText . ')';
    }

    /** Batasi pilihan staf: role operator + mitra & cabang yang login. */
    protected function scopeStaff(Builder $query): Builder
    {
        $query = $this->scopeStaffToMitra($query);

        if ($id = $this->currentCabangId()) {
            $query->where('cabang_id', $id);
        }

        return $query;
    }

    protected function scopeStaffToMitra(Builder $query): Builder
    {
        $query->whereHas('roles', fn ($role) => $role->where('name', 'operator'));

        if ($id = $this->currentMitra()?->id) {
            $query->where('mitra_id', $id);
        }

        return $query;
    }

    protected function rowActionsBeforeUpdate($row): string
    {
        return '<a href="' . route($this->routeName . '.show', $row->getRouteKey())
            . '" class="btn btn-sm btn-secondary">'
            . '<i data-lucide="eye"></i> ' . e(__('common.view')) . '</a>';
    }

    /** Saat janji temu sudah Hadir, sembunyikan tombol Edit (hanya tombol Lihat). */
    protected function canEditRow($row): bool
    {
        return (int) $row->status_id !== Appointment::STATUS_HADIR;
    }

    /** Saat janji temu sudah Hadir, sembunyikan tombol Hapus (hanya tombol Lihat). */
    protected function canDeleteRow($row): bool
    {
        return (int) $row->status_id !== Appointment::STATUS_HADIR;
    }

    protected function rowActions($row): string
    {
        if (! $this->can('update')) {
            return '';
        }

        // Janji temu yang sudah "Hadir" hanya menampilkan tombol Lihat,
        // tombol perubahan status lain disembunyikan.
        if ((int) $row->status_id === Appointment::STATUS_HADIR) {
            return '';
        }

        $this->statusOptionsForActions ??= AppointmentStatus::orderBy('id')->get();
        $context = [
            'patient' => optional($row->patient)->name ?: '-',
            'starts-at' => optional($row->starts_at)->format(self::INPUT_DATETIME_FORMAT) ?: '-',
            'ends-at' => optional($row->ends_at)->format(self::INPUT_DATETIME_FORMAT) ?: '-',
            'event' => optional($row->event)->name ?: '-',
            'branch' => optional($row->branch)->name ?: '-',
            'staff' => optional($row->staffUser)->name_with_role ?: '-',
            'service' => optional($row->serviceType)->name ?: '-',
            'current-status' => optional($row->status)->name ?: '-',
        ];
        $contextAttributes = collect($context)
            ->map(fn ($value, $key) => 'data-' . $key . '="' . e($value) . '"')
            ->implode(' ');
        $html = '';
        foreach ($this->statusOptionsForActions as $status) {
            if ((int) $status->id === (int) $row->status_id) {
                continue;
            }

            [$label, $icon, $color] = match (strtolower(trim($status->name))) {
                'konfirmasi', 'dikonfirmasi' => [__('appointments.action_confirm'), 'circle-check', 'text-blue-600'],
                'hadir', 'check-in', 'checkin' => [__('appointments.action_check_in'), 'log-in', 'text-orange-600'],
                'dibatalkan', 'batalkan' => [__('appointments.action_cancel'), 'circle-x', 'text-red-600'],
                'tidak hadir' => [__('appointments.status_no_show'), 'user-round-x', 'text-red-600'],
                default => [__('appointments.action_set_status', ['status' => $status->name]), 'badge-check', 'text-teal-700'],
            };

            $html .= '<button type="button" data-modal-target="appointment-status-modal"'
                . ' data-status-url="' . e(route($this->routeName . '.status', $row->getRouteKey())) . '"'
                . ' data-status-id="' . (int) $status->id . '"'
                . ' data-next-status="' . e($status->name) . '" ' . $contextAttributes
                . ' class="btn btn-sm btn-secondary ' . $color . ' whitespace-nowrap">'
                . '<i data-lucide="' . $icon . '"></i> ' . e($label)
                . '</button>';
        }

        return $html;
    }

    /**
     * Normalisasi input tanggal berformat dd/mm/yyyy (opsional + jam) menjadi
     * format database sebelum validasi & penyimpanan.
     */
    protected function normalizeDates(Request $request): void
    {
        $merge = [];

        foreach (['booking_date', 'starts_at', 'ends_at'] as $name) {
            if ($request->filled($name)) {
                $date = $this->parseDateTime($request->input($name));
                if ($date) {
                    $merge[$name] = $date->format('Y-m-d H:i:s');
                }
            }
        }

        if ($merge) {
            $request->merge($merge);
        }
    }

    /** Parse tanggal-waktu dari beberapa format umum (dd/mm/yyyy & Y-m-d). */
    protected function parseDateTime(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);
        foreach (['!d/m/Y H:i', '!d/m/Y H:i:s', '!d/m/Y', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value);
            } catch (\Throwable $e) {
                // lanjut ke format berikutnya
            }
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Parse tanggal filter dan kembalikan awal/akhir hari. */
    protected function parseRangeDate(?string $value, bool $endOfDay): ?Carbon
    {
        $date = $this->parseDateTime($value);

        if (! $date) {
            return null;
        }

        return $endOfDay ? $date->endOfDay() : $date->startOfDay();
    }
}