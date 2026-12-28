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
        // Nama indikator dalam 3 bahasa (id/en/ms). Terjemahan Indonesia wajib
        // diisi; dua lainnya opsional (fallback ke Indonesia bila kosong).
        ['name' => 'name_id', 'type' => 'string', 'label' => 'Item Pemeriksaan (ID)', 'nullable' => false],
        ['name' => 'name_en', 'type' => 'string', 'label' => 'Item Pemeriksaan (EN)', 'nullable' => true, 'hide_in_table' => true],
        ['name' => 'name_ms', 'type' => 'string', 'label' => 'Item Pemeriksaan (MS)', 'nullable' => true, 'hide_in_table' => true],
        ['name' => 'short', 'type' => 'integer', 'label' => 'Short', 'nullable' => false],
        [
                'name' => 'is_active',
                'type' => 'boolean',
                'label' => 'Aktif',
                'default' => 1,
            ],
    ];
}