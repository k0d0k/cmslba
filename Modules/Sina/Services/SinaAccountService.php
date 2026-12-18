<?php

namespace Modules\Sina\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Mitra\Models\Mitra;
use Modules\Sina\Models\SinaAccount;
use Modules\User\Models\User;

/**
 * Auto-registrasi & sesi akun SINA (Open WebUI) per user.
 *
 * SINA menyediakan endpoint autentikasi berbasis email:
 *   - POST {base_url}/api/v1/auths/signin  -> login, balas {token, expires_at}
 *   - POST {base_url}/api/v1/auths/signup  -> daftar akun baru, balas {token, ...}
 *
 * Saat user membuka Chat SINA, akun dibuat otomatis memakai email user yang
 * sedang login (bila belum ada) dan sesi (JWT) disimpan agar percakapan
 * diteruskan sebagai akun tersebut.
 */
class SinaAccountService
{
    protected Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'timeout'         => (int) config('lbacloud.sina.timeout', 120),
            'connect_timeout' => 15,
            'http_errors'     => false,
        ]);
    }

    /**
     * Pastikan user punya akun SINA dengan sesi yang valid.
     * Mengembalikan akun dengan token bila berhasil, atau null bila gagal
     * (pemanggil dapat memakai fallback API key global).
     */
    public function ensure(User $user, ?Mitra $mitra): ?SinaAccount
    {
        if (! config('lbacloud.sina.auto_register', true)) {
            return null;
        }

        $account = SinaAccount::firstOrNew(['user_id' => $user->id]);
        $account->email = $account->email ?: $user->email;
        $account->mitra_id = $mitra?->id;

        if (blank($account->password)) {
            $account->password = Str::password(24);
        }

        // Sesi masih berlaku -> pakai ulang tanpa memanggil SINA.
        if ($account->exists && $account->tokenValid()) {
            return $account;
        }

        $base = $this->baseUrl($mitra);

        // 1) Coba masuk dengan kredensial tersimpan.
        $session = $this->signIn($base, $account->email, $account->password);
        // 2) Bila belum terdaftar -> daftarkan otomatis (auto-register via email).
        $session ??= $this->signUp($base, $user->name ?: $account->email, $account->email, $account->password);

        if (! $session || empty($session['token'])) {
            return null;
        }

        $account->token = $session['token'];
        $account->token_expires_at = ! empty($session['expires_at'])
            ? Carbon::createFromTimestamp((int) $session['expires_at'])
            : now()->addDays(30);
        $account->last_synced_at = now();
        $account->save();

        return $account;
    }

    /** Base URL SINA sesuai konfigurasi mitra (fallback ke config global). */
    protected function baseUrl(?Mitra $mitra): string
    {
        return app(SinaChatService::class)->configFor($mitra)['base_url'];
    }

    protected function signIn(string $base, string $email, string $password): ?array
    {
        return $this->post($base . '/api/v1/auths/signin', [
            'email'    => $email,
            'password' => $password,
        ]);
    }

    protected function signUp(string $base, string $name, string $email, string $password): ?array
    {
        return $this->post($base . '/api/v1/auths/signup', [
            'name'     => $name,
            'email'    => $email,
            'password' => $password,
        ]);
    }

    /** Kirim permintaan JSON ke SINA; mengembalikan array respons atau null bila gagal. */
    protected function post(string $url, array $payload): ?array
    {
        try {
            $res = $this->client->post($url, [
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);
        } catch (\Throwable $e) {
            return null;
        }

        if ($res->getStatusCode() >= 400) {
            return null;
        }

        $json = json_decode((string) $res->getBody(), true);

        return is_array($json) ? $json : null;
    }
}
