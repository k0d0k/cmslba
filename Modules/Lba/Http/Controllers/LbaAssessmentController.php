<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationEvent;
use Modules\Mitra\Models\Mitra;
use Modules\User\Models\User;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Penilaian LBA (admin/lba_assessments).
 *
 * Menampilkan daftar pemeriksaan LBA yang sudah dimulai beserta tautan ke
 * halaman penilaian LBA (workspace penilaian). Alur pembuatan pemeriksaan
 * berada pada menu Pemeriksaan LBA (admin/lba_examinations).
 *
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaAssessmentController extends BaseCrudController
{
    protected string $model = LbaExamination::class;
    protected string $view = 'admin.lba_assessments';
    protected string $routeName = 'admin.lba_assessments';
    protected string $menuKey = 'lba_assessments';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.assessments');
    }

    /** Kolom tabel index (daftar pemeriksaan LBA). */
    protected function fields(): array
    {
        return [
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('lba.no_urut')],
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('common.patient'),
                'relation' => ['model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'),
                'relation' => ['model' => Cabang::class, 'label' => 'name']],
            ['name' => 'captured_at', 'type' => 'datetime', 'label' => __('lba.captured_at')],
            ['name' => 'operator_user_id', 'type' => 'relation', 'label' => __('lba.operator'),
                'relation' => ['model' => User::class, 'label' => 'name_with_role']],
            ['name' => 'status', 'type' => 'relation', 'label' => __('lba.status'),
                'relation' => ['name' => 'examinationStatus', 'model' => \Modules\Lba\Models\LbaExaminationStatus::class, 'label' => 'name']],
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

    /** Query daftar pemeriksaan LBA (berdasarkan tanggal pemeriksaan). */
    protected function query()
    {
        $filters = $this->filters(request());

        $query = LbaExamination::query()
            ->with(['patient', 'branch', 'operator', 'examinationStatus'])
            ->whereNotNull('no_urut')
            ->when(! empty($filters['branch_id']), fn ($q) => $q->where('branch_id', $filters['branch_id']));

        if (! empty($filters['start_date'])) {
            $query->where('captured_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (! empty($filters['end_date'])) {
            $query->where('captured_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query->orderByDesc('no_urut');
    }

    public function index(Request $request)
    {
        $this->authorizeAbility('view');

        return view($this->view . '.index', [
            'fields'        => $this->fields(),
            'routeName'     => $this->routeName,
            'title'         => $this->title(),
            'filters'       => $this->filters($request),
            'filterCabangs' => Cabang::orderBy('name')->get(),
        ]);
    }

    public function data(Request $request)
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        $dt->editColumn('patient_id', fn ($row) => optional($row->patient)->name);
        $dt->editColumn('branch_id', fn ($row) => optional($row->branch)->name);
        $dt->editColumn('captured_at', fn ($row) => optional($row->captured_at)->format('d/m/Y H:i'));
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
            return '<a href="' . route($this->routeName . '.review', $row->getRouteKey()) . '" class="btn btn-sm btn-primary">'
                . '<i data-lucide="clipboard-check"></i> ' . __('lba.review_title') . '</a>';
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
    }

    /** Halaman penilaian LBA (read-only) untuk satu pemeriksaan. */
    public function review($examination)
    {
        $this->authorizeAbility('view');

        $examination = LbaExamination::with([
            'patient', 'branch', 'examinationStatus', 'operator', 'latestAssessment',
            'appointment.patient', 'appointment.branch', 'appointment.serviceType',
            'appointment.staffUser', 'appointment.status', 'appointment.event',
        ])->findOrFail($examination);

        $events = LbaExaminationEvent::where('examination_id', $examination->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        return view($this->view . '.review', [
            'title'        => __('lba.review_title'),
            'routeName'    => $this->routeName,
            'examination'  => $examination,
            'appointment'  => $examination->appointment,
            'patient'      => $examination->patient,
            'events'       => $events,
            'selectedMitra' => $this->currentMitra(),
        ]);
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
