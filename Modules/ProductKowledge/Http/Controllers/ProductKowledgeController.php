<?php

namespace Modules\ProductKowledge\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Modules\Brand\Models\Brand;
use Modules\User\Models\User;

class ProductKowledgeController extends BaseCrudController
{
    protected string $model = \Modules\ProductKowledge\Models\ProductKowledge::class;
    protected string $view = 'admin.crud';
    protected string $routeName = 'admin.product_kowledges';
    protected string $title = 'Product Knowledge';
    protected string $menuKey = 'product_kowledges';
    protected bool $hasCabang = false;

    /** Judul halaman ikut ter-translate (3 bahasa: ID, EN, MS). */
    protected function title(): string
    {
        return __('product_knowledge.title');
    }

    protected function fields(): array
    {
        return [
            ['name' => 'brand_id', 'type' => 'relation', 'label' => __('product_knowledge.brand'), 'nullable' => true,
                'relation' => ['model' => Brand::class, 'label' => 'name']],
            ['name' => 'question', 'type' => 'string', 'label' => __('product_knowledge.question'), 'nullable' => false],
            ['name' => 'answer', 'type' => 'richtext', 'label' => __('product_knowledge.answer'), 'nullable' => false,
                'hide_in_table' => true],
            ['name' => 'attachment', 'type' => 'file', 'label' => __('product_knowledge.attachment'), 'nullable' => true],
            ['name' => 'is_active', 'type' => 'boolean', 'label' => __('product_knowledge.is_active'), 'nullable' => true, 'default' => true],
            // Pembuat data; diisi otomatis dari user yang login (tidak diinput manual).
            ['name' => 'created_by', 'type' => 'relation', 'label' => __('product_knowledge.created_by'), 'nullable' => true,
                'hide_in_form' => true,
                'relation' => ['name' => 'creator', 'model' => User::class, 'label' => 'name_with_role']],
        ];
    }

    protected function values(Request $request): array
    {
        $data = parent::values($request);

        // created_by dikelola otomatis oleh model (hanya saat pembuatan),
        // sehingga tidak boleh ditimpa null dari form.
        unset($data['created_by']);

        return $data;
    }

    /** Tombol menuju tampilan Q&A pada header halaman index. */
    protected function indexActions(): string
    {
        return '<a href="' . route($this->routeName . '.faq') . '" class="btn btn-secondary btn-sm"><i data-lucide="messages-square"></i> ' . e(__('product_knowledge.faq_button')) . '</a>';
    }

    /**
     * Tampilan khusus Q&A: daftar pertanyaan dalam bentuk collapse
     * (collapse per pertanyaan) dengan fitur pencarian.
     */
    public function faq()
    {
        $this->authorizeAbility('view');

        $records = ($this->model)::query()
            ->with(['brand', 'creator'])
            ->orderBy('brand_id')
            ->orderBy('question')
            ->get();

        return view('product_knowledge::faq', [
            'title'     => $this->title(),
            'routeName' => $this->routeName,
            'records'   => $records,
        ]);
    }
}
