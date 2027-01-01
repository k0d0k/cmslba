<?php

namespace Modules\Sina\Services;

use Modules\Mitra\Models\Mitra;
use Modules\Pelanggan\Models\Pelanggan;
use Modules\Sina\Models\AiUsageRecord;
use Modules\Sina\Models\AiWallet;
use Illuminate\Support\Str;

/**
 * Pengelolaan kredit SINA AI per mitra.
 *
 * Saldo awal = Kredit SINA per pasien per periode (dari paket langganan aktif)
 * dikalikan jumlah kursi pada langganan tersebut. Mitra dapat menambah kredit
 * (top-up) sebelum masa berlangganannya berakhir.
 */
class SinaCreditService
{
    /** Ambil/buat dompet kredit mitra, sekaligus memberikan saldo awal paket bila belum pernah. */
    public function walletFor(Mitra $mitra): AiWallet
    {
        $wallet = AiWallet::firstOrCreate(['mitra_id' => $mitra->id]);

        if (! $wallet->last_granted_at) {
            $this->grantInitialCredits($wallet, $mitra);
        }

        return $wallet->refresh();
    }

    /** Berikan saldo awal dari paket langganan aktif (jika ada). */
    protected function grantInitialCredits(AiWallet $wallet, Mitra $mitra): void
    {
        $subscription = $mitra->subscriptions()
            ->whereIn('status', ['active', 'trialing'])
            ->latest('created_at')
            ->first();

        $package = $subscription?->subscription;
        if (! $package) {
            return;
        }

        $perPatient = (int) ($package->sina_credit_per_patient_per_period ?? 0);
        $seats = max(1, (int) $subscription->seats);
        $credits = $perPatient * $seats;

        $wallet->update([
            'balance_credits'   => $wallet->balance_credits + $credits,
            'granted_credits'   => $wallet->granted_credits + $credits,
            'period_start'      => $subscription->current_period_start,
            'period_end'        => $subscription->current_period_end,
            'last_granted_at'   => now(),
        ]);
    }

    /** Tambah kredit (top-up) pada dompet mitra. */
    public function topUp(AiWallet $wallet, int $credits): AiWallet
    {
        $wallet->update([
            'balance_credits'    => $wallet->balance_credits + $credits,
            'topped_up_credits'  => $wallet->topped_up_credits + $credits,
            'last_topped_up_at'  => now(),
        ]);

        return $wallet->refresh();
    }

    /**
     * Tagih pemakaian kredit SINA dan catat riwayatnya.
     *
     * @param  array{provider?:string, model_name?:string, unit_price_credits?:int, credit_units?:int, job_reference?:string, pricing_rule_ref?:?string, patient_id?:?string, examination_id?:?string, cabang_id?:?int, prompt?:?string, content?:?string}  $meta
     */
    public function charge(AiWallet $wallet, int $credits, array $meta = []): ?AiUsageRecord
    {
        $credits = max(0, $credits);
        if ($credits === 0) {
            return null;
        }

        $wallet->update([
            'balance_credits' => max(0, $wallet->balance_credits - $credits),
            'used_credits'    => $wallet->used_credits + $credits,
        ]);

        return AiUsageRecord::create([
            'mitra_id'           => $wallet->mitra_id,
            'wallet_id'          => $wallet->id,
            'patient_id'         => $meta['patient_id'] ?? null,
            'examination_id'     => $meta['examination_id'] ?? null,
            'cabang_id'          => $this->resolveCabangId($meta),
            'prompt'             => $meta['prompt'] ?? null,
            'content'            => $meta['content'] ?? null,
            'job_reference'      => $meta['job_reference'] ?? ('sina-chat-' . Str::lower(Str::ulid())),
            'provider'           => $meta['provider'] ?? 'sina',
            'model_name'         => $meta['model_name'] ?? null,
            'pricing_rule_ref'   => $meta['pricing_rule_ref'] ?? null,
            'unit_price_credits' => max(0, (int) ($meta['unit_price_credits'] ?? 0)),
            'credit_units'       => max(0, (int) ($meta['credit_units'] ?? 0)),
            'idempotency_key'    => (string) Str::ulid(),
            'recorded_at'        => now(),
        ]);
    }

    /**
     * Tentukan cabang pemakaian: pakai cabang eksplisit bila ada, jika tidak
     * ambil cabang pasien terkait (koneksi tenant). Null bila tanpa konteks.
     */
    protected function resolveCabangId(array $meta): ?int
    {
        if (! empty($meta['cabang_id'])) {
            return (int) $meta['cabang_id'];
        }

        if (! empty($meta['patient_id'])) {
            $cabangId = Pelanggan::query()->whereKey($meta['patient_id'])->value('cabang_id');

            return $cabangId ? (int) $cabangId : null;
        }

        return null;
    }
}
