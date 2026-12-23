<?php

namespace Modules\Resep\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaExamination;
use Modules\Consultation\Models\Consultation;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Resep\Models\PatientResep;
use Modules\Resep\Models\PatientResepCounter;
use Modules\User\Models\User;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Antrian Resep (admin/resep_queue).
 *
 * Menampilkan daftar janji temu yang layak masuk antrian resep, yakni janji
 * temu dengan `appointments.status_id = 3` (Hadir), ATAU pemeriksaan LBA
 * berstatus Selesai (3), ATAU konsultasi berstatus Selesai (3). Setiap baris
 * menyediakan tombol aksi "Buat Tiket" yang mengarah ke form resep
 * (admin/resep/create) setelah menerbitkan nomor tiket pada patient_resep_counter.
 *
 * Route didaftarkan oleh ResepServiceProvider (Routes/web.php).
 */
class ResepQueueController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index. */
    protected array $hiddenColumns = [];

    protected string $model = Appointment::class;
    protected string $view = 'resep::admin.resep_queue';
    protected string $routeName = 'admin.resep_queue';
    protected string $menuKey = 'antrian_resep';
    protected bool $hasCabang = false;

    /** id status janji temu "Hadir" (appointments_status). */
    protected const APPOINTMENT_STATUS_HADIR = 3;

    /** id status pemeriksaan LBA "Selesai" (lba_examinations_status). */
    protected const EXAMINATION_STATUS_DONE = 3;

    /** id status konsultasi "Selesai" (consultation_status). */
    protected const CONSULTATION_STATUS_DONE = 3;

    protected function title(): string
    {
        return __('resep.queue_title');
    }

    /** Kolom tabel antrian resep (berbasis janji temu). */
    protected function fields(): array
    {
        return [
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('appointments.no_urut')],
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'),
                'relation' => ['model' => Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'),
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'booking_date', 'type' => 'datetime', 'label' => __('consultation.schedule')],
            ['name' => 'service_type_id', 'type' => 'relation', 'label' => __('appointments.service_type'),
                'relation' => ['name' => 'serviceType', 'model' => AppointmentServiceType::class, 'label' => 'name']],
            // Status yang ditampilkan adalah status RESEP (patient_resep.status),
            // bukan status janji temu.
            ['name' => 'resep_status', 'type' => 'text', 'label' => __('resep.status'),
                'orderable' => false, 'searchable' => false],
            ['name' => 'resep_no_urut', 'type' => 'text', 'label' => __('resep.no_urut'),
                'orderable' => false, 'searchable' => false],
        ];
    }

    /** Daftar status resep (patient_resep.status) beserta labelnya. */
    protected function statusOptions(): array
    {
        return [
            'draft'     => __('resep.status_draft'),
            'ready'     => __('resep.status_ready'),
            'dispensed' => __('resep.status_dispensed'),
            'cancelled' => __('resep.status_cancelled'),
        ];
    }

    /** Filter index: mitra, cabang, periode tanggal (default hari ini), dan status resep. */
    protected function filters(Request $request): array
    {
        $today = now()->toDateString();

        return [
            'mitra_uuid' => $request->input('mitra_uuid'),
            'branch_id'  => $request->input('branch_id'),
            'start_date' => $request->input('start_date', $today),
            'end_date'   => $request->input('end_date', $today),
            'status'     => $request->input('status'),
        ];
    }

    /**
     * Query janji temu yang layak masuk antrian resep:
     * appointments.status_id = 3 ATAU examinations.status = 3 ATAU
     * consultations.status = 3, dibatasi sesuai role + filter index.
     */
    protected function baseFilteredQuery(array $filters)
    {
        $query = $this->applyAccessScope(Appointment::query())
            ->where(function ($q) {
                $q->where('status_id', self::APPOINTMENT_STATUS_HADIR)
                    ->orWhereHas('examination', fn ($qq) => $qq->where('status', self::EXAMINATION_STATUS_DONE))
                    ->orWhereHas('consultation', fn ($qq) => $qq->where('status', self::CONSULTATION_STATUS_DONE));
            })
            ->when(! empty($filters['mitra_uuid']), fn ($q) => $q->where('mitra_uuid', $filters['mitra_uuid']))
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']))
            // Filter status resep (patient_resep.status) dari kartu ringkasan.
            ->when(! empty($filters['status']), fn ($q) => $q->whereIn('appointments.id', PatientResep::query()
                ->select('appointment_id')
                ->where('status', $filters['status'])));

        if (! empty($filters['start_date'])) {
            $query->where('booking_date', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('booking_date', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query;
    }

    protected function query()
    {
        $filters = $this->filters(request());

        $query = $this->baseFilteredQuery($filters)
            ->with(['patient', 'branch', 'serviceType', 'examination', 'consultation'])
            // Nomor tiket (bila sudah diterbitkan) sebagai subquery agar tanpa N+1.
            ->addSelect(['resep_no_urut' => PatientResepCounter::query()
                ->select('no_urut')
                ->whereColumn('appointments_id', 'appointments.id')
                ->limit(1)])
            // Status resep (patient_resep.status) untuk kolom status pada tabel.
            ->addSelect(['resep_status' => PatientResep::query()
                ->select('status')
                ->whereColumn('appointment_id', 'appointments.id')
                ->limit(1)])
            // id resep bila resep untuk janji temu ini sudah dibuat (untuk tombol "Lihat Resep").
            ->addSelect(['resep_id' => PatientResep::query()
                ->select('id')
                ->whereColumn('appointment_id', 'appointments.id')
                ->limit(1)]);

        return $this->applyDefaultOrder($query, ['booking_date' => 'desc']);
    }

    /**
     * Rekap jumlah antrian per status resep (patient_resep.status) sesuai filter
     * mitra/cabang/periode, tanpa memandang status yang sedang dipilih. Dipakai
     * untuk kartu ringkasan pada halaman index. Total = seluruh baris antrian.
     */
    protected function statusSummary(array $filters): array
    {
        $filters = array_diff_key($filters, array_flip(['status']));

        $grouped = $this->baseFilteredQuery($filters)
            ->leftJoin('patient_resep', 'patient_resep.appointment_id', '=', 'appointments.id')
            ->selectRaw('patient_resep.status as resep_status, count(*) as total')
            ->groupBy('patient_resep.status')
            ->get();

        $counts = [];
        foreach ($grouped as $row) {
            if ($row->resep_status !== null) {
                $counts[$row->resep_status] = (int) $row->total;
            }
        }

        $rows = collect($this->statusOptions())->map(fn ($label, $key) => [
            'key'   => $key,
            'name'  => $label,
            'total' => $counts[$key] ?? 0,
        ])->values();

        return [
            'rows'  => $rows,
            'total' => $this->baseFilteredQuery($filters)->count(),
        ];
    }

    /**
     * Batasi query janji temu sesuai role pengguna (mengikuti menu Konsultasi):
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

    /** Batasi pilihan cabang pada filter index sesuai role pengguna. */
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
        // Default filter mitra mengikuti mitra yang login.
        $filters['mitra_uuid'] = $filters['mitra_uuid'] ?: $mitra?->uuid;

        $summary = $this->statusSummary($filters);

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $filters,
            'hiddenColumns' => $this->hiddenColumns,
            'statusCards'   => $summary['rows'],
            'statusTotal'   => $summary['total'],
            'filterMitras'  => $mitra ? collect([$mitra]) : collect(),
            'filterCabangs' => $this->scopeCabangForUser(Cabang::query())->orderBy('name')->get(),
        ]);
    }

    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->editColumn('patient_id', fn ($row) => optional($row->patient)->name);
        $dt->editColumn('branch_id', fn ($row) => optional($row->branch)->name);
        $dt->editColumn('booking_date', fn ($row) => optional($row->booking_date)->format('d/m/Y H:i'));
        $dt->editColumn('service_type_id', fn ($row) => optional($row->serviceType)->name);
        // Status resep (patient_resep.status) dengan label yang mudah dibaca.
        $statusOptions = $this->statusOptions();
        $dt->editColumn('resep_status', fn ($row) => $row->resep_status
            ? ($statusOptions[$row->resep_status] ?? $row->resep_status)
            : '-');
        $dt->editColumn('resep_no_urut', fn ($row) => $row->resep_no_urut ?: '-');

        // Pencarian kolom relasi (nama) alih-alih id.
        $dt->filterColumn('patient_id', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('branch_id', fn ($q, $kw) => $q->whereHas('branch', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('service_type_id', fn ($q, $kw) => $q->whereHas('serviceType', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        // Staf berada pada database pusat (users) → tak dipakai; tetap disediakan bila perlu.

        // Aksi: resep sudah dibuat → "Lihat Resep"; belum ada → "Buat Resep".
        $dt->addColumn('actions', function ($row) {
            if (! empty($row->resep_id)) {
                return '<a href="' . route('admin.resep.show', $row->resep_id) . '" class="btn btn-sm btn-secondary">'
                    . '<i data-lucide="eye"></i> ' . __('resep.view_resep') . '</a>';
            }

            return '<a href="' . route('admin.resep.create', ['appointment' => $row->getRouteKey()]) . '" class="btn btn-sm btn-primary">'
                . '<i data-lucide="ticket"></i> ' . __('resep.create_resep') . '</a>';
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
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
