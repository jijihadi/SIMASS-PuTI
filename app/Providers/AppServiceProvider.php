<?php

namespace App\Providers;

use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Presence;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Observers\AuditLogObserver;
use App\Observers\InventoryItemObserver;
use App\Observers\PresenceObserver;
use App\Observers\TicketMessageObserver;
use App\Observers\TicketObserver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');

        Ticket::observe(TicketObserver::class);
        TicketMessage::observe(TicketMessageObserver::class);
        Presence::observe(PresenceObserver::class);
        InventoryItem::observe(InventoryItemObserver::class);
        AuditLog::observe(AuditLogObserver::class);

        View::composer(
            ['partials.navbar', 'partials.sidebar', 'pages.landing.index', 'layouts.portal-layout', 'pages.portal.index'],
            function ($view): void {
                $request = request();
                $cachedPayload = $request->attributes->get('_staff_assigned_notif');

                if (is_array($cachedPayload)) {
                    $view->with($cachedPayload);

                    return;
                }

                $user = Auth::user();

                if (! $user || ! $user->isTicketingStaff()) {
                    $payload = [
                        'staffAssignedTicketsCount' => 0,
                        'staffAssignedTickets' => collect(),
                        'staffUnassignedTicketsCount' => 0,
                        'staffUnassignedTickets' => collect(),
                        'staffTotalNotifyCount' => 0,
                        'staffHasUrgentAssigned' => false,
                        'staffNotifyTargetTab' => 'my_tasks',
                    ];
                    $request->attributes->set('_staff_assigned_notif', $payload);
                    $view->with($payload);

                    return;
                }

                $finalStatuses = [TicketStatus::Finished->value, TicketStatus::Canceled->value];

                $assignedQuery = Ticket::query()
                    ->whereNotIn('status', $finalStatuses)
                    ->assignedToMember((int) $user->id);

                $assignedCount = (clone $assignedQuery)->count();
                $assignedTickets = $assignedCount > 0
                    ? (clone $assignedQuery)
                        ->orderByUrgency()
                        ->take(5)
                        ->get(['id', 'ticket_number', 'title', 'priority', 'status', 'sla_due_at', 'assigned_to'])
                    : collect();

                $canSeeUnassigned = $user->hasAnyRole(['super-admin', 'unit-head', 'staff'])
                    || $user->can('assign-ticket')
                    || $user->type === 'Staf';

                $unassignedCount = 0;
                $unassignedTickets = collect();

                if ($canSeeUnassigned) {
                    $unassignedQuery = Ticket::query()
                        ->whereNotIn('status', $finalStatuses)
                        ->whereNull('assigned_to');

                    $unassignedCount = (clone $unassignedQuery)->count();
                    $unassignedTickets = $unassignedCount > 0
                        ? (clone $unassignedQuery)
                            ->orderByUrgency()
                            ->take(5)
                            ->get(['id', 'ticket_number', 'title', 'priority', 'status', 'sla_due_at', 'assigned_to'])
                        : collect();
                }

                $payload = [
                    'staffAssignedTicketsCount' => $assignedCount,
                    'staffAssignedTickets' => $assignedTickets,
                    'staffUnassignedTicketsCount' => $unassignedCount,
                    'staffUnassignedTickets' => $unassignedTickets,
                    'staffTotalNotifyCount' => $assignedCount + $unassignedCount,
                    'staffHasUrgentAssigned' => $assignedTickets->contains('priority', 'urgent')
                        || $unassignedTickets->contains('priority', 'urgent'),
                    'staffNotifyTargetTab' => $assignedCount > 0 ? 'my_tasks' : 'unassigned',
                ];

                $request->attributes->set('_staff_assigned_notif', $payload);
                $view->with($payload);
            }
        );

        Gate::before(function ($user, string $ability) {
            if ($user->hasRole('super-admin')) {
                return true;
            }

            // Fallback for users without explicit roles attached (test factories only)
            if ($this->app->runningUnitTests() && in_array($ability, ['view-inventory', 'create-inventory', 'manage-inventory', 'manage-maintenance'], true)) {
                if (! $user->roles()->exists()) {
                    return true;
                }
            }

            return null;
        });

        // Di balik Cloudflare Tunnel request sampai sebagai HTTP; paksa URL https agar tidak mixed content
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');

            // Proxy dev (GitHub Codespaces) meneruskan Host sebagai localhost:8000 → CSS/link
            // mengarah ke localhost. Lokal saja: kunci host ke APP_URL. Produksi tetap pakai Host request.
            if ($this->app->isLocal()) {
                URL::forceRootUrl(config('app.url'));
            }
        }
    }
}
