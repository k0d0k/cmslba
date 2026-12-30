<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Modules\Cabang\Models\Cabang;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

/**
 * Basis CRUD generik (server-side DataTables + form dinamis).
 * Semua resource hasil CRUD Generator cukup mengextends class ini.
 */
abstract class BaseCrudController extends Controller
{
    protected string $model;
    protected string $view = 'admin.crud';
    /** View form khusus modul. Bila kosong, memakai `$view . '.form'`. */
    protected string $formView = '';
    protected string $routeName;
    protected string $title = 'Data';
    protected string $menuKey = '';
    protected array $fields = [];
    /**
     * Nama kolom yang disembunyikan secara default pada tabel index.
     * Dapat diatur per modul (subclass cukup mengisi property ini).
     */
    protected array $hiddenColumns = [];
    protected bool $hasCabang = false;

    /**
     * Aktifkan filter pilihan cabang pada tabel index (dropdown "Semua Cabang").
     * Subclass cukup mengisi `true` bila ingin tabel dapat disaring per cabang.
     */
    protected bool $filterByCabang = false;

    protected function menuService(): MenuService
    {
        return app(MenuService::class);
    }

    /**
     * Definisi field form/tabel. Bisa dioverride subclass untuk menyisipkan
     * field dinamis (mis. pilihan mitra yang bergantung user yang login).
     */
    protected function fields(): array
    {
        return $this->fields;
    }

    /**
     * Judul halaman. Property `$title` dipakai sebagai fallback mentah;
     * subclass bawaan meng-override method ini agar judul ikut ter-translate.
     */
    protected function title(): string
    {
        return $this->title;
    }

    protected function user()
    {
        return auth()->user();
    }

    /**
     * Cabang aktif (dipilih pada topbar) atau cabang pertama pada database mitra.
     * Dipakai untuk menampilkan identitas cabang pada header cetak.
     */
    protected function currentCabang(): ?\Modules\Cabang\Models\Cabang
    {
        if ($id = session('active_cabang_id')) {
            if ($cabang = \Modules\Cabang\Models\Cabang::find($id)) {
                return $cabang;
            }
        }

        return \Modules\Cabang\Models\Cabang::query()->orderBy('name')->first();
    }

    /** Nama kolom yang dipakai sebagai key pada route (default `slug`, bisa `id` bila tanpa slug). */
    protected function routeKeyName(): string
    {
        return (new ($this->model))->getRouteKeyName();
    }

    /**
     * URL kembali yang aman dari input `_redirect`. Hanya mengizinkan URL
     * internal aplikasi untuk mencegah open redirect.
     */
    protected function safeRedirectTarget(Request $request): ?string
    {
        $url = trim((string) $request->input('_redirect'));

        if ($url === '') {
            return null;
        }

        // Tolak URL absolut ke host selain host aplikasi.
        if (Str::startsWith($url, ['//', 'http://', 'https://'])) {
            $targetHost = parse_url($url, PHP_URL_HOST);
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

            if (! $targetHost || ! $appHost || strcasecmp($targetHost, $appHost) !== 0) {
                return null;
            }
        }

        return $url;
    }

    protected function can(string $ability): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('admin_principal')) {
            return true;
        }
        $menu = Menu::where('key', $this->menuKey)->first();

        return $menu ? $this->menuService()->userCan($user, $menu, $ability) : false;
    }

    protected function authorizeAbility(string $ability): void
    {
        abort_unless($this->can($ability), 403, __('messages.forbidden'));
    }

    protected function query()
    {
        $query = ($this->model)::query();

        // Eager-load relasi. Nama relasi diambil dari `relation.name` bila ada,
        // jika tidak diturunkan dari nama field (mis. `patient_id` -> `patient()`),
        // sama seperti saat kolom relasi ditampilkan di data().
        $relations = collect($this->fields())
            ->filter(fn ($f) => ($f['type'] ?? null) === 'relation'
                && ! empty($f['relation']['model'])
                && isset($f['name']))
            ->map(fn ($f) => $f['relation']['name'] ?? Str::of($f['name'])->replace('_id', '')->camel()->toString())
            ->unique()
            ->values()
            ->all();
        if ($relations) {
            $query->with($relations);
        }

        $user = $this->user();
        if ($this->hasCabang) {
            // Utamakan cabang yang dipilih di topbar; fallback ke cabang bawaan user mitra.
            $cabangId = session('active_cabang_id');
            if (! $cabangId && $user && ! $user->isPrincipal()) {
                $cabangId = $user->cabang_id;
            }
            if ($cabangId) {
                $query->where('cabang_id', $cabangId);
            }
        }

        // Filter pilihan cabang dari dropdown index (bila diaktifkan subclass).
        if ($this->filterByCabang) {
            $branchId = $this->indexFilters()['branch_id'] ?? null;
            if ($branchId !== null && $branchId !== '') {
                $query->where('cabang_id', $branchId);
            }
        }

        return $query;
    }

    /**
     * Nilai filter pada halaman index (dapat dioverride subclass untuk
     * menambah filter lain). Dipakai oleh query() dan diteruskan ke view.
     */
    protected function indexFilters(): array
    {
        return [
            'branch_id' => request()->input('branch_id'),
        ];
    }

    /**
     * Terapkan urutan bawaan pada query DataTables.
     *
     * Urutan hanya di-set bila pengguna belum memilih urutan kolom (belum klik
     * header). Yajra Laravel DataTables menambahkan ORDER BY dari permintaan
     * pengguna tanpa menghapus ORDER BY yang sudah ada pada query; jika urutan
     * bawaan selalu di-set, klik header kolom asc/desc hanya menjadi pengurut
     * sekunder sehingga tampak "tidak bisa disortir". Dengan menundanya, klik
     * header kolom benar-benar mengurutkan data.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @param  array<string, string>  $columns  Pasangan nama kolom => arah ('asc'|'desc').
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     */
    protected function applyDefaultOrder($query, array $columns)
    {
        if (request()->filled('order.0.column')) {
            return $query;
        }

        foreach ($columns as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        return $query;
    }

    protected function rules(?int $ignoreId = null): array
    {
        $rules = [];
        foreach ($this->fields() as $f) {
            $type = $f['type'] ?? 'string';
            if ($type === 'section' || ! isset($f['name'])) {
                continue; // baris penanda bagian, bukan field.
            }
            $name = $f['name'];
            $r = [];
            $r[] = ($f['nullable'] ?? false) ? 'nullable' : 'required';

            $r[] = match ($type) {
                'integer'  => 'integer',
                'decimal'  => 'numeric',
                'boolean'  => 'boolean',
                'date'     => 'date',
                'datetime' => 'date',
                'email'    => 'email',
                'image'    => 'image|max:2048',
                'file'     => 'file|max:10240',
                'richtext' => 'string',
                'select'   => 'in:' . implode(',', array_keys($f['options'] ?? [])),
                'text'     => 'string',
                default    => 'string|max:255',
            };

            if (! empty($f['unique'])) {
                $model = new ($this->model);
                $table = $model->getTable();
                // Sertakan nama koneksi model bila bukan koneksi default, agar
                // validasi unik dijalankan pada database yang benar (mis. tenant).
                $connection = $model->getConnectionName();
                $prefix = ($connection && $connection !== config('database.default')) ? $connection . '.' : '';
                $rule = 'unique:' . $prefix . $table . ',' . $name;
                if ($ignoreId) {
                    $rule .= ',' . $ignoreId;
                }
                $r[] = $rule;
            }

            $rules[$name] = implode('|', $r);
        }

        return $rules;
    }

    protected function values(Request $request): array
    {
        $data = [];
        foreach ($this->fields() as $f) {
            $name = $f['name'] ?? null;
            $type = $f['type'] ?? 'string';
            if ($type === 'section' || $name === null) {
                continue; // baris penanda bagian, bukan field.
            }

            // Field yang disembunyikan dari form dan tidak dikirim (mis. slug
            // yang digenerasi otomatis) tidak boleh ditimpa menjadi null.
            if (! empty($f['hide_in_form']) && ! $request->has($name)) {
                continue;
            }

            if ($type === 'boolean') {
                $data[$name] = $request->boolean($name);
            } elseif ($type === 'image') {
                // Hanya ubah bila ada berkas baru diunggah (agar edit lain tidak menghapus gambar lama).
                if ($request->hasFile($name)) {
                    $data[$name] = $request->file($name)->store('uploads/' . ($this->menuKey ?: 'files'), 'public');
                }
            } elseif ($type === 'file') {
                // Hanya ubah bila ada berkas baru diunggah (agar edit lain tidak menghapus lampiran lama).
                if ($request->hasFile($name)) {
                    $data[$name] = $request->file($name)->store('uploads/' . ($this->menuKey ?: 'files'), 'public');
                }
            } else {
                $data[$name] = $request->input($name);
            }
        }

        return $data;
    }

    public function index()
    {
        $this->authorizeAbility('view');

        return view($this->view . '.index', [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'canCreate' => $this->can('create'),
            'canUpdate' => $this->can('update'),
            'canDelete' => $this->can('delete'),
            'canViewActions' => $this->rowActionsVisibleToView(),
            'indexActions' => $this->indexActions(),
            'hiddenColumns' => $this->hiddenColumns,
            'filters'   => $this->indexFilters(),
            // Daftar cabang untuk dropdown filter (null = filter tidak ditampilkan).
            'filterCabangs' => $this->filterByCabang ? Cabang::query()->orderBy('name')->get() : null,
        ]);
    }

    public function data()
    {
        $this->authorizeAbility('view');

        $dt = DataTables::eloquent($this->query())->addIndexColumn();

        foreach ($this->fields() as $f) {
            $type = $f['type'] ?? 'string';
            if (! empty($f['hide_in_table']) || $type === 'section' || ! isset($f['name'])) {
                continue;
            }
            $name = $f['name'];

            if ($type === 'boolean') {
                $dt->editColumn($name, fn ($row) => $row->{$name}
                    ? '<span class="badge bg-success">' . __('common.yes') . '</span>'
                    : '<span class="badge bg-secondary">' . __('common.no') . '</span>');
                $dt->filterColumn($name, function ($query, $keyword) use ($name) {
                    $yes = mb_stripos(__('common.yes'), $keyword) !== false;
                    $no = mb_stripos(__('common.no'), $keyword) !== false;
                    $query->where(function ($q) use ($name, $yes, $no) {
                        if ($yes) {
                            $q->orWhere($name, true);
                        }
                        if ($no) {
                            $q->orWhere($name, false);
                        }
                        if (! $yes && ! $no) {
                            $q->whereRaw('1 = 0');
                        }
                    });
                });
            } elseif ($type === 'image') {
                $dt->editColumn($name, function ($row) use ($name) {
                    if (! $row->{$name}) {
                        return '<span class="text-slate-400">-</span>';
                    }
                    $url = e(\Illuminate\Support\Facades\Storage::url($row->{$name}));

                    return '<button type="button" class="js-image-preview inline-block align-middle" data-full-src="' . $url . '">'
                        . '<img src="' . $url . '" alt="" class="w-10 h-10 rounded object-cover border border-slate-200 cursor-pointer hover:opacity-80">'
                        . '</button>';
                });
            } elseif ($type === 'file') {
                $dt->editColumn($name, function ($row) use ($name) {
                    if (! $row->{$name}) {
                        return '<span class="text-slate-400">-</span>';
                    }
                    $url = e(\Illuminate\Support\Facades\Storage::url($row->{$name}));

                    return '<a href="' . $url . '" target="_blank" class="inline-flex items-center gap-1 text-teal-600 hover:underline">'
                        . '<i data-lucide="paperclip"></i> ' . e(__('common.download')) . '</a>';
                });
            } elseif (in_array($type, ['date', 'datetime'], true)) {
                // Format tampilan dapat disesuaikan per-field (mis. d/m/Y H:i).
                $dt->editColumn($name, fn ($row) => optional($row->{$name})->format($f['format'] ?? 'Y-m-d'));
                $format = $f['format'] ?? 'Y-m-d';
                $dt->filterColumn($name, function ($query, $keyword) use ($name, $type, $format) {
                    $parsed = null;
                    $matchedFormat = null;
                    $formats = array_unique([
                        $format, 'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y',
                        'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y',
                        'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d',
                    ]);
                    foreach ($formats as $candidate) {
                        try {
                            $parsed = Carbon::createFromFormat('!' . ltrim($candidate, '!'), trim($keyword));
                            $matchedFormat = $candidate;
                            break;
                        } catch (\Throwable $e) {
                            // Coba format tampilan atau format tanggal lain.
                        }
                    }

                    if (! $parsed) {
                        $query->where($name, 'like', '%' . $keyword . '%');
                    } elseif ($type === 'date' || ! str_contains($matchedFormat, 'H')) {
                        $query->whereDate($name, $parsed->toDateString());
                    } else {
                        $unit = str_contains($matchedFormat, 's') ? 'second' : 'minute';
                        $query->where($name, '>=', $parsed->copy()->startOf($unit))
                            ->where($name, '<', $parsed->copy()->startOf($unit)->add(1, $unit));
                    }
                });
            } elseif ($type === 'select' && ! empty($f['options'])) {
                $dt->editColumn($name, fn ($row) => ($f['options'][$row->{$name}] ?? $row->{$name}));
                $dt->filterColumn($name, function ($query, $keyword) use ($name, $f) {
                    $matchingValues = collect($f['options'])
                        ->filter(fn ($label, $value) => mb_stripos((string) $label, $keyword) !== false
                            || mb_stripos((string) $value, $keyword) !== false)
                        ->keys()
                        ->all();
                    if ($matchingValues) {
                        $query->whereIn($name, $matchingValues);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                });
            } elseif ($type === 'relation' && ! empty($f['relation'])) {
                $rel = $f['relation']['name'] ?? Str::of($name)->replace('_id', '')->camel()->toString();
                $labelCol = $f['relation']['label'] ?? 'name';
                $dt->editColumn($name, fn ($row) => optional($row->{$rel})->{$labelCol});

                $relatedModel = $f['relation']['model'] ?? null;
                if ($relatedModel && class_exists($relatedModel)) {
                    $searchColumns = $f['relation']['search'] ?? (
                        $labelCol === 'name_with_role' ? ['name', 'email'] : [$labelCol]
                    );
                    $searchColumns = is_array($searchColumns) ? $searchColumns : [$searchColumns];
                    $dt->filterColumn($name, function ($query, $keyword) use ($f, $relatedModel, $searchColumns, $name) {
                        $relatedQuery = $relatedModel::query();
                        $searchQuery = $f['relation']['search_query'] ?? ($f['relation']['query'] ?? null);
                        if (is_callable($searchQuery)) {
                            $relatedQuery = call_user_func($searchQuery, $relatedQuery) ?: $relatedQuery;
                        }
                        $relatedQuery->where(function ($related) use ($searchColumns, $keyword) {
                            foreach ($searchColumns as $index => $column) {
                                $method = $index === 0 ? 'where' : 'orWhere';
                                $related->{$method}($column, 'like', '%' . $keyword . '%');
                            }
                        });
                        $keyName = $relatedQuery->getModel()->getKeyName();
                        $query->whereIn($name, $relatedQuery->pluck($keyName));
                    });
                }
            }
        }

        // Tombol aksi ditampilkan sejajar (bukan dropdown) agar mudah diklik.
        $dt->addColumn('actions', function ($row) {
            $html = '<div class="flex flex-wrap items-center gap-2">';
            $html .= $this->rowActionsBeforeUpdate($row);

            if ($this->can('update') && $this->canEditRow($row)) {
                $html .= '<a href="' . route($this->routeName . '.edit', $row->getRouteKey()) . '" class="btn btn-sm btn-primary"><i data-lucide="pencil"></i> ' . __('common.edit') . '</a>';
            }

            $html .= $this->rowActions($row);

            if ($this->can('delete') && $this->canDeleteRow($row)) {
                $html .= '<button type="button" class="js-delete btn btn-sm btn-danger" data-url="' . route($this->routeName . '.destroy', $row->getRouteKey()) . '"><i data-lucide="trash-2"></i> ' . __('common.delete') . '</button>';
            }

            $html .= '</div>';

            return $html;
        });

        $raw = ['actions'];
        foreach ($this->fields() as $f) {
            if (in_array($f['type'] ?? '', ['boolean', 'image', 'file'], true)) {
                $raw[] = $f['name'];
            }
        }
        $dt->rawColumns($raw);

        return $dt->toJson();
    }

    /** Aksi tambahan per baris pada tabel (dapat dioverride subclass). */
    protected function rowActions($row): string
    {
        return '';
    }

    /** Aksi yang perlu ditampilkan sebelum tombol Edit (dapat dioverride). */
    protected function rowActionsBeforeUpdate($row): string
    {
        return '';
    }

    /** Tampilkan kolom aksi bagi pengguna yang hanya memiliki izin view. */
    protected function rowActionsVisibleToView(): bool
    {
        return false;
    }

    /** Aksi tambahan pada header halaman index (dapat dioverride subclass). */
    protected function indexActions(): string
    {
        return '';
    }

    /** Apakah tombol Edit ditampilkan pada baris ini (dapat dioverride). */
    protected function canEditRow($row): bool
    {
        return true;
    }

    /** Apakah tombol Hapus ditampilkan pada baris ini (dapat dioverride). */
    protected function canDeleteRow($row): bool
    {
        return true;
    }

    public function create()
    {
        $this->authorizeAbility('create');

        return view($this->formView ?: $this->view . '.form', [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'record'    => null,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAbility('create');
        $request->validate($this->rules());

        $data = $this->values($request);
        if ($this->hasCabang && empty($data['cabang_id'])) {
            $data['cabang_id'] = session('active_cabang_id') ?: $this->user()?->cabang_id;
        }

        $record = ($this->model)::create($data);
        $this->afterStore($record, $request);

        // Tombol "Simpan & Tambah Lagi" pada form: kembali ke halaman create
        // agar pengguna dapat langsung mengisi data berikutnya.
        if ($request->boolean('_create_other')) {
            return redirect()->route($this->routeName . '.create')
                ->with('success', __('messages.created'));
        }

        // Form yang menyertakan `_redirect` (mis. dari dashboard pasien)
        // diarahkan kembali ke halaman asal setelah tersimpan.
        if ($target = $this->safeRedirectTarget($request)) {
            return redirect()->to($target)->with('success', __('messages.created'));
        }

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.created'));
    }

    /**
     * Hook setelah record baru dibuat. Modul dapat mengisinya untuk kebutuhan
     * tambahan, mis. mencatat riwayat status.
     */
    protected function afterStore(Model $record, Request $request): void
    {
        //
    }

    public function edit($slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        return view($this->formView ?: $this->view . '.form', [
            'fields'    => $this->fields(),
            'routeName' => $this->routeName,
            'title'     => $this->title(),
            'record'    => $record,
        ]);
    }

    public function update(Request $request, $slug)
    {
        $this->authorizeAbility('update');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();

        $request->validate($this->rules($record->id));
        $record->update($this->values($request));

        return redirect()->route($this->routeName . '.index')
            ->with('success', __('messages.updated'));
    }

    public function destroy($slug)
    {
        $this->authorizeAbility('delete');
        $record = ($this->model)::where($this->routeKeyName(), $slug)->firstOrFail();
        $record->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'message' => __('messages.deleted')]);
        }

        return back()->with('success', __('messages.deleted'));
    }
}
