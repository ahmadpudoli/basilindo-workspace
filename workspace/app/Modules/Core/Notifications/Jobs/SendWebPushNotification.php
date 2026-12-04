<?php

namespace App\Modules\Core\Notifications\Jobs;

use App\Modules\Core\Notifications\Services\WebPushNotificationSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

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

    public function handle(WebPushNotificationSender $sender): void
    {
        $sender->send($this->userId, $this->title, $this->message, $this->data);
    }
}
