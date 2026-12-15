<?php

namespace App\Services;

use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Events\UserNotificationBroadcasted;
use App\Models\User;
use App\Notifications\StandardNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Store a standardized notification in the database and broadcast it to the user's private channel.
     *
     * @param  array<string, mixed>  $meta
     */
    public function sendToUser(
        User $user,
        NotificationCategory $category,
        NotificationSeverity $severity,
        string $title,
        string $body,
        ?string $url = null,
        ?string $actionLabel = null,
        ?string $dedupeKey = null,
        array $meta = [],
        int $cooldownHours = 24,
    ): ?DatabaseNotification {
        if (! $user->is_active) {
            return null;
        }

        if ($dedupeKey !== null && $dedupeKey !== '' && $cooldownHours > 0) {
            $recentMatch = $user->notifications()
                ->where('created_at', '>=', now()->subHours($cooldownHours))
                ->get(['id', 'data', 'created_at'])
                ->contains(static fn (DatabaseNotification $existing): bool => ($existing->data['dedupe_key'] ?? null) === $dedupeKey);

            if ($recentMatch) {
                return null;
            }
        }

        $notification = new StandardNotification(
            category: $category,
            severity: $severity,
            title: $title,
            body: $body,
            url: $this->sanitizeUrl($url),
            actionLabel: $actionLabel,
            dedupeKey: $dedupeKey,
            meta: $meta,
        );
        $notification->id = (string) Str::uuid();

        $user->notify($notification);

        /** @var ?DatabaseNotification $stored */
        $stored = $user->notifications()->find($notification->id);
        if (! $stored) {
            return null;
        }

        $unreadCount = $user->unreadNotifications()->count();

        event(new UserNotificationBroadcasted(
            userId: (int) $user->id,
            notification: $this->serialize($stored),
            unreadCount: $unreadCount,
        ));

        return $stored;
    }

    /**
     * Send a standardized notification to multiple users, deduplicated by user ID.
     *
     * @param  iterable<int, User>  $users
     * @param  array<string, mixed>  $meta
     * @return Collection<int, DatabaseNotification>
     */
    public function sendToUsers(
        iterable $users,
        NotificationCategory $category,
        NotificationSeverity $severity,
        string $title,
        string $body,
        ?string $url = null,
        ?string $actionLabel = null,
        ?string $dedupeKey = null,
        array $meta = [],
        int $cooldownHours = 24,
    ): Collection {
        $uniqueUsers = collect($users)
            ->filter(static fn (mixed $user): bool => $user instanceof User && (bool) $user->is_active)
            ->unique('id');

        $sent = collect();

        foreach ($uniqueUsers as $user) {
            $stored = $this->sendToUser(
                user: $user,
                category: $category,
                severity: $severity,
                title: $title,
                body: $body,
                url: $url,
                actionLabel: $actionLabel,
                dedupeKey: $dedupeKey,
                meta: $meta,
                cooldownHours: $cooldownHours,
            );

            if ($stored !== null) {
                $sent->push($stored);
            }
        }

        return $sent;
    }

    /**
     * Mark a single notification as read strictly for its owner.
     */
    public function markAsRead(User $user, string $notificationId): bool
    {
        /** @var ?DatabaseNotification $notification */
        $notification = $user->notifications()->whereKey($notificationId)->first();

        if (! $notification) {
            return false;
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return true;
    }

    /**
     * Mark all unread notifications for the given user as read.
     */
    public function markAllAsRead(User $user): int
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /**
     * Fetch the notification payload summary for a user.
     *
     * @return array{
     *     unread_count: int,
     *     has_urgent_unread: bool,
     *     items: list<array<string, mixed>>
     * }
     */
    public function forUser(User $user, int $limit = 15): array
    {
        $items = $user->notifications()
            ->latest('created_at')
            ->take($limit)
            ->get();

        $unreadCount = $user->unreadNotifications()->count();
        $serialized = $items->map(fn (DatabaseNotification $n): array => $this->serialize($n))->values()->all();

        $hasUrgentUnread = false;
        foreach ($serialized as $entry) {
            if (! $entry['is_read'] && $entry['severity'] === NotificationSeverity::Urgent->value) {
                $hasUrgentUnread = true;
                break;
            }
        }

        return [
            'unread_count' => $unreadCount,
            'has_urgent_unread' => $hasUrgentUnread,
            'items' => $serialized,
        ];
    }

    /**
     * Serialize a DatabaseNotification into a uniform frontend/API shape.
     *
     * @return array<string, mixed>
     */
    public function serialize(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $category = NotificationCategory::tryFrom((string) ($data['category'] ?? '')) ?? NotificationCategory::System;
        $severity = NotificationSeverity::tryFrom((string) ($data['severity'] ?? '')) ?? NotificationSeverity::Info;
        $createdAt = $notification->created_at;

        return [
            'id' => (string) $notification->id,
            'category' => $category->value,
            'category_label' => $category->label(),
            'icon' => $category->icon(),
            'category_badge_class' => $category->badgeClass(),
            'severity' => $severity->value,
            'severity_label' => $severity->label(),
            'toast_type' => $severity->toastType(),
            'severity_badge_class' => $severity->badgeClass(),
            'title' => (string) ($data['title'] ?? 'Notifikasi'),
            'body' => (string) ($data['body'] ?? ''),
            'url' => $this->sanitizeUrl($data['url'] ?? null),
            'action_label' => isset($data['action_label']) ? (string) $data['action_label'] : null,
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $createdAt?->toIso8601String(),
            'time_label' => $createdAt
                ? ($createdAt->isToday() ? $createdAt->format('H:i') : $createdAt->format('d M H:i'))
                : '',
        ];
    }

    private function sanitizeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'http://')) {
            return $trimmed;
        }

        return null;
    }
}
