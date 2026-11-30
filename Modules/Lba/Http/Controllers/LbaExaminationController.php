<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Lba\Models\LbaExamination;

/**
 * CRUD Pemeriksaan LBA (LbaExamination) pada database mitra.
 *
 * View memakai view inti bersama (admin.crud).
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaExaminationController extends BaseCrudController
{
    protected string $model = LbaExamination::class;
    protected string $view = 'admin.lba';
    protected string $routeName = 'admin.lba_examinations';
    protected string $menuKey = 'lba_examinations';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.examinations');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'no_urut', 'type' => 'text', 'label' => __('lba.no_urut')],
            ['name' => 'patient_id', 'type' => 'relation', 'label' => __('lba.patient'), 'nullable' => false,
                'relation' => ['model' => \Modules\Pelanggan\Models\Pelanggan::class, 'label' => 'name']],
            ['name' => 'branch_id', 'type' => 'relation', 'label' => __('common.branch'), 'nullable' => false,
                'relation' => ['model' => \Modules\Cabang\Models\Cabang::class, 'label' => 'name']],
            ['name' => 'appointment_id', 'type' => 'relation', 'label' => __('lba.appointment'), 'nullable' => true,
                'relation' => ['model' => \Modules\Appointments\Models\Appointment::class, 'label' => 'no_urut']],
            ['name' => 'mode', 'type' => 'select', 'label' => __('lba.mode'), 'nullable' => false,
                'options' => ['manual' => 'Manual', 'assisted' => 'Assisted']],
            ['name' => 'status', 'type' => 'relation', 'label' => __('common.status'), 'nullable' => false,
                'relation' => ['model' => \Modules\Lba\Models\LbaExaminationStatus::class, 'label' => 'name']],
            ['name' => 'captured_at', 'type' => 'datetime', 'label' => __('lba.captured_at'), 'nullable' => true],
            ['name' => 'instrument', 'type' => 'string', 'label' => __('lba.instrument'), 'nullable' => true],
            ['name' => 'magnification', 'type' => 'string', 'label' => __('lba.magnification'), 'nullable' => true],
            ['name' => 'notes', 'type' => 'text', 'label' => __('lba.notes'), 'nullable' => true],
        ];
    }
}
