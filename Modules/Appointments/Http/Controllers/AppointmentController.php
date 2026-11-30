<?php

namespace Modules\Appointments\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Appointments\Models\AppointmentStatus;
use Modules\Appointments\Models\AppointmentStatusHistory;
use Modules\Cabang\Models\Cabang;
use Modules\Events\Models\Event;
use Modules\Mitra\Models\Mitra;

/**
 * CRUD Janji Temu (Appointments) pada database mitra.
 *
 * View: resources/views/admin/appointments (index & form khusus modul).
 * Route didaftarkan oleh AppointmentsServiceProvider (Routes/web.php).
 */
class AppointmentController extends BaseCrudController
{
    protected string $model = Appointment::class;
    protected string $view = 'admin.appointments';
    protected string $routeName = 'admin.appointments';
    protected string $menuKey = 'appointments';
    protected bool $hasCabang = false;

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
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'), 'nullable' => false,
                'relation' => ['model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'), 'nullable' => false,
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'events_id', 'type' => 'relation', 'label' => __('events.title'), 'nullable' => true,
                'relation' => ['name' => 'event', 'model' => Event::class, 'label' => 'name']],
            // Staf hanya boleh diisi akun dengan role `operator` (id 7).
            ['name' => 'staff_user_id', 'type' => 'relation', 'label' => __('common.staff'), 'nullable' => true,
                'relation' => ['model' => \Modules\User\Models\User::class, 'label' => 'name_with_role', 'with' => ['roles'],
                    'query' => fn ($query) => $query->whereHas('roles', fn ($role) => $role->where('name', 'operator'))]],
            ['name' => 'starts_at', 'type' => 'datetime', 'label' => __('appointments.starts_at'), 'nullable' => false],
            ['name' => 'ends_at', 'type' => 'datetime', 'label' => __('appointments.ends_at'), 'nullable' => false],
            ['name' => 'service_type_id', 'type' => 'relation', 'label' => __('appointments.service_type'), 'nullable' => false,
                'relation' => ['name' => 'serviceType', 'model' => AppointmentServiceType::class, 'label' => 'name']],
            ['name' => 'status_id', 'type' => 'relation', 'label' => __('common.status'), 'nullable' => false,
                'relation' => ['name' => 'status', 'model' => AppointmentStatus::class, 'label' => 'name']],
            // Nomor urut kehadiran (diisi otomatis saat status jadi "Hadir").
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('appointments.no_urut'), 'nullable' => true,
                'hide_in_form' => true],
            ['name' => 'notes', 'type' => 'text', 'label' => __('common.note'), 'nullable' => true],
        ];
    }

    protected function values(Request $request): array
    {
        $data = parent::values($request);

        // mitra_uuid selalu mengikuti mitra yang sedang aktif (tidak dari input form).
        $data['mitra_uuid'] = $this->currentMitra()?->uuid;

        // no_urut dikelola otomatis oleh model (saat status menjadi Hadir).
        unset($data['no_urut']);

        return $data;
    }

    public function store(Request $request)
    {
        $this->normalizeAppointmentDates($request);

        return parent::store($request);
    }

    protected function normalizeDates(Request $request): void
    {
        $normalized = [];
        foreach (['starts_at', 'ends_at'] as $field) {
            if (! $request->filled($field)) {
                continue;
            }

            if ($date = $this->parseDateTime($request->input($field))) {
                $normalized[$field] = $date->format('Y-m-d H:i:s');
            }
        }

        if ($normalized) {
            $request->merge($normalized);
        }
    }

    protected function parseDateTime(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);
        foreach (['!d/m/Y H:i', '!d/m/Y H:i:s', '!d/m/Y', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value);
            } catch (\Throwable $exception) {
                // Try the next supported input format.
            }
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $exception) {
            return null;
        }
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

    /**
     * Halaman index: dashboard jumlah per status + filter.
     *
     * Signature dibuat sama dengan BaseCrudController::index() (tanpa
     * parameter) agar kompatibel; request diambil lewat helper request().
     */
    public function index()
    {
        $this->authorizeAbility('view');

        $filters = $this->filters(request());
        $summary = $this->statusSummary($filters);

        return view($this->view . '.index', [
            'fields'      => $this->fields(),
            'routeName'   => $this->routeName,
            'title'       => $this->title(),
            'canCreate'   => $this->can('create'),
            'canUpdate'   => $this->can('update'),
            'canDelete'   => $this->can('delete'),
            'filters'     => $filters,
            'statusCards' => $summary['rows'],
            'statusTotal' => $summary['total'],
            'rangeStart'  => $summary['start'],
            'rangeEnd'    => $summary['end'],
            'filterMitras' => Mitra::orderBy('name')->get(),
            'filterCabangs' => Cabang::orderBy('name')->get(),
            'filterEvents' => Event::orderBy('name')->get(),
        ]);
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

    /** Terapkan filter mitra/cabang/event pada query. */
    protected function applyRelationFilters($query, array $filters)
    {
        return $query
            ->when(! empty($filters['mitra_uuid']), fn ($q) => $q->where('mitra_uuid', $filters['mitra_uuid']))
            ->when(! empty($filters['cabang_id']), fn ($q) => $q->where('branch_id', $filters['cabang_id']))
            ->when(! empty($filters['events_id']), fn ($q) => $q->where('events_id', $filters['events_id']));
    }

    /** Query DataTables: relasi bawaan + filter dari querystring. */
    protected function query()
    {
        $query = parent::query();
        $filters = $this->filters(request());

        $query = $this->applyRelationFilters($query, $filters);

        // Filter status (dipakai saat kartu status pada dashboard diklik).
        if (! empty($filters['status_id'])) {
            $query->where('status_id', $filters['status_id']);
        }

        if (! empty($filters['start_date'])) {
            $query->where('starts_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('starts_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query;
    }

    /**
     * Rekap jumlah janji temu per status. Bila start/end date tidak diisi,
     * otomatis memakai rentang hari ini.
     */
    protected function statusSummary(array $filters): array
    {
        $start = ! empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'])->startOfDay()
            : now()->startOfDay();
        $end = ! empty($filters['end_date'])
            ? Carbon::parse($filters['end_date'])->endOfDay()
            : now()->endOfDay();

        $counts = $this->applyRelationFilters(Appointment::query(), $filters)
            ->whereBetween('starts_at', [$start, $end])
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
        $this->normalizeDates($request);
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $oldStatusId = $record->status_id;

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
}
