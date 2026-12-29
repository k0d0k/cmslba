<?php

namespace Modules\Resep\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Appointments\Models\Appointment;
use Modules\Brand\Models\Brand;
use Modules\ItemPemeriksaan\Models\ItemPemeriksaan;
use Modules\Lba\Models\LbaAssessmentResult;
use Modules\Lba\Models\LbaExamination;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Resep\Models\PatientResepCounter;
use Modules\Resep\Models\PatientResepDetail;
use Modules\Resep\Models\PatientResepStatusHistory;
use Modules\Resep\Services\ResepTemplateService;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu Resep (grup Data Mitra).
 *
 * CRUD resep pasien: relasi ke Pasien (pelanggans.id) dan Janji Temu
 * (appointments.id). Rincian obat disimpan pada patient_resep_detail sehingga
 * satu resep dapat memuat banyak brand, waktu minum, saat minum, dosis, satuan,
 * dan catatan. Form memakai view khusus `resep::admin.resep.form`.
 */
class ResepController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = \Modules\Resep\Models\PatientResep::class;
    protected string $view = 'resep::admin.resep';
    protected string $formView = 'resep::admin.resep.form';
    protected string $routeName = 'admin.resep';
    protected string $menuKey = 'resep';
    protected bool $hasCabang = false;

    /** Kolom rincian obat yang disimpan pada patient_resep_detail. */
    public const DETAIL_FIELDS = ['brand_id', 'waktu_minum', 'saat_minum', 'dosis', 'satuan', 'note'];

    /**
     * Kolom yang menandakan sebuah baris obat berisi data. Dipakai untuk membuang
     * baris kosong: waktu_minum/saat_minum/satuan selalu punya nilai default dari
     * select sehingga tidak dihitung sebagai penanda "terisi".
     */
    private const DETAIL_CONTENT_FIELDS = ['brand_id', 'note'];

    /** Status resep pada kolom patient_resep.status. */
    protected const STATUS_DRAFT = 'draft';
    protected const STATUS_READY = 'ready';
    protected const STATUS_DISPENSED = 'dispensed';
    protected const STATUS_REDEEMED = 'redeemed';
    protected const STATUS_CANCELLED = 'cancelled';

    protected function title(): string
    {
        return __('resep.title');
    }

    /** Daftar status resep (patient_resep.status) beserta labelnya. */
    protected function statusOptions(): array
    {
        return [
            'draft'     => __('resep.status_draft'),
            'ready'     => __('resep.status_ready'),
            'dispensed' => __('resep.status_dispensed'),
            'redeemed'  => __('resep.status_redeemed'),
            'cancelled' => __('resep.status_cancelled'),
        ];
    }

    /** Filter index: status resep (dari kartu ringkasan). */
    protected function filters(Request $request): array
    {
        return ['status' => $request->input('status')];
    }

    public function index()
    {
        $this->authorizeAbility('view');

        $filters = $this->filters(request());
        $summary = $this->statusSummary($filters);

        return view($this->view . '.index', [
            'fields'         => $this->fields(),
            'routeName'      => $this->routeName,
            'title'          => $this->title(),
            'canCreate'      => $this->can('create'),
            'canUpdate'      => $this->can('update'),
            'canDelete'      => $this->can('delete'),
            'canViewActions' => true,
            'hiddenColumns'  => $this->hiddenColumns,
            'filters'        => $filters,
            'statusCards'    => $summary['rows'],
            'statusTotal'    => $summary['total'],
        ]);
    }

    /**
     * Rekap jumlah resep per status. Kartu ringkasan menampilkan seluruh resep
     * tanpa memandang status yang sedang dipilih, total = seluruh baris.
     */
    protected function statusSummary(array $filters): array
    {
        $grouped = ($this->model)::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $rows = collect($this->statusOptions())->map(fn ($label, $key) => [
            'key'   => $key,
            'name'  => $label,
            'total' => (int) ($grouped[$key] ?? 0),
        ])->values();

        return [
            'rows'  => $rows,
            'total' => ($this->model)::query()->count(),
        ];
    }

    public function data()
    {
        $this->authorizeAbility('view');

        $filters = $this->filters(request());

        $query = ($this->model)::query()
            ->with(['pelanggan', 'appointment.patient', 'appointment.serviceType', 'appointment.branch', 'counter'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']));

        $query = $this->applyDefaultOrder($query, ['id' => 'desc']);

        $dt = DataTables::eloquent($query)->addIndexColumn();

        // Nomor antrian resep (patient_resep_counter.no_urut) via relasi counter.
        $dt->addColumn('resep_no_urut', fn ($row) => optional($row->counter)->no_urut ?: '-');
        $dt->editColumn('pelanggan_id', fn ($row) => optional($row->pelanggan)->name);
        // No. pasien diturunkan dari pelanggan atau pasien janji temu.
        $dt->addColumn('patient_number', fn ($row) => optional($row->pelanggan ?: optional($row->appointment)->patient)->patient_number ?: '-');
        $dt->addColumn('branch_id', fn ($row) => optional(optional($row->appointment)->branch)->name);
        // No Antrian = nomor urut janji temu (appointments.no_urut).
        $dt->editColumn('appointment_id', fn ($row) => optional($row->appointment)->no_urut);
        $dt->addColumn('booking_date', fn ($row) => optional(optional($row->appointment)->booking_date)->format('d/m/Y H:i'));
        $dt->addColumn('service_type_id', fn ($row) => optional(optional($row->appointment)->serviceType)->name);

        $statusOptions = $this->statusOptions();
        $dt->editColumn('status', fn ($row) => $statusOptions[$row->status] ?? $row->status);

        // Pencarian kolom relasi (nama) alih-alih id.
        $dt->filterColumn('pelanggan_id', fn ($q, $kw) => $q->whereHas('pelanggan', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('appointment_id', fn ($q, $kw) => $q->whereHas('appointment', fn ($qq) => $qq->where('no_urut', 'like', "%{$kw}%")));
        $dt->filterColumn('status', function ($q, $kw) use ($statusOptions) {
            $matching = collect($statusOptions)
                ->filter(fn ($label, $value) => mb_stripos((string) $label, $kw) !== false
                    || mb_stripos((string) $value, $kw) !== false)
                ->keys()
                ->all();
            $matching ? $q->whereIn('status', $matching) : $q->whereRaw('1 = 0');
        });

        // Aksi: Riwayat + Edit (hanya status "Dibuat") + tombol Sudah Siap /
        // Diserahkan / Dibatalkan (modal konfirmasi). Tombol Hapus tidak ditampilkan.
        $dt->addColumn('actions', function ($row) {
            // Info pasien & kunjungan untuk modal konfirmasi status (dikirim
            // sebagai JSON pada elemen pembungkus agar tidak diulang per tombol).
            $appointment = $row->appointment;
            $patient = $row->pelanggan;
            $visitDate = optional($appointment)->booking_date ?: optional($appointment)->starts_at;
            $birthDate = optional($patient)->date_of_birth ?: optional($patient)->birth_date;

            $info = [
                'no_kunjungan'  => optional($appointment)->no_urut,
                'tgl_kunjungan' => $visitDate ? Carbon::parse($visitDate)->format('d/m/Y H:i') : null,
                'jenis_layanan' => optional(optional($appointment)->serviceType)->name,
                'no_pasien'     => optional($patient)->patient_number,
                'nama_pasien'   => optional($patient)->name,
                'tgl_lahir'     => $birthDate ? Carbon::parse($birthDate)->format('d/m/Y') : null,
            ];

            $html = '<div class="flex flex-wrap items-center gap-2"'
                . ' data-resep-info-json="' . e(json_encode($info)) . '">';

            // Tombol riwayat status (dapat dilihat untuk semua status).
            $html .= '<button type="button" class="js-resep-history btn btn-sm btn-secondary"'
                . ' data-modal-target="resep-history-modal"'
                . ' data-history-url="' . route($this->routeName . '.history', $row->getRouteKey()) . '">'
                . '<i data-lucide="history"></i> ' . __('resep.history') . '</button>';

            // Tombol Edit hanya muncul untuk resep yang masih "Dibuat" (draft).
            if ($this->can('update') && $row->status === self::STATUS_DRAFT) {
                $html .= '<a href="' . route($this->routeName . '.edit', $row->getRouteKey()) . '" class="btn btn-sm btn-primary"><i data-lucide="pencil"></i> ' . __('common.edit') . '</a>';
            }

            // Tombol status hanya untuk resep yang belum final (draft/ready).
            if ($this->can('update') && ! in_array($row->status, [self::STATUS_DISPENSED, self::STATUS_REDEEMED, self::STATUS_CANCELLED], true)) {
                // signed_by/dispensing_by kini diisi otomatis dari user yang
                // login, sehingga hanya tanggal yang dikirim ke modal.
                $signedDate = e(optional($row->signed_date)->format('Y-m-d\TH:i'));
                $dispensingDate = e(optional($row->dispensing_date)->format('Y-m-d\TH:i'));

                // "Sudah Siap" hanya dari status "Dibuat" (mencatat signed_by & signed_date).
                if ($row->status === self::STATUS_DRAFT) {
                    $html .= '<button type="button" class="js-resep-status btn btn-sm btn-info"'
                        . ' data-modal-target="resep-status-modal"'
                        . ' data-status-url="' . route($this->routeName . '.status', [$row->getRouteKey(), 'status' => 'ready']) . '"'
                        . ' data-status="ready"'
                        . ' data-status-label="' . e(__('resep.status_ready')) . '"'
                        . ' data-signed-date="' . $signedDate . '">'
                        . '<i data-lucide="check-circle"></i> ' . __('resep.status_ready') . '</button>';
                }

                $html .= '<button type="button" class="js-resep-status btn btn-sm btn-success"'
                    . ' data-modal-target="resep-status-modal"'
                    . ' data-status-url="' . route($this->routeName . '.status', [$row->getRouteKey(), 'status' => 'dispensed']) . '"'
                    . ' data-status="dispensed"'
                    . ' data-status-label="' . e(__('resep.status_dispensed')) . '"'
                    . ' data-dispensing-date="' . $dispensingDate . '">'
                    . '<i data-lucide="package-check"></i> ' . __('resep.status_dispensed') . '</button>';

                $html .= '<button type="button" class="js-resep-status btn btn-sm btn-warning"'
                    . ' data-modal-target="resep-status-modal"'
                    . ' data-status-url="' . route($this->routeName . '.status', [$row->getRouteKey(), 'status' => 'cancelled']) . '"'
                    . ' data-status="cancelled"'
                    . ' data-status-label="' . e(__('resep.status_cancelled')) . '">'
                    . '<i data-lucide="x-circle"></i> ' . __('resep.status_cancelled') . '</button>';
            }

            $html .= '</div>';

            return $html;
        });

        $dt->rawColumns(['actions']);

        return $dt->toJson();
    }

    /**
     * Ubah status resep dari tombol aksi (Sudah Siap / Diserahkan / Dibatalkan).
     * "Sudah Siap" mencatat user yang login (signed_by = users.id) & tanggal
     * penyiapan; "Diserahkan" mencatat user yang login sebagai penyerah
     * (dispensing_by = users.id) & tanggal penyerahan.
     */
    public function updateStatus(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        $request->validate([
            'status'          => ['required', Rule::in([self::STATUS_READY, self::STATUS_DISPENSED, self::STATUS_CANCELLED])],
            'signed_date'     => ['nullable', 'date'],
            'dispensing_date' => ['nullable', 'date'],
            'note'            => ['nullable', 'string', 'max:5000'],
        ]);

        $status = $request->input('status');
        $oldStatus = $record->status;
        $data = ['status' => $status];

        if ($status === self::STATUS_READY) {
            // Diisi dari user yang login (relasi ke users.id).
            $data['signed_by'] = $this->user()?->id;
            $data['signed_date'] = $request->filled('signed_date')
                ? Carbon::parse($request->input('signed_date'))
                : now();
        }

        if ($status === self::STATUS_DISPENSED) {
            // Diisi dari user yang login (relasi ke users.id).
            $data['dispensing_by'] = $this->user()?->id;
            $data['dispensing_date'] = $request->filled('dispensing_date')
                ? Carbon::parse($request->input('dispensing_date'))
                : now();
        }

        $record->update($data);

        $this->recordStatusHistory($record, $oldStatus, $status, $request->input('note'));

        // Bila aksi dipicu dari halaman lain (mis. Antrian Resep) yang menyertakan
        // `_redirect`, kembalikan pengguna ke halaman asal.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.updated'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    /**
     * Riwayat status resep (JSON) untuk modal "Riwayat" pada admin/resep.
     */
    public function history($slug)
    {
        $this->authorizeAbility('view');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        $statusLabels = $this->statusOptions();

        $histories = $record->statusHistories()
            ->with('changedBy')
            ->orderBy('changed_at')
            ->orderBy('created_at')
            ->get()
            ->map(function ($history) use ($statusLabels) {
                return [
                    'from_status' => $history->from_status,
                    'from_label'  => $history->from_status ? ($statusLabels[$history->from_status] ?? $history->from_status) : null,
                    'to_status'   => $history->to_status,
                    'to_label'    => $history->to_status ? ($statusLabels[$history->to_status] ?? $history->to_status) : ($history->to_status ?: '-'),
                    'changed_by'  => optional($history->changedBy)->name,
                    'changed_at'  => optional($history->changed_at)->format('d/m/Y H:i'),
                    'note'        => $history->note,
                ];
            })
            ->values();

        return response()->json([
            'html' => view('resep::admin.resep.history', ['histories' => $histories])->render(),
        ]);
    }

    /**
     * Catat perubahan status resep ke patient_resep_status_histories. Dipanggil
     * setiap kali status berubah (aksi tombol maupun form edit) agar seluruh
     * riwayat status tersimpan.
     */
    protected function recordStatusHistory($resep, ?string $fromStatus, ?string $toStatus, ?string $note = null): void
    {
        if ((string) $fromStatus === (string) $toStatus) {
            return;
        }

        PatientResepStatusHistory::create([
            'patient_resep_id' => $resep->getKey(),
            'from_status'      => $fromStatus,
            'to_status'        => $toStatus,
            'changed_by'       => $this->user()?->id,
            'note'             => $note ?: null,
            'changed_at'       => now(),
        ]);
    }

    protected function fields(): array
    {
        return [
            ['name' => 'pelanggan_id', 'type' => 'relation', 'label' => __('common.customer'), 'nullable' => true,
                'relation' => ['model' => Pelanggan::class, 'label' => 'name']],
            ['name' => 'appointment_id', 'type' => 'relation', 'label' => __('common.appointment'), 'nullable' => true,
                'relation' => ['model' => Appointment::class, 'label' => 'no_urut']],
            ['name' => 'diagnosis', 'type' => 'text', 'label' => __('resep.diagnosis'), 'nullable' => true],
            ['name' => 'notes', 'type' => 'text', 'label' => __('common.note'), 'nullable' => true, 'hide_in_table' => true],
            // Field tanda tangan & penyerahan: diisi otomatis dari user yang
            // login (lihat signatureData()) sebagai relasi ke users.id, sehingga
            // disembunyikan dari form.
            ['name' => 'signed_by', 'type' => 'integer', 'label' => __('resep.signed_by'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'signed_date', 'type' => 'datetime', 'label' => __('resep.signed_date'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'dispensing_by', 'type' => 'integer', 'label' => __('resep.dispensing_by'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'dispensing_date', 'type' => 'datetime', 'label' => __('resep.dispensing_date'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'status', 'type' => 'select', 'label' => __('common.status'), 'nullable' => false, 'default' => 'draft',
                'options' => [
                    'draft'     => __('resep.status_draft'),
                    'ready'     => __('resep.status_ready'),
                    'dispensed' => __('resep.status_dispensed'),
                    'redeemed'  => __('resep.status_redeemed'),
                    'cancelled' => __('resep.status_cancelled'),
                ]],
        ];
    }

    /**
     * Daftar brand untuk pilihan obat.
     *
     * Diambil dari relasi mitra_brands pada mitra aktif, hanya brand dengan
     * is_primary = 1. Bila tidak ada mitra aktif (mis. admin pusat), seluruh
     * brand pada database pusat ditampilkan.
     */
    protected function brandOptions()
    {
        $mitra = $this->currentMitra();

        if (! $mitra) {
            return Brand::orderBy('name')->get();
        }

        return $mitra->brands()
            ->wherePivot('is_primary', true)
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

    /** Aturan validasi baris rincian obat (repeater `details`). */
    protected function detailRules(): array
    {
        // brand_id wajib diisi dan harus berasal dari mitra aktif:
        // mitra_brands.brand_id (is_primary = 1) → brands.id.
        $allowedBrandIds = $this->brandOptions()
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        return [
            'details'               => ['nullable', 'array'],
            'details.*.brand_id'    => ['required', 'integer', Rule::in($allowedBrandIds)],
            'details.*.waktu_minum' => ['nullable', 'string', Rule::in(array_keys((array) __('resep.waktu_minum_options')))],
            'details.*.saat_minum'  => ['nullable', 'string', Rule::in(array_keys((array) __('resep.saat_minum_options')))],
            'details.*.dosis'       => ['nullable', 'integer', 'min:1'],
            'details.*.satuan'      => ['nullable', 'string', Rule::in(array_keys((array) __('resep.satuan_options')))],
            'details.*.note'        => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Brand utama mitra aktif (mitra_brands.brand_id dengan is_primary = 1).
     * Dipakai sebagai nilai awal baris obat agar brand_id tidak pernah kosong.
     */
    protected function defaultBrandId(): ?int
    {
        $brand = $this->brandOptions()->first();

        return $brand ? (int) $brand->id : null;
    }

    public function create()
    {
        $this->authorizeAbility('create');

        $fields = $this->fields();
        $appointment = null;
        $patient = null;
        $counter = null;

        // Dibuka dari Antrian Resep (tombol "Buat Resep"): terbitkan nomor tiket
        // sekali saja untuk janji temu ini, lalu tampilkan form yang sudah terisi
        // data pendaftar & informasi janji temu.
        if ($appointmentId = request()->input('appointment')) {
            $appointment = Appointment::with([
                'patient', 'branch', 'serviceType', 'staffUser', 'event', 'status',
                'examination', 'consultation',
            ])->find($appointmentId);

            if ($appointment) {
                $patient = $appointment->patient;

                // firstOrCreate agar nomor tiket tidak terbit ganda.
                $counter = PatientResepCounter::firstOrCreate(
                    ['appointments_id' => $appointment->getKey()],
                    [
                        'cabang_id'        => (int) $appointment->branch_id,
                        'patient_id'       => $appointment->patient_id,
                        'examinations_id'  => optional($appointment->examination)->getKey(),
                        'consultations_id' => optional($appointment->consultation)->getKey(),
                        'created_by'       => $this->user()?->id,
                    ],
                );

                // Field identitas terisi otomatis dari janji temu, sehingga
                // disembunyikan dari form (nilainya dikirim sebagai hidden input).
                // Tanggal tanda tangan diisi default waktu saat tombol "Buat
                // Resep" ditekan; signed_by diisi otomatis dari user yang login.
                foreach ($fields as &$field) {
                    $fieldName = $field['name'] ?? null;

                    if ($fieldName === 'appointment_id') {
                        $field['default'] = $appointment->getKey();
                        $field['hide_in_form'] = true;
                    } elseif ($fieldName === 'pelanggan_id') {
                        $field['default'] = $appointment->pelanggan_id ?: $appointment->patient_id;
                        $field['hide_in_form'] = true;
                    } elseif ($fieldName === 'signed_date') {
                        $field['default'] = now();
                        $field['hide_in_form'] = false;
                    }
                }
                unset($field);
            }
        }

        return view($this->formView, [
            'fields'         => $fields,
            'routeName'      => $this->routeName,
            'title'          => $this->title(),
            'record'         => null,
            'details'        => old('details', []),
            'brands'         => $this->brandOptions(),
            'defaultBrandId' => $this->defaultBrandId(),
            'appointment'    => $appointment,
            'patient'        => $patient,
            'counter'        => $counter,
        ]);
    }

    public function show($slug)
    {
        $this->authorizeAbility('view');

        $record = ($this->model)::with([
            'details.brand',
            'pelanggan',
            'signedBy', 'dispensingBy',
            'appointment.patient', 'appointment.branch', 'appointment.serviceType',
            'appointment.staffUser', 'appointment.event', 'appointment.status',
        ])->where($this->routeKeyName(), $slug)->firstOrFail();

        $appointment = $record->appointment;
        $patient = $record->pelanggan ?: optional($appointment)->patient;
        $counter = $appointment
            ? PatientResepCounter::where('appointments_id', $appointment->getKey())->first()
            : null;

        return view('resep::admin.resep.show', [
            'record'      => $record,
            'routeName'   => $this->routeName,
            'title'       => __('resep.detail'),
            'appointment' => $appointment,
            'patient'     => $patient,
            'counter'     => $counter,
        ]);
    }

    /**
     * Cetak resep (template A4) memakai konfigurasi Template Resep milik mitra.
     * Dibuka dari tombol "Print Resep" pada halaman Antrian Resep.
     */
    public function print($slug)
    {
        $this->authorizeAbility('view');

        $record = ($this->model)::with([
            'details.brand',
            'pelanggan',
            'signedBy', 'dispensingBy',
            'counter',
            'appointment.patient', 'appointment.serviceType',
            'statusHistories' => fn ($q) => $q->with('changedBy')->orderBy('changed_at')->orderBy('created_at'),
        ])->where($this->routeKeyName(), $slug)->firstOrFail();

        // Halaman kedua: hasil asesmen indikator dari pemeriksaan LBA yang
        // terhubung ke janji temu resep ini (bila ada) — lihat bagian 7 pada
        // admin/lba_examinations/{id}/result.
        $examination = $record->appointment_id
            ? LbaExamination::where('appointment_id', $record->appointment_id)->first()
            : null;

        $assessmentResults = $examination
            ? LbaAssessmentResult::with(['itemPemeriksaan', 'staffUser'])
                ->where('examinations_id', $examination->getKey())
                ->orderByDesc('created_at')
                ->get()
            : collect();

        return view('resep::admin.resep.print', [
            'routeName'         => $this->routeName,
            'title'             => __('resep.print_title'),
            'resep'             => $record,
            'config'            => ResepTemplateService::config(),
            'mitra'             => $this->currentMitra(),
            'cabang'            => $this->currentCabang(),
            'assessmentResults' => $assessmentResults,
            'totalIndicators'   => ItemPemeriksaan::where('is_active', 1)->count(),
            'examinationNoUrut' => optional($examination)->no_urut,
            'examinationCapturedAt' => optional($examination)->captured_at,
        ]);
    }

    public function edit($slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $record->load('details');

        return view($this->formView, [
            'fields'         => $this->fields(),
            'routeName'      => $this->routeName,
            'title'          => $this->title(),
            'record'         => $record,
            'details'        => old('details', $record->details
                ->map(fn ($detail) => $detail->only(self::DETAIL_FIELDS))
                ->all()),
            'brands'         => $this->brandOptions(),
            'defaultBrandId' => $this->defaultBrandId(),
            // Dipakai saat form dibuka dari dashboard pasien: setelah simpan
            // (update) pengguna dikembalikan ke halaman asal.
            'redirectTo'     => $this->safeRedirectTarget(request()),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');
        $request->validate($this->rules() + $this->detailRules());

        DB::connection('tenant')->transaction(function () use ($request) {
            $resep = ($this->model)::create($this->saveAttributes($request));
            $this->syncDetails($resep, (array) $request->input('details', []));

            // Catat status awal resep (from = null) ke riwayat status.
            $this->recordStatusHistory($resep, null, $resep->status);
        });

        // Tombol "Simpan & Tambah Lagi": kembali ke halaman create.
        if ($request->boolean('_create_other')) {
            return redirect()->route($this->routeName . '.create')
                ->with('success', __('messages.created'));
        }

        // Form yang menyertakan `_redirect` (mis. dashboard pasien) kembali ke asal.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.created'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.created'));
    }

    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $request->validate($this->rules($record->id) + $this->detailRules());

        $oldStatus = $record->status;

        DB::connection('tenant')->transaction(function () use ($record, $request) {
            $record->update($this->saveAttributes($request));
            $this->syncDetails($record, (array) $request->input('details', []));
        });

        // Catat perubahan status bila status berubah lewat form edit.
        $this->recordStatusHistory($record, $oldStatus, $record->status);

        // Form yang menyertakan `_redirect` (mis. dashboard pasien) kembali ke asal.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.updated'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    /**
     * Atribut resep yang disimpan: dari form + tanda tangan/penyiapan otomatis.
     */
    protected function saveAttributes(Request $request): array
    {
        $data = $this->values($request);

        // Kaitkan resep dengan nomor antrian/tiket (patient_resep_counter) bila
        // resep dibuat dari sebuah janji temu dan counter_id belum diisi.
        if (empty($data['counter_id']) && ! empty($data['appointment_id'])) {
            $data['counter_id'] = PatientResepCounter::where('appointments_id', $data['appointment_id'])->value('id');
        }

        // Nilai tanda tangan & penyiapan yang dikirim form (mis. saat "Buat Resep"
        // dari Antrian Resep) diprioritaskan; kolom yang kosong diisi otomatis
        // mengikuti user yang login agar tidak menimpa data dengan null.
        foreach ($this->signatureData() as $key => $value) {
            if (($data[$key] ?? null) === null || $data[$key] === '') {
                $data[$key] = $value;
            }
        }

        return $data;
    }

    /**
     * Tanda tangan & penyerahan diisi mengikuti user yang login (relasi ke
     * users.id):
     *  - role 7 (operator/dokter): signed_by + signed_date.
     *  - role 6 & 8 (staff admin, keuangan & penjualan): dispensing_by + dispensing_date.
     */
    protected function signatureData(): array
    {
        $user = $this->user();
        if (! $user) {
            return [];
        }

        $data = [];

        if ($user->hasRole('operator')) {
            $data['signed_by'] = $user->id;
            $data['signed_date'] = now();
        }

        if ($user->hasAnyRole(['staff_admin', 'keuangan_penjualan'])) {
            $data['dispensing_by'] = $user->id;
            $data['dispensing_date'] = now();
        }

        return $data;
    }

    /**
     * Simpan ulang seluruh rincian obat milik sebuah resep.
     *
     * Alur: resep dibuat lebih dulu sehingga punya primary key, lalu nilai
     * resep_id tersebut diisi eksplisit ke setiap baris patient_resep_detail.
     * Baris tanpa brand dan catatan diabaikan (dosis tidak dijadikan penanda
     * karena setiap baris baru otomatis memiliki dosis default 1).
     */
    protected function syncDetails($resep, array $rows): void
    {
        $resepId = $resep->getKey();

        $rows = array_values(array_filter(array_map(function ($row) {
            if (! is_array($row)) {
                return null;
            }

            $clean = [];
            foreach (self::DETAIL_FIELDS as $field) {
                $value = $row[$field] ?? null;
                if (is_string($value)) {
                    $value = trim($value);
                }
                $clean[$field] = ($value === '') ? null : $value;
            }

            $hasContent = collect(self::DETAIL_CONTENT_FIELDS)
                ->contains(fn ($field) => ($clean[$field] ?? null) !== null);

            return $hasContent ? $clean : null;
        }, $rows)));

        // Hapus rincian lama (mode update) sebelum menulis ulang.
        $resep->details()->delete();

        if (! $resepId) {
            return;
        }

        foreach ($rows as $row) {
            // Set resep_id dari primary key resep yang baru dibuat.
            $row['resep_id'] = $resepId;
            PatientResepDetail::create($row);
        }
    }
}
