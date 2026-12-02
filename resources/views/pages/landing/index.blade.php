<!DOCTYPE html>
<html lang="id" class="scroll-smooth" style="overflow-x: clip;">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Etalase resmi Katalog Layanan TI, target SLA, dan laporan status jaringan kampus Direktorat PuTI Telkom University Kampus Surabaya.">
    @if (config('broadcasting.default') === 'reverb' && config('broadcasting.connections.reverb.key'))
        <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
        <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
        <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
        <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
    @endif
    <title>Katalog Layanan &amp; Status Jaringan — PuTI Telkom University Surabaya</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo-puti.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --zw-canvas: #ffffff;
            --zw-surface-subtle: #f8fafc;
            --zw-surface-card: #ffffff;
            --zw-surface-track: #f1f5f9;
            --zw-ink-primary: #0f172a;
            --zw-ink-secondary: #475569;
            --zw-ink-muted: #64748b;
            --zw-accent: #b6252a;
            --zw-accent-hover: #991b20;
            --zw-accent-soft: #fff1f2;
            --zw-hairline: rgba(15, 23, 42, 0.08);
            --zw-hairline-strong: rgba(15, 23, 42, 0.14);
            --zw-shadow-shell: 0 1px 2px rgba(15, 23, 42, 0.04), 0 12px 32px -8px rgba(15, 23, 42, 0.07);
            --zw-shadow-card: 0 1px 2px rgba(15, 23, 42, 0.04), 0 6px 20px -6px rgba(15, 23, 42, 0.06);
            --zw-shadow-card-hover: 0 2px 6px rgba(15, 23, 42, 0.05), 0 18px 36px -12px rgba(15, 23, 42, 0.12);
            --zw-shadow-pill: 0 1px 3px rgba(15, 23, 42, 0.09), 0 1px 2px rgba(15, 23, 42, 0.05);
            --zw-shadow-cta: inset 0 1px 0 rgba(255, 255, 255, 0.24), 0 1px 2px rgba(15, 23, 42, 0.14), 0 10px 24px -8px rgba(182, 37, 42, 0.45);
        }

        html.dark {
            --zw-canvas: #090d16;
            --zw-surface-subtle: #0f1624;
            --zw-surface-card: #111827;
            --zw-surface-track: #172033;
            --zw-ink-primary: #f8fafc;
            --zw-ink-secondary: #94a3b8;
            --zw-ink-muted: #64748b;
            --zw-accent: #e03e44;
            --zw-accent-hover: #c92d33;
            --zw-accent-soft: rgba(182, 37, 42, 0.18);
            --zw-hairline: rgba(248, 250, 252, 0.08);
            --zw-hairline-strong: rgba(248, 250, 252, 0.16);
            --zw-shadow-shell: 0 1px 2px rgba(0, 0, 0, 0.35), 0 16px 40px -10px rgba(0, 0, 0, 0.55);
            --zw-shadow-card: 0 1px 2px rgba(0, 0, 0, 0.3), 0 8px 24px -8px rgba(0, 0, 0, 0.45);
            --zw-shadow-card-hover: 0 4px 12px rgba(0, 0, 0, 0.4), 0 20px 42px -12px rgba(0, 0, 0, 0.65);
            --zw-shadow-pill: 0 1px 3px rgba(0, 0, 0, 0.45);
            --zw-shadow-cta: inset 0 1px 0 rgba(255, 255, 255, 0.2), 0 10px 24px -8px rgba(224, 62, 68, 0.45);
        }

        [x-cloak] {
            display: none !important;
        }

        .zw-body {
            background-color: var(--zw-canvas);
            color: var(--zw-ink-primary);
            overflow-x: clip;
        }

        .zw-surface-subtle {
            background-color: var(--zw-surface-subtle);
        }

        .zw-shell {
            background-color: var(--zw-surface-subtle);
            border: 1px solid var(--zw-hairline);
            box-shadow: var(--zw-shadow-shell);
        }

        .zw-card {
            background-color: var(--zw-surface-card);
            border: 1px solid var(--zw-hairline);
            box-shadow: var(--zw-shadow-card);
            transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 180ms cubic-bezier(0.22, 1, 0.36, 1),
                border-color 180ms ease;
        }

        .zw-card-interactive:hover {
            transform: translateY(-2px);
            border-color: var(--zw-hairline-strong);
            box-shadow: var(--zw-shadow-card-hover);
        }

        .zw-cta-primary {
            background-color: var(--zw-accent);
            color: #ffffff;
            box-shadow: var(--zw-shadow-cta);
            transition: transform 150ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 150ms ease,
                box-shadow 150ms ease;
        }

        .zw-cta-primary:hover {
            background-color: var(--zw-accent-hover);
        }

        .zw-cta-primary:active {
            transform: scale(0.98);
        }

        .zw-track {
            background-color: var(--zw-surface-track);
            border: 1px solid var(--zw-hairline);
        }

        .zw-pill-active {
            background-color: var(--zw-surface-card);
            color: var(--zw-ink-primary);
            box-shadow: var(--zw-shadow-pill);
        }

        .zw-ink-secondary {
            color: var(--zw-ink-secondary);
        }

        .zw-ink-muted {
            color: var(--zw-ink-muted);
        }

        .zw-hairline-b {
            border-bottom: 1px solid var(--zw-hairline);
        }

        .zw-hairline-t {
            border-top: 1px solid var(--zw-hairline);
        }

        .zw-focus:focus-visible {
            outline: 2px solid var(--zw-accent);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            .zw-card-interactive:hover {
                transform: none;
            }
        }
    </style>
</head>

@php
    $overall = $snapshot['overall'];
    $domains = $snapshot['domains'];
    $activeAdvisories = $snapshot['active_advisories'];
    $catalogGroups = $snapshot['catalog_groups'];
    $timeline = $snapshot['timeline_90_days'];
    $recentResolved = $snapshot['recent_resolved'];
    $slaSummary = $snapshot['sla_summary'];

    $allCategories = array_values(array_map(static fn (array $g): string => $g['category'], $catalogGroups));
    $totalActiveServices = collect($catalogGroups)->sum(static fn (array $g): int => count($g['items']));

    $overallBadgeClasses = match ($overall['status']) {
        'outage' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/15 dark:bg-red-950/50 dark:text-red-300 dark:ring-red-400/20',
        'degraded' => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-400/20',
        default => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-400/20',
    };

    $overallIcon = match ($overall['status']) {
        'outage' => 'alert-octagon',
        'degraded' => 'alert-triangle',
        default => 'check-circle-2',
    };
@endphp

<body
    class="zw-body min-h-screen antialiased flex flex-col"
    x-data="publicServiceLanding(@js([
        'snapshotUrl' => route('landing.snapshot'),
        'overall' => $overall,
        'updatedAtDisplay' => $snapshot['updated_at_display'],
        'activeAdvisoryCount' => count($activeAdvisories),
        'categories' => $allCategories,
    ]))"
    x-init="init()">

    {{-- Top Navigation --}}
    <header class="sticky top-0 z-40 w-full zw-hairline-b bg-white/88 dark:bg-[#090d16]/88 backdrop-blur-xl">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 h-[68px] flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 rounded-xl zw-focus">
                <div class="w-9 h-9 rounded-[11px] bg-white dark:bg-gray-900 border border-slate-200/80 dark:border-gray-800 shadow-xs flex items-center justify-center p-1.5 shrink-0">
                    <img src="{{ asset('logo-puti.webp') }}" alt="Logo PuTI Telkom University Surabaya"
                        class="w-full h-full object-contain">
                </div>
                <div class="leading-tight">
                    <span class="font-bold text-[15px] tracking-[-0.02em] block">PuTI Surabaya</span>
                    <span class="text-xs zw-ink-muted block">Katalog Layanan &amp; Jaringan</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-1 p-1 rounded-[13px] zw-track" aria-label="Navigasi utama">
                <a href="#katalog"
                    class="px-3.5 py-1.5 rounded-[9px] text-[13px] font-medium zw-ink-secondary hover:text-slate-950 dark:hover:text-white transition-colors duration-150 zw-focus">
                    Katalog Layanan
                </a>
                <a href="#jaringan"
                    class="px-3.5 py-1.5 rounded-[9px] text-[13px] font-medium zw-ink-secondary hover:text-slate-950 dark:hover:text-white transition-colors duration-150 zw-focus">
                    Laporan Jaringan
                </a>
                <a href="#riwayat"
                    class="px-3.5 py-1.5 rounded-[9px] text-[13px] font-medium zw-ink-secondary hover:text-slate-950 dark:hover:text-white transition-colors duration-150 zw-focus">
                    Riwayat 90 Hari
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <button type="button" onclick="toggleDark()" aria-label="Beralih mode tampilan"
                    class="w-9 h-9 rounded-[11px] zw-card flex items-center justify-center zw-ink-secondary hover:text-slate-950 dark:hover:text-white active:scale-[0.98] transition-transform duration-150 zw-focus">
                    <i data-lucide="sun" class="w-4 h-4 theme-toggle-sun"></i>
                    <i data-lucide="moon" class="w-4 h-4 theme-toggle-moon"></i>
                </button>

                @auth
                    <a href="{{ route('portal') }}"
                        class="inline-flex items-center gap-1.5 px-4 h-9 rounded-[11px] zw-cta-primary text-[13px] font-semibold zw-focus">
                        <span>Buka Portal</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center gap-1.5 px-4 h-9 rounded-[11px] bg-slate-950 hover:bg-slate-800 dark:bg-white dark:hover:bg-slate-100 text-white dark:text-slate-950 text-[13px] font-semibold active:scale-[0.98] transition-transform duration-150 zw-focus">
                        <span>Masuk Portal</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{-- Hero Stage: Clean White Canvas + Concentric Live Network Shell --}}
        <section class="zw-hairline-b">
            <div class="max-w-6xl mx-auto px-5 sm:px-8 py-14 sm:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    <div class="lg:col-span-7 space-y-6 min-w-0">
                        <h1 class="text-[34px] sm:text-[50px] font-extrabold tracking-[-0.035em] leading-[1.06] break-words">
                            Layanan TI dan Status Jaringan Kampus Surabaya
                        </h1>
                        <p class="text-[16px] sm:text-[17px] zw-ink-secondary leading-[1.6] max-w-xl">
                            Satu pintu katalog layanan resmi, target SLA penanganan, dan laporan kondisi jaringan Direktorat PuTI Telkom University Surabaya.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="{{ route('ticket.create') }}"
                                class="inline-flex items-center justify-center gap-2 px-6 h-12 rounded-[14px] zw-cta-primary text-sm font-semibold zw-focus">
                                <i data-lucide="life-buoy" class="w-4 h-4"></i>
                                <span>Laporkan Kendala IT</span>
                            </a>
                            <a href="#katalog"
                                class="inline-flex items-center justify-center gap-2 px-5 h-12 rounded-[14px] zw-card zw-card-interactive text-sm font-semibold active:scale-[0.98] zw-focus">
                                <span>Lihat Katalog Layanan</span>
                            </a>
                        </div>
                    </div>

                    {{-- Concentric Signature Network Status Panel (28px outer / 8px padding / 20px inner) --}}
                    <div class="lg:col-span-5 min-w-0">
                        <div class="zw-shell rounded-[28px] p-2">
                            <div class="zw-card rounded-[20px] p-6 space-y-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium zw-ink-muted">Status Jaringan Kampus</p>
                                        <h2 class="text-[19px] font-bold tracking-[-0.02em] mt-1 leading-snug" x-text="overall.label">
                                            {{ $overall['label'] }}
                                        </h2>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 {{ $overallBadgeClasses }}"
                                        :class="statusBadgeClass(overall.status)">
                                        <i data-lucide="{{ $overallIcon }}" class="w-3.5 h-3.5"></i>
                                        <span x-text="statusShortLabel(overall.status)">
                                            {{ $overall['status'] === 'outage' ? 'Gangguan' : ($overall['status'] === 'degraded' ? 'Menurun' : 'Operasional') }}
                                        </span>
                                    </span>
                                </div>

                                <p class="text-[13px] zw-ink-secondary leading-relaxed" x-text="overall.description">
                                    {{ $overall['description'] }}
                                </p>

                                {{-- Concentric Metric Wells --}}
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div class="rounded-[14px] zw-surface-subtle border border-slate-900/[0.06] dark:border-white/[0.07] p-3.5">
                                        <p class="text-xs zw-ink-muted">Layanan Aktif</p>
                                        <p class="text-2xl font-extrabold tracking-[-0.02em] mt-1 tabular-nums">
                                            {{ $totalActiveServices }}
                                        </p>
                                    </div>
                                    <div class="rounded-[14px] zw-surface-subtle border border-slate-900/[0.06] dark:border-white/[0.07] p-3.5">
                                        <p class="text-xs zw-ink-muted">Kepatuhan SLA 30 Hari</p>
                                        <p class="text-2xl font-extrabold tracking-[-0.02em] mt-1 tabular-nums">
                                            @if ($slaSummary['compliance_rate'] !== null)
                                                {{ number_format($slaSummary['compliance_rate'], 1) }}%
                                            @else
                                                <span class="text-[13px] font-semibold zw-ink-muted block mt-1.5">Belum ada data</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="pt-3.5 zw-hairline-t flex items-center justify-between gap-2 text-xs zw-ink-muted">
                                    <span>Diperbarui <span x-text="updatedAtDisplay">{{ $snapshot['updated_at_display'] }}</span></span>
                                    <span x-show="realtimeConnected" x-cloak class="font-semibold text-emerald-700 dark:text-emerald-400">
                                        Pembaruan langsung
                                    </span>
                                    <button type="button" x-show="!realtimeConnected" @click="refreshSnapshot()"
                                        class="font-semibold text-telkom-600 dark:text-telkom-400 hover:underline zw-focus rounded">
                                        Muat ulang
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Conditional Active Network Advisories --}}
        @if (! empty($activeAdvisories))
            <section class="zw-hairline-b bg-red-50/55 dark:bg-red-950/20">
                <div class="max-w-6xl mx-auto px-5 sm:px-8 py-7 space-y-4">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2 text-red-800 dark:text-red-300">
                            <i data-lucide="radio" class="w-4 h-4 shrink-0"></i>
                            <h2 class="text-sm font-bold tracking-[-0.01em]">Pemberitahuan Gangguan Jaringan Aktif ({{ count($activeAdvisories) }})</h2>
                        </div>
                        <span class="text-xs text-red-700/90 dark:text-red-400">Tim jaringan PuTI sedang melakukan penanganan pada area berikut</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach ($activeAdvisories as $advisory)
                            <div class="zw-card rounded-[20px] p-5 space-y-2.5 {{ $advisory['severity'] === 'outage' ? '!border-red-200 dark:!border-red-900/70' : '!border-amber-200 dark:!border-amber-900/70' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $advisory['severity'] === 'outage' ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                                        {{ $advisory['label'] }}
                                    </span>
                                    <span class="text-xs zw-ink-muted tabular-nums">{{ $advisory['started_at_display'] }}</span>
                                </div>
                                <p class="text-[15px] font-bold tracking-[-0.01em]">{{ $advisory['area'] }}</p>
                                <p class="text-xs zw-ink-secondary leading-relaxed">{{ $advisory['summary'] }}</p>
                                <p class="text-xs font-semibold text-telkom-700 dark:text-telkom-400 pt-0.5">{{ $advisory['public_status'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Section 1: Katalog Layanan & Target SLA --}}
        <section id="katalog" class="py-16 sm:py-20 zw-hairline-b">
            <div class="max-w-6xl mx-auto px-5 sm:px-8 space-y-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
                    <div class="space-y-2">
                        <h2 class="text-[26px] sm:text-[32px] font-extrabold tracking-[-0.03em] leading-tight">
                            Katalog Layanan &amp; Target SLA
                        </h2>
                        <p class="text-sm sm:text-[15px] zw-ink-secondary max-w-xl">
                            Pilih kategori layanan untuk melihat target penyelesaian resmi dan membuat tiket bantuan terarah.
                        </p>
                    </div>

                    <div class="w-full md:w-76">
                        <label for="catalog-search" class="sr-only">Cari layanan TI</label>
                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 zw-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input id="catalog-search" type="search" x-model="searchQuery"
                                placeholder="Cari layanan atau kategori..."
                                class="w-full h-11 pl-10 pr-4 rounded-[14px] zw-card text-sm placeholder:text-slate-400 zw-focus">
                        </div>
                    </div>
                </div>

                {{-- Zander-Style Tactile Segmented Category Switcher --}}
                @if (! empty($allCategories))
                    <div class="inline-flex max-w-full items-center gap-1 p-1 rounded-[15px] zw-track overflow-x-auto no-scrollbar"
                        role="tablist" aria-label="Filter kategori layanan">
                        <button type="button" role="tab" @click="selectedCategory = 'all'"
                            :aria-selected="selectedCategory === 'all'"
                            :class="selectedCategory === 'all' ? 'zw-pill-active font-semibold' : 'zw-ink-secondary hover:text-slate-950 dark:hover:text-white font-medium'"
                            class="px-3.5 py-2 rounded-[11px] text-xs shrink-0 transition-transform duration-150 active:scale-[0.98] zw-focus">
                            Semua Kategori
                        </button>
                        @foreach ($allCategories as $categoryName)
                            <button type="button" role="tab" @click="selectedCategory = {{ Js::from($categoryName) }}"
                                :aria-selected="selectedCategory === {{ Js::from($categoryName) }}"
                                :class="selectedCategory === {{ Js::from($categoryName) }} ? 'zw-pill-active font-semibold' : 'zw-ink-secondary hover:text-slate-950 dark:hover:text-white font-medium'"
                                class="px-3.5 py-2 rounded-[11px] text-xs shrink-0 transition-transform duration-150 active:scale-[0.98] zw-focus">
                                {{ $categoryName }}
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Service Cards Grid --}}
                @if (empty($catalogGroups))
                    <div class="zw-shell rounded-[24px] p-10 text-center text-sm zw-ink-secondary">
                        Belum ada layanan aktif yang dipublikasikan pada katalog saat ini.
                    </div>
                @else
                    <div class="space-y-10">
                        @foreach ($catalogGroups as $group)
                            <div x-show="matchesGroup({{ Js::from($group['category']) }}, {{ Js::from(array_map(static fn (array $i): string => strtolower($i['name'].' '.$i['description'].' '.$i['category']), $group['items'])) }})"
                                class="space-y-4">
                                <div class="flex items-center justify-between gap-3 pb-2.5 zw-hairline-b">
                                    <h3 class="text-[16px] font-bold tracking-[-0.02em]">{{ $group['category'] }}</h3>
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $group['status'] === 'outage' ? 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/15 dark:bg-red-950/50 dark:text-red-300' : ($group['status'] === 'degraded' ? 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15 dark:bg-emerald-950/50 dark:text-emerald-300') }}">
                                        {{ $group['status_label'] }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                                    @foreach ($group['items'] as $service)
                                        <article
                                            x-show="matchesService({{ Js::from(strtolower($service['name'].' '.$service['description'].' '.$service['category'])) }})"
                                            class="group zw-card zw-card-interactive rounded-[22px] p-6 flex flex-col justify-between">
                                            <div class="space-y-4">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="w-11 h-11 rounded-[14px] flex items-center justify-center shrink-0"
                                                        style="background-color: var(--zw-accent-soft); color: var(--zw-accent);">
                                                        <i data-lucide="{{ $service['icon'] }}" class="w-5 h-5"></i>
                                                    </div>
                                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-[9px] zw-surface-subtle border border-slate-900/[0.06] dark:border-white/[0.08] zw-ink-secondary shrink-0 tabular-nums">
                                                        Target SLA {{ $service['sla_resolution_hours'] }} Jam
                                                    </span>
                                                </div>

                                                <div>
                                                    <h4 class="font-bold text-[15px] tracking-[-0.015em] leading-snug">
                                                        {{ $service['name'] }}
                                                    </h4>
                                                    <p class="text-[13px] zw-ink-secondary mt-2 leading-relaxed">
                                                        {{ $service['description'] }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="mt-6 pt-4 zw-hairline-t flex items-center justify-between gap-2">
                                                <span class="text-xs zw-ink-muted leading-snug">
                                                    {{ $service['authority_label'] }}
                                                </span>
                                                <a href="{{ route('ticket.create', ['category' => $service['category'], 'service_item' => $service['name']]) }}"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-telkom-600 dark:text-telkom-400 shrink-0 zw-focus rounded">
                                                    <span>Ajukan Tiket</span>
                                                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 transition-transform duration-150 group-hover:translate-x-0.5"></i>
                                                </a>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Section 2: Networks Report & 90-Day Health Timeline --}}
        <section id="jaringan" class="py-16 sm:py-20 zw-surface-subtle zw-hairline-b">
            <div class="max-w-6xl mx-auto px-5 sm:px-8 space-y-8">
                <div class="space-y-2">
                    <h2 class="text-[26px] sm:text-[32px] font-extrabold tracking-[-0.03em] leading-tight">
                        Laporan Status Jaringan &amp; Layanan Inti
                    </h2>
                    <p class="text-sm sm:text-[15px] zw-ink-secondary max-w-2xl">
                        Pemantauan kondisi infrastruktur jaringan dan layanan utama yang tersinkronisasi dari NING dan e-Ticket PuTI.
                    </p>
                </div>

                {{-- Core Domain Health Bento Row --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($domains as $domain)
                        <div class="zw-card rounded-[20px] p-5 flex flex-col justify-between gap-5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="w-10 h-10 rounded-[12px] zw-surface-subtle border border-slate-900/[0.06] dark:border-white/[0.08] zw-ink-secondary flex items-center justify-center">
                                    <i data-lucide="{{ $domain['icon'] }}" class="w-4 h-4"></i>
                                </div>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $domain['status'] === 'outage' ? 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/15 dark:bg-red-950/50 dark:text-red-300' : ($domain['status'] === 'degraded' ? 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15 dark:bg-emerald-950/50 dark:text-emerald-300') }}">
                                    {{ $domain['status_label'] }}
                                </span>
                            </div>
                            <div>
                                <h3 class="font-bold text-[15px] tracking-[-0.015em]">{{ $domain['label'] }}</h3>
                                <p class="text-xs zw-ink-muted mt-0.5">{{ $domain['category'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Concentric 90-Day Daily Network Timeline Shell --}}
                <div id="riwayat" class="zw-shell rounded-[28px] p-2">
                    <div class="zw-card rounded-[20px] p-6 sm:p-7 space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <h3 class="text-[17px] font-bold tracking-[-0.02em]">Riwayat Kesehatan Jaringan 90 Hari Terakhir</h3>
                                <p class="text-xs zw-ink-secondary mt-1">
                                    @if ($timeline['total_incidents'] === 0)
                                        Belum ada gangguan jaringan tercatat dalam 90 hari terakhir.
                                    @else
                                        Tercatat {{ $timeline['total_incidents'] }} insiden jaringan ({{ $timeline['normal_days'] }} hari normal, {{ $timeline['degraded_days'] }} hari latensi tinggi, {{ $timeline['outage_days'] }} hari gangguan).
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-4 text-xs zw-ink-secondary">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-emerald-500 inline-block"></span> Normal</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-amber-400 inline-block"></span> Latensi Tinggi</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-[3px] bg-red-500 inline-block"></span> Gangguan</span>
                            </div>
                        </div>

                        <div class="rounded-[14px] zw-surface-subtle border border-slate-900/[0.06] dark:border-white/[0.07] p-3.5 space-y-2.5">
                            <div class="grid gap-[3px] items-end h-11" style="grid-template-columns: repeat(90, minmax(0, 1fr));" role="list" aria-label="Grafik harian jaringan 90 hari">
                                @foreach ($timeline['days'] as $day)
                                    @php
                                        $barColor = match ($day['status']) {
                                            'outage' => 'bg-red-500 hover:opacity-80',
                                            'degraded' => 'bg-amber-400 hover:opacity-80',
                                            default => 'bg-emerald-500/85 hover:opacity-75',
                                        };
                                        $barSummary = $day['label'].': '.$day['status_label'].($day['incident_count'] > 0 ? ' ('.$day['incident_count'].' insiden)' : '');
                                    @endphp
                                    <button type="button"
                                        role="listitem"
                                        title="{{ $barSummary }}"
                                        aria-label="{{ $barSummary }}"
                                        @mouseenter="selectedDay = {{ Js::from($day) }}"
                                        @focus="selectedDay = {{ Js::from($day) }}"
                                        class="h-full w-full rounded-[3px] {{ $barColor }} transition-opacity duration-150 zw-focus"></button>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between text-xs zw-ink-muted">
                                <span>90 hari lalu</span>
                                <span x-show="selectedDay" x-cloak class="font-semibold text-slate-800 dark:text-slate-200 tabular-nums"
                                    x-text="selectedDay ? (selectedDay.label + ' — ' + selectedDay.status_label + (selectedDay.incident_count > 0 ? ' (' + selectedDay.incident_count + ' insiden)' : '')) : ''"></span>
                                <span>Hari ini</span>
                            </div>
                        </div>

                        {{-- Recent Resolved Network Reports --}}
                        <div class="pt-5 zw-hairline-t space-y-3">
                            <h4 class="text-sm font-bold tracking-[-0.01em]">Riwayat Penanganan Gangguan Jaringan Terbaru</h4>

                            @if (empty($recentResolved))
                                <p class="text-xs zw-ink-muted py-2">
                                    Tidak ada riwayat gangguan jaringan yang tercatat dari pemantauan NING.
                                </p>
                            @else
                                <div class="divide-y divide-slate-900/[0.06] dark:divide-white/[0.08]">
                                    @foreach ($recentResolved as $incident)
                                        <div x-data="{ open: false }" class="py-3.5">
                                            <button type="button" @click="open = !open" :aria-expanded="open"
                                                class="w-full flex items-center justify-between gap-3 text-left rounded-lg zw-focus">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2.5 flex-wrap">
                                                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $incident['severity'] === 'outage' ? 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300' }}">
                                                            {{ $incident['label'] }}
                                                        </span>
                                                        <span class="text-sm font-semibold">{{ $incident['area'] }}</span>
                                                    </div>
                                                    <p class="text-xs zw-ink-muted mt-1 tabular-nums">
                                                        Pulih pada {{ $incident['resolved_at_display'] }}
                                                        @if ($incident['duration_minutes'] !== null)
                                                            , durasi penanganan {{ $incident['duration_minutes'] }} menit
                                                        @endif
                                                    </p>
                                                </div>
                                                <i data-lucide="chevron-down" class="w-4 h-4 zw-ink-muted shrink-0 transition-transform duration-200"
                                                    :class="open ? 'rotate-180' : ''"></i>
                                            </button>

                                            <div class="collapse-smooth" :class="{ 'is-open': open }">
                                                <div class="pt-2.5 text-xs zw-ink-secondary space-y-1">
                                                    <p>{{ $incident['summary'] }}</p>
                                                    <p class="zw-ink-muted tabular-nums">Mulai terdeteksi: {{ $incident['started_at_display'] }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Closing Escalation Band --}}
        <section class="py-16">
            <div class="max-w-6xl mx-auto px-5 sm:px-8">
                <div class="zw-shell rounded-[28px] p-2">
                    <div class="rounded-[20px] bg-slate-950 dark:bg-slate-900 border border-slate-800 px-6 py-8 sm:px-10 sm:py-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
                        <div class="space-y-2">
                            <h2 class="text-xl sm:text-2xl font-bold tracking-[-0.025em] text-white">
                                Butuh bantuan teknis untuk jaringan atau layanan kampus?
                            </h2>
                            <p class="text-sm text-slate-300 max-w-xl leading-relaxed">
                                Masuk dengan akun SSO kampus untuk mengirim tiket bantuan dan memantau progres penanganan teknisi PuTI.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <a href="{{ route('ticket.create') }}"
                                class="inline-flex items-center gap-2 px-5 h-11 rounded-[13px] zw-cta-primary text-sm font-semibold zw-focus">
                                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                                <span>Buat Tiket Bantuan</span>
                            </a>
                            @guest
                                <a href="{{ route('login') }}"
                                    class="inline-flex items-center gap-2 px-5 h-11 rounded-[13px] bg-white/10 hover:bg-white/15 border border-white/15 text-white text-sm font-semibold active:scale-[0.98] transition-transform duration-150 zw-focus">
                                    <span>Masuk Portal</span>
                                </a>
                            @endguest
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Minimal Footer --}}
    <footer class="zw-hairline-t py-7">
        <div class="max-w-6xl mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs zw-ink-muted">
            <p>&copy; {{ date('Y') }} Direktorat Pusat Teknologi Informasi (PuTI) Telkom University Kampus Surabaya.</p>
            <div class="flex items-center gap-5">
                <a href="#katalog" class="hover:text-slate-950 dark:hover:text-white transition-colors duration-150 zw-focus rounded">Katalog Layanan</a>
                <a href="#jaringan" class="hover:text-slate-950 dark:hover:text-white transition-colors duration-150 zw-focus rounded">Laporan Jaringan</a>
                <a href="{{ route('login') }}" class="hover:text-slate-950 dark:hover:text-white transition-colors duration-150 zw-focus rounded">Login Portal</a>
            </div>
        </div>
    </footer>

    @include('helpers.darkmode')

    <script>
        function publicServiceLanding(initial) {
            return {
                snapshotUrl: initial.snapshotUrl,
                overall: initial.overall,
                updatedAtDisplay: initial.updatedAtDisplay,
                searchQuery: '',
                selectedCategory: 'all',
                selectedDay: null,
                realtimeConnected: false,

                init() {
                    if (window.SimassRealtime && typeof window.SimassRealtime.subscribePublicNetworkStatus === 'function') {
                        window.SimassRealtime.subscribePublicNetworkStatus({
                            onConnectionChange: (connected) => {
                                this.realtimeConnected = Boolean(connected);
                            },
                            onUpdate: () => {
                                this.refreshSnapshot();
                            },
                        });
                    }
                },

                async refreshSnapshot() {
                    try {
                        const res = await fetch(this.snapshotUrl, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;
                        const payload = await res.json();
                        if (payload && payload.success && payload.data) {
                            this.overall = payload.data.overall;
                            this.updatedAtDisplay = payload.data.updated_at_display;
                        }
                    } catch (_) {}
                },

                matchesGroup(category, searchableItems) {
                    if (this.selectedCategory !== 'all' && this.selectedCategory !== category) {
                        return false;
                    }
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return true;
                    return searchableItems.some((text) => text.includes(q));
                },

                matchesService(searchableText) {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return true;
                    return searchableText.includes(q);
                },

                statusShortLabel(status) {
                    if (status === 'outage') return 'Gangguan';
                    if (status === 'degraded') return 'Menurun';
                    return 'Operasional';
                },

                statusBadgeClass(status) {
                    if (status === 'outage') {
                        return 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/15 dark:bg-red-950/50 dark:text-red-300 dark:ring-red-400/20';
                    }
                    if (status === 'degraded') {
                        return 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-400/20';
                    }
                    return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-400/20';
                },
            };
        }
    </script>
</body>

</html>
