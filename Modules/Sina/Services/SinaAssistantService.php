<?php

namespace Modules\Sina\Services;

use Modules\Mitra\Models\Mitra;
use Modules\Setting\Models\Setting;
use Modules\User\Models\User;

/**
 * Orkestrasi satu permintaan analisis SINA AI (non-stream).
 *
 * Menggabungkan langkah yang sama dengan konsol Chat SINA:
 *   1. resolusi konfigurasi penyedia milik mitra (base_url/model — admin/sina),
 *   2. sesi akun SINA berbasis email user (auto-register) sebagai Bearer,
 *   3. pemeriksaan saldo kredit mitra,
 *   4. pemanggilan SINA, dan
 *   5. penagihan (pemotongan) kredit sesuai pemakaian token.
 *
 * Dipakai oleh fitur "Analisis AI" pada Ruang Kerja penilaian LBA. Perilaku
 * identik dengan /admin/sina/chat: memotong kredit SINA milik mitra.
 */
class SinaAssistantService
{
    public function __construct(
        protected SinaChatService $chat,
        protected SinaCreditService $credits,
        protected SinaAccountService $accounts,
    ) {
    }

    /** Setelan harga/tagihan kredit SINA (global, dari admin/sina). */
    public function pricing(): array
    {
        return [
            'billing_enabled' => (bool) Setting::get('sina_credit_billing_enabled', true, 'sina'),
            'credit_per_chat' => (int) Setting::get('sina_credit_per_chat', 1, 'sina'),
            'credit_per_1000' => (int) Setting::get('sina_credit_per_1000_tokens', 1, 'sina'),
            'unit'            => (string) Setting::get('sina_unit', 'sina_credit', 'sina'),
        ];
    }

    /** Pastikan mitra punya saldo kredit; null bila boleh lanjut, atau array error. */
    public function guard(Mitra $mitra): ?array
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

    /** Token sesi akun SINA milik user (auto-register via email) sebagai Bearer. */
    public function bearer(?Mitra $mitra, ?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        try {
            return $this->accounts->ensure($user, $mitra)?->token;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Tentukan model SINA yang benar-benar tersedia pada mitra.
     *
     * Model bawaan pada konfigurasi bisa saja tidak ada di SINA (mis. nilai
     * global "Sina-latest"). Karena itu daftar model diambil langsung dari SINA:
     * model konfigurasi dipakai bila memang ada, selain itu dipakai model
     * pertama yang tersedia. Bila daftar tidak dapat diambil, kembalikan model
     * konfigurasi sebagai fallback.
     */
    public function resolveModel(Mitra $mitra, ?string $bearer = null): ?string
    {
        $cfg = $this->chat->configFor($mitra);
        $candidate = $cfg['model'] ?: null;

        $models = $this->chat->models($mitra, $bearer);
        if (! empty($models)) {
            if ($candidate && in_array($candidate, $models, true)) {
                return $candidate;
            }

            return $models[0];
        }

        return $candidate;
    }

    /**
     * Jalankan satu permintaan non-stream ke SINA lalu tagih kreditnya.
     *
     * @param  array<int, array{role:string, content:string}>  $messages
     * @return array{ok:bool, content:?string, usage:?array, model:?string, billing:?array, error:?string, status:int}
     */
    public function analyze(Mitra $mitra, ?User $user, array $messages, ?string $model = null, string $jobPrefix = 'sina-analysis', ?string $patientId = null, ?string $examinationId = null): array
    {
        if ($blocked = $this->guard($mitra)) {
            return ['ok' => false, 'content' => null, 'usage' => null, 'model' => null, 'billing' => null, 'error' => $blocked['error'], 'status' => 422];
        }

        $bearer = $this->bearer($mitra, $user);
        $model = $model ?: $this->resolveModel($mitra, $bearer);

        $result = $this->chat->chat($mitra, $messages, $model, $bearer);

        if (! $result['ok']) {
            return [
                'ok'      => false,
                'content' => null,
                'usage'   => null,
                'model'   => null,
                'billing' => null,
                'error'   => $result['error'] ?: __('sina.chat_upstream_error'),
                'status'  => 502,
            ];
        }

        return [
            'ok'      => true,
            'content' => $result['content'],
            'usage'   => $result['usage'],
            'model'   => $result['model'],
            'billing' => $this->bill($mitra, $result['usage'], $result['model'], $jobPrefix, $patientId, $examinationId),
            'error'   => null,
            'status'  => 200,
        ];
    }

    /**
     * Tagih kredit atas satu balasan SINA yang selesai.
     *
     * Bila token usage tersedia dipakai tarif per 1.000 token (dibulatkan ke
     * atas, minimal 1 unit); bila tidak, dipakai tarif per chat.
     */
    public function bill(Mitra $mitra, ?array $usage, ?string $model, string $jobPrefix = 'sina-chat', ?string $patientId = null, ?string $examinationId = null): array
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
            'job_reference'      => $jobPrefix . '-' . strtolower((string) \Illuminate\Support\Str::ulid()),
            'patient_id'         => $patientId,
            'examination_id'     => $examinationId,
        ]);

        $wallet->refresh();

        return [
            'credits' => $credits,
            'enabled' => true,
            'balance' => $wallet->balance_credits,
        ];
    }
}
