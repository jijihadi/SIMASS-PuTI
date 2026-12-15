<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description"
        content="Katalog Layanan IT dan status jaringan kampus Direktorat PuTI Telkom University Surabaya. Pilih layanan dan lapor langsung lewat Hotline WhatsApp resmi.">
    @if (config('broadcasting.default') === 'reverb' && config('broadcasting.connections.reverb.key'))
        <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
        <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
        <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
        <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
    @endif
    <title>Katalog Layanan PuTI Surabaya</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo-puti.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@600;700;800&display=swap"
        rel="stylesheet">
    @include('helpers.darkmode')
    <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/landing.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

@php
    $waUrl = (string) ($snapshot['wa_url'] ?? '');
    $generalWaHref = $snapshot['wa_general_href'] ?? null;
    $waDisplayLabel = 'Hotline PuTI Surabaya';

    $serviceHours = $snapshot['service_hours'] ?? [];
    $isOpen = (bool) ($serviceHours['is_open'] ?? false);
    $hoursLabel = (string) ($serviceHours['hours_label'] ?? 'Senin s.d. Jumat, 08:00-16:00 WIB');
    $locationLabel = (string) ($serviceHours['location'] ?? 'Direktorat PuTI, Telkom University Surabaya');
    $openHour = (string) ($serviceHours['open'] ?? '08:00');

    $overall = $snapshot['overall'] ?? [
        'status' => 'operational',
        'code' => 'ok',
        'label' => 'Semua Layanan Operasional',
    ];
    $overallCode = (string) ($overall['code'] ?? 'ok');
    $servicesList = $snapshot['services'] ?? [];
    $categoriesList = $snapshot['categories'] ?? [];
    $faqList = $snapshot['faq'] ?? [];
    $activeAdvisories = $snapshot['active_advisories'] ?? [];
    $slaRate = $snapshot['sla_summary']['compliance_rate'] ?? null;
    $firstService = $servicesList[0] ?? null;
    $defaultPreviewMessage = $firstService['wa_message'] ?? 'Halo PuTI, saya ingin melaporkan kendala IT.';

    $navItems = [
        ['href' => '#katalog', 'label' => 'Katalog'],
        ['href' => '#alur', 'label' => 'Cara Lapor'],
        ['href' => '#laporan', 'label' => 'Laporan Jaringan'],
        ['href' => '#faq', 'label' => 'FAQ'],
    ];

    $quickChips = [
        ['term' => 'wifi', 'label' => 'Wi-Fi tidak tersambung'],
        ['term' => 'sandi', 'label' => 'Lupa kata sandi SSO'],
        ['term' => 'lan', 'label' => 'Port LAN mati'],
        ['term' => 'kelas', 'label' => 'Proyektor kelas'],
    ];

    $reportSteps = [
        [
            'num' => '1',
            'title' => 'Pilih layanan',
            'desc' => 'WhatsApp terbuka dengan template pesan yang sudah terisi.',
        ],
        [
            'num' => '2',
            'title' => 'Lengkapi dan kirim',
            'desc' => 'Isi nama, lokasi, dan keterangan singkat. Sertakan tangkapan layar bila ada.',
        ],
        [
            'num' => '3',
            'title' => 'Tim PuTI akan menindaklanjuti laporan Anda',
            'desc' =>
                'Tim PuTI akan menindaklanjuti laporan Anda dan mengabari perkembangan selanjutnya melalui chat yang sama.',
        ],
    ];
@endphp

<body
    class="min-h-screen bg-[#f8f8f8] dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 font-[var(--font-inter)] text-[15px] leading-relaxed antialiased pb-20 sm:pb-0 selection:bg-telkom-100 selection:text-telkom-800"
    x-data="putiKatalogApp(@js($snapshot), @js(route('landing.snapshot')))" x-init="init()">

    <div class="bg-zinc-900 dark:bg-[#111113] text-zinc-100 text-[13px] border-b border-zinc-700 dark:border-zinc-800"
        role="region" aria-label="Ringkasan status layanan">
        <div
            class="max-w-[1200px] mx-auto px-4 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <span>
                <span x-text="snapshot.overall.label">{{ $overall['label'] }}</span>,
                diperbarui <span x-text="snapshot.updated_at_display">{{ $snapshot['updated_at_display'] }}</span>
            </span>
            <span class="text-xs text-zinc-400">
                <template x-if="snapshot.service_hours.is_open">
                    <span>Admin WhatsApp aktif (<span x-text="snapshot.service_hours.hours_label"></span>)</span>
                </template>
                <template x-if="!snapshot.service_hours.is_open">
                    <span>Di luar jam layanan, dibalas mulai <span x-text="snapshot.service_hours.open"></span>
                        WIB</span>
                </template>
                <noscript>
                    @if ($isOpen)
                        Admin WhatsApp aktif ({{ $hoursLabel }})
                    @else
                        Di luar jam layanan, dibalas mulai {{ $openHour }} WIB
                    @endif
                </noscript>
            </span>
        </div>
    </div>

    <header>
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center gap-x-4 gap-y-3">
            <a href="{{ route('landing') }}"
                class="inline-flex items-center gap-2.5 min-h-[44px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100 rounded-xl">
                <span
                    class="w-10 h-10 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 flex items-center justify-center shrink-0"
                    aria-hidden="true">
                    <img src="{{ asset('logo-puti.webp') }}" alt="" class="w-6 h-6 object-contain">
                </span>
                <span class="flex flex-col leading-tight">
                    <b class="font-display text-base font-bold tracking-tight">PuTI Surabaya</b>
                    <span class="text-xs text-zinc-600 dark:text-zinc-400">Katalog Layanan &amp; Jaringan</span>
                </span>
            </a>

            <nav class="hidden lg:flex flex-wrap items-center gap-1 ml-auto text-sm font-medium"
                aria-label="Navigasi utama">
                @foreach ($navItems as $item)
                    <a href="{{ $item['href'] }}"
                        class="px-3.5 min-h-[44px] inline-flex items-center rounded-full hover:bg-white dark:hover:bg-zinc-900 transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 ml-auto lg:ml-0">
                @if (($staffTotalNotifyCount ?? 0) > 0)
                    <a href="{{ route('ticket.tasks', ['tab' => $staffNotifyTargetTab ?? 'my_tasks']) }}"
                        title="Tiket aktif yang perlu ditangani ({{ $staffTotalNotifyCount }})"
                        aria-label="Tiket aktif yang perlu ditangani ({{ $staffTotalNotifyCount }})"
                        class="relative w-11 h-11 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-telkom-600 dark:text-telkom-400 inline-flex items-center justify-center transition duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                        <iconify-icon icon="lucide:bell-ring" class="w-[18px] h-[18px]" aria-hidden="true"></iconify-icon>
                        <span
                            class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full {{ ($staffHasUrgentAssigned ?? false) ? 'bg-rose-600' : 'bg-telkom-600' }} text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white dark:ring-zinc-950">
                            {{ $staffTotalNotifyCount > 99 ? '99+' : $staffTotalNotifyCount }}
                        </span>
                    </a>
                @endif

                <button type="button" @click="toggleTheme()" aria-label="Ganti tema terang atau gelap"
                    class="w-11 h-11 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 inline-flex items-center justify-center transition duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                    <iconify-icon icon="lucide:moon" x-show="!isDark" class="w-[18px] h-[18px]" aria-hidden="true"></iconify-icon>
                    <iconify-icon icon="lucide:sun" x-show="isDark" x-cloak class="w-[18px] h-[18px]" aria-hidden="true"></iconify-icon>
                </button>

                <button type="button" @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()" aria-label="Buka menu navigasi"
                    class="lg:hidden w-11 h-11 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 inline-flex items-center justify-center transition duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                    <iconify-icon icon="lucide:menu" x-show="!mobileMenuOpen" class="w-[18px] h-[18px]" aria-hidden="true"></iconify-icon>
                    <iconify-icon icon="lucide:x" x-show="mobileMenuOpen" x-cloak class="w-[18px] h-[18px]" aria-hidden="true"></iconify-icon>
                </button>

                <x-landing.wa-link :href="$generalWaHref" alpine-href="waLink(null)"
                    aria-label="Chat Admin PuTI lewat WhatsApp"
                    class="hidden sm:inline-flex items-center justify-center gap-2 h-11 px-[18px] rounded-full bg-green-600 dark:bg-green-400 text-zinc-50 dark:text-zinc-950 font-semibold text-sm transition duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                    <iconify-icon icon="lucide:message-circle" class="text-base" aria-hidden="true"></iconify-icon>
                    <span x-text="waLink(null) ? 'Chat Admin PuTI' : 'Nomor WhatsApp belum dikonfigurasi'">
                        {{ $generalWaHref ? 'Chat Admin PuTI' : 'Nomor WhatsApp belum dikonfigurasi' }}
                    </span>
                </x-landing.wa-link>
            </div>
        </div>

        <div x-show="mobileMenuOpen" x-cloak x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-[0.97]" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-[0.97]"
            class="lg:hidden bg-white dark:bg-zinc-900 border-b border-zinc-200 dark:border-zinc-800 px-6 py-3"
            aria-label="Menu navigasi seluler">
            @foreach ($navItems as $item)
                <a href="{{ $item['href'] }}" @click="mobileMenuOpen = false"
                    class="flex items-center min-h-[44px] text-[15px] font-medium {{ !$loop->last ? 'border-b border-zinc-200 dark:border-zinc-800' : '' }}">{{ $item['label'] }}</a>
            @endforeach
        </div>
    </header>

    <main>
        <section
            class="max-w-[1200px] mx-auto px-4 sm:px-6 pt-6 pb-5 sm:pt-9 sm:pb-8 grid grid-cols-1 lg:grid-cols-[minmax(0,60fr)_minmax(0,40fr)] gap-4 sm:gap-6 items-stretch">
            <div class="min-w-0 flex flex-col gap-5 py-1.5">
                <h1
                    class="font-display font-extrabold text-[clamp(40px,6vw,72px)] leading-none tracking-[-0.035em] m-0">
                    Ada kendala IT?<br>Lapor lewat Hotline.
                </h1>
                <p class="m-0 max-w-[540px] text-[17px] text-zinc-700 dark:text-zinc-300">
                    Pilih layanan di bawah. Lengkapi data laporan lalu kirim.
                </p>

                <form
                    class="flex gap-2 p-2 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-[20px] shadow-[0_12px_32px_-16px_rgba(24,24,27,0.14)] max-w-[640px]"
                    role="search" @submit.prevent="submitSearch()">
                    <label for="katalog-search" class="sr-only">Cari layanan atau kendala</label>
                    <input id="katalog-search" type="search" x-model="searchQuery"
                        placeholder="Contoh: Wi-Fi gagal login, lupa kata sandi SSO"
                        class="flex-1 min-w-0 border-0 outline-none bg-transparent text-base px-3.5 h-[52px] text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-500 dark:placeholder:text-zinc-400">
                    <button type="submit"
                        class="h-[52px] px-[22px] rounded-[14px] bg-telkom-600 hover:bg-telkom-700 text-white font-semibold transition duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                        Cari
                    </button>
                </form>

                <div class="flex flex-wrap gap-2 items-center text-[13px]">
                    <span class="text-zinc-600 dark:text-zinc-400">Paling sering:</span>
                    @foreach ($quickChips as $chip)
                        <a href="#katalog" @click="quickSearch(@js($chip['term']))"
                            class="min-h-[36px] px-3 py-1.5 rounded-full bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 hover:border-zinc-900 dark:hover:border-zinc-100 inline-flex items-center transition-colors duration-150">{{ $chip['label'] }}</a>
                    @endforeach
                </div>
            </div>

            <a href="#laporan"
                class="flex sm:hidden items-center justify-between gap-2.5 bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 rounded-[18px] px-3.5 py-3 text-[13px] border border-zinc-200 dark:border-zinc-800"
                aria-label="Lihat laporan status jaringan">
                <span class="font-semibold" x-text="snapshot.overall.label">{{ $overall['label'] }}</span>
                <span class="text-xs text-zinc-600 dark:text-zinc-400">Riwayat &rarr;</span>
            </a>

            <aside
                class="hidden sm:flex flex-col gap-4 bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 rounded-[28px] p-[26px] border border-zinc-200 dark:border-zinc-800"
                aria-label="Status jaringan kampus">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-semibold text-zinc-600 dark:text-zinc-400">Status jaringan
                        kampus</span>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full inline-flex items-center"
                        :class="badgeClass(snapshot.overall.code)">
                        <span x-text="statusText(snapshot.overall.code)">
                            {{ $overallCode === 'down' ? 'Gangguan' : ($overallCode === 'warn' ? 'Gangguan Ringan' : 'Beroperasi Baik') }}
                        </span>
                    </span>
                </div>

                <h2 class="font-display font-bold text-2xl leading-[1.15] tracking-[-0.02em] mb-2"
                    x-text="overallHeadline(snapshot.overall.code)">
                    {{ $overallCode === 'down' ? 'Gangguan jaringan terdeteksi' : ($overallCode === 'warn' ? 'Sebagian jaringan melambat' : 'Semua layanan berjalan normal') }}
                </h2>

                <div class="bg-telkom-50 dark:bg-telkom-950/40 border border-telkom-600/25 rounded-[14px] px-3.5 py-3 text-xs text-zinc-900 dark:text-zinc-100"
                    x-show="snapshot.active_advisories.length > 0" @if (count($activeAdvisories) === 0)
                    x-cloak
                    @endif>
                    <div class="font-semibold mb-1.5 text-telkom-700 dark:text-telkom-300">Gangguan tercatat saat ini:
                    </div>
                    <template x-for="adv in snapshot.active_advisories.slice(0, 3)" :key="adv.id">
                        <div class="mt-1 leading-snug">
                            <span class="font-semibold" x-text="adv.area"></span>,
                            <span class="text-zinc-600 dark:text-zinc-400" x-text="adv.public_status"></span>
                        </div>
                    </template>
                    @if (count($activeAdvisories) > 0)
                        <noscript>
                            @foreach (array_slice($activeAdvisories, 0, 3) as $adv)
                                <div>{{ $adv['area'] }}, {{ $adv['public_status'] }}</div>
                            @endforeach
                        </noscript>
                    @endif
                </div>

                <div class="flex gap-3">
                    <div
                        class="flex-1 bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-2xl p-3.5">
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">Layanan aktif</div>
                        <div class="font-display text-[30px] font-bold leading-tight mt-1 text-zinc-900 dark:text-zinc-100"
                            x-text="snapshot.services.length">{{ count($servicesList) }}</div>
                    </div>
                    <div
                        class="flex-1 bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-2xl p-3.5">
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">Kepatuhan SLA 30 hari</div>
                        <div class="text-[13px] mt-1.5 font-semibold text-zinc-900 dark:text-zinc-100"
                            x-text="snapshot.sla_summary.compliance_rate !== null ? snapshot.sla_summary.compliance_rate + '%' : 'Data mulai dikumpulkan'">
                            {{ $slaRate !== null ? $slaRate . '%' : 'Data mulai dikumpulkan' }}
                        </div>
                    </div>
                </div>

                <div
                    class="bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-2xl px-3.5 pt-3 pb-2.5">
                    <div class="flex items-center justify-between text-xs text-zinc-600 dark:text-zinc-400 mb-2">
                        <span class="font-semibold">Tren uptime Internet selama 30 hari (%)</span>
                        <span x-text="avgUptime30() + '%'">100%</span>
                    </div>
                    <div class="relative h-24 w-full">
                        <canvas id="heroUptimeChart"
                            aria-label="Grafik tren uptime jaringan 30 hari terakhir"></canvas>
                    </div>
                </div>

                <a href="#laporan"
                    class="inline-flex items-center justify-between gap-2 pt-1 text-[13px] font-semibold text-telkom-600 dark:text-telkom-400 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100 rounded-lg">
                    <span>Lihat lebih detail</span>
                    <iconify-icon icon="lucide:arrow-right" class="text-base" aria-hidden="true"></iconify-icon>
                </a>
            </aside>
        </section>

        <section class="bg-white dark:bg-zinc-900 border-y border-zinc-200 dark:border-zinc-800" id="katalog">
            <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-9 sm:py-[72px]">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <h2
                            class="font-display font-extrabold text-[32px] sm:text-[44px] leading-[1.05] tracking-[-0.03em] m-0">
                            Katalog Layanan</h2>
                        <p class="mt-2 mb-0 text-zinc-600 dark:text-zinc-400 max-w-[620px]">
                            Pilih layanan sesuai kendala Anda. Setiap tombol membuka WhatsApp dengan template nama
                            layanan dan data yang diperlukan teknisi.
                        </p>
                    </div>
                    <div class="flex flex-wrap w-full sm:w-auto gap-1.5 p-1.5 bg-zinc-100 dark:bg-zinc-800 rounded-2xl"
                        role="tablist" aria-label="Filter kategori layanan">
                        @foreach ($categoriesList as $cat)
                            <button type="button" role="tab"
                                :aria-selected="(activeCategory === @js($cat['id'])).toString()"
                                @click="activeCategory = @js($cat['id'])"
                                :class="activeCategory === @js($cat['id']) ?
                                    'bg-zinc-900 dark:bg-zinc-100 text-zinc-50 dark:text-zinc-950 font-semibold' :
                                    'bg-transparent text-zinc-700 dark:text-zinc-300 font-medium'"
                                class="min-h-[44px] px-3.5 rounded-xl text-[13px] transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                                {{ $cat['label'] }}
                                <span class="opacity-65 ml-0.5"
                                    x-text="categoryCount(@js($cat['id']))"></span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-4">
                    @foreach ($servicesList as $svc)
                        @php
                            $svcHref = $svc['wa_href'] ?? null;
                            $svcStatus = (string) ($svc['status'] ?? 'ok');
                            $svcSlaText =
                                ($svc['slaHours'] ?? null) !== null
                                    ? 'SLA ' . $svc['slaHours'] . ' jam'
                                    : 'SLA standar';
                            $svcStatusLabel =
                                $svcStatus === 'down'
                                    ? 'Gangguan'
                                    : ($svcStatus === 'warn'
                                        ? 'Gangguan ringan'
                                        : 'Normal');
                        @endphp
                        <article
                            class="border border-zinc-200 dark:border-zinc-800 hover:border-zinc-900 dark:hover:border-zinc-100 rounded-3xl p-[22px] flex flex-col gap-3.5 bg-white dark:bg-zinc-900 transition duration-150 hover:-translate-y-0.5"
                            x-show="isVisibleOnPage(@js($svc['id']))"
                            @mouseenter="selectPreview(@js($svc['id']))"
                            @focusin="selectPreview(@js($svc['id']))">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ $svc['categoryLabel'] }}</span>
                                <span
                                    class="text-xs font-semibold px-2.5 py-1 rounded-full bg-telkom-50 dark:bg-telkom-950/60 text-telkom-700 dark:text-telkom-300 whitespace-nowrap">{{ $svcSlaText }}</span>
                            </div>
                            <div>
                                <h3
                                    class="font-display font-bold text-[19px] tracking-[-0.015em] leading-snug mb-1.5 mt-0">
                                    {{ $svc['title'] }}</h3>
                                <p class="m-0 text-sm text-zinc-700 dark:text-zinc-300">{{ $svc['description'] }}</p>
                            </div>
                            <div
                                class="text-xs text-zinc-600 dark:text-zinc-400 bg-zinc-100 dark:bg-zinc-800 rounded-[10px] px-2.5 py-2">
                                Siapkan: {{ $svc['needs'] }}
                            </div>
                            <footer
                                class="mt-auto flex items-center justify-between gap-2.5 border-t border-zinc-200 dark:border-zinc-800 pt-3.5">
                                <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400"
                                    x-text="serviceStatusLabel(serviceStatus(@js($svc['id']), @js($svcStatus)))">{{ $svcStatusLabel }}</span>
                                <x-landing.wa-link :href="$svcHref" :alpine-href="'waLinkById(' . \Illuminate\Support\Js::from($svc['id']) . ')'"
                                    aria-label="Chat admin PuTI tentang {{ $svc['title'] }}"
                                    class="min-h-[44px] px-3.5 rounded-xl bg-green-600 dark:bg-green-400 text-zinc-50 dark:text-zinc-950 text-[13px] font-semibold inline-flex items-center gap-[7px] transition duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:focus-visible:outline-zinc-100">
                                    <iconify-icon icon="lucide:message-circle" class="w-[15px] h-[15px]" aria-hidden="true"></iconify-icon>
                                    <span>{{ $svcHref ? 'Chat admin' : 'Belum aktif' }}</span>
                                </x-landing.wa-link>
                            </footer>
                        </article>
                    @endforeach
                </div>

                <nav x-show="totalPages() > 1" x-cloak aria-label="Navigasi halaman katalog layanan"
                    class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 dark:border-zinc-800 pt-5">
                    <span class="text-xs sm:text-[13px] text-zinc-600 dark:text-zinc-400"
                        x-text="pageRangeLabel()"></span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="goToPage(page - 1)" :disabled="page <= 1"
                            aria-label="Halaman sebelumnya"
                            class="min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 hover:border-zinc-900 dark:hover:border-zinc-100 text-[13px] font-semibold inline-flex items-center gap-1 transition duration-150 active:scale-[0.98] disabled:opacity-45 disabled:cursor-not-allowed">
                            <iconify-icon icon="lucide:chevron-left" class="text-base" aria-hidden="true"></iconify-icon>
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </button>

                        <template x-for="p in pageNumbers()" :key="p">
                            <button type="button" @click="goToPage(p)" :aria-current="page === p ? 'page' : null"
                                :class="page === p ?
                                    'bg-zinc-900 dark:bg-zinc-100 text-zinc-50 dark:text-zinc-950 border-zinc-900 dark:border-zinc-100' :
                                    'bg-white dark:bg-zinc-900 text-zinc-700 dark:text-zinc-300 border-zinc-200 dark:border-zinc-800 hover:border-zinc-900 dark:hover:border-zinc-100'"
                                class="min-w-[44px] min-h-[44px] px-3 rounded-xl border text-[13px] font-semibold inline-flex items-center justify-center transition duration-150 active:scale-[0.98]"
                                x-text="p"></button>
                        </template>

                        <button type="button" @click="goToPage(page + 1)" :disabled="page >= totalPages()"
                            aria-label="Halaman berikutnya"
                            class="min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 hover:border-zinc-900 dark:hover:border-zinc-100 text-[13px] font-semibold inline-flex items-center gap-1 transition duration-150 active:scale-[0.98] disabled:opacity-45 disabled:cursor-not-allowed">
                            <span class="hidden sm:inline">Berikutnya</span>
                            <iconify-icon icon="lucide:chevron-right" class="text-base" aria-hidden="true"></iconify-icon>
                        </button>
                    </div>
                </nav>

                <p x-show="filteredCount() === 0" x-cloak class="mt-5 mb-0 text-zinc-600 dark:text-zinc-400">
                    Tidak ada layanan yang cocok dengan pencarian Anda.
                    <x-landing.wa-link :href="$generalWaHref" alpine-href="waLink(null)"
                        aria-label="Chat admin PuTI tanpa template" class="font-semibold underline">Chat admin
                        langsung</x-landing.wa-link>
                </p>

                <p x-show="filteredCount() > 0" class="mt-5 mb-0 text-[13px] text-zinc-600 dark:text-zinc-400">
                    Layanan tidak ada di daftar?
                    <x-landing.wa-link :href="$generalWaHref" alpine-href="waLink(null)"
                        aria-label="Chat admin PuTI tanpa template" class="font-semibold underline">Chat admin
                        langsung</x-landing.wa-link>
                </p>
            </div>
        </section>

        <section class="max-w-[1200px] mx-auto px-4 sm:px-6 py-12 sm:py-[72px]" id="alur">
            <h2
                class="font-display font-extrabold text-[32px] sm:text-4xl leading-[1.05] tracking-[-0.03em] mb-6 mt-0">
                Cara melapor</h2>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-stretch">
                <div class="flex flex-col gap-3">
                    @foreach ($reportSteps as $step)
                        <div
                            class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-[20px] p-5 flex gap-3.5">
                            <b
                                class="font-display text-[30px] font-extrabold text-telkom-600 dark:text-telkom-400 leading-none">{{ $step['num'] }}</b>
                            <span>
                                <b class="block mb-0.5">{{ $step['title'] }}</b>
                                <span class="text-sm text-zinc-700 dark:text-zinc-300">{{ $step['desc'] }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>

                <div
                    class="bg-zinc-100 dark:bg-[#0f1113] border border-zinc-200 dark:border-zinc-800 rounded-3xl overflow-hidden flex flex-col">
                    <div
                        class="bg-white dark:bg-zinc-900 border-b border-zinc-200 dark:border-zinc-800 px-4 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span
                                class="w-8 h-8 rounded-full bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 flex items-center justify-center shrink-0">
                                <img src="{{ asset('logo-puti.webp') }}" alt=""
                                    class="w-5 h-5 object-contain">
                            </span>
                            <div class="min-w-0 leading-tight">
                                <b class="block text-sm font-semibold truncate">Hotline PuTI Surabaya</b>
                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Pratinjau chat
                                    WhatsApp</span>
                            </div>
                        </div>
                        <button type="button" @click="copyPreviewMessage()"
                            class="min-h-[36px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 hover:border-zinc-900 dark:hover:border-zinc-100 text-xs font-semibold text-zinc-800 dark:text-zinc-100 inline-flex items-center gap-1.5 transition duration-150 active:scale-[0.98] shrink-0"
                            aria-label="Salin template pesan WhatsApp">
                            <iconify-icon icon="lucide:copy" x-show="!copiedPreview" class="text-sm" aria-hidden="true"></iconify-icon>
                            <iconify-icon icon="lucide:check" x-show="copiedPreview" x-cloak class="text-sm text-emerald-600 dark:text-emerald-400" aria-hidden="true"></iconify-icon>
                            <span x-text="copiedPreview ? 'Tersalin' : 'Salin pesan'">Salin pesan</span>
                        </button>
                    </div>

                    <div class="wa-chat-bg p-4 flex flex-col gap-3 flex-1">
                        <div class="flex items-start gap-2 max-w-[85%]">
                            <span
                                class="w-7 h-7 rounded-full bg-telkom-600 text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5"
                                aria-hidden="true">P</span>
                            <div
                                class="bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-[13px] text-zinc-800 dark:text-zinc-100">
                                <div class="flex items-center justify-between gap-4 mb-1">
                                    <span class="font-semibold text-xs text-telkom-600 dark:text-telkom-400">Admin
                                        PuTI</span>
                                    <span class="text-[11px] text-zinc-500 dark:text-zinc-400">08:00</span>
                                </div>
                                <p class="m-0 leading-snug">Isi bagian dalam kurung siku di bawah, lalu kirim.</p>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <div
                                class="max-w-[92%] bg-[#dcf8c6] dark:bg-[#005c4b] text-zinc-900 dark:text-zinc-100 border border-emerald-600/20 dark:border-emerald-400/15 rounded-2xl rounded-br-sm px-4 py-3 text-[13px] leading-relaxed">
                                <div class="whitespace-pre-line select-all cursor-text" x-text="previewMessage()">
                                    {{ $defaultPreviewMessage }}</div>
                                <div
                                    class="mt-2 flex items-center justify-end gap-1 text-[11px] text-zinc-600 dark:text-emerald-200/80">
                                    <span>08:01</span>
                                    <iconify-icon icon="lucide:check-check" class="text-sm" aria-hidden="true"></iconify-icon>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="bg-white dark:bg-zinc-900 border-t border-zinc-200 dark:border-zinc-800 px-3.5 py-4.5 flex items-center justify-between gap-2">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 truncate">
                            Salin pesan dan kirim langsung lewat WhatsApp
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section class="max-w-[1200px] mx-auto px-4 sm:px-6 pb-12 sm:pb-[72px]" id="laporan">
            <div
                class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-[28px] p-4 sm:p-7 flex flex-col gap-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-[32px] leading-[1.05] tracking-[-0.03em] m-0"
                            x-text="isMobile ? 'Riwayat 30 hari' : 'Riwayat 90 hari'">Riwayat 90 hari</h2>
                        <p class="mt-1.5 mb-0 text-[13px] text-zinc-600 dark:text-zinc-400">
                            Uptime dan jumlah insiden 30 hari terakhir, serta catatan harian tiap layanan.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3.5 text-xs text-zinc-600 dark:text-zinc-400">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-[3px] bg-emerald-500 inline-block shrink-0"
                                aria-hidden="true"></span>
                            <span class="text-emerald-700 dark:text-emerald-400">Normal</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-[3px] bg-amber-500 inline-block shrink-0"
                                aria-hidden="true"></span>
                            <span class="text-amber-700 dark:text-amber-400">Gangguan ringan</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-[3px] bg-telkom-600 inline-block shrink-0"
                                aria-hidden="true"></span>
                            <span class="text-telkom-600 dark:text-telkom-400">Gangguan</span>
                        </span>
                    </div>
                </div>

                <div
                    class="bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-2xl p-4 sm:px-[18px]">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                        <b class="text-sm">Grafik uptime dan insiden jaringan (30 hari terakhir)</b>
                        <span class="text-xs text-zinc-600 dark:text-zinc-400"
                            x-text="'Total insiden 90 hari: ' + (snapshot.timeline_90_days.total_incidents || 0)"></span>
                    </div>
                    <div class="relative h-[180px] w-full">
                        <canvas id="networkTrendChart"
                            aria-label="Grafik uptime dan jumlah insiden jaringan 30 hari terakhir"></canvas>
                    </div>
                </div>

                <div class="flex flex-col gap-[18px]">
                    <template x-for="row in snapshot.service_histories" :key="row.name">
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center justify-between text-sm">
                                <b x-text="row.name"></b>
                                <span class="text-zinc-600 dark:text-zinc-400"
                                    x-text="row.uptime90d !== null ? row.uptime90d + '%' : 'Data mulai dikumpulkan'"></span>
                            </div>
                            <div class="flex gap-0.5 h-7" role="img" :aria-label="'Riwayat status ' + row.name">
                                <template x-for="(day, idx) in visibleHistoryDays(row.daily90)"
                                    :key="day.date + '-' + idx">
                                    <span class="flex-1 rounded-[2px] cursor-default" :class="barBgClass(day.status)"
                                        :title="day.date + ': ' + day.statusLabel"></span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        <section
            class="max-w-[1200px] mx-auto px-4 sm:px-6 pb-12 sm:pb-[72px] grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-8"
            id="faq">
            <div>
                <h2 class="font-display font-extrabold text-[32px] sm:text-4xl leading-[1.05] tracking-[-0.03em] m-0">
                    Pertanyaan yang sering muncul
                </h2>
            </div>
            <div class="flex flex-col gap-2.5">
                @foreach ($faqList as $item)
                    <details
                        class="group bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-[18px] px-5">
                        <summary
                            class="min-h-[60px] flex items-center justify-between gap-3 font-semibold cursor-pointer list-none">
                            <span>{{ $item['q'] }}</span>
                            <span
                                class="text-[22px] text-zinc-600 dark:text-zinc-400 leading-none transition-transform duration-200 group-open:rotate-45"
                                aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-0 mb-[18px] text-zinc-700 dark:text-zinc-300 text-sm">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="bg-zinc-900 dark:bg-[#111113] text-zinc-300 border-t border-zinc-700 dark:border-zinc-800">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-12 flex flex-wrap justify-between gap-8">
            <div class="flex-[1_1_280px]">
                <b class="block font-display text-[22px] text-white">PuTI Surabaya</b>
                <span class="text-[13px]">Direktorat Pusat Teknologi Informasi, Telkom University Surabaya</span>
            </div>
            <div class="flex-[1_1_220px] text-sm ">
                <div class="text-xs text-zinc-400 mb-2">Hotline WhatsApp resmi</div>
                @if ($generalWaHref)
                    <a href="{{ $generalWaHref }}" target="_blank" rel="noopener noreferrer"
                        class="text-white font-bold underline">{{ $waDisplayLabel }}</a>
                @else
                    <b class="text-white">Belum dikonfigurasi</b>
                @endif
                <div class="text-xs text-zinc-400 mt-2">Satu-satunya kanal pengajuan</div>
            </div>
            <div class="flex-[1_1_180px] text-sm">
                <div class="text-xs text-zinc-400">Jam layanan</div>
                <span>{{ $hoursLabel }}</span>
            </div>
            <div class="flex-[1_1_180px] text-sm">
                <div class="text-xs text-zinc-400">Lokasi</div>
                <span>{{ $locationLabel }}</span>
            </div>
        </div>
    </footer>

    <div
        class="block sm:hidden fixed inset-x-0 bottom-0 px-4 pt-2.5 pb-[18px] bg-[#f8f8f8] dark:bg-zinc-950 border-t border-zinc-200 dark:border-zinc-800 z-40">
        <x-landing.wa-link :href="$generalWaHref" alpine-href="waLink(null)" aria-label="Chat Admin PuTI lewat WhatsApp"
            class="h-[52px] rounded-2xl bg-green-600 hover:bg-green-700 text-white font-semibold text-[15px] flex items-center justify-center gap-2 transition duration-150 active:scale-[0.98]">
            <iconify-icon icon="lucide:message-circle" class="w-[18px] h-[18px] text-white" aria-hidden="true"></iconify-icon>
            <span x-text="waLink(null) ? 'Chat Admin PuTI' : 'Nomor WhatsApp belum dikonfigurasi'">
                {{ $generalWaHref ? 'Chat Admin PuTI' : 'Nomor WhatsApp belum dikonfigurasi' }}
            </span>
        </x-landing.wa-link>
    </div>
</body>

</html>
