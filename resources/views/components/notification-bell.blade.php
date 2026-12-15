@props([
    'variant' => 'navbar',
    'assignedCount' => 0,
    'assignedItems' => null,
    'unassignedCount' => 0,
    'unassignedItems' => null,
    'ticketTotalCount' => 0,
    'hasUrgentAssigned' => false,
])

@auth
    @php
        $assignedCount = (int) $assignedCount;
        $assignedItems = $assignedItems ?? collect();
        $unassignedCount = (int) $unassignedCount;
        $unassignedItems = $unassignedItems ?? collect();
        $ticketTotalCount = (int) ($ticketTotalCount ?: ($assignedCount + $unassignedCount));
        $hasUrgentAssigned = (bool) $hasUrgentAssigned;

        $persistedItems = $userNotifications ?? [];
        $persistedUnreadCount = (int) ($userUnreadNotificationsCount ?? 0);
        $persistedHasUrgent = (bool) ($userHasUrgentNotifications ?? false);

        $totalBadgeCount = $ticketTotalCount + $persistedUnreadCount;
        $hasUrgent = $hasUrgentAssigned || $persistedHasUrgent;

        $priorityBadgeStyles = [
            'urgent' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
            'high' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
            'medium' => 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
            'low' => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
        ];

        $notifTooltipParts = [];
        if ($variant === 'portal' && $ticketTotalCount > 0) {
            $notifTooltipParts[] = "Tiket aktif yang perlu ditangani ({$ticketTotalCount})";
        } else {
            if ($assignedCount > 0) {
                $notifTooltipParts[] = "{$assignedCount} tugas Anda";
            }
            if ($unassignedCount > 0) {
                $notifTooltipParts[] = "{$unassignedCount} belum ditugaskan";
            }
        }
        if ($persistedUnreadCount > 0) {
            $notifTooltipParts[] = "{$persistedUnreadCount} notifikasi belum dibaca";
        }
        $notifTooltip = ! empty($notifTooltipParts) ? implode(', ', $notifTooltipParts) : 'Notifikasi';

        $btnPadding = $variant === 'portal' ? 'p-2' : 'p-2.5';
        $iconSize = $variant === 'portal' ? 'text-base' : 'text-xl';
    @endphp

    <div class="relative" id="notifDropdownContainer" data-notification-bell>
        <button type="button" id="notifBellBtn" onclick="toggleNotifDropdown(event)" aria-label="Notifikasi"
            aria-expanded="false"
            title="{{ $notifTooltip }}"
            class="relative {{ $btnPadding }} rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-[0.98] transition duration-150 flex items-center justify-center">
            <iconify-icon id="notifBellIcon"
                icon="{{ $totalBadgeCount > 0 ? 'lucide:bell-ring' : 'lucide:bell' }}"
                class="{{ $iconSize }} {{ $totalBadgeCount > 0 ? 'text-telkom-600 dark:text-telkom-400' : 'text-gray-700 dark:text-gray-300' }}"
                aria-hidden="true"></iconify-icon>

            @if ($totalBadgeCount > 0)
                <span id="headerAssignedBadge"
                    data-notif-badge
                    data-ticket-count="{{ $ticketTotalCount }}"
                    class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full {{ $hasUrgent ? 'bg-rose-600' : 'bg-telkom-600' }} text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white dark:ring-gray-900">
                    {{ $totalBadgeCount > 99 ? '99+' : $totalBadgeCount }}
                </span>
            @endif

            <span id="notifUrgentPulse"
                class="{{ $persistedHasUrgent ? '' : 'hidden' }} absolute -top-1 -right-1 w-[18px] h-[18px] rounded-full bg-rose-500/60 animate-ping pointer-events-none motion-reduce:hidden"></span>

            <span id="notifUnreadDot"
                class="hidden absolute top-1.5 right-1.5 w-2 h-2 bg-telkom-600 rounded-full ring-2 ring-white dark:ring-gray-900"></span>
        </button>

        <div id="notifDropdownMenu"
            class="hidden opacity-0 scale-[0.97] transition duration-150 ease-out origin-top-right absolute right-0 mt-2 w-88 max-w-[calc(100vw-2rem)] rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-xl z-50 overflow-hidden">
            @if ($unassignedCount > 0)
                <div class="border-b border-gray-100 dark:border-gray-800">
                    <div
                        class="flex items-center justify-between px-4 py-2.5 bg-amber-50/70 dark:bg-amber-950/30 border-b border-gray-100 dark:border-gray-800">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                            Belum Ditugaskan ({{ $unassignedCount }})
                        </span>
                        <a href="{{ route('ticket.tasks', ['tab' => 'unassigned']) }}"
                            class="text-[11px] font-semibold text-telkom-600 hover:text-telkom-700 dark:text-telkom-400 transition">
                            Lihat Semua
                        </a>
                    </div>
                    <div class="max-h-40 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($unassignedItems as $unassignedTicket)
                            @php
                                $prio = strtolower((string) ($unassignedTicket->priority ?? 'low'));
                                $prioClass = $priorityBadgeStyles[$prio] ?? $priorityBadgeStyles['low'];
                            @endphp
                            <a href="{{ route('ticket.show', $unassignedTicket) }}"
                                class="block px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/60 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10px] font-bold text-gray-500 dark:text-gray-400">
                                        #{{ $unassignedTicket->ticket_number }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $prioClass }}">
                                        {{ $prio }}
                                    </span>
                                </div>
                                <p class="text-xs font-semibold text-gray-900 dark:text-white truncate mt-0.5">
                                    {{ $unassignedTicket->title }}
                                </p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($assignedCount > 0)
                <div class="border-b border-gray-100 dark:border-gray-800">
                    <div
                        class="flex items-center justify-between px-4 py-2.5 bg-gray-50/80 dark:bg-gray-950/60 border-b border-gray-100 dark:border-gray-800">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
                            Tugas Ditugaskan ({{ $assignedCount }})
                        </span>
                        <a href="{{ route('ticket.tasks', ['tab' => 'my_tasks']) }}"
                            class="text-[11px] font-semibold text-telkom-600 hover:text-telkom-700 dark:text-telkom-400 transition">
                            Lihat Semua
                        </a>
                    </div>
                    <div class="max-h-40 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($assignedItems as $assignedTicket)
                            @php
                                $prio = strtolower((string) ($assignedTicket->priority ?? 'low'));
                                $prioClass = $priorityBadgeStyles[$prio] ?? $priorityBadgeStyles['low'];
                            @endphp
                            <a href="{{ route('ticket.show', $assignedTicket) }}"
                                class="block px-4 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-800/60 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[10px] font-bold text-gray-500 dark:text-gray-400">
                                        #{{ $assignedTicket->ticket_number }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $prioClass }}">
                                        {{ $prio }}
                                    </span>
                                </div>
                                <p class="text-xs font-semibold text-gray-900 dark:text-white truncate mt-0.5">
                                    {{ $assignedTicket->title }}
                                </p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">Notifikasi</span>
                    <span id="notifUnreadPill"
                        class="{{ $persistedUnreadCount > 0 ? '' : 'hidden' }} px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-telkom-50 text-telkom-700 dark:bg-telkom-950/60 dark:text-telkom-300">
                        {{ $persistedUnreadCount }}
                    </span>
                </div>
                <button type="button" id="notifMarkAllBtn" onclick="markAllNotificationsRead()"
                    class="text-[11px] font-semibold text-gray-500 hover:text-telkom-600 dark:text-gray-400 dark:hover:text-telkom-400 transition disabled:opacity-40">
                    Tandai semua dibaca
                </button>
            </div>

            <div id="notifList" class="max-h-72 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                <div id="notifEmptyState" class="px-4 py-6 text-center text-xs text-gray-400">
                    Belum ada notifikasi.
                </div>
            </div>
        </div>
    </div>

    @once
        @push('scripts')
            <script>
                function toggleNotifDropdown(event) {
                    event.stopPropagation();
                    const dropdown = document.getElementById('notifDropdownMenu');
                    const btn = document.getElementById('notifBellBtn');
                    const dot = document.getElementById('notifUnreadDot');
                    if (!dropdown) return;

                    if (dropdown.classList.contains('hidden')) {
                        dropdown.classList.remove('hidden');
                        void dropdown.offsetWidth;
                        dropdown.classList.remove('opacity-0', 'scale-[0.97]');
                        if (btn) btn.setAttribute('aria-expanded', 'true');
                        if (dot) dot.classList.add('hidden');
                    } else {
                        hideNotifDropdown();
                    }
                }

                function hideNotifDropdown() {
                    const dropdown = document.getElementById('notifDropdownMenu');
                    const btn = document.getElementById('notifBellBtn');
                    if (!dropdown || dropdown.classList.contains('hidden')) return;
                    dropdown.classList.add('opacity-0', 'scale-[0.97]');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                    setTimeout(() => {
                        dropdown.classList.add('hidden');
                    }, 150);
                }

                document.addEventListener('click', function(event) {
                    const notifContainer = document.getElementById('notifDropdownContainer');
                    const notifDropdown = document.getElementById('notifDropdownMenu');
                    if (notifContainer && notifDropdown && !notifContainer.contains(event.target) && !notifDropdown.classList.contains('hidden')) {
                        hideNotifDropdown();
                    }
                });

                (function() {
                    const userId = @js(auth()->id());
                    const csrfToken = document.head?.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());
                    const readAllUrl = @js(route('notifications.read-all'));
                    const readBaseUrl = @js(url('/notifications'));
                    const ticketCount = @js($ticketTotalCount);
                    const ticketHasUrgent = @js($hasUrgentAssigned);

                    let notifications = @js($persistedItems);
                    if (!Array.isArray(notifications)) {
                        notifications = [];
                    }
                    let unreadCount = @js($persistedUnreadCount);
                    let markAllInFlight = false;

                    function isSafeUrl(url) {
                        if (typeof url !== 'string' || !url.trim()) return false;
                        return url.startsWith('/') || url.startsWith('http://') || url.startsWith('https://');
                    }

                    function updateBadgeUI() {
                        const total = ticketCount + unreadCount;
                        const bellBtn = document.getElementById('notifBellBtn');
                        let badge = document.querySelector('[data-notif-badge]');
                        const bellIcon = document.getElementById('notifBellIcon');
                        const pill = document.getElementById('notifUnreadPill');
                        const pulse = document.getElementById('notifUrgentPulse');
                        const markAllBtn = document.getElementById('notifMarkAllBtn');

                        const hasUrgentUnread = notifications.some((item) => !item.is_read && item.severity === 'urgent');
                        const isUrgent = ticketHasUrgent || hasUrgentUnread;

                        if (total > 0 && !badge && bellBtn) {
                            badge = document.createElement('span');
                            badge.setAttribute('data-notif-badge', '');
                            badge.setAttribute('data-ticket-count', String(ticketCount));
                            badge.className = 'absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white dark:ring-gray-900';
                            bellBtn.appendChild(badge);
                        }

                        if (badge) {
                            badge.textContent = total > 99 ? '99+' : String(total);
                            badge.classList.toggle('hidden', total <= 0);
                            badge.classList.toggle('bg-rose-600', isUrgent);
                            badge.classList.toggle('bg-telkom-600', !isUrgent);
                        }

                        if (bellIcon) {
                            bellIcon.setAttribute('icon', total > 0 ? 'lucide:bell-ring' : 'lucide:bell');
                            bellIcon.classList.toggle('text-telkom-600', total > 0);
                            bellIcon.classList.toggle('dark:text-telkom-400', total > 0);
                            bellIcon.classList.toggle('text-gray-700', total <= 0);
                            bellIcon.classList.toggle('dark:text-gray-300', total <= 0);
                        }

                        if (pulse) {
                            pulse.classList.toggle('hidden', !hasUrgentUnread);
                        }

                        if (pill) {
                            pill.textContent = String(unreadCount);
                            pill.classList.toggle('hidden', unreadCount <= 0);
                        }

                        if (markAllBtn) {
                            markAllBtn.disabled = unreadCount <= 0 || markAllInFlight;
                        }
                    }

                    async function markOneRead(notificationId) {
                        const target = notifications.find((item) => item.id === notificationId);
                        if (!target || target.is_read) {
                            return;
                        }

                        target.is_read = true;
                        unreadCount = Math.max(0, unreadCount - 1);
                        renderNotifications(false);

                        try {
                            const res = await fetch(`${readBaseUrl}/${encodeURIComponent(notificationId)}/read`, {
                                method: 'PATCH',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });
                            if (res.ok) {
                                const json = await res.json();
                                if (typeof json.unread_count === 'number') {
                                    unreadCount = json.unread_count;
                                    updateBadgeUI();
                                }
                            }
                        } catch (_) {}
                    }

                    window.markAllNotificationsRead = async function() {
                        if (markAllInFlight || unreadCount <= 0) {
                            return;
                        }

                        markAllInFlight = true;
                        updateBadgeUI();

                        try {
                            const res = await fetch(readAllUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });
                            if (res.ok) {
                                notifications = notifications.map((item) => ({ ...item, is_read: true }));
                                unreadCount = 0;
                                renderNotifications(false);
                            }
                        } catch (_) {
                        } finally {
                            markAllInFlight = false;
                            updateBadgeUI();
                        }
                    };

                    function renderNotifications(showDot = false) {
                        const list = document.getElementById('notifList');
                        const dot = document.getElementById('notifUnreadDot');
                        if (!list) return;

                        list.replaceChildren();
                        updateBadgeUI();

                        if (notifications.length === 0) {
                            const empty = document.createElement('div');
                            empty.id = 'notifEmptyState';
                            empty.className = 'px-4 py-6 text-center text-xs text-gray-400';
                            empty.textContent = 'Belum ada notifikasi.';
                            list.appendChild(empty);
                            if (dot) dot.classList.add('hidden');
                            return;
                        }

                        if (showDot && dot) {
                            dot.classList.remove('hidden');
                        }

                        notifications.forEach((item) => {
                            const row = document.createElement('div');
                            row.className = [
                                'px-4 py-3 transition flex items-start gap-3',
                                item.is_read
                                    ? 'bg-white dark:bg-gray-900 opacity-75 hover:bg-gray-50 dark:hover:bg-gray-800/70'
                                    : 'bg-telkom-50/30 dark:bg-telkom-950/15 hover:bg-telkom-50/50 dark:hover:bg-telkom-950/25',
                            ].join(' ');

                            const iconWrap = document.createElement('div');
                            iconWrap.className = 'w-8 h-8 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 ' + (item.category_badge_class || 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700');
                            const iconEl = document.createElement('iconify-icon');
                            iconEl.setAttribute('icon', item.icon || 'lucide:bell');
                            iconEl.className = 'text-sm';
                            iconEl.setAttribute('aria-hidden', 'true');
                            iconWrap.appendChild(iconEl);

                            const contentWrap = isSafeUrl(item.url) ? document.createElement('a') : document.createElement('div');
                            contentWrap.className = 'flex-1 min-w-0 block';
                            if (contentWrap.tagName === 'A') {
                                contentWrap.href = item.url;
                                contentWrap.addEventListener('click', () => {
                                    if (!item.is_read && item.id) {
                                        markOneRead(item.id);
                                    }
                                });
                            }

                            const top = document.createElement('div');
                            top.className = 'flex items-center justify-between gap-2';

                            const titleEl = document.createElement('span');
                            titleEl.className = 'text-xs font-bold text-gray-900 dark:text-white truncate';
                            titleEl.textContent = item.title || 'Notifikasi';

                            const timeEl = document.createElement('span');
                            timeEl.className = 'text-[10px] text-gray-400 shrink-0';
                            timeEl.textContent = item.time_label || '';

                            top.appendChild(titleEl);
                            top.appendChild(timeEl);

                            const bodyEl = document.createElement('p');
                            bodyEl.className = 'text-xs text-gray-600 dark:text-gray-400 mt-0.5 line-clamp-2';
                            bodyEl.textContent = item.body || '';

                            const metaRow = document.createElement('div');
                            metaRow.className = 'flex items-center gap-1.5 mt-1.5';

                            const catPill = document.createElement('span');
                            catPill.className = 'px-1.5 py-0.5 rounded-md border text-[9px] font-bold uppercase ' + (item.category_badge_class || '');
                            catPill.textContent = item.category_label || 'Sistem';
                            metaRow.appendChild(catPill);

                            if (item.severity === 'warning' || item.severity === 'urgent') {
                                const sevPill = document.createElement('span');
                                sevPill.className = 'px-1.5 py-0.5 rounded-md border text-[9px] font-bold uppercase ' + (item.severity_badge_class || '');
                                sevPill.textContent = item.severity_label || item.severity;
                                metaRow.appendChild(sevPill);
                            }

                            contentWrap.appendChild(top);
                            contentWrap.appendChild(bodyEl);
                            contentWrap.appendChild(metaRow);

                            row.appendChild(iconWrap);
                            row.appendChild(contentWrap);

                            if (!item.is_read && item.id) {
                                const markBtn = document.createElement('button');
                                markBtn.type = 'button';
                                markBtn.title = 'Tandai dibaca';
                                markBtn.setAttribute('aria-label', 'Tandai dibaca');
                                markBtn.className = 'p-1 rounded-lg text-gray-400 hover:text-telkom-600 hover:bg-gray-100 dark:hover:bg-gray-800 transition shrink-0';
                                const checkIcon = document.createElement('iconify-icon');
                                checkIcon.setAttribute('icon', 'lucide:check');
                                checkIcon.className = 'text-xs';
                                markBtn.appendChild(checkIcon);
                                markBtn.addEventListener('click', (ev) => {
                                    ev.stopPropagation();
                                    markOneRead(item.id);
                                });
                                row.appendChild(markBtn);
                            }

                            list.appendChild(row);
                        });
                    }

                    function pushLiveNotification(payload) {
                        if (!payload || typeof payload !== 'object') return;
                        const entry = payload.notification ? payload.notification : payload;

                        if (entry.id) {
                            notifications = notifications.filter((existing) => existing.id !== entry.id);
                        }

                        notifications.unshift(entry);
                        notifications = notifications.slice(0, 15);

                        if (typeof payload.unread_count === 'number') {
                            unreadCount = payload.unread_count;
                        } else {
                            unreadCount = notifications.filter((item) => !item.is_read).length;
                        }

                        renderNotifications(true);

                        if (typeof window.showToast === 'function') {
                            const toastType = entry.toast_type || 'info';
                            const msg = `${entry.title || 'Notifikasi'}${entry.body ? ' - ' + entry.body : ''}`;
                            window.showToast(msg, toastType, 4500);
                        }
                    }

                    function notifyTicketToast(title, body, ticketIdForSuppression, toastType = 'info') {
                        const isSameTicketPage = ticketIdForSuppression
                            && String(window.SimassActiveTicketId || '') === String(ticketIdForSuppression);

                        if (!isSameTicketPage && typeof window.showToast === 'function') {
                            window.showToast(`${title}${body ? ' - ' + body : ''}`, toastType, 4500);
                        }
                    }

                    document.addEventListener('DOMContentLoaded', function() {
                        renderNotifications(false);
                        if (!window.SimassRealtime) return;

                        window.SimassRealtime.subscribeUser(userId, {
                            onNotification(e) {
                                pushLiveNotification(e);
                            },
                            onTicketCreated(e) {
                                notifyTicketToast(
                                    `Tiket Baru #${e.ticket_number || e.id}`,
                                    e.title || 'Tiket ditugaskan ke Anda',
                                    e.id,
                                    'info'
                                );
                            },
                            onMessage(e) {
                                const sender = e.sender_name || 'Pembaruan';
                                const snippet = (e.message || '').slice(0, 90);
                                notifyTicketToast(
                                    `Balasan #${e.ticket_number || e.ticket_id} (${sender})`,
                                    snippet || 'Pesan baru diterima',
                                    e.ticket_id,
                                    'info'
                                );
                            },
                            onStatusUpdated(e) {
                                const label = e.status?.label || e.status?.value || 'Diperbarui';
                                notifyTicketToast(
                                    `Status #${e.ticket_number || e.id}`,
                                    `Berubah menjadi: ${label}`,
                                    e.id,
                                    e.status?.value === 'finished' ? 'success' : 'info'
                                );
                            },
                        });
                    });
                })();
            </script>
        @endpush
    @endonce
@endauth
