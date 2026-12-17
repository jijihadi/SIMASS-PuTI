@extends('layouts.app-layout')

@section('title', 'Command Center — Tugas Teknisi PuTI')
@section('subtitle', 'Papan kendali antrean tiket bantuan dan pemantauan SLA operasional IT PuTI Surabaya')

@section('content')
    @php
        $assignableTicketIds = $tickets->getCollection()
            ->filter(static fn ($t) => ! $t->isFinalStatus())
            ->pluck('id')
            ->values()
            ->all();
        $tasksSkeletonColumns = [
            ['label' => 'No. Tiket', 'type' => 'code'],
            ['label' => 'Judul & Lokasi', 'type' => 'title'],
            ['label' => 'Status', 'type' => 'status'],
            ['label' => 'Teknisi PIC', 'type' => 'text'],
            ['label' => 'Aksi', 'align' => 'center', 'type' => 'actions'],
        ];
    @endphp
    <div class="space-y-6" x-data="{
        ...createAsyncListLoader({
            baseUrl: @js(route('ticket.tasks')),
            swapSelectors: ['[data-noc-tabs]', '[data-noc-search-banner]', '[data-noc-list-wrap]'],
            onInit() {
                window.__refreshTasksLive = () => this.load(window.location.href, { showSkeleton: false, pushHistory: false });
            },
            onAfterSwap(doc) {
                const wrap = doc.querySelector('[data-noc-list-wrap]');
                if (wrap) {
                    const nextTab = wrap.getAttribute('data-active-tab');
                    if (nextTab) this.activeTab = nextTab;
                    const rawIds = wrap.getAttribute('data-assignable-ids');
                    if (rawIds) {
                        try {
                            this.assignableIds = JSON.parse(rawIds);
                        } catch (_) {}
                    }
                }
                this.selectedTicketIds = [];
                if (window.createIcons) window.createIcons();
            },
        }),
        activeTab: @js($tab),
        autoJump: false,
        selectedTicketIds: [],
        assignableIds: {{ Js::from($assignableTicketIds) }},
        bulkAssigneeId: '',
        selectTaskTab(tabKey) {
            this.activeTab = tabKey;
            this.autoJump = false;
            this.$nextTick(() => this.submitFilters(this.$refs.filterForm));
        },
        handleTaskSearch() {
            this.autoJump = true;
            this.$nextTick(() => this.submitFilters(this.$refs.filterForm));
        },
        resetTaskSearch() {
            this.autoJump = false;
            window.dispatchEvent(new CustomEvent('expand-search:reset'));
            const form = this.$refs.filterForm;
            if (form) {
                const hiddenSearch = form.querySelector('input[name=search]');
                if (hiddenSearch) hiddenSearch.value = '';
                this.submitFilters(form);
            }
        },
    }">

        <!-- Header Bar with Audio Engine Controls -->
        <div
            class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 bg-white dark:bg-gray-900 p-6 rounded-3xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2 flex-wrap">
                    <iconify-icon icon="lucide:radio" class="text-xl text-telkom-600 shrink-0" aria-hidden="true"></iconify-icon>
                    <span>Live Dispatch Board</span>
                    <span id="nocRealtimeBadge"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400">
                        <iconify-icon id="nocRealtimeDot" icon="lucide:radio" class="text-xs shrink-0 text-amber-500" aria-hidden="true"></iconify-icon>
                        <span id="nocRealtimeLabel">Polling</span>
                    </span>
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Pantau aliran tiket masuk secara berkala. Notifikasi suara otomatis berbunyi saat ada tiket baru.
                </p>
            </div>

            <!-- Audio Settings Controls -->
            <div class="flex items-center gap-3 w-full md:w-auto">
                <button type="button" id="btnToggleSound"
                    class="flex-1 md:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl border text-xs font-semibold transition">
                    <iconify-icon icon="lucide:volume-2" id="soundIcon" class="text-base" aria-hidden="true"></iconify-icon>
                    <span id="soundLabel">Audio: Aktif</span>
                </button>

                <div class="relative" id="testSoundDropdownContainer">
                    <x-button type="button" id="btnTestSoundMenu" variant="secondary" size="md" icon="play"
                        onclick="toggleTestSoundMenu(event)">
                        <span>Tes Suara</span>
                        <iconify-icon icon="lucide:chevron-down" class="text-sm opacity-70" aria-hidden="true"></iconify-icon>
                    </x-button>

                    <div id="testSoundMenu"
                        class="hidden opacity-0 scale-[0.97] transition duration-150 ease-out origin-top-right absolute right-0 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-xl z-50 p-1.5 space-y-0.5 text-xs">
                        <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                            Pilih Kasus Uji Suara
                        </div>
                        <button type="button" onclick="testAudio('ticket')"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <iconify-icon icon="lucide:volume-2" class="text-sm text-blue-500 shrink-0" aria-hidden="true"></iconify-icon>
                            <span class="font-semibold">Tiket Baru Masuk</span>
                        </button>
                        <button type="button" onclick="testAudio('urgent')"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <iconify-icon icon="lucide:volume-2" class="text-sm text-orange-500 shrink-0" aria-hidden="true"></iconify-icon>
                            <span class="font-semibold">Tiket Mendesak (Urgent)</span>
                        </button>
                        <button type="button" onclick="testAudio('status')"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <iconify-icon icon="lucide:volume-2" class="text-sm text-purple-500 shrink-0" aria-hidden="true"></iconify-icon>
                            <span class="font-semibold">Tiket Dikerjakan / Update</span>
                        </button>
                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                        <button type="button" onclick="testAudio('outage')"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                            <iconify-icon icon="lucide:volume-2" class="text-sm text-rose-500 shrink-0" aria-hidden="true"></iconify-icon>
                            <span class="font-semibold">NING: Outage Kritis</span>
                        </button>
                        <button type="button" onclick="testAudio('latency')"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-amber-700 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition">
                            <iconify-icon icon="lucide:volume-2" class="text-sm text-amber-500 shrink-0" aria-hidden="true"></iconify-icon>
                            <span class="font-semibold">NING: Latensi Tinggi</span>
                        </button>
                        <button type="button" onclick="testAudio('restored')"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-left text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition">
                            <iconify-icon icon="lucide:volume-2" class="text-sm text-emerald-500 shrink-0" aria-hidden="true"></iconify-icon>
                            <span class="font-semibold">NING: Perangkat Pulih</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Network Alert Banner (NING Webhook) -->
        <div id="nocNetworkAlertBanner"
            class="hidden rounded-2xl border p-4 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 transition duration-150">
            <div class="flex items-start gap-3">
                <div id="nocNetworkAlertIconWrap" class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:wifi-off" class="text-xl" aria-hidden="true"></iconify-icon>
                </div>
                <div>
                    <p id="nocNetworkAlertTitle" class="text-sm font-bold"></p>
                    <p id="nocNetworkAlertMessage" class="text-xs mt-0.5 opacity-90"></p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="nocNetworkAlertLink" href="#"
                    class="hidden px-3 py-1.5 rounded-xl bg-white/90 dark:bg-gray-900/90 text-xs font-bold shadow-sm hover:opacity-90 transition">
                    Buka Tiket
                </a>
                <button type="button" onclick="document.getElementById('nocNetworkAlertBanner').classList.add('hidden')"
                    class="p-1.5 rounded-lg opacity-70 hover:opacity-100 transition" aria-label="Tutup alert">
                    <iconify-icon icon="lucide:x" class="text-base" aria-hidden="true"></iconify-icon>
                </button>
            </div>
        </div>

        <!-- Filter Tabs & Expand Search Bar -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            @include('pages.ticketing.partials.tasks-tabs')

            <form x-ref="filterForm" method="GET" action="{{ route('ticket.tasks') }}"
                @submit.prevent="handleTaskSearch()"
                @expand-search:change="handleTaskSearch()"
                class="flex flex-wrap items-center gap-2 shrink-0">
                <input type="hidden" name="tab" :value="activeTab">
                <input type="hidden" name="auto_jump" :value="autoJump ? '1' : ''">
                <x-expand-search name="search" :value="$search ?? ''" trigger-label="Cari Antrean" align="right" placeholder="No. tiket, judul, lokasi, pelapor..." />
            </form>
        </div>

        @include('pages.ticketing.partials.tasks-search-banner')

        <!-- Ticket Grid List with Smart Skeleton Handoff -->
        <div class="relative" @click="handlePaginationClick($event)">
            <div x-show="showSkeleton" x-cloak
                x-transition:enter="transition duration-150 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 overflow-hidden shadow-sm">
                <x-table-skeleton :rows="6" :show-checkbox="false" :columns="$tasksSkeletonColumns" />
            </div>

            <div x-show="!showSkeleton"
                class="transition-opacity duration-150 ease-out"
                :class="isLoading ? 'opacity-60' : 'opacity-100'">
                @include('pages.ticketing.partials.tasks-list')
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            // -------------------------------------------------------------
            // Live Audio Engine (Web Audio API Chime + SpeechSynthesis)
            // -------------------------------------------------------------
            let isSoundActive = localStorage.getItem('noc_sound_active') !== 'false';
            let lastSeenTicketId = {{ $tickets->first()?->id ?? 0 }};

            const btnToggle = document.getElementById('btnToggleSound');
            const soundIcon = document.getElementById('soundIcon');
            const soundLabel = document.getElementById('soundLabel');

            function updateSoundUI() {
                if (isSoundActive) {
                    btnToggle.className =
                        'flex-1 md:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 text-xs font-semibold shadow-sm transition';
                    soundLabel.textContent = 'Audio Alert: Aktif';
                } else {
                    btnToggle.className =
                        'flex-1 md:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl border border-gray-300 bg-gray-100 dark:bg-gray-800 text-gray-500 text-xs font-semibold transition';
                    soundLabel.textContent = 'Audio Alert: Hening';
                }
            }

            btnToggle.addEventListener('click', () => {
                isSoundActive = !isSoundActive;
                localStorage.setItem('noc_sound_active', isSoundActive);
                updateSoundUI();
            });
            updateSoundUI();

            // Synthetic Melodic Chimes per Alert Case using Browser Web Audio API (Zero external file dependency!)
            function playChime(type = 'ticket') {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();

                    const playTone = (freq, start, duration, wave = 'sine', volume = 0.15) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = wave;
                        osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
                        gain.gain.setValueAtTime(volume, ctx.currentTime + start);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + duration);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(ctx.currentTime + start);
                        osc.stop(ctx.currentTime + start + duration);
                    };

                    if (type === 'urgent') {
                        playTone(880.00, 0, 0.18, 'triangle', 0.18);
                        playTone(1174.66, 0.16, 0.18, 'triangle', 0.18);
                        playTone(1760.00, 0.32, 0.40, 'triangle', 0.20);
                    } else if (type === 'outage') {
                        playTone(880.00, 0, 0.18, 'sawtooth', 0.12);
                        playTone(659.25, 0.18, 0.18, 'sawtooth', 0.12);
                        playTone(880.00, 0.38, 0.18, 'sawtooth', 0.12);
                        playTone(659.25, 0.56, 0.28, 'sawtooth', 0.12);
                    } else if (type === 'latency') {
                        playTone(587.33, 0, 0.20, 'triangle', 0.16);
                        playTone(587.33, 0.24, 0.28, 'triangle', 0.16);
                    } else if (type === 'restored') {
                        playTone(523.25, 0, 0.18, 'sine', 0.14);
                        playTone(659.25, 0.14, 0.18, 'sine', 0.14);
                        playTone(783.99, 0.28, 0.18, 'sine', 0.14);
                        playTone(1046.50, 0.42, 0.40, 'sine', 0.16);
                    } else if (type === 'status') {
                        playTone(783.99, 0, 0.18, 'sine', 0.12);
                        playTone(1046.50, 0.16, 0.30, 'sine', 0.12);
                    } else {
                        // Default 2-tone melodic chime: C6 (1046Hz) then E6 (1318Hz)
                        playTone(1046.50, 0, 0.35, 'sine', 0.15);
                        playTone(1318.51, 0.20, 0.50, 'sine', 0.15);
                    }
                } catch (e) {
                    console.warn('AudioContext not allowed or not supported', e);
                }
            }

            // Text-To-Speech Callout in Indonesian
            function speakAnnouncement(text) {
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel(); // stop any active speech
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'id-ID';
                    utterance.rate = 1.05;
                    utterance.pitch = 1.0;
                    window.speechSynthesis.speak(utterance);
                }
            }

            function hideTestSoundMenu() {
                const menu = document.getElementById('testSoundMenu');
                if (!menu || menu.classList.contains('hidden')) return;
                menu.classList.add('opacity-0', 'scale-[0.97]');
                setTimeout(() => menu.classList.add('hidden'), 150);
            }

            window.toggleTestSoundMenu = function(event) {
                event.stopPropagation();
                const menu = document.getElementById('testSoundMenu');
                if (!menu) return;
                if (menu.classList.contains('hidden')) {
                    menu.classList.remove('hidden');
                    void menu.offsetWidth;
                    menu.classList.remove('opacity-0', 'scale-[0.97]');
                } else {
                    hideTestSoundMenu();
                }
            };

            document.addEventListener('click', (event) => {
                const container = document.getElementById('testSoundDropdownContainer');
                if (container && !container.contains(event.target)) {
                    hideTestSoundMenu();
                }
            });

            // Test Audio Handler per Case
            window.testAudio = function(caseType = 'ticket') {
                hideTestSoundMenu();
                const scripts = {
                    ticket: {
                        delay: 450,
                        text: 'Tiket baru masuk. Layanan Wi-Fi Kampus. Koneksi terputus di Gedung A lantai 2.',
                        toast: 'Tes suara: Tiket Baru Masuk',
                        toastType: 'info',
                    },
                    urgent: {
                        delay: 550,
                        text: 'Perhatian! Tiket prioritas mendesak masuk. Layanan Jaringan Kabel LAN. Switch utama lantai 3 mati total.',
                        toast: 'Tes suara: Tiket Mendesak (Urgent)',
                        toastType: 'warning',
                    },
                    status: {
                        delay: 400,
                        text: 'Pembaruan tiket. Tiket sedang dikerjakan oleh teknisi PuTI Surabaya.',
                        toast: 'Tes suara: Tiket Dikerjakan / Update',
                        toastType: 'info',
                    },
                    outage: {
                        delay: 750,
                        text: 'Peringatan kritis jaringan NING. Gangguan jaringan terdeteksi pada perangkat Switch Core Gedung A.',
                        toast: 'Tes suara: NING Outage Kritis',
                        toastType: 'error',
                    },
                    latency: {
                        delay: 500,
                        text: 'Peringatan jaringan NING. Latensi tinggi terdeteksi pada Access Point Perpustakaan lantai 2.',
                        toast: 'Tes suara: NING Latensi Tinggi',
                        toastType: 'warning',
                    },
                    restored: {
                        delay: 650,
                        text: 'Informasi jaringan NING. Perangkat Switch Core Gedung A telah kembali pulih dan normal.',
                        toast: 'Tes suara: NING Perangkat Pulih',
                        toastType: 'success',
                    },
                };

                const selected = scripts[caseType] || scripts.ticket;
                playChime(caseType);
                if (typeof window.showToast === 'function') {
                    window.showToast(selected.toast, selected.toastType, 3000);
                }
                setTimeout(() => {
                    speakAnnouncement(selected.text);
                }, selected.delay);
            };

            let isRealtimeConnected = false;
            let boardRefreshTimer = null;

            function scheduleBoardRefresh() {
                clearTimeout(boardRefreshTimer);
                boardRefreshTimer = setTimeout(() => {
                    if (typeof window.__refreshTasksLive === 'function') {
                        window.__refreshTasksLive();
                    }
                }, 250);
            }

            function updateRealtimeBadge(connected) {
                isRealtimeConnected = Boolean(connected);
                const badge = document.getElementById('nocRealtimeBadge');
                const dot = document.getElementById('nocRealtimeDot');
                const label = document.getElementById('nocRealtimeLabel');
                if (!badge || !dot || !label) return;

                if (connected) {
                    badge.className =
                        'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900';
                    dot.className = 'text-xs shrink-0 text-emerald-500';
                    label.textContent = 'Live';
                } else {
                    badge.className =
                        'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400';
                    dot.className = 'text-xs shrink-0 text-amber-500';
                    label.textContent = 'Polling';
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                if (!window.SimassRealtime) return;

                window.SimassRealtime.subscribeNoc({
                    onConnectionChange: updateRealtimeBadge,
                    onTicketCreated(ticket) {
                        if (ticket?.id && ticket.id > lastSeenTicketId) {
                            lastSeenTicketId = ticket.id;
                        }

                        if (isSoundActive) {
                            const chimeType = ticket?.priority === 'urgent' ? 'urgent' : 'ticket';
                            playChime(chimeType);
                            setTimeout(() => {
                                const cat = ticket?.service_item || ticket?.category || 'Layanan PuTI';
                                const title = ticket?.title || '';
                                const prefix = chimeType === 'urgent'
                                    ? 'Perhatian! Tiket prioritas mendesak masuk.'
                                    : 'Tiket baru masuk.';
                                speakAnnouncement(`${prefix} Layanan ${cat}. ${title}`);
                            }, chimeType === 'urgent' ? 550 : 450);
                        }

                        if (typeof window.showToast === 'function') {
                            window.showToast(
                                `Tiket baru #${ticket?.ticket_number || ticket?.id}: ${ticket?.title || ''}`,
                                'info', 4500);
                        }

                        scheduleBoardRefresh();
                    },
                    onTicketUpdated() {
                        scheduleBoardRefresh();
                    },
                    onNetworkAlert(alert) {
                        if (!alert) return;
                        const banner = document.getElementById('nocNetworkAlertBanner');
                        const iconWrap = document.getElementById('nocNetworkAlertIconWrap');
                        const titleEl = document.getElementById('nocNetworkAlertTitle');
                        const msgEl = document.getElementById('nocNetworkAlertMessage');
                        const linkEl = document.getElementById('nocNetworkAlertLink');

                        const styles = {
                            critical: {
                                banner: 'rounded-2xl border border-rose-300 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/50 text-rose-900 dark:text-rose-100 p-4 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 transition duration-150',
                                icon: 'w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-900/60 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0',
                                toast: 'error',
                            },
                            warning: {
                                banner: 'rounded-2xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/50 text-amber-900 dark:text-amber-100 p-4 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 transition duration-150',
                                icon: 'w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0',
                                toast: 'warning',
                            },
                            resolved: {
                                banner: 'rounded-2xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-900 dark:text-emerald-100 p-4 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 transition duration-150',
                                icon: 'w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0',
                                toast: 'success',
                            },
                        };

                        const theme = styles[alert.severity] || styles.warning;
                        if (banner && iconWrap && titleEl && msgEl) {
                            banner.className = theme.banner;
                            iconWrap.className = theme.icon;
                            titleEl.textContent =
                                `${alert.label || alert.event_type} — ${alert.device_name || 'Perangkat Jaringan'}`;
                            msgEl.textContent = alert.message || '';

                            if (linkEl) {
                                const safeUrl = typeof alert.ticket_url === 'string' && (alert.ticket_url
                                    .startsWith('/') || alert.ticket_url.startsWith('http://') || alert
                                    .ticket_url.startsWith('https://'));
                                if (safeUrl) {
                                    linkEl.href = alert.ticket_url;
                                    linkEl.textContent = alert.ticket_number ? `Buka ${alert.ticket_number}` :
                                        'Buka Tiket';
                                    linkEl.classList.remove('hidden');
                                } else {
                                    linkEl.classList.add('hidden');
                                }
                            }
                            if (window.createIcons) window.createIcons();
                        }

                        if (isSoundActive) {
                            const alertChimeMap = { critical: 'outage', warning: 'latency', resolved: 'restored' };
                            const alertChime = alertChimeMap[alert.severity] || 'latency';
                            playChime(alertChime);
                            setTimeout(() => {
                                speakAnnouncement(
                                    `Peringatan jaringan NING. ${alert.label || ''}. ${alert.device_name || ''}.`
                                );
                            }, alertChime === 'outage' ? 750 : 550);
                        }

                        if (typeof window.showToast === 'function') {
                            window.showToast(`${alert.label || alert.event_type}: ${alert.device_name || ''}`,
                                theme.toast, 5000);
                        }

                        scheduleBoardRefresh();
                    },
                });
            });

            // Fallback Polling for New Tickets (Every 15 Seconds when WebSocket disconnected)
            setInterval(() => {
                if (isRealtimeConnected) return;
                fetch('{{ route('ticket.tasks-poll') }}')
                    .then(res => res.json())
                    .then(data => {
                        if (data.latest_id && data.latest_id > lastSeenTicketId) {
                            lastSeenTicketId = data.latest_id;

                            if (isSoundActive) {
                                playChime();
                                setTimeout(() => {
                                    const callout =
                                        `Tiket baru masuk. Layanan ${data.latest_cat}. ${data.latest_title}`;
                                    speakAnnouncement(callout);
                                }, 450);
                            }

                            // Visual toast or indicator: reload gently if user is on 'all' or 'unassigned' tab
                            const currentTab = '{{ $tab }}';
                            if (currentTab === 'all' || currentTab === 'unassigned') {
                                setTimeout(() => window.location.reload(), 2500);
                            }
                        }
                    })
                    .catch(() => {});
            }, 15000);
        </script>
    @endpush
@endsection
