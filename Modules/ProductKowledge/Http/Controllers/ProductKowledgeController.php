<?php

namespace Modules\ProductKowledge\Http\Controllers;

use App\Http\Controllers\Admin\BaseCrudController;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Brand\Models\Brand;
use Modules\User\Models\User;

class ProductKowledgeController extends BaseCrudController
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];

    protected string $model = \Modules\ProductKowledge\Models\ProductKowledge::class;
    protected string $view = 'admin.crud';
    protected string $formView = 'product_knowledge::form';
    protected string $routeName = 'admin.product_kowledges';
    protected string $title = 'Product Knowledge';
    protected string $menuKey = 'product_kowledges';
    protected bool $hasCabang = false;

    /** Bahasa fallback bila terjemahan untuk bahasa aktif belum tersedia. */
    protected const FALLBACK_LANG = 'id';

    /** Judul halaman ikut ter-translate (3 bahasa: ID, EN, MS). */
    protected function title(): string
    {
        return __('product_knowledge.title');
    }

    /** Daftar kode bahasa yang tersedia untuk konten (id, en, ms). */
    protected function localeCodes(): array
    {
        return array_keys(config('lbacloud.locales'));
    }

    /**
     * Definisi field tabel index. Kolom `question` menampilkan versi bahasa
     * aktif (lihat query()); `lang_id` disembunyikan karena daftar sudah
     * difilter per bahasa aktif.
     */
    protected function fields(): array
    {
        return [
            ['name' => 'lang_id', 'type' => 'select', 'label' => __('product_knowledge.language'),
                'options' => collect(config('lbacloud.locales'))->mapWithKeys(fn ($l, $code) => [$code => $l['flag']])->all(),
                'nullable' => false, 'hide_in_table' => true],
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

    /**
     * Filter daftar index: tampilkan satu baris per grup Q&A — versi bahasa
     * aktif; bila belum ada, fallback ke bahasa Indonesia.
     */
    protected function query()
    {
        $query = parent::query();

        $locale = app()->getLocale();
        $fallback = self::FALLBACK_LANG;

        $query->where(function ($q) use ($locale, $fallback) {
            $q->where('lang_id', $locale);

            if ($locale !== $fallback) {
                $q->orWhere(function ($q2) use ($locale, $fallback) {
                    $q2->where('lang_id', $fallback)
                        ->whereNotExists(function ($sub) use ($locale) {
                            $sub->selectRaw('1')
                                ->from('product_kowledges as pk2')
                                ->whereColumn('pk2.group_key', 'product_kowledges.group_key')
                                ->where('pk2.lang_id', $locale);
                        });
                });
            }
        });

        return $query;
    }

    /** Tombol menuju tampilan Q&A pada header halaman index. */
    protected function indexActions(): string
    {
        return '<a href="' . route($this->routeName . '.faq') . '" class="btn btn-secondary btn-sm"><i data-lucide="messages-square"></i> ' . e(__('product_knowledge.faq_button')) . '</a>';
    }

    /** Data yang dibutuhkan form 3 bahasa (create & edit). */
    protected function formData($record, $group): array
    {
        return [
            'title'     => $this->title(),
            'routeName' => $this->routeName,
            'record'    => $record,
            'group'     => $group,
            'locales'   => config('lbacloud.locales'),
            'brands'    => Brand::query()->orderBy('name')->get(),
        ];
    }

    public function create()
    {
        $this->authorizeAbility('create');

        return view('product_knowledge::form', $this->formData(null, collect()));
    }

    public function edit($slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        // Muat seluruh baris dalam grup (ketiga bahasa) agar bisa diedit sekaligus.
        $group = ($this->model)::query()
            ->where('group_key', $record->group_key)
            ->get()
            ->keyBy('lang_id');

        return view('product_knowledge::form', $this->formData($record, $group));
    }

    /** Validasi form 3 bahasa: pertanyaan & jawaban tiap bahasa wajib diisi. */
    protected function validateForm(Request $request): array
    {
        $rules = [
            'brand_id'   => ['nullable'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ];

        foreach ($this->localeCodes() as $code) {
            $rules["content.$code.question"] = ['required', 'string', 'max:255'];
            $rules["content.$code.answer"]   = ['required', 'string'];
        }

        return $request->validate($rules);
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');
        $data = $this->validateForm($request);

        // Satu grup berisi tiga baris (id, en, ms).
        $groupKey = (string) Str::uuid();
        $attachment = $request->hasFile('attachment')
            ? $request->file('attachment')->store('uploads/' . ($this->menuKey ?: 'files'), 'public')
            : null;

        $shared = [
            'group_key'  => $groupKey,
            'brand_id'   => $data['brand_id'] ?? null,
            'attachment' => $attachment,
            'is_active'  => $request->boolean('is_active'),
        ];

        foreach ($this->localeCodes() as $code) {
            ($this->model)::create(array_merge($shared, [
                'lang_id'  => $code,
                'question' => $data['content'][$code]['question'] ?? null,
                'answer'   => $data['content'][$code]['answer'] ?? null,
            ]));
        }

        if ($request->boolean('_create_other')) {
            return redirect()->route($this->routeName . '.create')->with('success', __('messages.created'));
        }

        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.created'));
        }

        return redirect()->route($this->routeName . '.index')->with('success', __('messages.created'));
    }

    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $data = $this->validateForm($request);

        // Lampiran bersifat bersama: pertahankan bila tidak ada unggahan baru.
        $attachment = $record->attachment;
        if ($request->hasFile('attachment')) {
            $attachment = $request->file('attachment')->store('uploads/' . ($this->menuKey ?: 'files'), 'public');
        }

        $shared = [
            'brand_id'   => $data['brand_id'] ?? null,
            'attachment' => $attachment,
            'is_active'  => $request->boolean('is_active'),
        ];

        foreach ($this->localeCodes() as $code) {
            $payload = array_merge($shared, [
                'question' => $data['content'][$code]['question'] ?? null,
                'answer'   => $data['content'][$code]['answer'] ?? null,
            ]);

            $row = ($this->model)::where('group_key', $record->group_key)->where('lang_id', $code)->first();
            if ($row) {
                $row->update($payload);
            } else {
                ($this->model)::create(array_merge($payload, [
                    'group_key' => $record->group_key,
                    'lang_id'   => $code,
                ]));
            }
        }

        return redirect()->route($this->routeName . '.index')->with('success', __('messages.updated'));
    }

    /**
     * Tampilan khusus Q&A: satu item per topik, menampilkan konten bahasa aktif
     * (fallback ke bahasa Indonesia bila terjemahan belum tersedia).
     */
    public function faq()
    {
        $this->authorizeAbility('view');

        $locale = app()->getLocale();
        $fallback = self::FALLBACK_LANG;

        $records = ($this->model)::query()
            ->with(['brand', 'creator'])
            ->orderBy('brand_id')
            ->orderBy('question')
            ->get()
            ->groupBy('group_key')
            ->map(fn ($group) => $group->firstWhere('lang_id', $locale)
                ?? $group->firstWhere('lang_id', $fallback)
                ?? $group->first())
            ->filter()
            ->sortBy(fn ($item) => mb_strtolower((string) $item->question))
            ->values();

        return view('product_knowledge::faq', [
            'title'     => $this->title(),
            'routeName' => $this->routeName,
            'records'   => $records,
        ]);
    }
}
