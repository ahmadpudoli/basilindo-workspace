<?php

namespace App\Modules\Core\Notifications\Jobs;

use App\Modules\Core\Notifications\Models\WebPushSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SendWebPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 30;

    public function __construct(
        public readonly int $userId,
        public readonly string $title,
        public readonly string $message,
        public readonly array $data = [],
    ) {
        $this->onQueue((string) config('workers.groups.notifications.queues.0', 'notifications'));
    }

    public function handle(): void
    {
        $deliveryLog = Log::channel('daily');
        $config = config('services.webpush');
        if (blank($config['public_key'] ?? null) || blank($config['private_key'] ?? null)) {
            $deliveryLog->notice('web_push.delivery_skipped', [
                'user_id' => $this->userId,
                'status' => 'missing_vapid_configuration',
            ]);

            return;
        }

        $subscriptions = WebPushSubscription::query()->where('user_id', $this->userId)->get();
        if ($subscriptions->isEmpty()) {
            $deliveryLog->notice('web_push.delivery_skipped', [
                'user_id' => $this->userId,
                'status' => 'no_active_subscriptions',
            ]);

            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => $config['subject'],
                'publicKey' => $config['public_key'],
                'privateKey' => $config['private_key'],
            ],
        ], ['TTL' => (int) ($config['ttl'] ?? 300), 'urgency' => 'high']);

        $payload = json_encode([
            'title' => $this->title,
            'body' => $this->message,
            'data' => $this->data,
            'url' => $this->data['url'] ?? url('/dashboard'),
        ], JSON_THROW_ON_ERROR);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token],
                'contentEncoding' => $subscription->content_encoding,
            ]), $payload);
        }

        foreach ($webPush->flush() as $report) {
            $record = $subscriptions->first(fn (WebPushSubscription $item): bool => $item->endpoint === $report->getEndpoint());
            if (! $record) continue;
            if ($report->isSubscriptionExpired()) {
                $record->delete();
                $deliveryLog->notice('web_push.delivery_rejected', [
                    'user_id' => $this->userId,
                    'subscription_id' => $record->getKey(),
                    'status' => 'subscription_expired',
                    'http_status' => $report->getResponse()?->getStatusCode(),
                ]);
            } elseif ($report->isSuccess()) {
                $record->update(['last_used_at' => now()]);
                $deliveryLog->info('web_push.delivery_accepted', [
                    'user_id' => $this->userId,
                    'subscription_id' => $record->getKey(),
                    'status' => 'accepted_by_push_service',
                    'http_status' => $report->getResponse()?->getStatusCode(),
                ]);
            } else {
                $response = $report->getResponse();
                $deliveryLog->warning('web_push.delivery_rejected', [
                    'user_id' => $this->userId,
                    'subscription_id' => $record->getKey(),
                    'status' => 'rejected_by_push_service',
                    'http_status' => $response?->getStatusCode(),
                    'failure_code' => $response
                        ? 'http_'.$response->getStatusCode()
                        : $this->transportFailureCode($report->getReason()),
                ]);
            }
        }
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
}
