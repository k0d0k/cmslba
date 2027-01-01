<?php

namespace Modules\Pelanggan\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Database\Eloquent\Builder;
use Modules\Pelanggan\Mail\PelangganPasswordReset;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Appointments\Models\Appointment;
use Modules\Assessment\Entities\PatientAssessment;
use Modules\Brand\Models\Brand;
use Modules\Cabang\Models\Cabang;
use Modules\Consultation\Models\Consultation;
use Modules\Lba\Models\LbaExamination;
use Modules\Mitra\Models\Mitra;
use Modules\Resep\Models\PatientResep;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Modules\Sina\Models\AiUsageRecord;
use Modules\Sina\Services\SinaChatService;
use Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class PelangganController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    protected string $model = Pelanggan::class;
    protected string $view = 'admin.crud';
    /** Form khusus modul Pelanggan (layouts berkelompok: identitas, kontak, alamat, status, akun). */
    protected string $formView = 'pelanggan::form';
    protected string $routeName = 'admin.pelanggan';
    protected string $menuKey = 'pelanggan';
    protected bool $hasCabang = true;

    /** Role bawaan akun user pelanggan pada form create (5 = User Mitra). */
    protected const DEFAULT_ROLE_ID = 5;

    protected function title(): string
    {
        return __('common.customer');
    }

    /** Filter index: cabang terpilih pada form filter. */
    protected function filters(Request $request): array
    {
        return ['cabang_id' => $request->input('cabang_id')];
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

    /**
     * Query daftar pelanggan: pembatasan cabang bawaan (cabang aktif / cabang
     * user) tetap berlaku, ditambah filter cabang dari form filter.
     */
    protected function query()
    {
        $query = parent::query();

        $cabangId = $this->filters(request())['cabang_id'] ?? null;
        if (! empty($cabangId)) {
            $query->where('cabang_id', $cabangId);
        }

        return $query;
    }

    public function index()
    {
        $this->authorizeAbility('view');

        return view('pelanggan::index', [
            'fields'         => $this->fields(),
            'routeName'      => $this->routeName,
            'title'          => $this->title(),
            'canCreate'      => $this->can('create'),
            'canUpdate'      => $this->can('update'),
            'canDelete'      => $this->can('delete'),
            'canViewActions' => $this->rowActionsVisibleToView(),
            'indexActions'   => $this->indexActions(),
            'hiddenColumns'  => $this->hiddenColumns,
            'filters'        => $this->filters(request()),
            'filterCabangs'  => $this->scopeCabangForUser(Cabang::query())->orderBy('name')->get(),
        ]);
    }

    protected function mitraRoleOptions(): array
    {
        $meta = app(\Modules\Role\Services\RoleService::class)->allMeta();

        return Role::whereBetween('id', [3, 8])
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Role $r) => [$r->id => $meta[$r->name]['label'] ?? $r->name])
            ->all();
    }

    /**
     * Semua field didaftarkan di sini agar validasi ($this->rules()) 
     * dan pengambilan input ($this->values($request)) di BaseCrudController tetap berjalan otomatis.
     */
    protected function fields(): array
    {
        return [
            ['name' => 'picture', 'type' => 'image', 'label' => __('common.picture'), 'nullable' => true],
            ['name' => 'patient_number', 'type' => 'string', 'label' => 'No. Pasien', 'nullable' => true],
            ['name' => 'name', 'type' => 'string', 'label' => __('common.name'), 'nullable' => false],
            [
                'name'     => 'sex',
                'type'     => 'select',
                'label'    => 'Jenis Kelamin',
                'options'  => [
                    'male'   => 'Male',
                    'female' => 'Female',
                ],
                'nullable' => false,
            ],
            ['name' => 'date_of_birth', 'type' => 'date', 'label' => 'Tanggal Lahir', 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'email', 'type' => 'email', 'label' => __('common.email'), 'nullable' => true],
            ['name' => 'phone', 'type' => 'string', 'label' => __('common.phone'), 'nullable' => true],
            ['name' => 'city', 'type' => 'string', 'label' => 'Kota', 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'region', 'type' => 'string', 'label' => 'Provinsi / Wilayah', 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'country', 'type' => 'string', 'label' => 'Kode Negara', 'nullable' => true, 'hide_in_table' => true],
            [
                'name'     => 'country',
                'type'     => 'select',
                'label'    => 'Kode Negara',
                'options'  => [
                    'id'   => 'ID',
                    'my' => 'MY'
                ],
                'nullable' => false,'hide_in_table' => true,
            ],
            ['name' => 'registered_at', 'type' => 'datetime', 'label' => 'Tanggal Registrasi', 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'archived_at', 'type' => 'datetime', 'label' => 'Tanggal Arsip', 'nullable' => true, 'hide_in_table' => true],
            
            // Pilihan role (id 3 s.d. 8). Saat disimpan, akun user dibuat otomatis.
            ['name' => 'role', 'type' => 'select', 'label' => __('common.user_account'), 'nullable' => true, 'options' => $this->mitraRoleOptions(), 'hide_in_table' => true],
            
            // Ditampilkan di tabel: akun user yang sudah terhubung ke pelanggan.
            ['name' => 'user_id', 'type' => 'relation', 'label' => __('common.user_account'), 'nullable' => true, 'hide_in_form' => true, 'relation' => [
                'model' => User::class,
                'label' => 'name_with_role',
                'with'  => ['roles'],
                'query' => function ($query) {
                    $user = auth()->user();
                    if ($user && ! $user->isPrincipal() && $user->mitra_id) {
                        $query->where('mitra_id', $user->mitra_id);
                    }
                    return $query;
                },
            ]],
            ['name' => 'cabang_id', 'type' => 'relation', 'label' => __('common.branch'), 'nullable' => true, 'relation' => ['model' => \Modules\Cabang\Models\Cabang::class, 'label' => 'name']],
            ['name' => 'is_active', 'type' => 'boolean', 'label' => __('common.active'), 'nullable' => false],
        ];
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');
        $request->validate($this->rules());

        $data = $this->values($request);
        $roleId = $data['role'] ?? null;
        unset($data['role'], $data['user_id']);

        // No. Pasien digenerate otomatis (input pada form create dinonaktifkan).
        $data['patient_number'] = $this->generatePatientNumber();

        // Akun user disembunyikan pada form create; default ke role User Mitra.
        if ($roleId === null || $roleId === '') {
            $roleId = self::DEFAULT_ROLE_ID;
        }

        if ($this->hasCabang && empty($data['cabang_id'])) {
            $data['cabang_id'] = session('active_cabang_id') ?: $this->user()?->cabang_id;
        }

        $pelanggan = ($this->model)::create($data);

        if ($roleId) {
            $pelanggan->user_id = $this->createUserForPelanggan($pelanggan, (int) $roleId)->id;
            $pelanggan->save();
        }

        // Tombol "Simpan & Buat Lainnya": kembali ke halaman create.
        if ($request->boolean('_create_other')) {
            return redirect()->route($this->routeName . '.create')
                ->with('success', __('messages.created'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.created'));
    }

    /**
     * Nomor pasien otomatis dengan format `PAS-{yymmdd}-{no_urut}`
     * (contoh: PAS-261130-001). Nomor urut dihitung per tanggal.
     */
    protected function generatePatientNumber(): string
    {
        $prefix = 'PAS-' . now()->format('ymd') . '-';

        $max = Pelanggan::query()
            ->where('patient_number', 'like', $prefix . '%')
            ->pluck('patient_number')
            ->map(fn ($number) => (int) substr((string) $number, strlen($prefix)))
            ->max();

        return $prefix . str_pad((string) (((int) $max) + 1), 3, '0', STR_PAD_LEFT);
    }

    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        $request->validate($this->rules($record->id));

        $data = $this->values($request);
        $roleId = $data['role'] ?? null;
        unset($data['role'], $data['user_id']);

        $record->update($data);

        if ($roleId) {
            $role = Role::find((int) $roleId);
            if ($user = $record->user) {
                // Sudah punya akun: cukup sinkronkan role-nya.
                if ($role) {
                    $user->syncRoles([$role->name]);
                }
            } else {
                $record->user_id = $this->createUserForPelanggan($record, (int) $roleId)->id;
                $record->save();
            }
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    /**
     * Buat akun user (database pusat) untuk pelanggan sesuai role mitra terpilih:
     * password default + `mitra_id` (relasi user ke mitra).
     */
    protected function createUserForPelanggan(Pelanggan $pelanggan, int $roleId): User
    {
        $email = $pelanggan->email;
        if (blank($email) || User::withTrashed()->where('email', $email)->exists()) {
            $email = Str::slug($pelanggan->name ?: 'pelanggan') . '+' . Str::lower(Str::random(6)) . '@pelanggan.local';
        }

        $user = User::create([
        // Identitas pengguna
        'name'           => $pelanggan->name,
        'email'          => $email,
        'password'       => config('lbacloud.default_user_password', 'password'),

        // Data pelanggan
        'picture'        => $pelanggan->picture,
        'patient_number' => $pelanggan->patient_number,
        'sex'            => $pelanggan->sex,
        'date_of_birth'  => $pelanggan->date_of_birth,
        'phone'          => $pelanggan->phone,
        'city'           => $pelanggan->city,
        'region'         => $pelanggan->region,
        'country'        => $pelanggan->country,
        'address'        => $pelanggan->address,
        'notes'        => $pelanggan->notes,
        'cabang_id'      => $pelanggan->cabang_id,

        // Konteks akun
        'mitra_id'       => app()->bound('active_mitra')
            ? app('active_mitra')->id
            : $this->user()?->mitra_id,

        'locale'         => app()->getLocale(),
        'is_active'      => true,
    ]);


        if ($role = Role::find($roleId)) {
            $user->syncRoles([$role->name]);
        }

        return $user;
    }

    /**
     * Reset password akun pelanggan: buat password acak, simpan, lalu kirim ke email.
     */
    public function resetPassword($slug)
    {
        $this->authorizeAbility('update');

        $record = ($this->model)::where('slug', $slug)->firstOrFail();
        $user = $record->user;

        if (! $user) {
            return back()->with('error', __('messages.pelanggan_no_user'));
        }
        if (blank($user->email)) {
            return back()->with('error', __('messages.pelanggan_no_email'));
        }

        $password = Str::password(10);
        $user->forceFill(['password' => $password])->save();

        Mail::to($user->email)->send(new PelangganPasswordReset($user, $password));

        return back()->with('success', __('messages.pelanggan_password_reset', ['email' => $user->email]));
    }

    /**
     * Arsipkan pelanggan: isi tanggal arsip dengan waktu sekarang.
     */
    public function archive($slug)
    {
        $this->authorizeAbility('update');

        $record = ($this->model)::where('slug', $slug)->firstOrFail();
        $record->forceFill(['archived_at' => now()])->save();

        return back()->with('success', __('messages.pelanggan_archived'));
    }

    public function dashboard($slug)
    {
        $this->authorizeAbility('view');

        $patientQuery = Pelanggan::where('slug', $slug);
        $mitraUuid = app()->bound('active_mitra')
            ? app('active_mitra')->uuid
            : (($mitraId = $this->user()?->mitra_id) ? Mitra::find($mitraId)?->uuid : null);
        if ($mitraUuid) {
            $patientQuery->where('mitra_uuid', $mitraUuid);
        }
        $patient = $patientQuery->firstOrFail();

        $appointments = Appointment::with(['branch', 'serviceType', 'status', 'staffUser', 'consultation', 'examination'])
            ->where(fn ($query) => $query
                ->where('pelanggan_id', $patient->id)
                ->orWhere('patient_id', (string) $patient->id))
            ->orderByDesc('starts_at')
            ->get();

        $assessments = PatientAssessment::with(['template.category', 'templateVersion'])
            ->where(fn ($query) => $query
                ->where('pelanggan_id', $patient->id)
                ->orWhere('patient_id', (string) $patient->id))
            ->orderByDesc('assessment_date')
            ->get();

        $examinations = LbaExamination::with(['branch', 'examinationStatus', 'operator'])
            ->where(fn ($query) => $query
                ->where('patient_id', (string) $patient->id)
                ->orWhereIn('appointment_id', $appointments->pluck('id')))
            ->orderByDesc('captured_at')
            ->get();

        $consultations = Consultation::with(['consultationStatus', 'consultationChannel', 'staffUser', 'appointment'])
            ->where('patient_id', (string) $patient->id)
            ->orderByDesc('created_at')
            ->get();

        $reseps = PatientResep::with(['details.brand', 'appointment'])
            ->where('pelanggan_id', $patient->id)
            ->orderByDesc('created_at')
            ->get();

        // Rekam medis: kronologi gabungan seluruh aktivitas pasien (read-only).
        $medicalRecords = collect()
            ->concat($appointments->map(fn ($row) => [
                'date'  => $row->starts_at,
                'type'  => __('assessment.appointments_tab'),
                'title' => ($row->no_urut ? $row->no_urut . ' · ' : '') . (optional($row->serviceType)->name ?: '-'),
                'detail' => optional($row->branch)->name,
                'url'   => route('admin.appointments.show', $row->getRouteKey()),
            ]))
            ->concat($assessments->map(fn ($row) => [
                'date'  => $row->assessment_date,
                'type'  => __('assessment.assessments_tab'),
                'title' => $row->assessment_number ?: '-',
                'detail' => optional($row->template)->name,
                'url'   => route('admin.assessments.show', $row->getRouteKey()),
            ]))
            ->concat($consultations->map(fn ($row) => [
                'date'  => $row->started_at ?: $row->created_at,
                'type'  => __('assessment.consultations_tab'),
                'title' => optional($row->consultationStatus)->name ?: '-',
                'detail' => $row->summary,
                'url'   => route('admin.consultations.review', $row->getRouteKey()),
            ]))
            ->concat($examinations->map(fn ($row) => [
                'date'  => $row->captured_at,
                'type'  => __('assessment.lba_tab'),
                'title' => $row->no_urut ?: '-',
                'detail' => optional($row->examinationStatus)->name,
                'url'   => route('admin.lba_assessments.review', $row->getRouteKey()),
            ]))
            ->concat($reseps->map(fn ($row) => [
                'date'  => $row->created_at,
                'type'  => __('assessment.resep_tab'),
                'title' => $row->details->map(fn ($detail) => optional($detail->brand)->name)->filter()->unique()->implode(', ') ?: '-',
                'detail' => $row->diagnosis,
                'url'   => route('admin.resep.index'),
            ]))
            ->sortByDesc(fn ($row) => optional($row['date'])->timestamp ?? 0)
            ->values();

        $user = $this->user();
        $canMenu = fn (string $key) => $user
            && ($user->hasRole('admin_principal')
                || (($menu = Menu::where('key', $key)->first()) && app(MenuService::class)->userCan($user, $menu, 'create')));

        // Chat SINA langsung di dalam tab: hanya bila pengguna berhak memakai
        // SINA (menu `sina_ai`) dan ada mitra aktif, agar form chat beserta
        // historikal percakapannya langsung terbuka di dashboard pasien.
        $sinaMitra = $this->currentMitra();
        $sinaMenu = Menu::where('key', 'sina_ai')->first();
        $canUseSina = $user
            && $sinaMitra
            && ($user->hasRole('admin_principal')
                || ($sinaMenu && app(MenuService::class)->userCan($user, $sinaMenu, 'view')));

        // URL dashboard ini dipakai sebagai tujuan kembali setelah aksi tersimpan.
        $dashboardUrl = route('admin.pelanggan.dashboard', $patient->getRouteKey());

        return view('pelanggan::dashboard', [
            'title' => __('assessment.patient_dashboard'),
            'patient' => $patient,
            'appointments' => $appointments,
            'assessments' => $assessments,
            'examinations' => $examinations,
            'consultations' => $consultations,
            'reseps' => $reseps,
            'brands' => $this->brandOptions(),
            'defaultBrandId' => $this->defaultBrandId(),
            // Tombol Assessment bersifat per pasien: bila sudah ada assessment,
            // tampilkan tombol "Lihat Assessment" ke assessment terbaru.
            'hasAssessment' => $assessments->isNotEmpty(),
            'latestAssessment' => $assessments->first(),
            'medicalRecords' => $medicalRecords,
            'dashboardUrl' => $dashboardUrl,
            'canCreateAssessment' => $canMenu('assessment'),
            'canCreateAppointment' => $canMenu('appointments'),
            'canCreateConsultation' => $canMenu('consultations'),
            'canCreateLba' => $canMenu('lba_examinations'),
            'canCreateResep' => $canMenu('resep'),
            'sinaEmbedUrl' => config('lbacloud.sina.base_url', 'https://sina.lbacloud.com'),
            'sinaChatUrl' => route('admin.sina.chat', ['patient_id' => $patient->id]),
            // Chat SINA (form + historikal) langsung di tab, bila berhak.
            'canUseSina' => (bool) $canUseSina,
            'sinaMitra' => $sinaMitra,
            'sinaConfig' => $canUseSina ? app(SinaChatService::class)->configFor($sinaMitra) : null,
            'sinaHistory' => $canUseSina
                ? AiUsageRecord::conversationHistory($sinaMitra->id, $patient->id)
                : collect(),
        ]);
    }

    /**
     * Daftar brand untuk pilihan obat pada dashboard pasien.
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

    /**
     * Brand utama mitra aktif (mitra_brands.brand_id dengan is_primary = 1).
     * Dipakai sebagai nilai awal baris obat agar brand_id tidak pernah kosong.
     */
    protected function defaultBrandId(): ?int
    {
        $brand = $this->brandOptions()->first();

        return $brand ? (int) $brand->id : null;
    }

    protected function rowActionsBeforeUpdate($row): string
    {
        return '<a href="' . route($this->routeName . '.dashboard', $row->slug) . '" class="btn btn-sm btn-secondary">'
            . '<i data-lucide="layout-dashboard"></i> ' . __('assessment.patient_dashboard') . '</a>';
    }

    protected function rowActionsVisibleToView(): bool
    {
        return true;
    }

    protected function rowActions($row): string
    {
        if (! $this->can('update') || ! $row->user_id) {
            return '';
        }

        return '<form method="POST" action="' . route($this->routeName . '.reset-password', $row->slug) . '" class="js-confirm" data-confirm="' . e(__('messages.confirm_reset_password')) . '">'
            . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
            . '<button type="submit" class="btn btn-sm btn-secondary">' . __('common.reset_password') . '</button>'
            . '</form>';
    }
}