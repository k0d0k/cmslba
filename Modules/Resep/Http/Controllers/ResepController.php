<?php

namespace Modules\Resep\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Appointments\Models\Appointment;
use Modules\Brand\Models\Brand;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Resep\Models\PatientResepCounter;
use Modules\Resep\Models\PatientResepDetail;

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
    protected string $view = 'admin.crud';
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

    protected function title(): string
    {
        return __('resep.title');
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
            // Field tanda tangan & penyiapan: default dari user yang login (lihat
            // signatureData()); pada form "Buat Resep" dari Antrian Resep kolom
            // signed_by/signed_date ditampilkan terisi (user & waktu klik).
            ['name' => 'signed_by', 'type' => 'string', 'label' => __('resep.signed_by'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'signed_date', 'type' => 'datetime', 'label' => __('resep.signed_date'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'dispensing_by', 'type' => 'string', 'label' => __('resep.dispensing_by'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'dispensing_date', 'type' => 'datetime', 'label' => __('resep.dispensing_date'), 'nullable' => true, 'hide_in_table' => true, 'hide_in_form' => true],
            ['name' => 'status', 'type' => 'select', 'label' => __('common.status'), 'nullable' => false, 'default' => 'draft',
                'options' => [
                    'draft'     => __('resep.status_draft'),
                    'ready'     => __('resep.status_ready'),
                    'dispensed' => __('resep.status_dispensed'),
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
                // Kolom tanda tangan diisi default dari user & waktu saat tombol
                // "Buat Resep" ditekan, dan ditampilkan agar dapat disesuaikan.
                foreach ($fields as &$field) {
                    $fieldName = $field['name'] ?? null;

                    if ($fieldName === 'appointment_id') {
                        $field['default'] = $appointment->getKey();
                        $field['hide_in_form'] = true;
                    } elseif ($fieldName === 'pelanggan_id') {
                        $field['default'] = $appointment->pelanggan_id ?: $appointment->patient_id;
                        $field['hide_in_form'] = true;
                    } elseif ($fieldName === 'signed_by') {
                        $field['default'] = $this->user()?->name;
                        $field['hide_in_form'] = false;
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

        DB::connection('tenant')->transaction(function () use ($record, $request) {
            $record->update($this->saveAttributes($request));
            $this->syncDetails($record, (array) $request->input('details', []));
        });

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
     * Tanda tangan & penyiapan diisi mengikuti user yang login:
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
            $data['signed_by'] = $user->name;
            $data['signed_date'] = now();
        }

        if ($user->hasAnyRole(['staff_admin', 'keuangan_penjualan'])) {
            $data['dispensing_by'] = $user->name;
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
