<?php

namespace App\Modules\Core\Notifications\Services;

use App\Modules\Core\Application\Services\WorkspaceBranding;
use App\Modules\Core\Notifications\Models\WebPushSubscription;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushNotificationSender
{
    public function __construct(private readonly WorkspaceBranding $branding) {}

    public function send(int $userId, string $title, string $message, array $data = []): array
    {
        $deliveryLog = Log::channel('daily');
        $config = config('services.webpush');
        if (blank($config['public_key'] ?? null) || blank($config['private_key'] ?? null)) {
            $deliveryLog->notice('web_push.delivery_skipped', [
                'user_id' => $userId,
                'status' => 'missing_vapid_configuration',
            ]);

            return ['status' => 'skipped', 'reason' => 'missing_vapid_configuration', 'accepted' => 0, 'rejected' => 0];
        }

        $subscriptions = $this->subscriptionsForActiveSessions($userId);
        if ($subscriptions->isEmpty()) {
            $deliveryLog->notice('web_push.delivery_skipped', [
                'user_id' => $userId,
                'status' => 'no_active_subscriptions',
            ]);

            return ['status' => 'skipped', 'reason' => 'no_active_subscriptions', 'accepted' => 0, 'rejected' => 0];
        }

        $clientOptions = [];
        if ($caBundle = $this->caBundlePath()) {
            $clientOptions['verify'] = $caBundle;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => $config['subject'],
                'publicKey' => $config['public_key'],
                'privateKey' => $config['private_key'],
            ],
        ], ['TTL' => (int) ($config['ttl'] ?? 300), 'urgency' => 'high'], 30, $clientOptions);

        $brandLogoUrl = $this->branding->logoUrl('navbar');
        $brandLogoPath = parse_url($brandLogoUrl, PHP_URL_PATH) ?: '/images/pwa-icon-192.png';
        $brandLogoQuery = parse_url($brandLogoUrl, PHP_URL_QUERY);
        $payload = json_encode([
            'title' => $title,
            'body' => $message,
            'app_name' => $this->branding->fullName(),
            'icon' => $brandLogoPath.($brandLogoQuery ? '?'.$brandLogoQuery : ''),
            'data' => $data,
            'url' => $data['url'] ?? url('/dashboard'),
        ], JSON_THROW_ON_ERROR);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token],
                'contentEncoding' => $subscription->content_encoding,
            ]), $payload);
        }

        $accepted = 0;
        $rejected = 0;
        $expired = 0;
        foreach ($webPush->flush() as $report) {
            $record = $subscriptions->first(fn (WebPushSubscription $item): bool => $item->endpoint === $report->getEndpoint());
            if (! $record) continue;
            if ($report->isSubscriptionExpired()) {
                $expired++;
                $record->delete();
                $deliveryLog->notice('web_push.delivery_rejected', [
                    'user_id' => $userId,
                    'subscription_id' => $record->getKey(),
                    'status' => 'subscription_expired',
                    'http_status' => $report->getResponse()?->getStatusCode(),
                ]);
            } elseif ($report->isSuccess()) {
                $accepted++;
                $record->update(['last_used_at' => now()]);
                $deliveryLog->info('web_push.delivery_accepted', [
                    'user_id' => $userId,
                    'subscription_id' => $record->getKey(),
                    'status' => 'accepted_by_push_service',
                    'http_status' => $report->getResponse()?->getStatusCode(),
                ]);
            } else {
                $rejected++;
                $response = $report->getResponse();
                $deliveryLog->warning('web_push.delivery_rejected', [
                    'user_id' => $userId,
                    'subscription_id' => $record->getKey(),
                    'status' => 'rejected_by_push_service',
                    'http_status' => $response?->getStatusCode(),
                    'failure_code' => $response
                        ? 'http_'.$response->getStatusCode()
                        : $this->transportFailureCode($report->getReason()),
                ]);
            }
        }

        return [
            'status' => $accepted > 0 ? 'accepted' : 'failed',
            'accepted' => $accepted,
            'rejected' => $rejected,
            'expired' => $expired,
        ];
    }

    private function subscriptionsForActiveSessions(int $userId): \Illuminate\Support\Collection
    {
        if (config('session.driver') !== 'database') {
            Log::channel('daily')->warning('web_push.subscription_selection', [
                'user_id' => $userId,
                'status' => 'skipped_session_driver_not_database',
                'active_session_count' => 0,
                'subscription_count' => 0,
                'eligible_subscription_count' => 0,
            ]);

            return collect();
        }

        $sessionConnection = config('session.connection') ?: config('database.default');
        $activeSessionIds = DB::connection($sessionConnection)
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime', 120))->timestamp)
            ->pluck('id');

        $userSubscriptions = WebPushSubscription::query()->where('user_id', $userId)->get();
        $activeSubscriptions = $userSubscriptions
            ->filter(fn (WebPushSubscription $subscription): bool => $subscription->session_id !== null
                && $activeSessionIds->contains($subscription->session_id))
            ->values();

        Log::channel('daily')->info('web_push.subscription_selection', [
            'user_id' => $userId,
            'status' => 'session_checked',
            'active_session_count' => $activeSessionIds->count(),
            'subscription_count' => $userSubscriptions->count(),
            'eligible_subscription_count' => $activeSubscriptions->count(),
            'stale_subscription_count' => $userSubscriptions->count() - $activeSubscriptions->count(),
        ]);

        $userSubscriptions
            ->reject(fn (WebPushSubscription $subscription): bool => $subscription->session_id !== null
                && $activeSessionIds->contains($subscription->session_id))
            ->each(fn (WebPushSubscription $subscription) => $subscription->delete());

        return $activeSubscriptions;
    }

    private function transportFailureCode(string $reason): string
    {
        if (preg_match('/cURL error\s+(\d+)/i', $reason, $matches) === 1) {
            return 'curl_'.$matches[1];
        }

        $reason = strtolower($reason);

        return match (true) {
            str_contains($reason, 'timed out') => 'timeout',
            str_contains($reason, 'could not resolve') || str_contains($reason, 'name resolution') => 'dns_error',
            str_contains($reason, 'certificate') || str_contains($reason, 'ssl') || str_contains($reason, 'tls') => 'tls_error',
            str_contains($reason, 'connection refused') || str_contains($reason, 'failed to connect') => 'connection_error',
            default => 'transport_error',
        };
    }

    private function caBundlePath(): ?string
    {
        $candidates = [
            config('services.webpush.ca_bundle'),
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $laragonRoot = dirname(dirname(dirname(dirname(PHP_BINARY))));
            $phpDirectory = dirname(PHP_BINARY);
            $candidates[] = $laragonRoot.DIRECTORY_SEPARATOR.'etc'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem';
            $candidates[] = $phpDirectory.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem';
        }

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
