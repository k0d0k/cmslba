<?php

namespace Modules\Sina\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Appointments\Models\Appointment;
use Modules\Cabang\Models\Cabang;
use Modules\Lba\Models\LbaExamination;
use Modules\Lba\Models\LbaExaminationAi;
use Modules\Menu\Models\Menu;
use Modules\Menu\Services\MenuService;
use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Setting\Models\Setting;
use Modules\Sina\Models\AiProviderConfig;
use Modules\Sina\Models\AiTopup;
use Modules\Sina\Models\AiUsageRecord;
use Modules\Sina\Models\AiWallet;
use Modules\Sina\Services\SinaAccountService;
use Modules\Sina\Services\SinaChatService;
use Modules\Sina\Services\SinaCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Integrasi SINA AI (Data Master).
 *
 * Halaman bertab:
 *  - EndPoin Penyedia SINA : konfigurasi penyedia AI per mitra.
 *  - Token & Harga         : harga token per kredit (global, dipakai sebagai
 *                            dasar perhitungan top-up).
 *  - Saldo Kredit SINA AI  : saldo kredit + riwayat pemakaian per mitra.
 *  - Tambah Kredit         : top-up kredit per mitra beserta riwayatnya.
 */
class SinaController extends Controller
{
    /** Kolom yang disembunyikan default pada tabel index (isi sesuai kebutuhan modul). */
    protected array $hiddenColumns = [];
    public function __construct(
        protected SinaCreditService $credits,
        protected SinaChatService $chat,
        protected SinaAccountService $accounts,
    ) {
    }

    /** Cek hak akses aksi berdasarkan menu `sina_ai` di database pusat. */
    protected function can(string $ability): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('admin_principal')) {
            return true;
        }
        $menu = Menu::where('key', 'sina_ai')->first();

        return $menu ? app(MenuService::class)->userCan($user, $menu, $ability) : false;
    }

    protected function authorizeAbility(string $ability): void
    {
        abort_unless($this->can($ability), 403, __('messages.forbidden'));
    }

    /**
     * Daftarkan/ambil akun SINA untuk user yang sedang login (auto-register via
     * email). Mengembalikan akun bila berhasil, atau null bila tidak (pemanggil
     * akan memakai API key pada konfigurasi sebagai fallback).
     */
    protected function ensureSinaAccount(?Mitra $mitra): ?\Modules\Sina\Models\SinaAccount
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        try {
            return $this->accounts->ensure($user, $mitra);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Token sesi akun SINA milik user aktif (dipakai sebagai Bearer ke SINA). */
    protected function sinaBearer(?Mitra $mitra): ?string
    {
        return $this->ensureSinaAccount($mitra)?->token;
    }

    /**
     * Mitra yang sedang dikelola pada halaman ini.
     * Principal bebas memilih mitra lewat query `mitra` (berisi slug) atau
     * input `mitra_id`, sedangkan user mitra selalu terkunci pada mitranya.
     */
    protected function resolveMitra(Request $request): ?Mitra
    {
        $user = auth()->user();

        if ($user && ! $user->isPrincipal()) {
            return Mitra::find($user->mitra_id)
                ?? (app()->bound('active_mitra') ? app('active_mitra') : null);
        }

        $slug = $request->query('mitra');
        if ($slug && $mitra = Mitra::where('slug', $slug)->first()) {
            return $mitra;
        }

        $id = $request->input('mitra_id');
        if ($id && $mitra = Mitra::find($id)) {
            return $mitra;
        }

        return app()->bound('active_mitra')
            ? app('active_mitra')
            : Mitra::orderBy('id')->first();
    }

    /** Setelan harga/tagihan kredit SINA (global). */
    protected function pricing(): array
    {
        return [
            'billing_enabled'  => (bool) Setting::get('sina_credit_billing_enabled', true, 'sina'),
            'credit_per_chat'  => (int) Setting::get('sina_credit_per_chat', 1, 'sina'),
            'credit_per_1000'  => (int) Setting::get('sina_credit_per_1000_tokens', 1, 'sina'),
            'unit'             => (string) Setting::get('sina_unit', 'sina_credit', 'sina'),
        ];
    }

    public function index(Request $request)
    {
        $this->authorizeAbility('view');

        $user = auth()->user();
        $isPrincipal = $user->isPrincipal();
        $mitra = $this->resolveMitra($request);
        $wallet = $mitra ? $this->credits->walletFor($mitra) : null;
        $config = $mitra
            ? AiProviderConfig::where('mitra_id', $mitra->id)->orderByDesc('is_default')->first()
            : null;

        return view('sina::sina.index', [
            'mitra'          => $mitra,
            'mitras'         => $isPrincipal ? Mitra::orderBy('name')->get() : collect(),
            'isPrincipal'    => $isPrincipal,
            'wallet'         => $wallet,
            'config'         => $config,
            'pricing'        => $this->pricing(),
            'canUpdate'      => $this->can('update'),
            'canManagePrice' => $isPrincipal && $this->can('update'),
            'providers'      => $this->providerOptions(),
            'sinaConfig'     => $mitra ? $this->chat->configFor($mitra) : null,
            'hiddenColumns'  => $this->hiddenColumns,
        ]);
    }

    /**
     * Hak akses laporan Token SINA AI. Memakai menu `sina_token_report`
     * (grup Laporan Klinik); bila belum ada, jatuh ke menu `sina_ai`.
     */
    protected function authorizeReport(): void
    {
        $user = auth()->user();

        if (! $user) {
            abort(403, __('messages.forbidden'));
        }
        if ($user->hasRole('admin_principal')) {
            return;
        }

        $menu = Menu::where('key', 'sina_token_report')->first()
            ?? Menu::where('key', 'sina_ai')->first();

        abort_unless($menu && app(MenuService::class)->userCan($user, $menu, 'view'), 403, __('messages.forbidden'));
    }

    /** Cabang yang sedang aktif (topbar) atau cabang bawaan user yang login. */
    protected function currentCabang(): ?Cabang
    {
        if ($id = session('active_cabang_id')) {
            if ($cabang = Cabang::find($id)) {
                return $cabang;
            }
        }

        $user = auth()->user();
        if ($user && ! $user->isPrincipal() && $user->cabang_id) {
            if ($cabang = Cabang::find($user->cabang_id)) {
                return $cabang;
            }
        }

        return Cabang::query()->orderBy('name')->first();
    }

    /**
     * Laporan Token SINA AI bergaya buku kas: saldo awal (kredit sebelum
     * tanggal periode), mutasi top-up (masuk) & pemakaian (keluar) selama
     * periode, dan sisa saldo akhir. Kredit SINA dicatat per mitra, sehingga
     * top-up & saldo awal bersifat per mitra; filter cabang membatasi baris
     * pemakaian (pemakaian dicatat per cabang pasien terkait).
     *
     * Baris pemakaian menampilkan nomor & nama pasien pada kolom Referensi,
     * serta nomor urut janji temu (lewat pemeriksaan LBA terkait) bila ada.
     */
    public function report(Request $request)
    {
        $this->authorizeReport();

        $request->validate([
            'mitra_uuid' => ['nullable', 'string'],
            'cabang_id'  => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date'   => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = auth()->user();
        $isPrincipal = $user->isPrincipal();

        $activeMitra = app()->bound('active_mitra')
            ? app('active_mitra')
            : ($user->mitra_id ? Mitra::find($user->mitra_id) : null);

        if (! $isPrincipal && $activeMitra) {
            $selectedMitra = $activeMitra;
        } else {
            $uuid = $request->input('mitra_uuid');
            $selectedMitra = ($uuid ? Mitra::where('uuid', $uuid)->first() : null) ?: $activeMitra;
        }

        $startDate = $request->input('start_date') ?: now()->startOfMonth()->toDateString();
        $endDate = $request->input('end_date') ?: now()->toDateString();
        $rangeStart = \Illuminate\Support\Carbon::parse($startDate)->startOfDay();
        $rangeEnd = \Illuminate\Support\Carbon::parse($endDate)->endOfDay();

        $cabangs = Cabang::query()
            ->when($selectedMitra, fn ($q) => $q->where('mitra_uuid', $selectedMitra->uuid))
            ->orderBy('name')
            ->get();

        $selectedCabang = $request->input('cabang_id')
            ? $cabangs->firstWhere('id', (int) $request->input('cabang_id'))
            : $this->currentCabang();

        // Peta id → nama cabang, dipakai menampilkan nama cabang tiap mutasi.
        $cabangNames = $cabangs->pluck('name', 'id');

        $wallet = $selectedMitra
            ? AiWallet::where('mitra_id', $selectedMitra->id)->first()
            : null;

        // Kredit yang masuk sebelum periode (grant paket + top-up) dikurangi
        // pemakaian sebelum periode = saldo awal.
        $grantedBefore = ($wallet && $wallet->last_granted_at && $wallet->last_granted_at->lt($rangeStart))
            ? (int) $wallet->granted_credits
            : 0;

        $topupBefore = $selectedMitra
            ? (int) AiTopup::where('mitra_id', $selectedMitra->id)
                ->where('created_at', '<', $rangeStart)->sum('credits')
            : 0;

        $usageBefore = $selectedMitra
            ? (int) AiUsageRecord::where('mitra_id', $selectedMitra->id)
                ->where('recorded_at', '<', $rangeStart)
                ->sum(DB::raw('unit_price_credits * credit_units'))
            : 0;

        $opening = $grantedBefore + $topupBefore - $usageBefore;

        // Mutasi selama periode.
        $entries = collect();

        if ($wallet && $wallet->last_granted_at && $wallet->last_granted_at->between($rangeStart, $rangeEnd)) {
            $entries->push([
                'date' => $wallet->last_granted_at,
                'desc' => __('sina.report_grant'),
                'ref'  => __('sina.report_grant_ref'),
                'in'   => (int) $wallet->granted_credits,
                'out'  => 0,
            ]);
        }

        if ($selectedMitra) {
            foreach (AiTopup::where('mitra_id', $selectedMitra->id)
                ->whereBetween('created_at', [$rangeStart, $rangeEnd])
                ->orderBy('created_at')->get() as $topup) {
                $entries->push([
                    'date' => $topup->created_at,
                    'desc' => __('sina.report_topup'),
                    'ref'  => $topup->note ?: __('sina.report_topup_ref'),
                    'in'   => (int) $topup->credits,
                    'out'  => 0,
                ]);
            }

            $usageRecords = AiUsageRecord::where('mitra_id', $selectedMitra->id)
                ->when($request->input('cabang_id'), fn ($q, $id) => $q->where('cabang_id', $id))
                ->whereBetween('recorded_at', [$rangeStart, $rangeEnd])
                ->orderBy('recorded_at')->get();

            // Peta pasien (nomor & nama) dan nomor urut janji temu lewat rantai
            // lba_examinations_ai → lba_examinations → appointments (koneksi tenant).
            [$patients, $noUrut] = $this->usageContext($usageRecords);

            foreach ($usageRecords as $usage) {
                $patient = $usage->patient_id ? $patients->get($usage->patient_id) : null;

                $entries->push([
                    'date'    => $usage->recorded_at,
                    'desc'    => __('sina.report_usage'),
                    'ref'     => $this->patientReference($patient)
                        ?: ($usage->model_name ?: ($usage->pricing_rule_ref ?: '-')),
                    'cabang'  => $usage->cabang_id ? $cabangNames->get($usage->cabang_id) : null,
                    'no_urut' => $usage->examination_id ? $noUrut->get($usage->examination_id) : null,
                    'in'      => 0,
                    'out'     => (int) $usage->unit_price_credits * (int) $usage->credit_units,
                ]);
            }
        }

        $running = $opening;
        $rows = $entries->sortBy(fn ($e) => $e['date']->timestamp)->values()->map(function ($e) use (&$running) {
            $running += $e['in'] - $e['out'];
            $e['balance'] = $running;

            return $e;
        });

        $totalIn = (int) $rows->sum('in');
        $totalOut = (int) $rows->sum('out');
        $closing = $opening + $totalIn - $totalOut;

        return view('sina::sina.report', [
            'title'         => __('sina.report_title'),
            'filters'       => [
                'mitra_uuid' => $selectedMitra?->uuid,
                'cabang_id'  => $selectedCabang?->id,
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ],
            'filterMitras'   => $activeMitra ? collect([$activeMitra]) : Mitra::orderBy('name')->get(),
            'filterCabangs'  => $cabangs,
            'selectedMitra'  => $selectedMitra,
            'selectedCabang' => $selectedCabang,
            'rangeStart'     => $rangeStart,
            'rangeEnd'       => $rangeEnd,
            'opening'        => $opening,
            'rows'           => $rows,
            'totalIn'        => $totalIn,
            'totalOut'       => $totalOut,
            'closing'        => $closing,
            'unit'           => $this->pricing()['unit'],
        ]);
    }

    /**
     * Ambil data pasien (nomor & nama) serta nomor urut janji temu untuk daftar
     * pemakaian kredit.
     *
     * Nomor urut ditelusuri lewat rantai: ai_usage_records.examination_id →
     * lba_examinations_ai.examination_id → lba_examinations.appointment_id →
     * appointments.no_urut. Semua tabel tenant bersifat per mitra (koneksi
     * tenant mitra aktif), sejalan dengan penyaringan ai_usage_records.mitra_id.
     *
     * @param  \Illuminate\Support\Collection<int, AiUsageRecord>  $usageRecords
     * @return array{0:\Illuminate\Support\Collection<string, Pelanggan>, 1:\Illuminate\Support\Collection<string, ?string>}
     */
    protected function usageContext($usageRecords): array
    {
        $patientIds = $usageRecords->pluck('patient_id')->filter()->unique()->values();

        $patients = $patientIds->isEmpty()
            ? collect()
            : Pelanggan::whereIn('id', $patientIds)->get()->keyBy('id');

        $noUrut = collect();
        $examinationIds = $usageRecords->pluck('examination_id')->filter()->unique()->values();

        if ($examinationIds->isNotEmpty()) {
            // Hanya pemeriksaan yang punya hasil Analisis AI (lba_examinations_ai).
            $aiExaminationIds = LbaExaminationAi::whereIn('examination_id', $examinationIds)
                ->pluck('examination_id')->unique()->values();

            // lba_examinations.appointment_id → appointments.no_urut.
            $appointmentByExamination = LbaExamination::whereIn('id', $aiExaminationIds)
                ->pluck('appointment_id', 'id');

            $noUrutByAppointment = Appointment::whereIn('id', $appointmentByExamination->filter()->unique()->values())
                ->pluck('no_urut', 'id');

            foreach ($appointmentByExamination as $examinationId => $appointmentId) {
                $noUrut->put($examinationId, $appointmentId ? $noUrutByAppointment->get($appointmentId) : null);
            }
        }

        return [$patients, $noUrut];
    }

    /** Teks referensi pasien: "nomor · nama" (nama saja bila tanpa nomor). */
    protected function patientReference(?Pelanggan $patient): ?string
    {
        if (! $patient) {
            return null;
        }

        $number = trim((string) $patient->patient_number);

        return $number !== '' ? $number . ' · ' . $patient->name : $patient->name;
    }

    /**
     * Workspace Chat SINA per pasien (dibuka dari tombol "Chat SINA" pada menu
     * Pemeriksaan LBA). Menampilkan profil pasien dan panel percakapan.
     */
    public function chat(Request $request)
    {
        $this->authorizeAbility('view');

        $patientId = $request->query('patient_id');
        $patient = $patientId ? \Modules\Pelanggan\Models\Pelanggan::find($patientId) : null;
        $mitra = $this->resolveMitra($request);

        return view('sina::chat', [
            'patient'     => $patient,
            'mitra'       => $mitra,
            'sinaConfig'  => $mitra ? $this->chat->configFor($mitra) : null,
            'sinaAccount' => $this->ensureSinaAccount($mitra),
            'history'     => AiUsageRecord::conversationHistory($mitra?->id, $patient?->id),
        ]);
    }

    /** Pesan terakhir dari pengguna pada array messages (disimpan sebagai prompt). */
    protected function lastUserMessage(array $messages): ?string
    {
        foreach (array_reverse($messages) as $message) {
            if (($message['role'] ?? null) === 'user') {
                return (string) ($message['content'] ?? '');
            }
        }

        return null;
    }

    /** Daftar model SINA yang tersedia (dari Open WebUI /api/models). */
    public function models(Request $request)
    {
        $this->authorizeAbility('view');
        $mitra = $this->resolveMitra($request);

        $models = $this->chat->models($mitra, $this->sinaBearer($mitra));

        return response()->json([
            'models'   => $models,
            'default'  => $mitra ? $this->chat->configFor($mitra)['model'] : config('lbacloud.sina.model'),
        ]);
    }

    /** Kirim percakapan ke SINA (non-stream) dan kembalikan balasan lengkap. */
    public function send(Request $request)
    {
        $this->authorizeAbility('view');

        $mitra = $this->resolveMitra($request);
        abort_unless($mitra, 404, __('sina.no_mitra'));

        $data = $request->validate([
            'model'            => ['nullable', 'string', 'max:255'],
            'patient_id'       => ['nullable', 'string', 'max:26'],
            'messages'         => ['required', 'array', 'min:1'],
            'messages.*.role'  => ['required', 'in:system,user,assistant'],
            'messages.*.content' => ['required', 'string'],
        ]);

        if ($blocked = $this->creditGuard($mitra)) {
            return response()->json($blocked, 422);
        }

        $result = $this->chat->chat($mitra, $data['messages'], $data['model'] ?? null, $this->sinaBearer($mitra));

        if (! $result['ok']) {
            return response()->json([
                'ok'    => false,
                'error' => $result['error'] ?: __('sina.chat_upstream_error'),
            ], $result['status'] >= 400 ? min(502, $result['status']) : 502);
        }

        $billing = $this->bill(
            $mitra,
            $result['usage'],
            $result['model'],
            $data['patient_id'] ?? null,
            $this->lastUserMessage($data['messages']),
            $result['content'],
        );

        return response()->json([
            'ok'      => true,
            'content' => $result['content'],
            'usage'   => $result['usage'],
            'model'   => $result['model'],
            'billing' => $billing,
        ]);
    }

    /**
     * Proxy streaming SSE dari SINA ke browser.
     *
     * Meneruskan potongan jawaban sebagai event `{"delta": "..."}` dan, pada
     * akhir, mengirim `{"done": true, "usage": {...}, "billing": {...}}`.
     */
    public function stream(Request $request)
    {
        $this->authorizeAbility('view');

        $mitra = $this->resolveMitra($request);
        abort_unless($mitra, 404, __('sina.no_mitra'));

        $data = $request->validate([
            'model'            => ['nullable', 'string', 'max:255'],
            'patient_id'       => ['nullable', 'string', 'max:26'],
            'messages'         => ['required', 'array', 'min:1'],
            'messages.*.role'  => ['required', 'in:system,user,assistant'],
            'messages.*.content' => ['required', 'string'],
        ]);

        $guard = $this->creditGuard($mitra);
        $bearer = $this->sinaBearer($mitra);

        return response()->stream(function () use ($mitra, $data, $guard, $bearer) {
            $emit = function (array $payload): void {
                echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            };

            // Batalkan bila saldo kredit tidak mencukupi.
            if ($guard) {
                $emit(['done' => true, 'error' => $guard['error'], 'billing' => null]);
                return;
            }

            $upstream = $this->chat->streamRequest($mitra, $data['messages'], $data['model'] ?? null, $bearer);
            if (! $upstream) {
                $emit(['done' => true, 'error' => __('sina.chat_upstream_error')]);
                return;
            }

            if ($upstream->getStatusCode() >= 400) {
                $emit(['done' => true, 'error' => __('sina.chat_upstream_error')]);
                return;
            }

            $body = $upstream->getBody();
            $buffer = '';
            $usage = null;
            $answer = '';
            $model = $data['model'] ?? null;

            while (! $body->eof()) {
                $chunk = $body->read(2048);
                if ($chunk === '') {
                    usleep(2000);
                    continue;
                }
                $buffer .= $chunk;

                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $pos));
                    $buffer = substr($buffer, $pos + 1);

                    if ($line === '' || ! str_starts_with($line, 'data:')) {
                        continue;
                    }
                    $payload = trim(substr($line, 5));
                    if ($payload === '' || $payload === '[DONE]') {
                        continue;
                    }
                    $json = json_decode($payload, true);
                    if (! is_array($json)) {
                        continue;
                    }
                    $delta = $json['choices'][0]['delta']['content']
                        ?? ($json['choices'][0]['message']['content'] ?? '');
                    if (is_string($delta) && $delta !== '') {
                        $answer .= $delta;
                        $emit(['delta' => $delta]);
                    }
                    if (! empty($json['usage'])) {
                        $usage = $json['usage'];
                    }
                    if (! empty($json['model'])) {
                        $model = $json['model'];
                    }
                }
            }

            $emit([
                'done'    => true,
                'usage'   => $usage,
                'model'   => $model,
                'billing' => $this->bill(
                    $mitra,
                    $usage,
                    $model,
                    $data['patient_id'] ?? null,
                    $this->lastUserMessage($data['messages']),
                    $answer,
                ),
            ]);
        }, 200, [
            'Content-Type'    => 'text/event-stream',
            'Cache-Control'   => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
            'Connection'      => 'keep-alive',
        ]);
    }

    /**
     * Pastikan mitra punya saldo kredit sebelum memanggil SINA. Mengembalikan
     * array error bila saldo habis, atau null bila boleh lanjut.
     */
    protected function creditGuard(Mitra $mitra): ?array
    {
        $pricing = $this->pricing();
        if (! $pricing['billing_enabled']) {
            return null;
        }

        $wallet = $this->credits->walletFor($mitra);
        if ($wallet->balance_credits <= 0) {
            return ['ok' => false, 'error' => __('sina.insufficient_credits')];
        }

        return null;
    }

    /**
     * Tagih kredit atas satu balasan SINA yang selesai.
     *
     * Perhitungan: bila token usage tersedia dipakai tarif per 1.000 token
     * (dibulatkan ke atas, minimal 1 unit); bila tidak, dipakai tarif per chat.
     */
    protected function bill(Mitra $mitra, ?array $usage, ?string $model, ?string $patientId = null, ?string $prompt = null, ?string $answer = null): array
    {
        $pricing = $this->pricing();
        if (! $pricing['billing_enabled']) {
            return ['credits' => 0, 'enabled' => false];
        }

        $wallet = $this->credits->walletFor($mitra);
        $tokens = (int) ($usage['total_tokens'] ?? 0);

        if ($tokens > 0) {
            $units = max(1, (int) ceil($tokens / 1000));
            $unitPrice = (int) $pricing['credit_per_1000'];
            $ruleRef = 'per_1000_tokens';
        } else {
            $units = 1;
            $unitPrice = (int) $pricing['credit_per_chat'];
            $ruleRef = 'per_chat';
        }

        $credits = $unitPrice * $units;
        $cfg = $this->chat->configFor($mitra);

        $this->credits->charge($wallet, $credits, [
            'provider'           => $cfg['provider'],
            'model_name'         => $model ?: $cfg['model'],
            'unit_price_credits' => $unitPrice,
            'credit_units'       => $units,
            'pricing_rule_ref'   => $ruleRef,
            'job_reference'      => 'sina-chat-' . strtolower((string) \Illuminate\Support\Str::ulid()),
            'patient_id'         => $patientId,
            'prompt'             => $prompt,
            'content'            => $answer,
        ]);

        $wallet->refresh();

        return [
            'credits' => $credits,
            'enabled' => true,
            'balance' => $wallet->balance_credits,
        ];
    }

    /** Riwayat pemakaian kredit (DataTables). */
    public function data(Request $request)
    {
        $this->authorizeAbility('view');

        $mitra = $this->resolveMitra($request);
        $query = AiUsageRecord::query()
            ->when($mitra, fn ($q) => $q->where('mitra_id', $mitra->id), fn ($q) => $q->whereRaw('1 = 0'));

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->editColumn('recorded_at', fn ($r) => optional($r->recorded_at)->format('Y-m-d H:i'))
            ->addColumn('total_credits', fn ($r) => number_format((int) $r->unit_price_credits * (int) $r->credit_units))
            ->rawColumns([])
            ->toJson();
    }

    /** Riwayat top-up kredit (DataTables). */
    public function topups(Request $request)
    {
        $this->authorizeAbility('view');

        $mitra = $this->resolveMitra($request);
        $query = AiTopup::query()
            ->when($mitra, fn ($q) => $q->where('mitra_id', $mitra->id), fn ($q) => $q->whereRaw('1 = 0'));

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->editColumn('created_at', fn ($r) => optional($r->created_at)->format('Y-m-d H:i'))
            ->editColumn('credits', fn ($r) => number_format((int) $r->credits))
            ->editColumn('price_per_credit', fn ($r) => number_format((int) $r->price_per_credit) . ' /chat')
            ->editColumn('total_amount', fn ($r) => number_format((int) $r->total_amount))
            ->rawColumns([])
            ->toJson();
    }

    /** Simpan konfigurasi penyedia AI untuk mitra terpilih. */
    public function updateConfig(Request $request)
    {
        $this->authorizeAbility('update');
        $mitra = $this->resolveMitra($request);
        abort_unless($mitra, 404);

        $data = $request->validate([
            'provider'   => ['required', 'string', 'max:255'],
            'label'      => ['nullable', 'string', 'max:255'],
            'base_url'   => ['required', 'string', 'max:255'],
            'model'      => ['required', 'string', 'max:255'],
            'api_key'    => ['nullable', 'string'],
            'enabled'    => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $config = AiProviderConfig::where('mitra_id', $mitra->id)->orderByDesc('is_default')->first()
            ?? new AiProviderConfig(['mitra_id' => $mitra->id]);

        if ($request->boolean('is_default')) {
            AiProviderConfig::where('mitra_id', $mitra->id)->update(['is_default' => false]);
        }

        $config->fill([
            'provider'   => $data['provider'],
            'label'      => $data['label'] ?? null,
            'base_url'   => $data['base_url'],
            'model'      => $data['model'],
            'api_key'    => $data['api_key'] ?? null,
            'enabled'    => $request->boolean('enabled', true),
            'is_default' => $request->boolean('is_default'),
        ])->save();

        return back()->with('success', __('sina.flash_config_saved'));
    }

    /** Simpan setelan harga/tagihan kredit SINA (global, semua mitra). */
    public function savePricing(Request $request)
    {
        $this->authorizeAbility('update');
        abort_unless(auth()->user()->isPrincipal(), 403, __('messages.forbidden'));

        $data = $request->validate([
            'billing_enabled'        => ['nullable', 'boolean'],
            'sina_credit_per_chat'   => ['required', 'integer', 'min:1'],
            'sina_credit_per_1000_tokens' => ['required', 'integer', 'min:1'],
            'sina_unit'              => ['required', 'string', 'max:50'],
        ]);

        Setting::put('sina_credit_billing_enabled', $request->boolean('billing_enabled') ? 1 : 0, 'sina');
        Setting::put('sina_credit_per_chat', $data['sina_credit_per_chat'], 'sina');
        Setting::put('sina_credit_per_1000_tokens', $data['sina_credit_per_1000_tokens'], 'sina');
        Setting::put('sina_unit', $data['sina_unit'], 'sina');

        return back()->with('success', __('sina.flash_pricing_saved'));
    }

    /** Tambah kredit (top-up) mitra terpilih dan catat riwayatnya. */
    public function topUp(Request $request)
    {
        $this->authorizeAbility('update');
        $mitra = $this->resolveMitra($request);
        abort_unless($mitra, 404);

        $data = $request->validate([
            'credits' => ['required', 'integer', 'min:1'],
            'note'    => ['nullable', 'string', 'max:255'],
        ]);

        $credits = (int) $data['credits'];
        $pricing = $this->pricing();
        $wallet = $this->credits->walletFor($mitra);

        DB::connection('central')->transaction(function () use ($wallet, $mitra, $credits, $pricing, $data) {
            $this->credits->topUp($wallet, $credits);

            AiTopup::create([
                'mitra_id'         => $mitra->id,
                'wallet_id'        => $wallet->id,
                'credits'          => $credits,
                // Snapshot aturan tagihan saat top-up (1 chat = credit_per_chat token).
                'price_per_credit' => $pricing['credit_per_chat'],
                'total_amount'     => $pricing['credit_per_chat'] * $credits,
                'note'             => $data['note'] ?? null,
                'created_by'       => auth()->id(),
            ]);
        });

        return back()->with('success', __('sina.flash_topup_added'));
    }

    /** Pilihan penyedia AI yang didukung. */
    protected function providerOptions(): array
    {
        return [
            'ollama'    => __('sina.provider_ollama'),
            'openai'    => __('sina.provider_openai'),
            'azure'     => __('sina.provider_azure'),
            'anthropic' => __('sina.provider_anthropic'),
            'gemini'    => __('sina.provider_gemini'),
            'groq'      => __('sina.provider_groq'),
            'custom'    => __('sina.provider_custom'),
        ];
    }
}
