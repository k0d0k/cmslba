<?php

namespace Modules\Sina\Services;

use GuzzleHttp\Client;
use Modules\Mitra\Models\Mitra;
use Modules\Sina\Models\AiProviderConfig;

/**
 * Jembatan (proxy) ke layanan SINA AI.
 *
 * SINA berjalan di atas Open WebUI yang menyediakan API kompatibel-OpenAI:
 *   - GET  {base_url}/api/models             -> daftar model
 *   - POST {base_url}/api/chat/completions   -> balasan chat (stream / non-stream)
 *
 * Autentikasi memakai Bearer API key. Base URL, model, dan API key diambil dari
 * "EndPoin Penyedia SINA" milik mitra; bila kosong dipakai nilai bawaan dari
 * config('lbacloud.sina.*').
 */
class SinaChatService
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
     * Resolusi konfigurasi penyedia SINA untuk sebuah mitra.
     *
     * @return array{base_url:string, model:string, api_key:?string, provider:string}
     */
    public function configFor(?Mitra $mitra): array
    {
        $config = $mitra
            ? AiProviderConfig::where('mitra_id', $mitra->id)
                ->where('enabled', true)
                ->orderByDesc('is_default')
                ->first()
            : null;

        return [
            'base_url' => rtrim((string) ($config->base_url ?? config('lbacloud.sina.base_url')), '/'),
            'model'    => (string) ($config->model ?? config('lbacloud.sina.model')),
            'api_key'  => ($config->api_key ?? null) ?: config('lbacloud.sina.api_key'),
            'provider' => (string) ($config->provider ?? 'custom'),
        ];
    }

    /**
     * Header otentikasi.
     *
     * Bila `$bearer` diberikan (token sesi akun SINA milik user), token itulah
     * yang dipakai; jika tidak, fallback ke API key pada konfigurasi mitra
     * maupun config global.
     */
    protected function authHeaders(array $cfg, string $accept = 'application/json', ?string $bearer = null): array
    {
        $key = $bearer ?: ($cfg['api_key'] ?: config('lbacloud.sina.api_key'));

        return array_filter([
            'Accept'        => $accept,
            'Content-Type'  => 'application/json',
            'Authorization' => $key ? 'Bearer ' . $key : null,
        ]);
    }

    /**
     * Ambil daftar model dari SINA. Mengembalikan array id model.
     */
    public function models(?Mitra $mitra, ?string $bearer = null): array
    {
        $cfg = $this->configFor($mitra);

        try {
            $res = $this->client->get($cfg['base_url'] . '/api/models', [
                'headers' => $this->authHeaders($cfg, 'application/json', $bearer),
            ]);
        } catch (\Throwable $e) {
            return [];
        }

        if ($res->getStatusCode() >= 400) {
            return [];
        }

        $json = json_decode((string) $res->getBody(), true);
        $rows = $json['data'] ?? $json['models'] ?? [];
        $models = [];
        foreach ($rows as $row) {
            if (is_string($row)) {
                $models[] = $row;
            } elseif (is_array($row) && isset($row['id'])) {
                $models[] = $row['id'];
            }
        }

        return array_values(array_unique($models));
    }

    /**
     * Kirim percakapan ke SINA dan kembalikan balasan lengkap (non-stream).
     *
     * @param  array<int, array{role:string, content:string}>  $messages
     * @return array{ok:bool, content:?string, usage:?array, model:?string, error:?string, status:int}
     */
    public function chat(?Mitra $mitra, array $messages, ?string $model = null, ?string $bearer = null): array
    {
        $cfg = $this->configFor($mitra);

        try {
            $res = $this->client->post($cfg['base_url'] . '/api/chat/completions', [
                'headers' => $this->authHeaders($cfg, 'application/json', $bearer),
                'json'    => [
                    'model'    => $model ?: $cfg['model'],
                    'messages' => $messages,
                    'stream'   => false,
                ],
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'content' => null, 'usage' => null, 'model' => null, 'error' => $e->getMessage(), 'status' => 502];
        }

        $status = $res->getStatusCode();
        $json = json_decode((string) $res->getBody(), true);

        if ($status >= 400 || ! is_array($json)) {
            $error = is_array($json) ? ($json['detail'] ?? $json['error']['message'] ?? $json['error'] ?? null) : null;
            return [
                'ok'      => false,
                'content' => null,
                'usage'   => null,
                'model'   => null,
                'error'   => is_string($error) ? $error : __('sina.chat_upstream_error'),
                'status'  => $status ?: 502,
            ];
        }

        $content = $json['choices'][0]['message']['content'] ?? null;

        return [
            'ok'      => $content !== null,
            'content' => is_string($content) ? $content : null,
            'usage'   => $json['usage'] ?? null,
            'model'   => $json['model'] ?? ($model ?: $cfg['model']),
            'error'   => $content === null ? __('sina.chat_empty_reply') : null,
            'status'  => 200,
        ];
    }

    /**
     * Mulai permintaan chat streaming (SSE) ke SINA. Response Guzzle dikembalikan
     * agar pemanggil dapat membaca body-nya secara bertahap.
     *
     * @param  array<int, array{role:string, content:string}>  $messages
     */
    public function streamRequest(?Mitra $mitra, array $messages, ?string $model = null, ?string $bearer = null): ?\Psr\Http\Message\ResponseInterface
    {
        $cfg = $this->configFor($mitra);

        try {
            return $this->client->post($cfg['base_url'] . '/api/chat/completions', [
                'headers' => $this->authHeaders($cfg, 'text/event-stream', $bearer),
                'json'    => [
                    'model'          => $model ?: $cfg['model'],
                    'messages'       => $messages,
                    'stream'         => true,
                    'stream_options' => ['include_usage' => true],
                ],
                'stream'  => true,
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
