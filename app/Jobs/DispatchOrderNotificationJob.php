<?php

namespace App\Jobs;

use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class DispatchOrderNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $userId,
        public readonly ?int $orderId,
        public readonly string $type,
        public readonly string $title,
        public readonly string $message,
    ) {}

    /**
     * Persist the order lifecycle notification asynchronously and refresh caches.
     */
    public function handle(): void
    {
        Notification::create([
            'user_id' => $this->userId,
            'order_id' => $this->orderId,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'is_read' => false,
        ]);

        $notifVer = (int) Cache::get('cache_ver:notifications', 1);
        Cache::put('cache_ver:notifications', $notifVer + 1, now()->addDays(7));

        $dashVer = (int) Cache::get('cache_ver:dashboard', 1);
        Cache::put('cache_ver:dashboard', $dashVer + 1, now()->addDays(7));
    }
}
