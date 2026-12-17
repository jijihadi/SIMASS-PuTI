<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use Illuminate\Notifications\Notification;

class StandardNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public NotificationCategory $category,
        public NotificationSeverity $severity,
        public string $title,
        public string $body,
        public ?string $url = null,
        public ?string $actionLabel = null,
        public ?string $dedupeKey = null,
        public array $meta = [],
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category->value,
            'severity' => $this->severity->value,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'action_label' => $this->actionLabel,
            'dedupe_key' => $this->dedupeKey,
            'meta' => $this->meta,
        ];
    }
}
