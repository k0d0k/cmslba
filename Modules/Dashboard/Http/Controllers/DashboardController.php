<?php

namespace Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\TenantService;
use Modules\Appointments\Models\Appointment;
use Modules\Appointments\Models\AppointmentServiceType;
use Modules\Cabang\Models\Cabang;
use Modules\Menu\Models\Menu;
use Modules\Mitra\Models\Mitra;
use Modules\Sina\Models\AiUsageRecord;
use Modules\Sina\Models\AiWallet;
use Modules\Setting\Models\Setting;
use Modules\User\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    /** Jumlah bulan yang ditampilkan pada grafik tren (12 bulan terakhir). */
    protected const TREND_MONTHS = 12;

    public function index(TenantService $tenant)
    {
        $user = auth()->user();
        $isPrincipal = $user?->isPrincipal() ?? false;
        $activeMitra = app()->bound('active_mitra') ? app('active_mitra') : null;

        $tenantStats = ['cabang' => 0, 'pelanggan' => 0];

        if ($activeMitra) {
            try {
                $tenantStats['cabang'] = DB::connection('tenant')->table('cabangs')->count();
                $tenantStats['pelanggan'] = DB::connection('tenant')->table('pelanggans')->count();
            } catch (\Throwable $e) {
                // database mitra belum siap
            }
        }

        if ($isPrincipal) {
            // Pusat: seluruh data platform.
            $cards = [
                ['label' => __('dashboard.card_users'),  'value' => User::count(),  'color' => '#465fff'],
                ['label' => __('dashboard.card_roles'),  'value' => Role::count(),  'color' => '#10b981'],
                ['label' => __('dashboard.card_menus'),  'value' => Menu::count(),  'color' => '#f59e0b'],
                ['label' => __('dashboard.card_mitras'), 'value' => Mitra::count(), 'color' => '#f43f5e'],
            ];
        } else {
            // Mitra: hanya data mitra sendiri.
            $mitraId = $activeMitra?->id ?? $user?->mitra_id;
            $cards = [
                ['label' => __('dashboard.card_users'),     'value' => $mitraId ? User::where('mitra_id', $mitraId)->count() : 0, 'color' => '#465fff'],
                ['label' => __('dashboard.card_branch'),    'value' => $tenantStats['cabang'],    'color' => '#10b981'],
                ['label' => __('dashboard.card_customer'),  'value' => $tenantStats['pelanggan'], 'color' => '#f59e0b'],
                ['label' => __('dashboard.card_brand'),     'value' => $activeMitra ? $activeMitra->brands()->count() : 0, 'color' => '#f43f5e'],
            ];
        }

        // Infografik laporan (12 bulan terakhir).
        $months = $this->monthBuckets(self::TREND_MONTHS);
        $appointmentStats = $this->appointmentStats($activeMitra, $months);
        $sinaStats = $this->sinaStats($activeMitra, $months);
        $userStats = $this->userStats($activeMitra, $isPrincipal);

        // Nama sapaan "Selamat datang" — dapat diatur pada admin/setting-aplikasi.
        $welcomeName = $user?->name;
        try {
            $welcomeName = Setting::get('owner_name', null, 'app') ?: $welcomeName;
        } catch (\Throwable $e) {
            // tabel setting belum siap
        }

        return view('dashboard::dashboard', compact(
            'cards',
            'tenantStats',
            'activeMitra',
            'isPrincipal',
            'months',
            'appointmentStats',
            'sinaStats',
            'userStats',
            'welcomeName',
        ));
    }

    /**
     * Label bulan berurutan (kunci `Y-m` => label) untuk `$count` bulan terakhir,
     * diakhiri bulan berjalan. Dipakai sebagai kerangka grafik tren.
     *
     * @return array<string, string>
     */
    protected function monthBuckets(int $count): array
    {
        $buckets = [];
        $cursor = now()->startOfMonth()->subMonths($count - 1);

        for ($i = 0; $i < $count; $i++) {
            $buckets[$cursor->format('Y-m')] = $cursor->format('M Y');
            $cursor->addMonth();
        }

        return $buckets;
    }

    /**
     * Statistik janji temu mitra aktif (database mitra) pada rentang tren:
     * jumlah per bulan, per jenis layanan, dan per cabang.
     *
     * @param  array<string, string>  $months
     * @return array{available:bool, monthly:array<string,int>, byService:array<string,int>, byBranch:array<string,int>, total:int}
     */
    protected function appointmentStats(?Mitra $mitra, array $months): array
    {
        $result = [
            'available' => false,
            'monthly'   => array_fill_keys(array_keys($months), 0),
            'byService' => [],
            'byBranch'  => [],
            'total'     => 0,
        ];

        if (! $mitra) {
            return $result;
        }

        try {
            $start = now()->startOfMonth()->subMonths(count($months) - 1)->startOfDay();
            $end = now()->endOfMonth()->endOfDay();

            $rows = Appointment::query()
                ->whereBetween('starts_at', [$start, $end])
                ->get(['starts_at', 'service_type_id', 'branch_id']);

            $serviceNames = AppointmentServiceType::query()->pluck('name', 'id');
            $branchNames = Cabang::query()->pluck('name', 'id');

            $monthly = array_fill_keys(array_keys($months), 0);
            $byService = [];
            $byBranch = [];

            foreach ($rows as $row) {
                if ($row->starts_at) {
                    $key = $row->starts_at->format('Y-m');
                    if (array_key_exists($key, $monthly)) {
                        $monthly[$key]++;
                    }
                }

                $service = $row->service_type_id
                    ? ($serviceNames[$row->service_type_id] ?? __('dashboard.chart_others'))
                    : __('dashboard.chart_others');
                $byService[$service] = ($byService[$service] ?? 0) + 1;

                $branchId = $row->branch_id !== null ? (string) $row->branch_id : '';
                $branch = $branchId !== ''
                    ? ($branchNames[$branchId] ?? $branchId)
                    : __('dashboard.chart_no_branch');
                $byBranch[$branch] = ($byBranch[$branch] ?? 0) + 1;
            }

            arsort($byService);
            arsort($byBranch);

            $result['available'] = true;
            $result['monthly'] = $monthly;
            $result['byService'] = $byService;
            $result['byBranch'] = $byBranch;
            $result['total'] = $rows->count();
        } catch (\Throwable $e) {
            // database mitra belum siap / tabel belum dimigrasi
        }

        return $result;
    }

    /**
     * Konsumsi kredit SINA AI mitra aktif (database pusat): saldo, total
     * terpakai, top-up, dan pemakaian kredit per bulan.
     *
     * @param  array<string, string>  $months
     * @return array{available:bool, monthly:array<string,int>, used:int, balance:int, granted:int, toppedUp:int, chats:int}
     */
    protected function sinaStats(?Mitra $mitra, array $months): array
    {
        $result = [
            'available' => false,
            'monthly'   => array_fill_keys(array_keys($months), 0),
            'used'      => 0,
            'balance'   => 0,
            'granted'   => 0,
            'toppedUp'  => 0,
            'chats'     => 0,
        ];

        if (! $mitra) {
            return $result;
        }

        try {
            $wallet = AiWallet::query()->where('mitra_id', $mitra->id)->first();
            if ($wallet) {
                $result['balance'] = (int) $wallet->balance_credits;
                $result['granted'] = (int) $wallet->granted_credits;
                $result['toppedUp'] = (int) $wallet->topped_up_credits;
                $result['used'] = (int) $wallet->used_credits;
            }

            $start = now()->startOfMonth()->subMonths(count($months) - 1)->startOfDay();

            $records = AiUsageRecord::query()
                ->where('mitra_id', $mitra->id)
                ->where('recorded_at', '>=', $start)
                ->get(['recorded_at', 'unit_price_credits', 'credit_units']);

            $monthly = array_fill_keys(array_keys($months), 0);
            foreach ($records as $record) {
                if (! $record->recorded_at) {
                    continue;
                }
                $key = $record->recorded_at->format('Y-m');
                if (array_key_exists($key, $monthly)) {
                    $monthly[$key] += (int) $record->unit_price_credits * (int) $record->credit_units;
                }
            }

            $result['available'] = true;
            $result['monthly'] = $monthly;
            $result['chats'] = $records->count();
        } catch (\Throwable $e) {
            // database pusat belum siap
        }

        return $result;
    }

    /**
     * Jumlah user per mitra (database pusat) dan per cabang mitra aktif.
     *
     * @return array{byMitra:array<string,int>, byBranch:array<string,int>, total:int}
     */
    protected function userStats(?Mitra $mitra, bool $isPrincipal): array
    {
        $result = ['byMitra' => [], 'byBranch' => [], 'total' => 0];

        try {
            $query = User::query();
            if (! $isPrincipal && $mitra) {
                $query->where('mitra_id', $mitra->id);
            }

            $mitraRows = $query
                ->selectRaw('mitra_id, COUNT(*) as total')
                ->groupBy('mitra_id')
                ->get();

            $mitraNames = Mitra::query()->pluck('name', 'id');
            $byMitra = [];
            $totalUsers = 0;
            foreach ($mitraRows as $row) {
                $key = (string) $row->mitra_id;
                $byMitra[$key !== ''
                    ? ($mitraNames[$key] ?? __('common.mitra') . ' #' . $key)
                    : __('dashboard.chart_no_mitra')] = (int) $row->total;
                $totalUsers += (int) $row->total;
            }
            arsort($byMitra);

            $result['byMitra'] = $byMitra;
            $result['total'] = $totalUsers;

            if ($mitra) {
                $branchRows = User::query()
                    ->where('mitra_id', $mitra->id)
                    ->selectRaw('cabang_id, COUNT(*) as total')
                    ->groupBy('cabang_id')
                    ->get();

                $branchNames = Cabang::query()->pluck('name', 'id');
                $byBranch = [];
                foreach ($branchRows as $row) {
                    $key = (string) $row->cabang_id;
                    $byBranch[$key !== ''
                        ? ($branchNames[$key] ?? __('common.branch') . ' #' . $key)
                        : __('dashboard.chart_no_branch')] = (int) $row->total;
                }
                arsort($byBranch);

                $result['byBranch'] = $byBranch;
            }
        } catch (\Throwable $e) {
            // tabel user / cabang belum siap
        }

        return $result;
    }
}
