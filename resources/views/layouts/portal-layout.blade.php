<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(config('broadcasting.default') === 'reverb' && config('broadcasting.connections.reverb.key'))
        <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
        <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
        <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
        <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
    @endif
    <title>Portal PuTI — Direktorat Pusat Teknologi Informasi Telkom University Surabaya</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo-puti.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="min-h-screen bg-gray-50/70 dark:bg-gray-950 text-gray-900 dark:text-gray-100 antialiased selection:bg-telkom-100 selection:text-telkom-800 transition-colors duration-200"
    style="font-family:'Plus Jakarta Sans',sans-serif">

    <!-- Top Sticky Navigation Bar -->
    <header
        class="bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 px-6 py-4 flex items-center justify-between">
        <!-- Brand -->
        <div class="flex items-center gap-3">
            <img src="{{ asset('logo-puti.webp') }}" class="w-8 h-8 object-contain" alt="PuTI">
            <span class="font-bold text-lg text-gray-900 dark:text-white">SIMASS</span>
        </div>

        <!-- Right Controls -->
        <div class="flex items-center gap-3 sm:gap-4">
            <x-notification-bell
                variant="portal"
                :assigned-count="$staffAssignedTicketsCount ?? 0"
                :assigned-items="$staffAssignedTickets ?? collect()"
                :unassigned-count="$staffUnassignedTicketsCount ?? 0"
                :unassigned-items="$staffUnassignedTickets ?? collect()"
                :ticket-total-count="$staffTotalNotifyCount ?? 0"
                :has-urgent-assigned="$staffHasUrgentAssigned ?? false"
            />

            <a href="{{ route('landing') }}" target="_blank"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-200 transition active:scale-[0.98]"
                title="Lihat halaman Katalog Layanan &amp; Status Jaringan">
                <iconify-icon icon="lucide:globe" class="text-base text-telkom-600 dark:text-telkom-400" aria-hidden="true"></iconify-icon>
                <span class="hidden sm:inline">Landing Page</span>
            </a>

            <!-- Dark Mode Switcher -->
            <button type="button" onclick="toggleDark()" title="Beralih tema" aria-label="Beralih tema"
                class="p-2 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 transition active:scale-[0.98] flex items-center justify-center">
                <iconify-icon icon="lucide:sun" class="text-base theme-toggle-sun text-amber-500" aria-hidden="true"></iconify-icon>
                <iconify-icon icon="lucide:moon" class="text-base theme-toggle-moon text-indigo-400" aria-hidden="true"></iconify-icon>
            </button>

            <span
                class="hidden md:inline text-sm text-gray-600 dark:text-gray-400 font-medium">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="text-sm text-telkom-600 hover:text-telkom-700 dark:text-telkom-400 dark:hover:text-telkom-300 font-medium transition">Logout</button>
            </form>
        </div>
    </header>

    <!-- Main View Content -->
    <main class="max-w-6xl mx-auto p-5 sm:p-8 lg:p-10">
        @yield('content')
    </main>

    @include('helpers.darkmode')
    @include('partials.seasonal-effect')
    <x-confirm-delete />
    <x-toast />
    @stack('scripts')
</body>

</html>
