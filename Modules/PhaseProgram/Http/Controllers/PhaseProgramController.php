<?php

namespace Modules\PhaseProgram\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;

class PhaseProgramController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = \Modules\PhaseProgram\Models\PhaseProgram::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.phase_programs';
    protected string $title = 'Phase Program';
    protected string $menuKey = 'phase_programs';
    protected bool $hasCabang = false;
    protected array $fields = [
        ['name' => 'name', 'type' => 'string', 'label' => 'Phase Progran', 'nullable' => false],
        [
                    'name' => 'is_active',
                    'type' => 'boolean',
                    'label' => 'Aktif',
                    'default' => 1,
                ],
    ];
}