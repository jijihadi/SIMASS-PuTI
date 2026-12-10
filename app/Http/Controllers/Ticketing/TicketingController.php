<?php

namespace App\Http\Controllers\Ticketing;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\TicketAssetResolution;
use App\Enums\TicketStatus;
use App\Events\TicketStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignTicketTeamRequest;
use App\Http\Requests\BulkAssignTicketsRequest;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\ServiceCatalog;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketSlaLog;
use App\Models\User;
use App\Services\InventorySyncService;
use App\Services\LunaAiService;
use App\Services\TicketAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketingController extends Controller
{
    public function __construct(
        public LunaAiService $lunaAi,
        public TicketAssignmentService $assignmentService,
        public InventorySyncService $inventorySync
    ) {}

    /**
     * Overview & Key Stats
     */
    public function index(): View
    {
        $user = $this->currentUser();
        $userId = $user->id;
        $isStaff = $user->isTicketingStaff();

        $baseQuery = $isStaff ? Ticket::query() : Ticket::where('user_id', $userId);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where('status', TicketStatus::Open->value)->count(),
            'in_progress' => (clone $baseQuery)->where('status', TicketStatus::InProgress->value)->count(),
            'redirected' => (clone $baseQuery)->where('status', TicketStatus::Redirected->value)->count(),
            'finished' => (clone $baseQuery)->where('status', TicketStatus::Finished->value)->count(),
            'failed' => (clone $baseQuery)->where('status', TicketStatus::Failed->value)->count(),
            'canceled' => (clone $baseQuery)->where('status', TicketStatus::Canceled->value)->count(),
        ];

        $recentTickets = (clone $baseQuery)
            ->with(['user', 'assignee'])
            ->latest()
            ->take(6)
            ->get();

        return view('pages.ticketing.index', compact('stats', 'recentTickets', 'isStaff'));
    }

    /**
     * Create Ticket Form
     */
    public function create(Request $request): View
    {
        $services = Ticket::SERVICES;

        $dbServices = ServiceCatalog::query()->active()->ordered()->get();
        foreach ($dbServices as $catalogItem) {
            if (! isset($services[$catalogItem->category][$catalogItem->name])) {
                $services[$catalogItem->category][$catalogItem->name] = [
                    'authority' => $catalogItem->authority ?: 'local',
                    'icon' => $catalogItem->icon ?: 'layers',
                ];
            }
        }

        $requestedCategory = trim((string) $request->query('category', ''));
        $requestedServiceItem = trim((string) $request->query('service_item', ''));

        $selectedCategory = array_key_exists($requestedCategory, $services) ? $requestedCategory : '';
        $selectedServiceItem = ($selectedCategory !== '' && isset($services[$selectedCategory][$requestedServiceItem]))
            ? $requestedServiceItem
            : '';

        $inventoryItems = InventoryItem::where('condition', '!=', 'retired')
            ->orderBy('asset_code')
            ->get();

        return view('pages.ticketing.create', compact(
            'services',
            'inventoryItems',
            'selectedCategory',
            'selectedServiceItem'
        ));
    }

    /**
     * Store New Ticket
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'service_item' => 'required|string|max:150',
            'title' => 'required|string|max:255',
            'description' => 'required|string|min:5',
            'location' => 'nullable|string|max:255',
            'inventory_item_id' => 'nullable|exists:inventory_items,id',
            'inventory_item_ids' => 'nullable|array',
            'inventory_item_ids.*' => 'integer|exists:inventory_items,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,heic,heif,pdf|max:10240',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('tickets/attachments', 'public');
        }

        $linkedItemIds = $validated['inventory_item_ids'] ?? [];
        if (! empty($validated['inventory_item_id'])) {
            $linkedItemIds[] = (int) $validated['inventory_item_id'];
        }
        $linkedItemIds = array_values(array_unique(array_filter(
            array_map('intval', $linkedItemIds),
            static fn (int $id): bool => $id > 0,
        )));

        $linkedItems = ! empty($linkedItemIds)
            ? InventoryItem::whereIn('id', $linkedItemIds)->get()
            : collect();
        $linkedItem = $linkedItems->first();

        $resolvedLocation = $validated['location'] ?? ($linkedItem?->display_location !== '-' ? $linkedItem?->display_location : null);

        // 1. Determine Authority from Service Catalog
        $authority = Ticket::SERVICES[$validated['category']][$validated['service_item']]['authority'] ?? 'local';

        // 2. Evaluate Ambiguity with Luna AI
        $ambiguityMsg = $this->lunaAi->evaluateAmbiguity(
            $validated['description'],
            $resolvedLocation,
            $authority
        );

        // 3. Routing & Status determination
        $now = now();
        $assignedTo = null;
        $autoTeamMemberIds = [];
        $slaDueAt = null;
        $slaPausedAt = null;

        if ($authority === 'central') {
            $scope = 'escalated_central';
            $status = TicketStatus::Redirected->value;
            $slaPausedAt = $now;
        } elseif ($ambiguityMsg !== null) {
            $scope = 'needs_clarification';
            $status = TicketStatus::Open->value;
            $slaPausedAt = $now;
        } else {
            $scope = 'internal_surabaya';
            $status = TicketStatus::Open->value;
            $teamPlan = $this->assignmentService->assignTeam($validated['category'], $validated['service_item']);
            $assignedTo = $teamPlan['pic']?->id;
            $autoTeamMemberIds = collect($teamPlan['members'])->pluck('id')->all();

            // SLA Hours based on priority
            $hours = match ($validated['priority']) {
                'urgent' => 4,
                'high' => 12,
                'medium' => 24,
                default => 48,
            };
            $slaDueAt = $now->copy()->addHours($hours);
        }

        // Short-window duplicate protection for double-tapped web submissions (15 seconds)
        $recentDuplicate = Ticket::where('user_id', Auth::id())
            ->where('source_channel', 'web')
            ->where('title', trim($validated['title']))
            ->where('description', trim($validated['description']))
            ->where('created_at', '>=', now()->subSeconds(15))
            ->latest()
            ->first();

        if ($recentDuplicate) {
            return redirect()->route('ticket.show', $recentDuplicate)
                ->with('success', "Tiket {$recentDuplicate->ticket_number} sudah tercatat.");
        }

        // 4. Create Ticket Record, Initial Message & SLA Logs Atomically
        $currentUser = $this->currentUser();
        $ticket = DB::transaction(function () use (
            $linkedItem,
            $linkedItemIds,
            $assignedTo,
            $autoTeamMemberIds,
            $validated,
            $authority,
            $scope,
            $status,
            $resolvedLocation,
            $attachmentPath,
            $slaDueAt,
            $slaPausedAt,
            $ambiguityMsg,
            $now,
            $currentUser,
        ): Ticket {
            $ticket = Ticket::create([
                'ticket_number' => Ticket::generateTicketNumber(),
                'user_id' => Auth::id(),
                'inventory_item_id' => $linkedItem?->id,
                'assigned_to' => $assignedTo,
                'category' => $validated['category'],
                'service_item' => $validated['service_item'],
                'authority' => $authority,
                'scope' => $scope,
                'status' => $status,
                'priority' => $validated['priority'],
                'location' => $resolvedLocation,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'attachment' => $attachmentPath,
                'source_channel' => 'web',
                'sla_due_at' => $slaDueAt,
                'sla_paused_at' => $slaPausedAt,
            ]);

            if (! empty($autoTeamMemberIds)) {
                $ticket->syncCollaborators($autoTeamMemberIds, null);
            }

            if (! empty($linkedItemIds)) {
                $ticket->syncInventoryItems($linkedItemIds);
                $this->inventorySync->syncFromTicket($ticket, $currentUser);
            }

            // 5. Initial User Message
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'sender_type' => 'user',
                'message' => $validated['description'],
                'attachment' => $attachmentPath,
            ]);

            // 6. Automated Luna Responses & SLA Logs
            if ($authority === 'central') {
                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => null,
                    'sender_type' => 'ai_luna',
                    'message' => "Halo! Saya **Luna AI** dari PuTI Surabaya. Laporan Anda telah kami terima dan tercatat dengan nomor **{$ticket->ticket_number}**.\n\nKarena layanan **{$ticket->service_item}** memerlukan sinkronisasi pada sistem terpusat, tim PuTI Surabaya sedang mengawal dan mengoordinasikan laporan Anda bersama tim sistem terpusat Telkom University. Perkembangan penanganan akan kami informasikan langsung di thread ini. 😊",
                ]);

                TicketSlaLog::create([
                    'ticket_id' => $ticket->id,
                    'paused_at' => $now,
                    'reason' => 'Koordinasi Sistem Terpusat',
                ]);
            } elseif ($ambiguityMsg !== null) {
                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => null,
                    'sender_type' => 'ai_luna',
                    'message' => $ambiguityMsg,
                ]);

                TicketSlaLog::create([
                    'ticket_id' => $ticket->id,
                    'paused_at' => $now,
                    'reason' => 'Menunggu Tanggapan Pelapor (Klarifikasi Informasi Kendala)',
                ]);
            }

            return $ticket;
        });

        return redirect()->route('ticket.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_number} berhasil dibuat!");
    }

    /**
     * User's Tickets List
     */
    public function myTickets(Request $request): View
    {
        $query = Ticket::where('user_id', Auth::id())
            ->with(['assignee', 'messages'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(10)->withQueryString();

        return view('pages.ticketing.my-tickets', compact('tickets'));
    }

    /**
     * Ticket Detail & Conversation Thread
     */
    public function show(Ticket $ticket): View
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        // Authorization check: User can only view their own ticket, unless staff
        if (! $isStaff && $ticket->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke tiket ini.');
        }

        $ticket->load(['user', 'assignee', 'collaborators', 'inventoryItem', 'inventoryItems', 'maintenances.inventoryItem', 'maintenances.performer', 'messages.user', 'slaLogs.creator']);
        $inventoryItems = InventoryItem::where('condition', '!=', 'retired')
            ->orderBy('asset_code')
            ->get();

        $canAssignTicket = $ticket->canBeAssignedBy($user);
        $assignablePicStaff = $canAssignTicket
            ? $this->assignmentService->eligibleTechnicians(picOnly: true)
            : collect();
        $assignableStaff = $canAssignTicket
            ? $this->assignmentService->eligibleTechnicians(picOnly: false)
            : collect();

        $hasAssignee = $ticket->assigned_to !== null && $ticket->assignee !== null;
        $canReplyToChat = ! $ticket->isFinalStatus() && (
            $hasAssignee
            || ($ticket->needsClarification() && $ticket->user_id === $user->id)
        );

        $linkedAssets = $ticket->linkedInventoryItems();
        $replacementIds = $linkedAssets
            ->map(static fn (InventoryItem $asset): ?int => $asset->pivot?->replacement_inventory_item_id ? (int) $asset->pivot->replacement_inventory_item_id : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $replacementAssetsMap = ! empty($replacementIds)
            ? InventoryItem::whereIn('id', $replacementIds)->get()->keyBy('id')
            : collect();

        $replacementCandidates = $isStaff
            ? InventoryItem::where('condition', InventoryCondition::Good->value)
                ->whereIn('status', [InventoryStatus::Spare->value, InventoryStatus::Active->value])
                ->orderBy('asset_code')
                ->get()
            : collect();

        return view('pages.ticketing.show', compact(
            'ticket',
            'isStaff',
            'inventoryItems',
            'canAssignTicket',
            'assignablePicStaff',
            'assignableStaff',
            'canReplyToChat',
            'replacementAssetsMap',
            'replacementCandidates',
        ));
    }

    /**
     * Reply to Ticket Thread
     */
    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        if (! $isStaff && $ticket->user_id !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        if ($ticket->isFinalStatus()) {
            throw ValidationException::withMessages([
                'message' => 'Tiket ini sudah selesai atau dibatalkan dan tidak dapat menerima balasan baru.',
            ]);
        }

        $hasAssignee = $ticket->assigned_to !== null && $ticket->assignee !== null;
        $isReporterClarifying = $ticket->needsClarification() && $ticket->user_id === $user->id;
        if (! $hasAssignee && ! $isReporterClarifying) {
            throw ValidationException::withMessages([
                'message' => 'Percakapan baru dapat dimulai setelah tiket ditugaskan ke teknisi PIC.',
            ]);
        }

        $validated = $request->validate([
            'message' => 'required|string|min:2',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,heic,heif,pdf|max:10240',
            'is_internal' => 'nullable|boolean',
        ]);

        $trimmedMessage = trim($validated['message']);
        $isInternal = $isStaff && $hasAssignee && $request->boolean('is_internal');

        if (! $request->hasFile('attachment')) {
            $recentDuplicate = TicketMessage::where('ticket_id', $ticket->id)
                ->where('user_id', $user->id)
                ->where('is_internal', $isInternal)
                ->whereNull('attachment')
                ->where('message', $trimmedMessage)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->exists();

            if ($recentDuplicate) {
                return back()->with('success', 'Balasan berhasil dikirim.');
            }
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('tickets/attachments', 'public');
        }

        $isCollaborator = $ticket->collaborators()->where('users.id', $user->id)->exists();
        $isActingAsReporter = ($ticket->user_id === $user->id)
            && ((int) $ticket->assigned_to !== (int) $user->id)
            && ! $isCollaborator
            && ! $isInternal;
        $senderType = ($isStaff && ! $isActingAsReporter) ? 'staff' : 'user';

        DB::transaction(function () use ($ticket, $user, $senderType, $trimmedMessage, $attachmentPath, $isInternal): void {
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => $senderType,
                'message' => $trimmedMessage,
                'attachment' => $attachmentPath,
                'is_internal' => $isInternal,
            ]);

            // If reporter replies while ticket was waiting for clarification, resume SLA and activate ticket
            if ($senderType === 'user' && $ticket->needsClarification()) {
                $now = now();
                $pausedMinutes = 0;

                if ($ticket->sla_paused_at) {
                    $pausedMinutes = (int) $ticket->sla_paused_at->diffInMinutes($now);
                }

                // Close active SLA pause log
                $activeLog = $ticket->slaLogs()->whereNull('resumed_at')->latest()->first();
                if ($activeLog) {
                    $activeLog->update([
                        'resumed_at' => $now,
                        'duration_minutes' => $pausedMinutes,
                    ]);
                }

                // Push SLA due date forward
                $newDueAt = $ticket->sla_due_at ? $ticket->sla_due_at->copy()->addMinutes($pausedMinutes) : $now->copy()->addHours(24);

                // Auto-assign team if not assigned
                $assigneeId = $ticket->assigned_to;
                $autoMemberIds = [];
                if (! $assigneeId) {
                    $teamPlan = $this->assignmentService->assignTeam($ticket->category, $ticket->service_item);
                    $assigneeId = $teamPlan['pic']?->id;
                    $autoMemberIds = collect($teamPlan['members'])->pluck('id')->all();
                }

                $ticket->update([
                    'status' => TicketStatus::Open->value,
                    'scope' => 'internal_surabaya',
                    'assigned_to' => $assigneeId,
                    'sla_due_at' => $newDueAt,
                    'sla_paused_at' => null,
                ]);

                if (! empty($autoMemberIds)) {
                    $ticket->syncCollaborators($autoMemberIds, null);
                }

                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => null,
                    'sender_type' => 'system',
                    'message' => 'ℹ️ **Sistem:** Pelapor telah memberikan informasi tambahan. Tiket aktif kembali dan SLA dilanjutkan.',
                ]);
            }
        });

        return back()->with('success', 'Balasan berhasil dikirim.');
    }

    /**
     * Assign, reassign, or unassign ticket PIC and optional team collaborators.
     * Authorized for super-admin, unit-head (assign-ticket), or the current ticket PIC.
     */
    public function assign(AssignTicketTeamRequest $request, Ticket $ticket): RedirectResponse
    {
        $user = $this->currentUser();

        if ($ticket->isFinalStatus()) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Tiket yang sudah selesai atau dibatalkan tidak dapat diubah penugasannya.',
            ]);
        }

        $validated = $request->validated();
        $newAssigneeId = isset($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        $newAssignee = null;

        if ($newAssigneeId !== null) {
            $newAssignee = User::find($newAssigneeId);

            if (! $newAssignee || ! $newAssignee->is_active || ! $newAssignee->isTicketingStaff()) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'Teknisi yang dipilih harus merupakan akun staf PuTI yang aktif.',
                ]);
            }

            if (! $newAssignee->canBeTicketPic()) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'Pengguna yang dipilih tidak diizinkan menjadi PIC tiket.',
                ]);
            }
        }

        $currentAssigneeId = $ticket->assigned_to !== null ? (int) $ticket->assigned_to : null;
        $currentMemberIds = $ticket->collaborators()->pluck('users.id')->map(static fn ($id): int => (int) $id)->all();
        sort($currentMemberIds);

        $teamSubmitted = $request->has('team_member_ids') || $request->boolean('sync_team');
        if ($teamSubmitted) {
            $rawIds = array_values(array_unique(array_filter(
                array_map('intval', $validated['team_member_ids'] ?? []),
                static fn (int $id): bool => $id > 0 && $id !== $newAssigneeId
            )));

            $candidateMembers = empty($rawIds) ? collect() : User::with('roles')->whereIn('id', $rawIds)->get()->keyBy('id');
            foreach ($rawIds as $memberId) {
                $member = $candidateMembers->get($memberId);
                if (! $member || ! $member->is_active || ! $member->isTicketingStaff()) {
                    throw ValidationException::withMessages([
                        'team_member_ids' => 'Seluruh anggota tim harus merupakan akun staf atau student staff PuTI yang aktif.',
                    ]);
                }
            }

            $nextMemberIds = $rawIds;
            $nextMembers = $rawIds ? $candidateMembers->only($rawIds)->values() : collect();
        } else {
            $nextMemberIds = array_values(array_filter(
                $currentMemberIds,
                static fn (int $id): bool => $id !== $newAssigneeId
            ));
            $nextMembers = empty($nextMemberIds) ? collect() : User::whereIn('id', $nextMemberIds)->get();
        }

        $sortedNextMemberIds = $nextMemberIds;
        sort($sortedNextMemberIds);

        $picChanged = $currentAssigneeId !== $newAssigneeId;
        $teamChanged = $currentMemberIds !== $sortedNextMemberIds;

        if (! $picChanged && ! $teamChanged) {
            return back()->with('success', 'Penugasan tim tidak berubah.');
        }

        $previousAssigneeName = $ticket->assignee()->withTrashed()->first()?->name;

        DB::transaction(function () use ($request, $ticket, $newAssigneeId, $newAssignee, $nextMemberIds, $nextMembers, $previousAssigneeName, $picChanged, $teamChanged, $user): void {
            if ($teamChanged) {
                $ticket->syncCollaborators($nextMemberIds, $user->id);
                $ticket->unsetRelation('collaborators');
            }

            if ($picChanged) {
                $ticket->update([
                    'assigned_to' => $newAssigneeId,
                ]);
            }

            $parts = [];
            if ($picChanged) {
                if ($newAssignee && $previousAssigneeName) {
                    $parts[] = "**Penugasan Teknisi:** PIC dialihkan dari **{$previousAssigneeName}** kepada **{$newAssignee->name}** oleh **{$user->name}**.";
                } elseif ($newAssignee) {
                    $parts[] = "**Penugasan Teknisi:** Tiket ditugaskan kepada **{$newAssignee->name}** oleh **{$user->name}**.";
                } elseif ($previousAssigneeName) {
                    $parts[] = "**Penugasan Teknisi:** Penugasan teknisi (**{$previousAssigneeName}**) dilepas oleh **{$user->name}**.";
                } else {
                    $parts[] = "**Penugasan Teknisi:** Penugasan teknisi dilepas oleh **{$user->name}**.";
                }
            }

            if ($teamChanged) {
                $memberNames = $nextMembers->pluck('name')->sort()->values()->all();
                $parts[] = ! empty($memberNames)
                    ? '**Anggota Tim:** '.implode(', ', $memberNames)." (diperbarui oleh {$user->name})."
                    : "**Anggota Tim:** Daftar anggota tim tambahan dikosongkan oleh {$user->name}.";
            }

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'system',
                'message' => implode("\n", $parts),
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'ticket.team_updated',
                'model_type' => Ticket::class,
                'model_id' => $ticket->id,
                'new_values' => [
                    'assigned_to' => $newAssigneeId,
                    'team_member_ids' => $nextMemberIds,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            if (! $picChanged && $teamChanged) {
                $freshTicket = $ticket->fresh(['assignee', 'collaborators']);
                if ($freshTicket) {
                    TicketStatusUpdated::dispatch($freshTicket);
                }
            }
        });

        if ($picChanged) {
            $flashMessage = $newAssignee
                ? "Tiket berhasil ditugaskan kepada {$newAssignee->name}."
                : 'Penugasan teknisi PIC berhasil dilepas.';
        } else {
            $flashMessage = 'Anggota tim tiket berhasil diperbarui.';
        }

        return back()->with('success', $flashMessage);
    }

    /**
     * Remove a single collaborator from the ticket team.
     */
    public function removeTeamMember(Request $request, Ticket $ticket, User $member): RedirectResponse
    {
        $user = $this->currentUser();

        if (! $ticket->canBeAssignedBy($user)) {
            abort(403, 'Hanya PIC tiket, Kepala Unit, atau Super Admin yang dapat mengubah tim tiket.');
        }

        if ($ticket->isFinalStatus()) {
            return back()->withErrors(['team_member_ids' => 'Tiket yang sudah selesai atau dibatalkan tidak dapat diubah timnya.']);
        }

        if (! $ticket->collaborators()->where('users.id', $member->id)->exists()) {
            return back()->with('success', 'Anggota tim tidak ditemukan pada tiket ini.');
        }

        DB::transaction(function () use ($request, $ticket, $member, $user): void {
            $ticket->collaborators()->detach($member->id);
            $ticket->unsetRelation('collaborators');

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'system',
                'message' => "**Anggota Tim:** {$member->name} dilepas dari tim oleh **{$user->name}**.",
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'ticket.team_member_removed',
                'model_type' => Ticket::class,
                'model_id' => $ticket->id,
                'new_values' => ['removed_user_id' => $member->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            $freshTicket = $ticket->fresh(['assignee', 'collaborators']);
            if ($freshTicket) {
                TicketStatusUpdated::dispatch($freshTicket);
            }
        });

        return back()->with('success', "{$member->name} dihapus dari anggota tim.");
    }

    /**
     * Update Ticket Status (Technician only)
     */
    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        if (! $isStaff) {
            abort(403, 'Hanya staf yang dapat mengubah status tiket.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'central_ticket_ref' => ['nullable', 'string', 'max:100'],
            // Form selalu mengirim field batal (cuma disembunyikan x-show), jadi abaikan kecuali status = canceled.
            'cancel_reason' => ['exclude_unless:status,canceled', 'required', 'in:user_withdrawn,transferred_unit'],
            'transferred_unit' => ['exclude_unless:status,canceled', 'nullable', 'required_if:cancel_reason,transferred_unit', 'string', 'max:150'],
            'status_note' => ['nullable', 'required_if:status,failed', 'string', 'min:5', 'max:1000'],
            'asset_outcomes' => ['nullable', 'array'],
            'asset_outcomes.*.action' => ['required_with:asset_outcomes', Rule::enum(TicketAssetResolution::class)],
            'asset_outcomes.*.replacement_inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'asset_outcomes.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        $currentEnum = $ticket->statusEnum() ?? TicketStatus::Open;
        $newEnum = TicketStatus::from($validated['status']);

        if ($currentEnum === $newEnum || ! $currentEnum->canTransitionTo($newEnum)) {
            throw ValidationException::withMessages([
                'status' => "Perubahan status dari {$currentEnum->label()} ke {$newEnum->label()} tidak diizinkan.",
            ]);
        }

        $normalizedOutcomes = [];
        if (in_array($newEnum, [TicketStatus::Finished, TicketStatus::Failed], true) && ! empty($validated['asset_outcomes'])) {
            $linkedIds = $ticket->linkedInventoryItems()->pluck('id')->all();
            $claimedReplacements = [];

            foreach ($validated['asset_outcomes'] as $rawItemId => $outcome) {
                $itemId = (int) $rawItemId;
                if (! in_array($itemId, $linkedIds, true)) {
                    continue;
                }

                $action = (string) ($outcome['action'] ?? '');
                $replacementId = ! empty($outcome['replacement_inventory_item_id'])
                    ? (int) $outcome['replacement_inventory_item_id']
                    : null;

                if ($action === TicketAssetResolution::Replaced->value) {
                    if ($replacementId === null) {
                        throw ValidationException::withMessages([
                            "asset_outcomes.{$itemId}.replacement_inventory_item_id" => 'Aset pengganti wajib dipilih ketika status aset adalah Diganti Aset Lain.',
                        ]);
                    }

                    if ($replacementId === $itemId) {
                        throw ValidationException::withMessages([
                            "asset_outcomes.{$itemId}.replacement_inventory_item_id" => 'Aset pengganti tidak boleh sama dengan aset yang rusak.',
                        ]);
                    }

                    if (in_array($replacementId, $claimedReplacements, true)) {
                        throw ValidationException::withMessages([
                            "asset_outcomes.{$itemId}.replacement_inventory_item_id" => 'Satu aset pengganti hanya dapat menggantikan satu aset rusak dalam tiket yang sama.',
                        ]);
                    }

                    $replacement = InventoryItem::find($replacementId);
                    if (! $replacement
                        || $replacement->status === InventoryStatus::Retired->value
                        || in_array($replacement->condition, [InventoryCondition::Retired->value, InventoryCondition::Damaged->value], true)
                    ) {
                        throw ValidationException::withMessages([
                            "asset_outcomes.{$itemId}.replacement_inventory_item_id" => 'Aset pengganti harus berada dalam kondisi baik dan bukan aset rusak atau afkir.',
                        ]);
                    }

                    $claimedReplacements[] = $replacementId;
                }

                $normalizedOutcomes[$itemId] = [
                    'action' => $action,
                    'replacement_inventory_item_id' => $replacementId,
                    'note' => isset($outcome['note']) ? trim((string) $outcome['note']) : null,
                ];
            }
        }

        $now = now();
        $updateData = [
            'status' => $newEnum->value,
        ];

        if (! empty($validated['central_ticket_ref'])) {
            $updateData['central_ticket_ref'] = $validated['central_ticket_ref'];
        }

        if (! empty($validated['status_note'])) {
            $updateData['status_note'] = $validated['status_note'];
        }

        if ($newEnum === TicketStatus::Canceled) {
            $updateData['cancel_reason'] = $validated['cancel_reason'];
            $updateData['transferred_unit'] = $validated['cancel_reason'] === 'transferred_unit'
                ? $validated['transferred_unit']
                : null;
        }

        if ($newEnum === TicketStatus::Redirected) {
            $updateData['scope'] = 'escalated_central';
            $updateData['authority'] = 'central';
        } elseif ($currentEnum === TicketStatus::Redirected && $newEnum === TicketStatus::InProgress) {
            $updateData['scope'] = 'internal_surabaya';
            $updateData['authority'] = 'local';
        } elseif ($ticket->scope === 'needs_clarification' && $newEnum === TicketStatus::InProgress) {
            $updateData['scope'] = 'internal_surabaya';
        }

        // SLA Handling based on transition
        if ($newEnum->stopsSla()) {
            $updateData['resolved_at'] = $now;
        } elseif ($currentEnum === TicketStatus::Failed && $newEnum === TicketStatus::InProgress) {
            $updateData['resolved_at'] = null;
        }

        // Auto claim ticket if staff moves it to in_progress and not assigned
        if ($newEnum === TicketStatus::InProgress && ! $ticket->assigned_to) {
            $updateData['assigned_to'] = $user->id;
        }

        DB::transaction(function () use (
            $ticket,
            $user,
            $newEnum,
            $now,
            $validated,
            $updateData,
            $normalizedOutcomes
        ): void {
            if ($newEnum->pausesSla() && ! $ticket->sla_paused_at) {
                $updateData['sla_paused_at'] = $now;

                TicketSlaLog::create([
                    'ticket_id' => $ticket->id,
                    'paused_at' => $now,
                    'reason' => 'Koordinasi Sistem Terpusat',
                    'created_by' => $user->id,
                ]);
            } elseif (! $newEnum->pausesSla() && $ticket->sla_paused_at) {
                $duration = (int) $ticket->sla_paused_at->diffInMinutes($now);
                if ($ticket->sla_due_at && ! $newEnum->stopsSla()) {
                    $updateData['sla_due_at'] = $ticket->sla_due_at->copy()->addMinutes($duration);
                } elseif (! $ticket->sla_due_at && $newEnum === TicketStatus::InProgress) {
                    $updateData['sla_due_at'] = $now->copy()->addHours(24);
                }

                $activeLog = $ticket->slaLogs()->whereNull('resumed_at')->latest()->first();
                if ($activeLog) {
                    $activeLog->update([
                        'resumed_at' => $now,
                        'duration_minutes' => $duration,
                    ]);
                }

                $updateData['sla_paused_at'] = null;
            }

            $ticket->update($updateData);
            $assetSummaries = $this->inventorySync->syncFromTicket(
                $ticket,
                $user,
                $validated['status_note'] ?? null,
                $normalizedOutcomes
            );

            $detailNote = '';
            if ($newEnum === TicketStatus::Canceled) {
                if ($ticket->cancel_reason === 'transferred_unit' && $ticket->transferred_unit) {
                    $detailNote = " (Dialihkan ke unit kampus: **{$ticket->transferred_unit}**)";
                } else {
                    $detailNote = ' (Dibatalkan / diselesaikan mandiri oleh pelapor)';
                }
            }
            if (! empty($validated['status_note'])) {
                $detailNote .= "\n\n*Catatan:* {$validated['status_note']}";
            }
            if (! empty($assetSummaries) && in_array($newEnum, [TicketStatus::Finished, TicketStatus::Failed], true)) {
                $detailNote .= "\n\n**Ringkasan Aset:**\n• ".implode("\n• ", $assetSummaries);
            }

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'system',
                'message' => "ℹ️ **Status Diperbarui:** Status tiket diubah menjadi **{$ticket->user_status_label}** oleh **{$user->name}**{$detailNote}.",
            ]);
        });

        return back()->with('success', 'Status tiket berhasil diperbarui.');
    }

    /**
     * Self-Cancel Ticket (Reporter only, while status is open)
     */
    public function cancel(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $this->currentUser();

        if ($ticket->user_id !== $user->id) {
            abort(403, 'Hanya pelapor yang dapat membatalkan tiket ini.');
        }

        if ($ticket->status !== TicketStatus::Open->value) {
            throw ValidationException::withMessages([
                'status' => 'Tiket hanya dapat dibatalkan selama berstatus Diterima (Open).',
            ]);
        }

        $validated = $request->validate([
            'status_note' => 'nullable|string|max:500',
        ]);

        $now = now();

        if ($ticket->sla_paused_at) {
            $duration = (int) $ticket->sla_paused_at->diffInMinutes($now);
            $activeLog = $ticket->slaLogs()->whereNull('resumed_at')->latest()->first();
            if ($activeLog) {
                $activeLog->update([
                    'resumed_at' => $now,
                    'duration_minutes' => $duration,
                ]);
            }
        }

        $ticket->update([
            'status' => TicketStatus::Canceled->value,
            'cancel_reason' => 'user_withdrawn',
            'status_note' => $validated['status_note'] ?? null,
            'sla_paused_at' => null,
            'resolved_at' => $now,
        ]);

        $this->inventorySync->syncFromTicket($ticket, $user, $validated['status_note'] ?? null);

        $noteSuffix = ! empty($validated['status_note']) ? "\n\n*Catatan pelapor:* {$validated['status_note']}" : '';

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'sender_type' => 'system',
            'message' => "🚫 **Tiket Dibatalkan:** Pelapor (**{$user->name}**) membatalkan tiket ini karena kendala telah teratasi atau tidak lagi memerlukan penanganan.{$noteSuffix}",
        ]);

        return back()->with('success', 'Tiket berhasil dibatalkan.');
    }

    /**
     * Manual Override Scope (Technician only)
     */
    public function overrideScope(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        if (! $isStaff) {
            abort(403, 'Akses ditolak.');
        }

        if ($ticket->isFinalStatus()) {
            throw ValidationException::withMessages([
                'scope' => 'Tiket yang sudah selesai atau dibatalkan tidak dapat diubah wewenangnya.',
            ]);
        }

        $validated = $request->validate([
            'scope' => 'required|in:internal_surabaya,escalated_central',
            'override_notes' => 'required|string|min:5',
            'central_ticket_ref' => 'nullable|string|max:100',
        ]);

        $now = now();
        $newScope = $validated['scope'];

        if ($newScope === 'escalated_central') {
            $ticket->update([
                'scope' => 'escalated_central',
                'status' => TicketStatus::Redirected->value,
                'authority' => 'central',
                'override_notes' => $validated['override_notes'],
                'central_ticket_ref' => $validated['central_ticket_ref'] ?? $ticket->central_ticket_ref,
                'sla_paused_at' => $now,
            ]);

            TicketSlaLog::create([
                'ticket_id' => $ticket->id,
                'paused_at' => $now,
                'reason' => 'Manual Override: Dialihkan ke Koordinasi Sistem Terpusat ('.$validated['override_notes'].')',
                'created_by' => $user->id,
            ]);

            $refText = $ticket->central_ticket_ref ? " (No. Rujukan Pusat: #{$ticket->central_ticket_ref})" : '';
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'system',
                'message' => "🔄 **Pengalihan Wewenang:** Tiket dialihkan ke **Koordinasi Sistem Terpusat**{$refText}.\n\n*Catatan teknisi:* {$validated['override_notes']}",
            ]);
        } else {
            // Revert back to local Surabaya
            $newDueAt = $ticket->sla_due_at;
            if ($ticket->sla_paused_at) {
                $duration = (int) $ticket->sla_paused_at->diffInMinutes($now);
                $newDueAt = $ticket->sla_due_at
                    ? $ticket->sla_due_at->copy()->addMinutes($duration)
                    : $now->copy()->addHours(24);

                $activeLog = $ticket->slaLogs()->whereNull('resumed_at')->latest()->first();
                if ($activeLog) {
                    $activeLog->update([
                        'resumed_at' => $now,
                        'duration_minutes' => $duration,
                    ]);
                }
            } elseif (! $newDueAt) {
                $newDueAt = $now->copy()->addHours(24);
            }

            $ticket->update([
                'scope' => 'internal_surabaya',
                'status' => TicketStatus::InProgress->value,
                'authority' => 'local',
                'override_notes' => $validated['override_notes'],
                'sla_due_at' => $newDueAt,
                'sla_paused_at' => null,
                'assigned_to' => $ticket->assigned_to ?: $user->id,
            ]);

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'system',
                'message' => "🔄 **Pengalihan Wewenang:** Tiket ditarik kembali untuk **ditangani secara lokal** oleh teknisi PuTI Surabaya.\n\n*Catatan teknisi:* {$validated['override_notes']}",
            ]);
        }

        $this->inventorySync->syncFromTicket($ticket, $user, $validated['override_notes']);

        return back()->with('success', 'Wewenang tiket berhasil dialihkan.');
    }

    /**
     * Link or Unlink Inventory Asset on Ticket (Technician only)
     */
    public function linkInventory(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        if (! $isStaff) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'inventory_item_id' => 'nullable|exists:inventory_items,id',
            'inventory_item_ids' => 'nullable|array',
            'inventory_item_ids.*' => 'integer|exists:inventory_items,id',
        ]);

        $newIds = $validated['inventory_item_ids'] ?? [];
        if (! empty($validated['inventory_item_id'])) {
            $newIds[] = (int) $validated['inventory_item_id'];
        }
        $newIds = array_values(array_unique(array_filter(
            array_map('intval', $newIds),
            static fn (int $id): bool => $id > 0,
        )));

        DB::transaction(function () use ($ticket, $newIds, $user): void {
            $previousAssets = $ticket->linkedInventoryItems();
            $previousIds = $previousAssets->pluck('id')->all();
            $previousStatusesByItemId = $previousAssets
                ->mapWithKeys(static fn (InventoryItem $asset): array => [$asset->id => $asset->pivot?->previous_status])
                ->all();
            $detachedIds = array_values(array_diff($previousIds, $newIds));

            $ticket->syncInventoryItems($newIds);

            if (! empty($detachedIds)) {
                $this->inventorySync->detachAssetsFromTicket($ticket, $detachedIds, $user, $previousStatusesByItemId);
            }

            if (! empty($newIds)) {
                $this->inventorySync->syncFromTicket($ticket, $user);

                $linkedAssets = $ticket->linkedInventoryItems();
                $summary = $linkedAssets
                    ->map(static fn (InventoryItem $asset): string => "{$asset->asset_code} ({$asset->name})")
                    ->implode(', ');
                $count = $linkedAssets->count();

                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'sender_type' => 'system',
                    'message' => "📦 **Sinkronisasi Inventaris:** Tiket ditautkan ke **{$count} aset**: {$summary} oleh **{$user->name}**.",
                ]);
            } else {
                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'sender_type' => 'system',
                    'message' => "📦 **Sinkronisasi Inventaris:** Seluruh tautan aset inventaris dilepas oleh **{$user->name}**.",
                ]);
            }
        });

        return back()->with('success', 'Tautan aset inventaris berhasil diperbarui.');
    }

    /**
     * Update a single linked asset's status/condition directly from the ticket (mid-ticket).
     */
    public function updateAssetOutcome(Request $request, Ticket $ticket, InventoryItem $inventoryItem): RedirectResponse
    {
        $user = $this->currentUser();
        if (! $user->isTicketingStaff()) {
            abort(403, 'Hanya staf yang dapat memperbarui status aset pada tiket.');
        }

        if ($ticket->isFinalStatus()) {
            throw ValidationException::withMessages([
                'action' => 'Tiket yang sudah final tidak dapat mengubah status aset tertaut.',
            ]);
        }

        $linkedIds = $ticket->linkedInventoryItems()->pluck('id')->all();
        if (! in_array($inventoryItem->id, $linkedIds, true)) {
            abort(404, 'Aset inventaris tidak tertaut pada tiket ini.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:in_progress,repaired,replaced,needs_procurement,damaged'],
            'replacement_inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $action = (string) $validated['action'];
        $replacementId = ! empty($validated['replacement_inventory_item_id'])
            ? (int) $validated['replacement_inventory_item_id']
            : null;
        $note = isset($validated['note']) && trim((string) $validated['note']) !== ''
            ? trim((string) $validated['note'])
            : null;

        if ($action === TicketAssetResolution::Replaced->value) {
            if ($replacementId === null) {
                throw ValidationException::withMessages([
                    'replacement_inventory_item_id' => 'Aset pengganti wajib dipilih ketika status aset adalah Diganti Aset Lain.',
                ]);
            }

            if ($replacementId === $inventoryItem->id) {
                throw ValidationException::withMessages([
                    'replacement_inventory_item_id' => 'Aset pengganti tidak boleh sama dengan aset yang rusak.',
                ]);
            }

            $replacement = InventoryItem::find($replacementId);
            if (! $replacement
                || $replacement->status === InventoryStatus::Retired->value
                || in_array($replacement->condition, [InventoryCondition::Retired->value, InventoryCondition::Damaged->value], true)
            ) {
                throw ValidationException::withMessages([
                    'replacement_inventory_item_id' => 'Aset pengganti harus berada dalam kondisi baik dan bukan aset rusak atau afkir.',
                ]);
            }
        }

        DB::transaction(function () use ($ticket, $inventoryItem, $action, $replacementId, $note, $user): void {
            if ($action === 'in_progress') {
                $summary = $this->inventorySync->markAssetInProgress($ticket, $inventoryItem, $user, $note);
            } else {
                $summary = $this->inventorySync->applyAssetResolution(
                    $ticket,
                    $inventoryItem,
                    TicketAssetResolution::from($action),
                    $user,
                    $replacementId,
                    $note
                );
            }

            $noteSuffix = $note ? "\n\n*Catatan:* {$note}" : '';
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'system',
                'message' => "📦 **Update Status Aset:** {$summary} oleh **{$user->name}**{$noteSuffix}.",
            ]);
        });

        return back()->with('success', "Status aset {$inventoryItem->asset_code} berhasil diperbarui.");
    }

    /**
     * NOC Tasks Board for Technicians
     */
    public function tasks(Request $request): View
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        if (! $isStaff) {
            abort(403, 'Halaman ini khusus untuk staf dan teknisi PuTI.');
        }

        $tab = $request->query('tab', 'all');
        $finalStatuses = [TicketStatus::Finished->value, TicketStatus::Canceled->value];

        $query = Ticket::with(['user', 'assignee', 'collaborators'])->orderByUrgency();

        match ($tab) {
            'my_tasks' => $query->assignedToMember((int) $user->id)->whereNotIn('status', $finalStatuses),
            'unassigned' => $query->whereNull('assigned_to')->whereNotIn('status', $finalStatuses),
            'open' => $query->where('status', TicketStatus::Open->value),
            'in_progress' => $query->where('status', TicketStatus::InProgress->value),
            'redirected' => $query->where('status', TicketStatus::Redirected->value),
            'finished' => $query->where('status', TicketStatus::Finished->value),
            'failed' => $query->where('status', TicketStatus::Failed->value),
            'canceled' => $query->where('status', TicketStatus::Canceled->value),
            default => $query->whereNotIn('status', $finalStatuses),
        };

        $tickets = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => Ticket::whereNotIn('status', $finalStatuses)->count(),
            'my_tasks' => Ticket::assignedToMember((int) $user->id)->whereNotIn('status', $finalStatuses)->count(),
            'unassigned' => Ticket::whereNull('assigned_to')->whereNotIn('status', $finalStatuses)->count(),
            'open' => Ticket::where('status', TicketStatus::Open->value)->count(),
            'in_progress' => Ticket::where('status', TicketStatus::InProgress->value)->count(),
            'redirected' => Ticket::where('status', TicketStatus::Redirected->value)->count(),
            'finished' => Ticket::where('status', TicketStatus::Finished->value)->count(),
            'failed' => Ticket::where('status', TicketStatus::Failed->value)->count(),
            'canceled' => Ticket::where('status', TicketStatus::Canceled->value)->count(),
        ];

        $eligibleTechnicians = $user->can('assign-ticket')
            ? $this->assignmentService->eligibleTechnicians(picOnly: true)
            : collect();

        return view('pages.ticketing.tasks', compact('tickets', 'tab', 'counts', 'eligibleTechnicians'));
    }

    /**
     * Controlled bulk technician assignment on NOC Tasks Board.
     */
    public function bulkAssign(BulkAssignTicketsRequest $request): RedirectResponse
    {
        $actor = $this->currentUser();
        $ticketIds = array_values(array_unique(array_map('intval', $request->validated('ticket_ids'))));
        $assigneeId = (int) $request->validated('assigned_to');

        $assignee = $this->assignmentService->eligibleTechnicians(picOnly: true)->firstWhere('id', $assigneeId);
        if (! $assignee) {
            return back()->withErrors(['assigned_to' => 'Teknisi yang dipilih tidak valid, tidak aktif, atau tidak diizinkan menjadi PIC.']);
        }

        $tickets = Ticket::whereIn('id', $ticketIds)->get();
        $assignedIds = [];
        $skippedCount = 0;

        DB::transaction(function () use ($tickets, $assignee, $actor, $request, &$assignedIds, &$skippedCount): void {
            foreach ($tickets as $ticket) {
                if ($ticket->isFinalStatus() || (int) $ticket->assigned_to === $assignee->id) {
                    $skippedCount++;

                    continue;
                }

                $ticket->collaborators()->detach($assignee->id);
                $ticket->unsetRelation('collaborators');
                $ticket->update(['assigned_to' => $assignee->id]);

                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $actor->id,
                    'sender_type' => 'system',
                    'message' => "**Penugasan Massal:** {$actor->name} menugaskan tiket ini kepada **{$assignee->name}**.",
                    'is_internal' => false,
                ]);

                $assignedIds[] = $ticket->id;
            }

            if (! empty($assignedIds)) {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'action' => 'ticket.bulk_assigned',
                    'model_type' => Ticket::class,
                    'model_id' => null,
                    'new_values' => [
                        'ticket_ids' => $assignedIds,
                        'assigned_to' => $assignee->id,
                        'skipped_count' => $skippedCount,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            }
        });

        if (empty($assignedIds)) {
            return back()->with('error', 'Tidak ada tiket yang diperbarui (tiket sudah selesai/dibatalkan atau sudah ditugaskan ke teknisi yang sama).');
        }

        $suffix = $skippedCount > 0 ? " ({$skippedCount} dilewati)" : '';

        return back()->with('success', count($assignedIds)." tiket berhasil ditugaskan kepada {$assignee->name}{$suffix}.");
    }

    /**
     * Poll endpoint for NOC audio chime & live counter
     */
    public function tasksPoll(): JsonResponse
    {
        $latestTicket = Ticket::latest()->first();
        $activeCount = Ticket::whereNotIn('status', [
            TicketStatus::Finished->value,
            TicketStatus::Canceled->value,
        ])->count();

        return response()->json([
            'latest_id' => $latestTicket?->id ?? 0,
            'latest_number' => $latestTicket?->ticket_number ?? '',
            'latest_title' => $latestTicket?->title ?? '',
            'latest_cat' => $latestTicket?->category ?? '',
            'active_count' => $activeCount,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Ticket History
     */
    public function history(Request $request): View
    {
        $user = $this->currentUser();
        $isStaff = $user->isTicketingStaff();

        $query = Ticket::with(['user', 'assignee'])->latest();

        if (! $isStaff) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('ticket_number', 'like', "%{$s}%")
                    ->orWhere('title', 'like', "%{$s}%")
                    ->orWhere('location', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(15)->withQueryString();
        $categories = array_keys(Ticket::SERVICES);

        return view('pages.ticketing.history', compact('tickets', 'categories', 'isStaff'));
    }

    /**
     * Interactive Luna AI Page
     */
    public function luna(): View
    {
        return view('pages.ticketing.luna');
    }

    /**
     * Luna AJAX Suggestion for Form
     */
    public function lunaSuggest(Request $request): JsonResponse
    {
        $text = $request->input('text', '');
        $suggestion = $this->lunaAi->suggestService($text);

        return response()->json([
            'success' => $suggestion !== null,
            'suggestion' => $suggestion,
        ]);
    }

    /**
     * Luna AJAX Interactive Chat
     */
    public function lunaChat(Request $request): JsonResponse
    {
        $message = $request->input('message', '');
        if (empty(trim($message))) {
            return response()->json(['reply' => 'Ada yang bisa saya bantu terkait layanan IT PuTI Surabaya? 😊']);
        }

        $reply = $this->lunaAi->chat($message);

        return response()->json([
            'reply' => $reply,
            'timestamp' => now()->format('H:i'),
        ]);
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
