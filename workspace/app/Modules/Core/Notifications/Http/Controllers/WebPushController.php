<?php

namespace App\Modules\Core\Notifications\Http\Controllers;

use App\Modules\Core\Notifications\Models\WebPushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebPushController
{
    public function devices(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['nullable', 'url', 'max:2000']]);
        return response()->json(['devices' => WebPushSubscription::query()->where('user_id', $request->user()->getKey())->orderByDesc('last_used_at')->get(['id', 'endpoint', 'user_agent', 'last_used_at'])->map(fn ($item) => ['id' => $item->getKey(), 'is_current' => filled($data['endpoint'] ?? null) && hash_equals((string) $item->endpoint, (string) $data['endpoint']), 'user_agent' => $item->user_agent, 'last_used_at' => $item->last_used_at?->toIso8601String()])]);
    }

    public function config(): JsonResponse
    {
        return response()->json(['enabled' => filled(config('services.webpush.public_key')), 'publicKey' => config('services.webpush.public_key')]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:500'],
            'keys.auth' => ['required', 'string', 'max:500'],
            'contentEncoding' => ['nullable', 'in:aes128gcm,aesgcm'],
        ]);

        WebPushSubscription::updateOrCreate(
            ['user_id' => $request->user()->getKey(), 'endpoint' => $data['endpoint']],
            [
                'session_id' => config('session.driver') === 'database' ? $request->session()->getId() : null,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'last_used_at' => now(),
            ],
        );

        return response()->json(['saved' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'url', 'max:2000']]);
        $subscription = WebPushSubscription::query()
            ->where('user_id', $request->user()->getKey())
            ->where('session_id', $request->session()->getId())
            ->where('endpoint', $data['endpoint'])
            ->first();
        if ($subscription) $subscription->delete();

        return response()->json(['deleted' => true]);
    }
}
