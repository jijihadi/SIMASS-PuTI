<?php

namespace App\Services;

use App\Enums\MaintenanceCycle;
use App\Enums\NotificationCategory;
use App\Enums\NotificationSeverity;
use App\Models\BulkMaintenanceBatch;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MaintenanceReminderService
{
    public function __construct(
        public NotificationService $notifications
    ) {}

    /**
     * Resolve notification recipients: assigned PIC plus relevant active unit-heads.
     *
     * @return Collection<int, User>
     */
    public function resolveRecipients(MaintenanceSchedule $schedule): Collection
    {
        $recipients = collect();

        $pic = $schedule->pic;
        if ($pic && $pic->is_active) {
            $recipients->push($pic);
        }

        if ($schedule->notify_unit_head) {
            $unitHeads = $this->resolveUnitHeadsFor($pic);
            foreach ($unitHeads as $head) {
                $recipients->push($head);
            }
        }

        return $recipients->unique('id')->values();
    }

    /**
     * Return active overdue schedules visible to the given user (PIC or unit-head).
     *
     * @return Collection<int, MaintenanceSchedule>
     */
    public function visibleOverdueSchedulesFor(User $user, ?CarbonInterface $now = null): Collection
    {
        if (! $user->is_active) {
            return collect();
        }

        $current = $now ? Carbon::instance($now) : now();

        $candidates = MaintenanceSchedule::query()
            ->with(['pic', 'building', 'campusLocation', 'lastBatch'])
            ->where('is_active', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<', $current)
            ->orderBy('next_run_at')
            ->get();

        $isUnitHead = $user->hasRole('unit-head');

        return $candidates->filter(function (MaintenanceSchedule $schedule) use ($user, $isUnitHead): bool {
            if ((int) $schedule->pic_user_id === (int) $user->id) {
                return true;
            }

            if (! $schedule->notify_unit_head || ! $isUnitHead) {
                return false;
            }

            $unitHeads = $this->resolveUnitHeadsFor($schedule->pic);

            return $unitHeads->contains('id', $user->id);
        })->values();
    }

    /**
     * Scan active schedules and dispatch upcoming or overdue reminders to PIC and unit-head.
     *
     * @return array{schedules_checked: int, upcoming_sent: int, overdue_sent: int}
     */
    public function processDueSchedules(?CarbonInterface $now = null): array
    {
        $current = $now ? Carbon::instance($now) : now();
        $schedules = MaintenanceSchedule::query()
            ->with(['pic', 'building', 'campusLocation'])
            ->where('is_active', true)
            ->whereNotNull('next_run_at')
            ->get();

        $upcomingSent = 0;
        $overdueSent = 0;

        foreach ($schedules as $schedule) {
            $recipients = $this->resolveRecipients($schedule);
            if ($recipients->isEmpty()) {
                continue;
            }

            $url = route('inventory.maintenances.index', ['tab' => 'schedules'], false);

            if ($schedule->isOverdue($current)) {
                $repeatDays = max(1, (int) $schedule->overdue_repeat_days);
                $shouldSendOverdue = $schedule->last_overdue_notified_at === null
                    || $schedule->last_overdue_notified_at->lte($current->copy()->subDays($repeatDays));

                if (! $shouldSendOverdue) {
                    continue;
                }

                $daysLate = $schedule->overdueDays($current);
                $picName = $schedule->pic?->name ?? 'Belum ditentukan';
                $scopeLabel = $this->formatScopeLabel($schedule);

                $sent = $this->notifications->sendToUsers(
                    users: $recipients,
                    category: NotificationCategory::Maintenance,
                    severity: NotificationSeverity::Urgent,
                    title: "Maintenance Rutin Terlambat ({$daysLate} Hari)",
                    body: "{$schedule->title} ({$schedule->frequency_label}{$scopeLabel}) melewati jadwal. PIC: {$picName}.",
                    url: $url,
                    actionLabel: 'Jalankan Maintenance',
                    dedupeKey: "mnt_schedule:{$schedule->id}:overdue:{$current->toDateString()}",
                    meta: [
                        'schedule_id' => $schedule->id,
                        'schedule_code' => $schedule->schedule_code,
                        'kind' => 'overdue',
                        'days_late' => $daysLate,
                    ],
                    cooldownHours: 23,
                );

                if ($sent->isNotEmpty()) {
                    $overdueSent += $sent->count();
                    $schedule->forceFill(['last_overdue_notified_at' => $current])->save();
                }

                continue;
            }

            if ($schedule->isDueSoon($current)) {
                $alreadyRemindedThisCycle = $schedule->last_reminded_at !== null
                    && ($schedule->last_completed_at === null || $schedule->last_reminded_at->gte($schedule->last_completed_at));

                if ($alreadyRemindedThisCycle) {
                    continue;
                }

                $dueLabel = $schedule->next_run_at?->format('d M Y H:i') ?? '-';
                $picName = $schedule->pic?->name ?? 'Belum ditentukan';
                $scopeLabel = $this->formatScopeLabel($schedule);

                $sent = $this->notifications->sendToUsers(
                    users: $recipients,
                    category: NotificationCategory::Maintenance,
                    severity: NotificationSeverity::Warning,
                    title: 'Pengingat Maintenance Rutin',
                    body: "{$schedule->title} ({$schedule->frequency_label}{$scopeLabel}) dijadwalkan pada {$dueLabel}. PIC: {$picName}.",
                    url: $url,
                    actionLabel: 'Lihat Jadwal',
                    dedupeKey: "mnt_schedule:{$schedule->id}:upcoming:".($schedule->next_run_at?->toDateString() ?? $current->toDateString()),
                    meta: [
                        'schedule_id' => $schedule->id,
                        'schedule_code' => $schedule->schedule_code,
                        'kind' => 'upcoming',
                    ],
                    cooldownHours: 24,
                );

                if ($sent->isNotEmpty()) {
                    $upcomingSent += $sent->count();
                    $schedule->forceFill(['last_reminded_at' => $current])->save();
                }
            }
        }

        return [
            'schedules_checked' => $schedules->count(),
            'upcoming_sent' => $upcomingSent,
            'overdue_sent' => $overdueSent,
        ];
    }

    /**
     * Roll schedule forward upon batch completion and mark related overdue alerts read.
     */
    public function markScheduleCompleted(
        MaintenanceSchedule $schedule,
        BulkMaintenanceBatch $batch,
        ?User $actor = null,
        ?CarbonInterface $now = null
    ): void {
        DB::transaction(function () use ($schedule, $batch, $now): void {
            $current = $now ? Carbon::instance($now) : now();
            $cycle = $schedule->frequencyEnum() ?? MaintenanceCycle::Weekly;

            [$hour, $minute] = array_pad(
                array_map('intval', explode(':', (string) ($schedule->scheduled_time ?: '09:00'))),
                2,
                0
            );

            $base = $current->copy()->setTime($hour, $minute, 0);
            $nextRun = $cycle->nextDate($base, $schedule->day_of_week, $schedule->day_of_month);

            while ($nextRun->lte($current)) {
                $nextRun = $cycle->nextDate($nextRun, $schedule->day_of_week, $schedule->day_of_month);
            }

            $schedule->forceFill([
                'last_completed_at' => $current,
                'next_run_at' => $nextRun,
                'last_reminded_at' => null,
                'last_overdue_notified_at' => null,
                'last_batch_id' => $batch->id,
            ])->save();

            $recipients = $this->resolveRecipients($schedule);
            foreach ($recipients as $recipient) {
                $recipient->unreadNotifications()
                    ->get()
                    ->filter(static fn (DatabaseNotification $n): bool => (int) ($n->data['meta']['schedule_id'] ?? 0) === (int) $schedule->id)
                    ->each(static function (DatabaseNotification $n): void {
                        $n->markAsRead();
                    });
            }
        });
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveUnitHeadsFor(?User $pic): Collection
    {
        $allHeads = User::query()
            ->where('is_active', true)
            ->whereHas('roles', static function ($query): void {
                $query->where('name', 'unit-head');
            })
            ->get();

        if ($allHeads->isEmpty()) {
            return collect();
        }

        if ($pic && $pic->unit_id !== null) {
            $sameUnitHeads = $allHeads->filter(
                static fn (User $head): bool => (int) $head->unit_id === (int) $pic->unit_id
            )->values();

            if ($sameUnitHeads->isNotEmpty()) {
                return $sameUnitHeads;
            }
        }

        return $allHeads->values();
    }

    private function formatScopeLabel(MaintenanceSchedule $schedule): string
    {
        $parts = array_filter([
            $schedule->building?->name,
            $schedule->campusLocation?->name,
            $schedule->category_filter,
        ]);

        if ($parts === []) {
            return '';
        }

        return ' - '.implode(' / ', $parts);
    }
}
