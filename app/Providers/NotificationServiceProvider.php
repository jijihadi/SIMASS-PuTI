<?php

namespace App\Providers;

use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['partials.navbar', 'layouts.portal-layout', 'components.notification-bell'], function ($view): void {
            $request = request();
            $cachedPayload = $request->attributes->get('_standardized_user_notifications');

            if (is_array($cachedPayload)) {
                $view->with($cachedPayload);

                return;
            }

            $user = Auth::user();
            $emptyPayload = [
                'userNotifications' => [],
                'userUnreadNotificationsCount' => 0,
                'userHasUrgentNotifications' => false,
            ];

            if (! $user) {
                $request->attributes->set('_standardized_user_notifications', $emptyPayload);
                $view->with($emptyPayload);

                return;
            }

            try {
                if (! Schema::hasTable('notifications')) {
                    $request->attributes->set('_standardized_user_notifications', $emptyPayload);
                    $view->with($emptyPayload);

                    return;
                }

                $data = app(NotificationService::class)->forUser($user, 15);
                $payload = [
                    'userNotifications' => $data['items'],
                    'userUnreadNotificationsCount' => $data['unread_count'],
                    'userHasUrgentNotifications' => $data['has_urgent_unread'],
                ];
            } catch (\Throwable) {
                $payload = $emptyPayload;
            }

            $request->attributes->set('_standardized_user_notifications', $payload);
            $view->with($payload);
        });
    }
}
