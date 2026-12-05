<?php

namespace Modules\Resep\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Appointments\Models\Appointment;
use Modules\Brand\Models\Brand;
use Modules\Pelanggan\Models\Pelanggan;

/**
 * Menu Resep (grup Data Mitra).
 *
 * CRUD resep pasien: relasi ke Pasien (pelanggans.id) dan Janji Temu
 * (appointments.id). Rincian obat disimpan pada patient_resep_detail sehingga
 * satu resep dapat memuat banyak brand, waktu minum, saat minum, dosis, dan
 * catatan. Form memakai view khusus `admin.resep.form`.
 */
class ResepController extends BaseCrudController
{
    protected string $model = \Modules\Resep\Models\PatientResep::class;
    protected string $view = 'admin.crud';
    protected string $formView = 'admin.resep.form';
    protected string $routeName = 'admin.resep';
    protected string $menuKey = 'resep';
    protected bool $hasCabang = false;

    /** Kolom rincian obat yang disimpan pada patient_resep_detail. */
    public const DETAIL_FIELDS = ['brand_id', 'waktu_minum', 'saat_minum', 'dosis', 'note'];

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
            ['name' => 'signed_by', 'type' => 'string', 'label' => __('resep.signed_by'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'signed_date', 'type' => 'datetime', 'label' => __('resep.signed_date'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'dispensing_by', 'type' => 'string', 'label' => __('resep.dispensing_by'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'dispensing_date', 'type' => 'datetime', 'label' => __('resep.dispensing_date'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'status', 'type' => 'select', 'label' => __('common.status'), 'nullable' => false, 'default' => 'draft',
                'options' => [
                    'draft'     => __('resep.status_draft'),
                    'dispensed' => __('resep.status_dispensed'),
                    'cancelled' => __('resep.status_cancelled'),
                ]],
        ];
    }

    /** Daftar brand (database pusat) untuk pilihan obat. */
    protected function brandOptions()
    {
        return Brand::orderBy('name')->get();
    }

    /** Aturan validasi baris rincian obat (repeater `details`). */
    protected function detailRules(): array
    {
        return [
            'details'               => ['nullable', 'array'],
            'details.*.brand_id'    => ['nullable', 'integer'],
            'details.*.waktu_minum' => ['nullable', 'string', 'max:255'],
            'details.*.saat_minum'  => ['nullable', 'string', 'max:255'],
            'details.*.dosis'       => ['nullable', 'string', 'max:255'],
            'details.*.note'        => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function create()
    {
        $this->authorizeAbility('create');

        return view($this->formView, [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'record'    => null,
            'details'   => old('details', []),
            'brands'    => $this->brandOptions(),
        ]);
    }

    public function edit($slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $record->load('details');

        return view($this->formView, [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'record'    => $record,
            'details'   => old('details', $record->details
                ->map(fn ($detail) => $detail->only(self::DETAIL_FIELDS))
                ->all()),
            'brands'    => $this->brandOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');
        $request->validate($this->rules() + $this->detailRules());

        DB::connection('tenant')->transaction(function () use ($request) {
            $resep = ($this->model)::create($this->values($request));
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
            $record->update($this->values($request));
            $this->syncDetails($record, (array) $request->input('details', []));
        });

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    /**
     * Simpan ulang seluruh rincian obat milik sebuah resep.
     *
     * Baris yang seluruh kolomnya kosong diabaikan sehingga menambah/menghapus
     * obat pada form tidak menyisakan data kosong.
     */
    protected function syncDetails($resep, array $rows): void
    {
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

            return collect($clean)->filter(fn ($value) => $value !== null)->isEmpty() ? null : $clean;
        }, $rows)));

        $resep->details()->delete();
        foreach ($rows as $row) {
            $resep->details()->create($row);
        }
    }
}
