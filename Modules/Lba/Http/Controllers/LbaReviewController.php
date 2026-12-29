<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationStatus;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\User\Models\User;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Review LBA (admin/lba_reviews).
 *
 * Menampilkan daftar pemeriksaan LBA (lba_examinations) berstatus
 * "Sedang Berlangsung" (status = 2) sebagai antrian review, dengan filter
 * mitra & cabang serta kartu ringkasan jumlah per status
 * (lba_examinations_status). Saat kartu status diklik, periode tanggal
 * (awal..akhir created_at) terisi otomatis sehingga tidak perlu filter periode
 * manual — mengikuti pola menu Janji Temu (admin/appointments).
 *
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaReviewController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index. */
    protected array $hiddenColumns = [];
    protected string $model = LbaExamination::class;
    protected string $view = 'lba::admin.lba_reviews';
    protected string $routeName = 'admin.lba_reviews';
    protected string $menuKey = 'lba_reviews';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.reviews');
    }

    /** Kolom tabel index (daftar pemeriksaan LBA untuk review). */
    protected function fields(): array
    {
        return [
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('lba.no_urut')],
            // Nomor pasien (patients.patient_number) ditampilkan setelah no. urut.
            ['name' => 'patient_number', 'type' => 'text', 'label' => __('common.patient_number'),
                'orderable' => false, 'searchable' => false],
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'),
                'relation' => ['model' => Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'),
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'created_at', 'type' => 'datetime', 'label' => __('lba.created_at')],
            ['name' => 'operator_user_id', 'type' => 'relation', 'label' => __('lba.operator'),
                'relation' => ['model' => User::class, 'label' => 'name_with_role']],
            ['name' => 'status', 'type' => 'relation', 'label' => __('lba.status'),
                'relation' => ['name' => 'examinationStatus', 'model' => LbaExaminationStatus::class, 'label' => 'name']],
        ];
    }

    /**
     * Filter index. Status default "Sedang Berlangsung" (2); periode tanggal
     * diisi otomatis dari created_at (awal..akhir) sesuai status terpilih.
     */
    protected function filters(Request $request): array
    {
        return [
            'mitra_uuid' => $request->input('mitra_uuid'),
            'branch_id'  => $request->input('branch_id'),
            'status_id'  => $request->input('status_id'),
            'start_date' => $request->input('start_date'),
            'end_date'   => $request->input('end_date'),
        ];
    }

    /**
     * Terapkan filter mitra dan cabang ke query.
     *
     * `lba_examinations` tidak memiliki kolom `mitra_uuid`; mitra diturunkan
     * dari relasi cabang (cabangs.mitra_uuid). Mitra aktif selalu diutamakan
     * agar tidak dapat membaca data mitra lain lewat query string.
     */
    protected function applyScopeFilters($query, array $filters)
    {
        $mitraUuid = $this->currentMitra()?->uuid ?: ($filters['mitra_uuid'] ?? null);

        return $query
            ->when(! empty($mitraUuid), fn ($q) => $q->whereHas('branch', fn ($b) => $b->where('mitra_uuid', $mitraUuid)))
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']));
    }

    /**
     * Terapkan filter mitra, cabang, dan periode tanggal ke query (dipakai tabel).
     */
    protected function applyFilters($query, array $filters)
    {
        $query = $this->applyScopeFilters($query, $filters);

        if (! empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', Carbon::parse($filters['start_date'])->toDateString());
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', Carbon::parse($filters['end_date'])->toDateString());
        }

        return $query;
    }

    /**
     * Query daftar pemeriksaan untuk review. Bila pengguna mengklik kartu
     * status, status tersebut dipakai sebagai filter; selain itu default
     * "Sedang Berlangsung" (2).
     */
    protected function query()
    {
        $filters = $this->filters(request());

        $query = $this->applyFilters(
            LbaExamination::query()->with(['patient', 'branch', 'operator', 'examinationStatus']),
            $filters
        );

        $statusId = ($filters['status_id'] !== null && $filters['status_id'] !== '')
            ? $filters['status_id']
            : LbaExamination::STATUS_IN_PROGRESS_ID;

        $query->where('status', $statusId);

        return $this->applyDefaultOrder($query, ['created_at' => 'desc']);
    }

    /**
     * Rekap jumlah pemeriksaan per status (lba_examinations_status) sesuai
     * filter mitra dan cabang saja (tanpa periode & tanpa filter status),
     * beserta rentang tanggal created_at (awal..akhir) tiap status untuk
     * mengisi periode secara otomatis saat kartu diklik.
     */
    protected function statusSummary(array $filters): array
    {
        $aggregates = $this->applyScopeFilters(LbaExamination::query(), $filters)
            ->select(
                'status',
                DB::raw('count(*) as total'),
                DB::raw('MIN(created_at) as min_created_at'),
                DB::raw('MAX(created_at) as max_created_at')
            )
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $rows = LbaExaminationStatus::orderBy('id')->get()->map(function ($status) use ($aggregates) {
            $agg = $aggregates->get($status->id);

            return [
                'id'    => $status->id,
                'name'  => $status->name,
                'total' => (int) ($agg->total ?? 0),
                // Rentang tanggal created_at (awal..akhir) untuk auto-isi periode.
                'start' => $agg?->min_created_at ? Carbon::parse($agg->min_created_at)->toDateString() : null,
                'end'   => $agg?->max_created_at ? Carbon::parse($agg->max_created_at)->toDateString() : null,
            ];
        });

        return [
            'rows'  => $rows,
            'total' => (int) $aggregates->sum('total'),
        ];
    }

    public function index()
    {
        $this->authorizeAbility('view');

        $mitra = $this->currentMitra();
        $filters = $this->filters(request());
        // Default filter mitra mengikuti mitra yang login.
        $filters['mitra_uuid'] = $filters['mitra_uuid'] ?: $mitra?->uuid;

        $summary = $this->statusSummary($filters);

        // Status efektif: default "Sedang Berlangsung" (2) atau pilihan dari kartu.
        $effectiveStatusId = ($filters['status_id'] !== null && $filters['status_id'] !== '')
            ? (int) $filters['status_id']
            : LbaExamination::STATUS_IN_PROGRESS_ID;
        $filters['status_id'] = $effectiveStatusId;

        // Isi periode (awal..akhir created_at) otomatis sesuai status terpilih,
        // sehingga pengguna tidak perlu mengisi filter periode manual.
        $statusRow = $summary['rows']->firstWhere('id', $effectiveStatusId);
        if (empty($filters['start_date']) && $statusRow) {
            $filters['start_date'] = $statusRow['start'];
        }
        if (empty($filters['end_date']) && $statusRow) {
            $filters['end_date'] = $statusRow['end'];
        }

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $filters,
            'hiddenColumns' => $this->hiddenColumns,
            'statusCards'   => $summary['rows'],
            'statusTotal'   => $summary['total'],
            'filterCabangs' => Cabang::orderBy('name')->get(),
        ]);
    }

    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->addColumn('patient_number', fn ($row) => optional($row->patient)->patient_number ?: '-');
        $dt->editColumn('patient_id', fn ($row) => optional($row->patient)->name);
        $dt->editColumn('branch_id', fn ($row) => optional($row->branch)->name);
        $dt->editColumn('created_at', fn ($row) => optional($row->created_at)->format('d/m/Y H:i'));
        $dt->editColumn('operator_user_id', fn ($row) => optional($row->operator)->name);
        $dt->editColumn('status', fn ($row) => optional($row->examinationStatus)->name);

        // Pencarian kolom relasi (nama) alih-alih id.
        $dt->filterColumn('patient_id', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('branch_id', fn ($q, $kw) => $q->whereHas('branch', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('status', fn ($q, $kw) => $q->whereHas('examinationStatus', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        // Operator berada pada database pusat (users) → cari id yang cocok lalu filter whereIn.
        $dt->filterColumn('operator_user_id', function ($q, $kw) {
            $ids = User::where('name', 'like', "%{$kw}%")->pluck('id')->all();
            $q->whereIn('operator_user_id', $ids ?: ['__none__']);
        });

        $dt->addColumn('actions', function ($row) {
            return '<a href="' . route('admin.lba_assessments.workspace', $row->getRouteKey()) . '" class="btn btn-sm btn-primary">'
                . '<i data-lucide="clipboard-check"></i> ' . __('lba.review_title') . '</a>';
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
