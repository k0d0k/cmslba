<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Lba\Models\LbaImage;

/**
 * CRUD Gambar LBA (LbaImage) pada database mitra.
 *
 * View memakai view kustom menu LBA (lba::admin.lba).
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaImageController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    protected string $model = LbaImage::class;
    protected string $view = 'lba::admin.lba';
    protected string $routeName = 'admin.lba_images';
    protected string $menuKey = 'lba_images';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.images');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'examination_id', 'type' => 'relation', 'label' => __('lba.examination'), 'nullable' => false,
                'relation' => ['model' => \Modules\Lba\Models\LbaExamination::class, 'label' => 'no_urut']],
            ['name' => 'disk', 'type' => 'string', 'label' => __('lba.disk'), 'nullable' => false],
            ['name' => 'object_key', 'type' => 'string', 'label' => __('lba.object_key'), 'nullable' => false],
            ['name' => 'original_name', 'type' => 'string', 'label' => __('lba.original_name'), 'nullable' => true],
            ['name' => 'checksum', 'type' => 'string', 'label' => __('lba.checksum'), 'nullable' => false],
            ['name' => 'mime_type', 'type' => 'string', 'label' => __('lba.mime_type'), 'nullable' => false],
            ['name' => 'size_bytes', 'type' => 'integer', 'label' => __('lba.size_bytes'), 'nullable' => false],
            ['name' => 'source', 'type' => 'select', 'label' => __('lba.source'), 'nullable' => false,
                'options' => [
                    'manual_import' => 'Manual Import',
                    'camera'        => 'Camera',
                    'upload'        => 'Upload',
                ]],
            ['name' => 'instrument_label', 'type' => 'string', 'label' => __('lba.instrument_label'), 'nullable' => true],
            ['name' => 'captured_at', 'type' => 'datetime', 'label' => __('lba.captured_at'), 'nullable' => true],
        ];
    }
}
