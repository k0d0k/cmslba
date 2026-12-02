<?php

namespace Modules\Resep\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Appointments\Models\Appointment;
use Modules\Brand\Models\Brand;
use Modules\Pelanggan\Models\Pelanggan;

/**
 * Menu Resep (grup Data Mitra).
 *
 * CRUD resep pasien: relasi ke Pasien (pelanggans.id), Janji Temu
 * (appointments.id), dan Brand (brands.id) sesuai alur kerja sistem.
 * Memakai view bersama `admin.crud`.
 */
class ResepController extends BaseCrudController
{
    protected string $model = \Modules\Resep\Models\PatientResep::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.resep';
    protected string $menuKey = 'resep';
    protected bool $hasCabang = false;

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
            ['name' => 'brand_id', 'type' => 'relation', 'label' => __('common.brand'), 'nullable' => true,
                'relation' => ['model' => Brand::class, 'label' => 'name']],
            ['name' => 'diagnosis', 'type' => 'text', 'label' => __('resep.diagnosis'), 'nullable' => true],
            ['name' => 'waktu_minum', 'type' => 'string', 'label' => __('resep.waktu_minum'), 'nullable' => true],
            ['name' => 'dosis', 'type' => 'string', 'label' => __('resep.dosis'), 'nullable' => true],
            ['name' => 'notes', 'type' => 'text', 'label' => __('common.note'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'signed_by', 'type' => 'string', 'label' => __('resep.signed_by'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'signed_date', 'type' => 'datetime', 'label' => __('resep.signed_date'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'dispensing_by', 'type' => 'string', 'label' => __('resep.dispensing_by'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'dispensing_date', 'type' => 'datetime', 'label' => __('resep.dispensing_date'), 'nullable' => true, 'hide_in_table' => true],
            ['name' => 'status', 'type' => 'select', 'label' => __('common.status'), 'nullable' => false,
                'options' => [
                    'draft'     => __('resep.status_draft'),
                    'dispensed' => __('resep.status_dispensed'),
                    'cancelled' => __('resep.status_cancelled'),
                ]],
        ];
    }
}
