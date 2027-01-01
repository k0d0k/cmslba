<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Appointments\Models\Appointment;
use Modules\Cabang\Models\Cabang;
use Modules\Crm\Services\CrmTemplateService;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Resep\Models\PatientResep;
use Yajra\DataTables\Facades\DataTables;

/**
 * Menu CRM (grup CRM) — daftar pengingat/promosi kepada pasien.
 *
 * Berisi 4 daftar (Ulang Tahun Pasien, Reminder Janji Temu, Reminder Minum
 * Obat, Reminder Obat Habis) beserta pengaturan Template & Interval (3 bahasa).
 * Data diambil dari database mitra (tenant); template disimpan pada tabel
 * `settings` grup `crm` (lihat CrmTemplateService).
 */
class CrmController extends Controller
{
    /** Status janji temu "Dibatalkan" (tidak diikutsertakan pada reminder). */
    protected const APPOINTMENT_STATUS_CANCELLED = 5;

    /** Status resep "Diserahkan" (patient_resep.status). */
    protected const RESEP_STATUS_DISPENSED = 'dispensed';

    // =====================================================================
    // Hak akses
    // =====================================================================

    protected function can(string $menuKey, string $ability = 'view'): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('admin_principal')) {
            return true;
        }
        $menu = Menu::where('key', $menuKey)->first();

        return $menu ? app(MenuService::class)->userCan($user, $menu, $ability) : false;
    }

    protected function authorizeAbility(string $menuKey, string $ability = 'view'): void
    {
        abort_unless($this->can($menuKey, $ability), 403, __('messages.forbidden'));
    }

    // =====================================================================
    // 1. Ulang Tahun Pasien
    // =====================================================================

    public function birthday(Request $request)
    {
        $this->authorizeAbility('crm_birthday');

        return view('crm::admin.birthday', array_merge($this->filterViewData($request), [
            'title'     => __('crm.birthday_title'),
            'routeName' => 'admin.crm.birthday',
            'showMonth' => true,
        ]));
    }

    public function birthdayData(Request $request)
    {
        $this->authorizeAbility('crm_birthday');

        $config = CrmTemplateService::config();
        $filters = $this->resolveFilters($request);
        $month = (int) ($filters['month'] ?: now()->month);

        $query = Pelanggan::query()
            ->with('cabang')
            ->when($filters['mitra_uuid'], fn ($q, $uuid) => $q->where('mitra_uuid', $uuid))
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('cabang_id', $id))
            ->where(function ($q) use ($month) {
                $q->whereMonth('birth_date', $month)
                    ->orWhereMonth('date_of_birth', $month);
            });

        $query = $this->applyDefaultOrder($query, ['birth_date' => 'asc']);

        $dt = DataTables::eloquent($query)->addIndexColumn();

        $dt->editColumn('patient_number', fn ($row) => $row->patient_number ?: ($row->id ?: '-'));
        $dt->editColumn('phone', fn ($row) => $row->phone ?: '-');
        $dt->addColumn('birth_date_display', fn ($row) => $this->formatDate($row->birth_date ?: $row->date_of_birth));
        $dt->addColumn('branch', fn ($row) => optional($row->cabang)->name ?: '-');
        $dt->addColumn('message', fn ($row) => e(CrmTemplateService::message($config, 'birthday', [
            'nama' => $row->name,
        ])));
        $dt->addColumn('actions', fn ($row) => $this->waAction($row->phone, CrmTemplateService::message($config, 'birthday', [
            'nama' => $row->name,
        ])));

        $dt->filterColumn('patient_number', fn ($q, $kw) => $q->where('patient_number', 'like', "%{$kw}%"));
        $dt->filterColumn('name', fn ($q, $kw) => $q->where('name', 'like', "%{$kw}%"));

        $dt->rawColumns(['message', 'actions']);

        return $dt->toJson();
    }

    // =====================================================================
    // 2. Reminder Janji Temu (H-1, dapat disetting pada template)
    // =====================================================================

    public function appointment(Request $request)
    {
        $this->authorizeAbility('crm_appointment');

        $config = CrmTemplateService::config();

        return view('crm::admin.appointment', array_merge($this->filterViewData($request), [
            'title'    => __('crm.appointment_title'),
            'routeName' => 'admin.crm.appointment',
            'interval' => CrmTemplateService::interval($config, 'appointment'),
        ]));
    }

    public function appointmentData(Request $request)
    {
        $this->authorizeAbility('crm_appointment');

        $config = CrmTemplateService::config();
        $interval = CrmTemplateService::interval($config, 'appointment');
        $target = now()->addDays($interval)->toDateString();
        $filters = $this->resolveFilters($request);

        $query = Appointment::query()
            ->with(['patient', 'branch', 'serviceType'])
            ->when($filters['mitra_uuid'], fn ($q, $uuid) => $q->where('mitra_uuid', $uuid))
            ->when($filters['cabang_id'], fn ($q, $id) => $q->where('branch_id', $id))
            ->whereDate('booking_date', $target)
            ->where('status_id', '!=', self::APPOINTMENT_STATUS_CANCELLED);

        $query = $this->applyDefaultOrder($query, ['booking_date' => 'asc']);

        $dt = DataTables::eloquent($query)->addIndexColumn();

        $dt->editColumn('no_urut', fn ($row) => $row->no_urut ?: '-');
        $dt->addColumn('patient_name', fn ($row) => optional($row->patient)->name ?: '-');
        $dt->addColumn('patient_phone', fn ($row) => optional($row->patient)->phone ?: '-');
        $dt->editColumn('booking_date', fn ($row) => optional($row->booking_date)->format('d/m/Y H:i') ?: '-');
        $dt->addColumn('service', fn ($row) => optional($row->serviceType)->name ?: '-');
        $dt->addColumn('branch', fn ($row) => optional($row->branch)->name ?: '-');
        $dt->addColumn('message', function ($row) use ($config) {
            $patient = $row->patient;
            $vars = [
                'nama'    => optional($patient)->name,
                'tanggal' => optional($row->booking_date)->format('d/m/Y'),
                'jam'     => optional($row->booking_date)->format('H:i'),
                'cabang'  => optional($row->branch)->name,
            ];

            return e(CrmTemplateService::message($config, 'appointment', $vars));
        });
        $dt->addColumn('actions', function ($row) use ($config) {
            $patient = $row->patient;
            $message = CrmTemplateService::message($config, 'appointment', [
                'nama'    => optional($patient)->name,
                'tanggal' => optional($row->booking_date)->format('d/m/Y'),
                'jam'     => optional($row->booking_date)->format('H:i'),
                'cabang'  => optional($row->branch)->name,
            ]);

            return $this->waAction(optional($patient)->phone, $message);
        });

        $dt->filterColumn('patient_name', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('patient_phone', fn ($q, $kw) => $q->whereHas('patient', fn ($qq) => $qq->where('phone', 'like', "%{$kw}%")));

        $dt->rawColumns(['message', 'actions']);

        return $dt->toJson();
    }

    // =====================================================================
    // 3. Reminder Minum Obat (resep diserahkan, H+1)
    // =====================================================================

    public function medication(Request $request)
    {
        $this->authorizeAbility('crm_medication');

        $config = CrmTemplateService::config();

        return view('crm::admin.medication', array_merge($this->filterViewData($request), [
            'title'     => __('crm.medication_title'),
            'routeName' => 'admin.crm.medication',
            'interval'  => CrmTemplateService::interval($config, 'medication'),
        ]));
    }

    public function medicationData(Request $request)
    {
        $this->authorizeAbility('crm_medication');

        $config = CrmTemplateService::config();
        $interval = CrmTemplateService::interval($config, 'medication');
        $target = now()->subDays($interval)->toDateString();

        return $this->resepReminderData($request, $config, 'medication', $target);
    }

    // =====================================================================
    // 4. Reminder Obat Habis (resep diserahkan, H-30 sebelum obat habis)
    // =====================================================================

    public function medicationOut(Request $request)
    {
        $this->authorizeAbility('crm_medication_out');

        $config = CrmTemplateService::config();

        return view('crm::admin.medication_out', array_merge($this->filterViewData($request), [
            'title'     => __('crm.medication_out_title'),
            'routeName' => 'admin.crm.medication_out',
            'interval'  => CrmTemplateService::interval($config, 'medication_out'),
        ]));
    }

    public function medicationOutData(Request $request)
    {
        $this->authorizeAbility('crm_medication_out');

        $config = CrmTemplateService::config();
        $interval = CrmTemplateService::interval($config, 'medication_out');
        $target = now()->subDays($interval)->toDateString();

        return $this->resepReminderData($request, $config, 'medication_out', $target);
    }

    /**
     * Query bersama Reminder Minum Obat & Reminder Obat Habis: resep berstatus
     * "diserahkan" (dispensed) dengan tanggal penyerahan = $target.
     */
    protected function resepReminderData(Request $request, array $config, string $type, string $target)
    {
        $filters = $this->resolveFilters($request);

        $query = PatientResep::query()
            ->with(['pelanggan', 'appointment.patient', 'appointment.branch', 'details.brand'])
            ->where('status', self::RESEP_STATUS_DISPENSED)
            ->whereDate('dispensing_date', $target)
            ->when($filters['mitra_uuid'], fn ($q, $uuid) => $q->whereHas('appointment', fn ($qq) => $qq->where('mitra_uuid', $uuid)))
            ->when($filters['cabang_id'], fn ($q, $id) => $q->whereHas('appointment', fn ($qq) => $qq->where('branch_id', $id)));

        $query = $this->applyDefaultOrder($query, ['dispensing_date' => 'desc']);

        $dt = DataTables::eloquent($query)->addIndexColumn();

        // Ambil pasien dari relasi pelanggan atau pasien pada janji temu.
        $patientOf = fn ($row) => $row->pelanggan ?: optional($row->appointment)->patient;

        $dt->addColumn('patient_number', fn ($row) => optional($patientOf($row))->patient_number ?: '-');
        $dt->addColumn('patient_name', fn ($row) => optional($patientOf($row))->name ?: '-');
        $dt->addColumn('patient_phone', fn ($row) => optional($patientOf($row))->phone ?: '-');
        $dt->editColumn('dispensing_date', fn ($row) => optional($row->dispensing_date)->format('d/m/Y') ?: '-');
        $dt->addColumn('branch', fn ($row) => optional(optional($row->appointment)->branch)->name ?: '-');
        $dt->addColumn('medicine', fn ($row) => $row->details
            ->map(fn ($detail) => optional($detail->brand)->name)
            ->filter()
            ->implode(', ') ?: '-');
        $dt->addColumn('message', function ($row) use ($config, $type, $patientOf) {
            return e(CrmTemplateService::message($config, $type, [
                'nama' => optional($patientOf($row))->name,
            ]));
        });
        $dt->addColumn('actions', function ($row) use ($config, $type, $patientOf) {
            $message = CrmTemplateService::message($config, $type, [
                'nama' => optional($patientOf($row))->name,
            ]);

            return $this->waAction(optional($patientOf($row))->phone, $message);
        });

        $dt->filterColumn('patient_name', fn ($q, $kw) => $q->whereHas('pelanggan', fn ($qq) => $qq->where('name', 'like', "%{$kw}%")));
        $dt->filterColumn('patient_phone', fn ($q, $kw) => $q->whereHas('pelanggan', fn ($qq) => $qq->where('phone', 'like', "%{$kw}%")));

        $dt->rawColumns(['message', 'actions']);

        return $dt->toJson();
    }

    // =====================================================================
    // Template & Interval (3 bahasa)
    // =====================================================================

    public function template()
    {
        $this->authorizeAbility('crm_template');

        return view('crm::admin.template', [
            'title'     => __('crm.template_title'),
            'routeName' => 'admin.crm.template',
            'config'    => CrmTemplateService::config(),
            'locales'   => CrmTemplateService::LOCALES,
            'canUpdate' => $this->can('crm_template', 'update'),
        ]);
    }

    public function templateUpdate(Request $request)
    {
        $this->authorizeAbility('crm_template', 'update');

        $rules = [];
        foreach (CrmTemplateService::TYPES as $type) {
            foreach (CrmTemplateService::LOCALES as $locale) {
                $rules["{$type}_template_{$locale}"] = ['nullable', 'string', 'max:2000'];
            }
            $rules["{$type}_interval"] = ['required', 'integer', 'min:0', 'max:365'];
        }

        $data = $request->validate($rules);

        CrmTemplateService::save($data);

        return redirect()->route('admin.crm.template.index')
            ->with('success', __('messages.updated'));
    }

    // =====================================================================
    // Helper
    // =====================================================================

    /** Mitra aktif (binding `active_mitra`) atau mitra milik user yang login. */
    protected function currentMitra(): ?Mitra
    {
        if (app()->bound('active_mitra')) {
            return app('active_mitra');
        }

        $user = auth()->user();

        return $user?->mitra_id ? Mitra::find($user->mitra_id) : null;
    }

    /** Filter terpilih dari querystring (mitra mengikuti mitra aktif bila ada). */
    protected function resolveFilters(Request $request): array
    {
        $activeMitra = $this->currentMitra();

        return [
            'mitra_uuid' => $activeMitra?->uuid ?: $request->input('mitra_uuid'),
            'cabang_id'  => $request->input('cabang_id'),
            'month'      => $request->input('month'),
        ];
    }

    /** Data filter untuk view index (mitra, cabang, bulan). */
    protected function filterViewData(Request $request): array
    {
        $filters = $this->resolveFilters($request);

        return [
            'filters'      => $filters,
            'filterMitras' => $this->filterMitras(),
            'filterCabangs' => $this->filterCabangs($filters['mitra_uuid']),
        ];
    }

    protected function filterMitras(): Collection
    {
        $active = $this->currentMitra();

        return $active ? collect([$active]) : Mitra::orderBy('name')->get();
    }

    protected function filterCabangs(?string $mitraUuid): Collection
    {
        return Cabang::query()
            ->when($mitraUuid, fn ($q, $uuid) => $q->where('mitra_uuid', $uuid))
            ->orderBy('name')
            ->get();
    }

    /**
     * Terapkan urutan bawaan pada query DataTables. Urutan hanya di-set bila
     * pengguna belum memilih urutan kolom (belum klik header).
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

    protected function formatDate($value): string
    {
        return $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '-';
    }

    /**
     * Tombol WhatsApp untuk mengirim pesan pengingat ke nomor pasien. Nomor
     * dinormalisasi (0xxx → 62xxx). Bila nomor kosong, tampilkan "-".
     */
    protected function waAction(?string $phone, string $message): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '<span class="text-slate-400">-</span>';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $url = 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);

        return '<a href="' . e($url) . '" target="_blank" rel="noopener" class="btn btn-sm btn-secondary whitespace-nowrap">'
            . '<i data-lucide="send"></i> ' . e(__('crm.send_whatsapp')) . '</a>';
    }
}
