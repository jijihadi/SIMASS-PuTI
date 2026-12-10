<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Presence;
use App\Models\ServiceCatalog;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TicketAssignmentService
{
    /**
     * Assign a ticket to the best available present technician (PIC).
     */
    public function assignTechnician(?string $category = null, ?string $serviceItem = null, ?int $preferredUnitId = null): ?User
    {
        return $this->assignTeam($category, $serviceItem, $preferredUnitId, 1)['pic'];
    }

    /**
     * Assign a ticket PIC and optional team collaborators based on ServiceCatalog routing,
     * today's attendance (on-shift first), per-user PIC eligibility rules, and combined workload.
     *
     * @return array{pic: ?User, members: list<User>, unit_id: ?int, strategy: string}
     */
    public function assignTeam(
        ?string $category = null,
        ?string $serviceItem = null,
        ?int $preferredUnitId = null,
        ?int $teamSize = null,
    ): array {
        $catalog = $this->resolveServiceCatalog($category, $serviceItem);
        $targetUnitId = $preferredUnitId ?? $catalog?->default_unit_id;
        $preferredPicId = $catalog?->preferred_pic_id;
        $desiredSize = max(1, min(5, $teamSize ?? $catalog?->default_team_size ?? 1));

        $today = now()->format('Y-m-d');
        $todayPresences = Presence::where('tanggal', $today)
            ->whereNotNull('jam_masuk')
            ->get(['user_id', 'jam_pulang']);

        $presentUserIds = $todayPresences->pluck('user_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();
        $onShiftLookup = $todayPresences
            ->filter(static fn (Presence $p): bool => $p->jam_pulang === null)
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->all();
        $clockedOutLookup = $todayPresences
            ->filter(static fn (Presence $p): bool => $p->jam_pulang !== null)
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->all();

        $candidates = User::query()
            ->with(['unit', 'roles'])
            ->where('is_active', true)
            ->where(function ($q) use ($presentUserIds): void {
                // Permanent staff do not require daily attendance
                $q->whereHas('roles', function ($rq): void {
                    $rq->whereIn('name', ['super-admin', 'unit-head', 'staff']);
                })->orWhere('type', 'Staf');

                // Student staff require an attendance record for today
                if (! empty($presentUserIds)) {
                    $q->orWhere(function ($sq) use ($presentUserIds): void {
                        $sq->whereIn('id', $presentUserIds)
                            ->whereHas('roles', function ($rq): void {
                                $rq->where('name', 'student-staff');
                            });
                    });
                }
            })
            ->withCount([
                'assignedTickets as active_pic_count' => function ($q): void {
                    $q->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value]);
                },
                'collaboratingTickets as active_collab_count' => function ($q): void {
                    $q->whereIn('tickets.status', [TicketStatus::Open->value, TicketStatus::InProgress->value]);
                },
            ])
            ->get();

        if ($candidates->isEmpty()) {
            return [
                'pic' => null,
                'members' => [],
                'unit_id' => $targetUnitId,
                'strategy' => 'unassigned',
            ];
        }

        $candidates->each(function (User $candidate) use ($onShiftLookup, $clockedOutLookup): void {
            $totalWorkload = (int) ($candidate->getAttribute('active_pic_count') ?? 0)
                + (int) ($candidate->getAttribute('active_collab_count') ?? 0);
            $isOnShiftNow = $this->requiresAttendance($candidate)
                ? isset($onShiftLookup[$candidate->id])
                : ! isset($clockedOutLookup[$candidate->id]);
            $candidate->setAttribute('is_on_shift_now', $isOnShiftNow);
            $candidate->setAttribute('total_active_workload', $totalWorkload);
        });

        $sorter = static fn (User $u): array => [
            $u->getAttribute('is_on_shift_now') ? 0 : 1,
            (int) ($u->getAttribute('total_active_workload') ?? 0),
            (int) $u->id,
        ];

        $picPool = $candidates
            ->filter(static fn (User $u): bool => (bool) ($u->can_be_pic ?? true))
            ->values();

        if ($picPool->isEmpty()) {
            return [
                'pic' => null,
                'members' => [],
                'unit_id' => $targetUnitId,
                'strategy' => 'unassigned',
            ];
        }

        $pic = null;
        $pickedByPreferred = false;

        if ($preferredPicId !== null) {
            $preferredCandidate = $picPool->firstWhere('id', $preferredPicId);
            if ($preferredCandidate && (bool) $preferredCandidate->getAttribute('is_on_shift_now')) {
                $pic = $preferredCandidate;
                $pickedByPreferred = true;
            }
        }

        if ($pic === null && $targetUnitId !== null) {
            $unitPicPool = $picPool
                ->filter(static fn (User $u): bool => $u->unit_id !== null && (int) $u->unit_id === (int) $targetUnitId)
                ->sortBy($sorter)
                ->values();

            $pic = $unitPicPool->first();
        }

        if ($pic === null) {
            if ($preferredPicId !== null) {
                $preferredCandidate = $picPool->firstWhere('id', $preferredPicId);
                if ($preferredCandidate) {
                    $pic = $preferredCandidate;
                    $pickedByPreferred = true;
                }
            }

            if ($pic === null) {
                $pic = $picPool->sortBy($sorter)->first();
            }
        }

        if ($pic === null) {
            return [
                'pic' => null,
                'members' => [],
                'unit_id' => $targetUnitId,
                'strategy' => 'unassigned',
            ];
        }

        $members = [];
        $slotsNeeded = $desiredSize - 1;
        if ($slotsNeeded > 0) {
            $remaining = $candidates->reject(static fn (User $u): bool => (int) $u->id === (int) $pic->id);

            if ($targetUnitId !== null) {
                $unitMembers = $remaining
                    ->filter(static fn (User $u): bool => $u->unit_id !== null && (int) $u->unit_id === (int) $targetUnitId)
                    ->sortBy($sorter)
                    ->take($slotsNeeded)
                    ->values();

                foreach ($unitMembers as $member) {
                    $members[] = $member;
                }
            }

            $remainingSlots = $slotsNeeded - count($members);
            if ($remainingSlots > 0) {
                $pickedIds = array_map(static fn (User $u): int => (int) $u->id, $members);
                $fallbackMembers = $remaining
                    ->reject(static fn (User $u): bool => in_array((int) $u->id, $pickedIds, true))
                    ->sortBy($sorter)
                    ->take($remainingSlots)
                    ->values();

                foreach ($fallbackMembers as $member) {
                    $members[] = $member;
                }
            }
        }

        $allAssigned = array_merge([$pic], $members);
        $unitMatchesCount = $targetUnitId === null
            ? 0
            : count(array_filter($allAssigned, static fn (User $u): bool => $u->unit_id !== null && (int) $u->unit_id === (int) $targetUnitId));

        if ($pickedByPreferred) {
            $strategy = 'preferred_pic';
        } elseif ($targetUnitId !== null && $unitMatchesCount === count($allAssigned)) {
            $strategy = 'unit_match';
        } elseif ($targetUnitId !== null && $unitMatchesCount > 0) {
            $strategy = 'unit_partial_fallback';
        } else {
            $strategy = 'global_fallback';
        }

        return [
            'pic' => $pic,
            'members' => $members,
            'unit_id' => $targetUnitId,
            'strategy' => $strategy,
        ];
    }

    /**
     * List all active ticketing staff eligible for manual assignment,
     * annotated with unit info, today's presence status, and combined active workload.
     *
     * @return Collection<int, User>
     */
    public function eligibleTechnicians(bool $picOnly = false): Collection
    {
        $today = now()->format('Y-m-d');

        $todayPresences = Presence::where('tanggal', $today)
            ->whereNotNull('jam_masuk')
            ->get(['user_id', 'jam_pulang']);

        $presentLookup = $todayPresences->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->all();

        $onShiftLookup = $todayPresences
            ->filter(static fn (Presence $p): bool => $p->jam_pulang === null)
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->all();

        $clockedOutLookup = $todayPresences
            ->filter(static fn (Presence $p): bool => $p->jam_pulang !== null)
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip()
            ->all();

        $query = User::query()
            ->with(['unit', 'roles'])
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereHas('roles', function ($rq): void {
                    $rq->whereIn('name', ['super-admin', 'staff', 'student-staff', 'unit-head']);
                })->orWhere('type', 'Staf');
            });

        if ($picOnly) {
            $query->where('can_be_pic', true);
        }

        $staff = $query
            ->withCount([
                'assignedTickets as active_pic_count' => function ($q): void {
                    $q->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value]);
                },
                'collaboratingTickets as active_collab_count' => function ($q): void {
                    $q->whereIn('tickets.status', [TicketStatus::Open->value, TicketStatus::InProgress->value]);
                },
            ])
            ->orderBy('name', 'asc')
            ->get();

        $staff->each(function (User $user) use ($presentLookup, $onShiftLookup, $clockedOutLookup): void {
            $totalWorkload = (int) ($user->getAttribute('active_pic_count') ?? 0)
                + (int) ($user->getAttribute('active_collab_count') ?? 0);
            $needsAttendance = $this->requiresAttendance($user);
            $user->setAttribute('is_present_today', $needsAttendance ? isset($presentLookup[$user->id]) : true);
            $user->setAttribute('is_on_shift_now', $needsAttendance ? isset($onShiftLookup[$user->id]) : ! isset($clockedOutLookup[$user->id]));
            $user->setAttribute('active_tickets_count', $totalWorkload);
        });

        /** @var Collection<int, User> $sorted */
        $sorted = $staff->sortBy([
            fn (User $u): int => $u->getAttribute('is_present_today') ? 0 : 1,
            fn (User $u): int => $u->getAttribute('is_on_shift_now') ? 0 : 1,
            fn (User $u): int => (int) ($u->getAttribute('active_tickets_count') ?? 0),
            fn (User $u): string => strtolower((string) $u->name),
        ])->values();

        return $sorted;
    }

    /**
     * Only student-staff members require a daily presence record for auto-assign.
     * Permanent staff (super-admin, unit-head, staff, or type Staf) are eligible without presence.
     */
    private function requiresAttendance(User $user): bool
    {
        if ($user->hasAnyRole(['super-admin', 'unit-head', 'staff']) || $user->type === 'Staf') {
            return false;
        }

        return $user->hasRole('student-staff');
    }

    private function resolveServiceCatalog(?string $category, ?string $serviceItem): ?ServiceCatalog
    {
        if ($serviceItem === null || trim($serviceItem) === '') {
            return null;
        }

        $normalizedItem = trim($serviceItem);

        if ($category !== null && trim($category) !== '') {
            $exact = ServiceCatalog::where('is_active', true)
                ->where('category', trim($category))
                ->where('name', $normalizedItem)
                ->first();

            if ($exact) {
                return $exact;
            }
        }

        return ServiceCatalog::where('is_active', true)
            ->where('name', $normalizedItem)
            ->first();
    }
}
