<?php

namespace Modules\ItemPemeriksaan\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;

class ItemPemeriksaanController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = \Modules\ItemPemeriksaan\Models\ItemPemeriksaan::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.item_pemeriksaans';
    protected string $title = 'Item Pemeriksaan LBA';
    protected string $menuKey = 'item_pemeriksaans';
    protected bool $hasCabang = false;
    protected array $fields = [
        ['name' => 'name', 'type' => 'string', 'label' => 'Item Pemeriksaan', 'nullable' => false],
        ['name' => 'short', 'type' => 'integer', 'label' => 'Short', 'nullable' => false],
        [
                'name' => 'is_active',
                'type' => 'boolean',
                'label' => 'Aktif',
                'default' => 1,
            ],
    ];
}