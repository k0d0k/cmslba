<?php

namespace Modules\Resep\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Brand\Models\Brand;
use Modules\Cabang\Models\Cabang;
use Modules\ItemPemeriksaan\Models\ItemPemeriksaan;
use Modules\Lba\Models\LbaAssessmentResult;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Resep\Models\PatientResep;
use Modules\Resep\Models\PatientResepDetail;
use Modules\Resep\Services\ResepTemplateService;
use Modules\User\Models\User;

/**
 * Menu Template Resep (grup Data Master).
 *
 * Pengaturan tampilan cetak resep (A4) yang dapat disesuaikan tiap mitra/tenant.
 * Konfigurasi disimpan pada tabel `settings` grup `resep_template` di database
 * mitra (lihat ResepTemplateService). Form tunggal + pratinjau lembar A4.
 *
 * Route didaftarkan oleh ResepServiceProvider (Routes/web.php).
 */
class ResepTemplateController extends Controller
{
    protected string $menuKey = 'resep_template';

    protected function can(string $ability): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('admin_principal')) {
            return true;
        }
        $menu = Menu::where('key', $this->menuKey)->first();

        return $menu ? app(MenuService::class)->userCan($user, $menu, $ability) : false;
    }

    protected function authorizeAbility(string $ability): void
    {
        abort_unless($this->can($ability), 403, __('messages.forbidden'));
    }

    public function index()
    {
        $this->authorizeAbility('view');

        $config = ResepTemplateService::config();

        return view('resep::admin.resep_template.index', [
            'routeName' => 'admin.resep_template',
            'title'     => __('resep.template_title'),
            'canUpdate' => $this->can('update'),
            'config'    => $config,
            'locales'   => ResepTemplateService::LOCALES,
            'preview'   => $this->previewData($config),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeAbility('update');

        $rules = [
            'show_logo'      => ['nullable', 'boolean'],
            'show_mitra'     => ['nullable', 'boolean'],
            'show_cabang'    => ['nullable', 'boolean'],
            'show_phone'     => ['nullable', 'boolean'],
            'show_email'     => ['nullable', 'boolean'],
            'show_address'   => ['nullable', 'boolean'],
            'show_diagnosis' => ['nullable', 'boolean'],
            'show_note'      => ['nullable', 'boolean'],
        ];

        // Teks per bahasa: judul, catatan header, catatan footer.
        foreach (ResepTemplateService::LOCALES as $locale) {
            $rules['title_' . $locale] = ['required', 'string', 'max:80'];
            $rules['header_note_' . $locale] = ['nullable', 'string', 'max:255'];
            $rules['report_html_' . $locale] = ['nullable', 'string', 'max:20000'];
            $rules['footer_note_' . $locale] = ['nullable', 'string', 'max:255'];
        }

        $data = $request->validate($rules);

        // Toggle boolean: baca sebagai boolean (checkbox tak tercentang = false).
        foreach ([
            'show_logo', 'show_mitra', 'show_cabang', 'show_phone', 'show_email',
            'show_address', 'show_diagnosis', 'show_note',
        ] as $toggle) {
            $data[$toggle] = $request->boolean($toggle);
        }

        ResepTemplateService::save($data);

        return redirect()->route('admin.resep_template.index')
            ->with('success', __('messages.updated'));
    }

    /**
     * Data lembar pratinjau: contoh resep (tidak disimpan) + mitra/cabang aktif
     * + konfigurasi template yang sedang diedit (dari input lama bila ada).
     */
    protected function previewData(array $config): array
    {
        $resep = new PatientResep([
            'diagnosis' => __('resep.template_sample_diagnosis'),
            'notes'     => __('resep.template_sample_note'),
            'status'    => 'ready',
        ]);
        $resep->setRelation('pelanggan', new Pelanggan([
            'name'           => __('resep.template_sample_patient'),
            'patient_number' => 'PT-0001',
        ]));

        $sampleRows = [
            ['brand' => 'Sample Brand A', 'waktu_minum' => 'pagi', 'saat_minum' => 'sebelum_makan', 'dosis' => 1, 'satuan' => 'sachet', 'note' => ''],
            ['brand' => 'Sample Brand B', 'waktu_minum' => 'siang', 'saat_minum' => 'sesudah_makan', 'dosis' => 2, 'satuan' => 'sachet', 'note' => 'Sesudah makan'],
            ['brand' => 'Sample Brand C', 'waktu_minum' => 'malam', 'saat_minum' => 'sebelum_makan', 'dosis' => 1, 'satuan' => 'tetes', 'note' => ''],
        ];

        $details = collect($sampleRows)->map(function (array $row) {
            $detail = new PatientResepDetail([
                'waktu_minum' => $row['waktu_minum'],
                'saat_minum'  => $row['saat_minum'],
                'dosis'       => $row['dosis'],
                'satuan'      => $row['satuan'],
                'note'        => $row['note'],
            ]);
            $detail->setRelation('brand', new Brand(['name' => $row['brand']]));

            return $detail;
        });
        $resep->setRelation('details', $details);

        // Contoh hasil asesmen indikator (halaman kedua) — hanya untuk pratinjau,
        // tidak disimpan. Strukturnya mengikuti hasil asesmen pada
        // admin/lba_examinations/{id}/result bagian 7.
        $staffName = auth()->user()?->name;
        $assessmentResults = collect([
            ['name' => 'ASAM URAT (GOUT)', 'result' => 'hijau', 'note' => ''],
            ['name' => 'KOLESTROL (LDL)', 'result' => 'kuning', 'note' => 'Perlu pemantauan.'],
            ['name' => 'DIABETES (GULA) BIBIT GULA', 'result' => 'merah', 'note' => 'Di atas rentang normal.'],
        ])->map(function (array $row) use ($staffName) {
            $result = new LbaAssessmentResult([
                'result' => $row['result'],
                'note'   => $row['note'],
                'rate'   => true,
            ]);
            $result->setRelation('itemPemeriksaan', new ItemPemeriksaan(['name' => $row['name']]));
            $result->setRelation('staffUser', new User(['name' => $staffName]));

            return $result;
        });

        return [
            'config'            => $config,
            'resep'             => $resep,
            'mitra'             => $this->currentMitra(),
            'cabang'            => $this->currentCabang(),
            'assessmentResults' => $assessmentResults,
            'totalIndicators'   => 30,
            'examinationNoUrut' => 'LBA-' . now()->format('ymd') . '-001',
            'examinationCapturedAt' => now(),
        ];
    }

    /** Mitra aktif (binding `active_mitra`) atau mitra milik user yang login. */
    protected function currentMitra(): ?Mitra
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra');
        }

        $user = auth()->user();

        return $user?->mitra_id ? Mitra::find($user->mitra_id) : null;
    }

    /** Cabang aktif (session) atau cabang pertama pada database mitra. */
    protected function currentCabang(): ?Cabang
    {
        if ($id = session('active_cabang_id')) {
            if ($cabang = Cabang::find($id)) {
                return $cabang;
            }
        }

        return Cabang::query()->orderBy('name')->first();
    }
}
