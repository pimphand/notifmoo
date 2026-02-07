<?php

namespace Pimphand\Notifmoo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pimphand\Notifmoo\NotifMooService;

class NotifMooController
{
    public function __construct(
        protected NotifMooService $notifmoo
    ) {}

    /**
     * POST: title, body, icon? → broadcast push ke semua subscriber.
     */
    public function notify(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'icon' => 'nullable|string|url|max:2048',
        ]);

        $payload = [
            'title' => $request->input('title'),
            'body' => $request->input('body'),
        ];
        if ($request->filled('icon')) {
            $payload['icon'] = $request->input('icon');
        }

        $result = $this->notifmoo->notify($payload);

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'Gagal mengirim notifikasi',
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'message' => $result['message'] ?? 'Notifikasi terkirim',
            'sent' => $result['sent'] ?? 0,
            'failed' => $result['failed'] ?? 0,
        ]);
    }

    /**
     * POST: channels?, event, data? → trigger event ke channel (Pusher-like).
     */
    public function trigger(Request $request): JsonResponse
    {
        $request->validate([
            'channels' => 'nullable|array',
            'channels.*' => 'string|max:255',
            'event' => 'required|string|max:255',
            'data' => 'nullable|array',
        ]);

        $result = $this->notifmoo->trigger(
            $request->input('channels', []),
            $request->input('event'),
            $request->input('data', [])
        );

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'Gagal trigger event',
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'message' => $result['message'] ?? 'Event terkirim',
            'sent' => $result['sent'] ?? 0,
            'failed' => $result['failed'] ?? 0,
        ]);
    }
}
