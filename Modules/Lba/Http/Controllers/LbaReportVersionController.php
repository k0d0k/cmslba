<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Lba\Models\LbaReportVersion;

/**
 * CRUD Laporan LBA (LbaReportVersion) pada database mitra.
 *
 * View memakai view kustom menu LBA (lba::admin.lba).
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaReportVersionController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    protected string $model = LbaReportVersion::class;
    protected string $view = 'lba::admin.lba';
    protected string $routeName = 'admin.lba_report_versions';
    protected string $menuKey = 'lba_report_versions';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.reports');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'assessment_id', 'type' => 'relation', 'label' => __('lba.assessment'), 'nullable' => false,
                'relation' => ['model' => \Modules\Lba\Models\LbaAssessment::class, 'label' => 'id']],
            ['name' => 'version', 'type' => 'integer', 'label' => __('lba.version'), 'nullable' => false],
            ['name' => 'status', 'type' => 'select', 'label' => __('common.status'), 'nullable' => false,
                'options' => [
                    'generated' => 'Generated',
                    'approved'  => 'Approved',
                    'released'  => 'Released',
                    'revoked'   => 'Revoked',
                ]],
            ['name' => 'locale', 'type' => 'string', 'label' => __('lba.locale'), 'nullable' => false],
            ['name' => 'checksum', 'type' => 'string', 'label' => __('lba.checksum'), 'nullable' => false],
            ['name' => 'disk', 'type' => 'string', 'label' => __('lba.disk'), 'nullable' => false],
            ['name' => 'object_key', 'type' => 'string', 'label' => __('lba.object_key'), 'nullable' => false],
            ['name' => 'mime_type', 'type' => 'string', 'label' => __('lba.mime_type'), 'nullable' => false],
            ['name' => 'size_bytes', 'type' => 'integer', 'label' => __('lba.size_bytes'), 'nullable' => false],
            ['name' => 'generated_at', 'type' => 'datetime', 'label' => __('lba.generated_at'), 'nullable' => false],
        ];
    }
}
