const STATUS_META = {
    ok: {
        label: 'Operasional',
        serviceLabel: 'Normal',
        headline: 'Semua layanan berjalan normal',
        badgeClass: 'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100',
        barBgClass: 'bg-emerald-500',
    },
    warn: {
        label: 'Gangguan ringan',
        serviceLabel: 'Gangguan ringan',
        headline: 'Sebagian jaringan melambat',
        badgeClass: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
        barBgClass: 'bg-amber-500',
    },
    down: {
        label: 'Gangguan',
        serviceLabel: 'Gangguan',
        headline: 'Gangguan jaringan terdeteksi',
        badgeClass: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
        barBgClass: 'bg-telkom-600',
    },
};

function statusMeta(code) {
    return STATUS_META[code] || STATUS_META.ok;
}

function chartPalette(isDark) {
    return isDark
        ? {
            accent: '#cf343b',
            accentFill: 'rgba(207, 52, 59, 0.22)',
            barFill: 'rgba(161, 161, 170, 0.35)',
            grid: 'rgba(255, 255, 255, 0.08)',
            tick: '#a1a1aa',
            tooltipBg: '#18181b',
            tooltipText: '#f4f4f5',
        }
        : {
            accent: '#b6252a',
            accentFill: 'rgba(182, 37, 42, 0.14)',
            barFill: 'rgba(82, 82, 91, 0.28)',
            grid: 'rgba(24, 24, 27, 0.08)',
            tick: '#52525b',
            tooltipBg: '#18181b',
            tooltipText: '#f4f4f5',
        };
}

async function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return;
    }

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.className = 'sr-only';
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
}

function renderUptimeCharts(days, isDark, existing) {
    if (typeof window.Chart === 'undefined') {
        return existing;
    }

    const labels = days.map((d) => d.label || d.date || '');
    const uptimes = days.map((d) => (typeof d.uptime_pct === 'number' ? d.uptime_pct : 100));
    const incidents = days.map((d) => Number(d.incident_count || 0));
    const palette = chartPalette(isDark);
    const minY = Math.max(0, Math.floor(Math.min(...uptimes, 95) - 2));

    let heroChart = existing.heroChart;
    const heroCanvas = document.getElementById('heroUptimeChart');
    if (heroCanvas) {
        if (heroChart) heroChart.destroy();
        heroChart = new window.Chart(heroCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Uptime (%)',
                    data: uptimes,
                    borderColor: palette.accent,
                    backgroundColor: palette.accentFill,
                    borderWidth: 2,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    fill: true,
                    tension: 0.3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: palette.tooltipBg,
                        titleColor: palette.tooltipText,
                        bodyColor: palette.tooltipText,
                        callbacks: {
                            label: (ctx) => 'Uptime: ' + ctx.parsed.y + '%',
                        },
                    },
                },
                scales: {
                    x: { display: false },
                    y: {
                        min: minY,
                        max: 100,
                        ticks: {
                            color: palette.tick,
                            font: { size: 10 },
                            maxTicksLimit: 3,
                            callback: (v) => v + '%',
                        },
                        grid: { color: palette.grid },
                        border: { display: false },
                    },
                },
            },
        });
    }

    let trendChart = existing.trendChart;
    const trendCanvas = document.getElementById('networkTrendChart');
    if (trendCanvas) {
        if (trendChart) trendChart.destroy();
        trendChart = new window.Chart(trendCanvas.getContext('2d'), {
            data: {
                labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Uptime (%)',
                        data: uptimes,
                        yAxisID: 'yUptime',
                        borderColor: palette.accent,
                        backgroundColor: palette.accentFill,
                        borderWidth: 2,
                        pointRadius: 1.5,
                        pointHoverRadius: 4,
                        fill: true,
                        tension: 0.25,
                    },
                    {
                        type: 'bar',
                        label: 'Insiden',
                        data: incidents,
                        yAxisID: 'yIncidents',
                        backgroundColor: palette.barFill,
                        borderRadius: 4,
                        maxBarThickness: 14,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: palette.tick,
                            boxWidth: 10,
                            boxHeight: 10,
                            font: { size: 11 },
                        },
                    },
                    tooltip: {
                        backgroundColor: palette.tooltipBg,
                        titleColor: palette.tooltipText,
                        bodyColor: palette.tooltipText,
                    },
                },
                scales: {
                    x: {
                        ticks: { color: palette.tick, font: { size: 10 }, maxTicksLimit: 6 },
                        grid: { display: false },
                        border: { display: false },
                    },
                    yUptime: {
                        position: 'left',
                        min: minY,
                        max: 100,
                        ticks: {
                            color: palette.tick,
                            font: { size: 10 },
                            callback: (v) => v + '%',
                        },
                        grid: { color: palette.grid },
                        border: { display: false },
                    },
                    yIncidents: {
                        position: 'right',
                        beginAtZero: true,
                        suggestedMax: Math.max(3, ...incidents),
                        ticks: { color: palette.tick, font: { size: 10 }, stepSize: 1 },
                        grid: { display: false },
                        border: { display: false },
                    },
                },
            },
        });
    }

    return { heroChart, trendChart };
}

export function putiKatalogApp(initialSnapshot, snapshotUrl) {
    return {
        snapshot: initialSnapshot,
        snapshotUrl,
        activeCategory: 'all',
        searchQuery: '',
        page: 1,
        copiedPreview: false,
        mobileMenuOpen: false,
        isDark: document.documentElement.classList.contains('dark'),
        isMobile: window.innerWidth < 640,
        isCompactPagination: window.innerWidth < 768,
        charts: { heroChart: null, trendChart: null },
        previewService: (initialSnapshot.services && initialSnapshot.services[0]) || null,

        get perPage() {
            return this.isCompactPagination ? 3 : 6;
        },

        get daily30() {
            const days = (this.snapshot.timeline_90_days && this.snapshot.timeline_90_days.days) || [];
            return days.slice(-30);
        },

        avgUptime30() {
            const days = this.daily30;
            if (!days.length) return '100';
            const sum = days.reduce((acc, d) => acc + (typeof d.uptime_pct === 'number' ? d.uptime_pct : 100), 0);
            return (sum / days.length).toFixed(2).replace(/\.00$/, '');
        },

        init() {
            const syncViewport = () => {
                this.isMobile = window.innerWidth < 640;
                this.isCompactPagination = window.innerWidth < 768;
                if (this.page > this.totalPages()) {
                    this.page = this.totalPages();
                }
            };
            window.addEventListener('resize', syncViewport);

            window.addEventListener('theme-changed', (e) => {
                this.isDark = Boolean(e.detail && e.detail.isDark);
                this.renderCharts();
            });

            window.addEventListener('public-network-status-updated', () => {
                this.refreshSnapshot();
            });

            this.$watch('activeCategory', () => {
                this.page = 1;
            });
            this.$watch('searchQuery', () => {
                this.page = 1;
            });

            setInterval(() => {
                if (!document.hidden) {
                    this.refreshSnapshot();
                }
            }, 60000);

            this.$nextTick(() => {
                if (typeof window.createIcons === 'function') {
                    window.createIcons();
                }
                this.renderCharts();
            });
        },

        renderCharts() {
            this.charts = renderUptimeCharts(this.daily30, this.isDark, this.charts);
        },

        async refreshSnapshot() {
            try {
                const res = await fetch(this.snapshotUrl, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const payload = await res.json();
                if (payload && payload.success && payload.data) {
                    this.snapshot = payload.data;
                    this.$nextTick(() => this.renderCharts());
                }
            } catch (_) {
                // Keep existing snapshot on transient network errors.
            }
        },

        toggleTheme() {
            if (typeof window.toggleDark === 'function') {
                window.toggleDark();
                return;
            }
            const root = document.documentElement;
            this.isDark = root.classList.toggle('dark');
            root.style.colorScheme = this.isDark ? 'dark' : 'light';
            localStorage.setItem('theme', this.isDark ? 'dark' : 'light');
            this.renderCharts();
        },

        previewMessage() {
            if (this.previewService && this.previewService.wa_message) {
                return this.previewService.wa_message;
            }
            return 'Halo PuTI, saya ingin melaporkan kendala IT.';
        },

        async copyPreviewMessage() {
            try {
                await copyText(this.previewMessage());
                this.copiedPreview = true;
                setTimeout(() => {
                    this.copiedPreview = false;
                }, 2000);
            } catch (_) {
                // Ignore clipboard errors in restricted contexts.
            }
        },

        waLink(svc) {
            if (!svc) {
                return (this.snapshot && this.snapshot.wa_general_href) || null;
            }
            return svc.wa_href || null;
        },

        findService(id) {
            const list = (this.snapshot && this.snapshot.services) || [];
            return list.find((s) => String(s.id) === String(id)) || null;
        },

        selectPreview(id) {
            const found = this.findService(id);
            if (found) this.previewService = found;
        },

        waLinkById(id) {
            return this.waLink(this.findService(id));
        },

        serviceStatus(id, fallback) {
            const found = this.findService(id);
            return found && found.status ? found.status : fallback;
        },

        serviceStatusLabel(code) {
            return statusMeta(code).serviceLabel;
        },

        matchesService(svc) {
            const catOk = this.activeCategory === 'all' || svc.category === this.activeCategory;
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return catOk;
            const haystack = `${svc.title} ${svc.description} ${svc.categoryLabel} ${svc.needs}`.toLowerCase();
            return catOk && haystack.includes(q);
        },

        categoryCount(catId) {
            const list = (this.snapshot && this.snapshot.services) || [];
            return catId === 'all' ? list.length : list.filter((s) => s.category === catId).length;
        },

        filteredServices() {
            const list = (this.snapshot && this.snapshot.services) || [];
            return list.filter((s) => this.matchesService(s));
        },

        filteredCount() {
            return this.filteredServices().length;
        },

        totalPages() {
            return Math.max(1, Math.ceil(this.filteredCount() / this.perPage));
        },

        pageNumbers() {
            return Array.from({ length: this.totalPages() }, (_, i) => i + 1);
        },

        isVisibleOnPage(id) {
            const filtered = this.filteredServices();
            const idx = filtered.findIndex((s) => String(s.id) === String(id));
            if (idx === -1) return false;
            const current = Math.min(this.page, this.totalPages());
            const start = (current - 1) * this.perPage;
            return idx >= start && idx < start + this.perPage;
        },

        goToPage(p) {
            this.page = Math.max(1, Math.min(Number(p) || 1, this.totalPages()));
            const target = document.getElementById('katalog');
            if (target && target.getBoundingClientRect().top < 0) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        },

        pageRangeLabel() {
            const total = this.filteredCount();
            if (total === 0) return '';
            const current = Math.min(this.page, this.totalPages());
            const start = (current - 1) * this.perPage + 1;
            const end = Math.min(current * this.perPage, total);
            return `Menampilkan ${start}-${end} dari ${total} layanan`;
        },

        submitSearch() {
            this.activeCategory = 'all';
            const target = document.getElementById('katalog');
            if (target) target.scrollIntoView({ behavior: 'smooth' });
        },

        quickSearch(term) {
            this.searchQuery = term;
            this.activeCategory = 'all';
        },

        visibleHistoryDays(daily90) {
            if (!Array.isArray(daily90)) return [];
            return this.isMobile ? daily90.slice(-30) : daily90;
        },

        badgeClass(code) {
            return statusMeta(code).badgeClass;
        },

        barBgClass(code) {
            return statusMeta(code).barBgClass;
        },

        statusText(code) {
            return statusMeta(code).label;
        },

        overallHeadline(code) {
            return statusMeta(code).headline;
        },
    };
}

window.putiKatalogApp = putiKatalogApp;
document.addEventListener('alpine:init', () => {
    window.Alpine.data('putiKatalogApp', putiKatalogApp);
});
