<?php

namespace Modules\Lba\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Modules\Lba\Models\LbaReview;

/**
 * CRUD Review LBA (LbaReview) pada database mitra.
 *
 * View memakai view kustom menu LBA (lba::admin.lba).
 * Route didaftarkan oleh LbaServiceProvider (Routes/web.php).
 */
class LbaReviewController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    protected string $model = LbaReview::class;
    protected string $view = 'lba::admin.lba';
    protected string $routeName = 'admin.lba_reviews';
    protected string $menuKey = 'lba_reviews';
    protected bool $hasCabang = false;

    protected function title(): string
    {
        return __('lba.reviews');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'assessment_id', 'type' => 'relation', 'label' => __('lba.assessment'), 'nullable' => false,
                'relation' => ['model' => \Modules\Lba\Models\LbaAssessment::class, 'label' => 'id']],
            ['name' => 'reviewer_id', 'type' => 'string', 'label' => __('lba.reviewer'), 'nullable' => false],
            ['name' => 'decision', 'type' => 'select', 'label' => __('lba.decision'), 'nullable' => false,
                'options' => [
                    'approved' => 'Approved',
                    'returned' => 'Returned',
                    'rejected' => 'Rejected',
                ]],
            ['name' => 'notes', 'type' => 'text', 'label' => __('lba.notes'), 'nullable' => true],
            ['name' => 'decided_at', 'type' => 'datetime', 'label' => __('lba.decided_at'), 'nullable' => false],
        ];
    }
}
