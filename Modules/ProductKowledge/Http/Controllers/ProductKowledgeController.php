<?php

namespace Modules\ProductKowledge\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;

class ProductKowledgeController extends BaseCrudController
{
    protected string $model = \Modules\ProductKowledge\Models\ProductKowledge::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.product_kowledges';
    protected string $title = 'Product Knowledge';
    protected string $menuKey = 'product_kowledges';
    protected bool $hasCabang = false;
    protected array $fields = [
        ['name' => 'brand_id', 'type' => 'integer', 'label' => 'Brand', 'nullable' => true],
        ['name' => 'question', 'type' => 'string', 'label' => 'Pertanyaan', 'nullable' => true],
        ['name' => 'answer', 'type' => 'text', 'label' => 'Jawaban', 'nullable' => false],
        ['name' => 'attachment', 'type' => 'string', 'label' => 'Lampiran', 'nullable' => false],
        ['name' => 'is_active', 'type' => 'integer', 'label' => 'Is Active', 'nullable' => false],
    ];
}