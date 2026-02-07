<?php

namespace Pimphand\Notifmoo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifMooService
{
    public function __construct(
        protected string $baseUrl
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Kirim push notification broadcast ke semua subscriber.
     *
     * @param  array{title: string, body: string, icon?: string}  $payload
     * @return array{ok: bool, message?: string, sent?: int, failed?: int}
     */
    public function notify(array $payload): array
    {
        $url = $this->baseUrl . '/notify';
        $data = [
            'title' => $payload['title'] ?? '',
            'body' => $payload['body'] ?? '',
        ];
        if (! empty($payload['icon'])) {
            $data['icon'] = $payload['icon'];
        }

        return $this->send($url, $data, 'notify');
    }

    /**
     * Trigger event ke channel (gaya Pusher).
     * Agar notifikasi muncul di sistem, sertakan 'title' dan 'body' di $data,
     * atau gunakan triggerNotification().
     *
     * @param  string|array  $channel  Nama channel atau array channel. Kosong [] = broadcast ke semua.
     * @param  string  $event  Nama event
     * @param  array  $data  Data payload (sertakan title & body untuk notifikasi terlihat)
     * @return array{ok: bool, message?: string, sent?: int, failed?: int}
     */
    public function trigger(string|array $channel, string $event, array $data = []): array
    {
        $channels = is_array($channel) ? $channel : [$channel];
        $url = $this->baseUrl . '/trigger';

        return $this->send($url, [
            'channels' => $channels,
            'event' => $event,
            'data' => $data,
        ], 'trigger');
    }

    /**
     * Trigger event + tampilkan notifikasi sistem (title, body, icon).
     * Payload data akan berisi title, body, icon sehingga Service Worker menampilkan notifikasi.
     *
     * @param  string|array  $channel  Channel atau array channel. [] = broadcast ke semua subscriber.
     * @param  string  $event  Nama event
     * @param  string  $title  Judul notifikasi
     * @param  string  $body  Isi notifikasi
     * @param  string|null  $icon  URL ikon (opsional)
     * @param  array  $extra  Data tambahan untuk event (digabung ke payload)
     * @return array{ok: bool, message?: string, sent?: int, failed?: int}
     */
    public function triggerNotification(
        string|array $channel,
        string $event,
        string $title,
        string $body,
        ?string $icon = null,
        array $extra = []
    ): array {
        $data = array_merge($extra, [
            'title' => $title,
            'body' => $body,
        ]);
        if ($icon !== null && $icon !== '') {
            $data['icon'] = $icon;
        }

        return $this->trigger($channel, $event, $data);
    }

    /**
     * @return array{ok: bool, message?: string, sent?: int, failed?: int}
     */
    protected function send(string $url, array $payload, string $action): array
    {
        $logChannel = config('notifmoo.log_channel', 'single');

        try {
            $response = Http::timeout((int) config('notifmoo.timeout', 15))
                ->acceptJson()
                ->post($url, $payload);

            $body = $response->json() ?? [];

            Log::channel($logChannel)->info('Notifmoo ' . $action, [
                'url' => $url,
                'payload' => $payload,
                'status' => $response->status(),
                'response' => $body,
            ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'message' => $body['message'] ?? 'Push server error',
                ];
            }

            return [
                'ok' => true,
                'message' => $body['message'] ?? 'OK',
                'sent' => $body['sent'] ?? 0,
                'failed' => $body['failed'] ?? 0,
            ];
        } catch (\Throwable $e) {
            Log::channel($logChannel)->error('Notifmoo ' . $action . ' failed', [
                'url' => $url,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
