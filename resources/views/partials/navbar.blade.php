<header
    class="sticky top-0 z-30 bg-white/80 dark:bg-gray-900/80 backdrop-blur-xl border-b border-gray-200 dark:border-gray-800">
    <div class="flex items-center justify-between px-4 lg:px-8 h-16">
        <!-- Left -->
        <div class="flex items-center gap-3">
            <!-- Mobile logo -->
            <a href="{{ route('portal') }}" class="lg:hidden flex items-center hover:opacity-80 transition-opacity"
                aria-label="Portal PuTI">
                <div class="w-9 h-9 rounded-lg bg-white p-1 flex items-center justify-center shrink-0 shadow-sm">
                    <img src="{{ asset('logo-puti.webp') }}" class="w-full h-full object-contain" alt="PuTI Logo">
                </div>
            </a>
            <!-- Page title (desktop) -->
            <div class="hidden lg:block">
                <h1 id="pageTitle" class="text-xl font-bold">@yield('title', 'Dashboard')</h1>
            </div>
        </div>

        <!-- Right -->
        <div class="flex items-center gap-2">
            <!-- Language Selector Dropdown -->
            <div class="relative" id="langDropdownContainer">
                <button type="button" onclick="toggleLangDropdown(event)"
                    class="p-2.5 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition flex items-center gap-2 text-gray-700 dark:text-gray-300"
                    title="Ubah Bahasa">
                    <img id="currentLangFlag" src="https://flagcdn.com/w20/id.png"
                        srcset="https://flagcdn.com/w40/id.png 2x" class="w-5 h-3.5 object-cover rounded-sm shadow-sm"
                        alt="ID">
                    <span id="currentLangLabel" class="text-xs font-bold hidden sm:inline">ID</span>
                    <iconify-icon icon="lucide:chevron-down" class="text-xs text-gray-400" aria-hidden="true"></iconify-icon>
                </button>

                <!-- Dropdown Menu -->
                <div id="langDropdownMenu"
                    class="absolute right-0 mt-2 w-32 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl shadow-xl py-1.5 hidden opacity-0 scale-[0.97] transition duration-150 ease-out origin-top-right z-50">
                    <button
                        onclick="changeLang('id', 'https://flagcdn.com/w20/id.png', 'https://flagcdn.com/w40/id.png 2x', 'ID')"
                        class="w-full flex items-center gap-3 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition font-semibold text-left">
                        <img src="https://flagcdn.com/w20/id.png" class="w-5 h-3.5 object-cover rounded-sm shadow-sm"
                            alt="ID">
                        <span>ID</span>
                    </button>
                    <button
                        onclick="changeLang('en', 'https://flagcdn.com/w20/gb.png', 'https://flagcdn.com/w40/gb.png 2x', 'EN')"
                        class="w-full flex items-center gap-3 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition font-semibold text-left">
                        <img src="https://flagcdn.com/w20/gb.png" class="w-5 h-3.5 object-cover rounded-sm shadow-sm"
                            alt="EN">
                        <span>EN</span>
                    </button>
                </div>
            </div>

            <!-- Dark mode -->
            <button type="button" onclick="toggleDark()"
                class="p-2.5 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 transition flex items-center justify-center">
                <iconify-icon icon="lucide:sun" class="text-xl theme-toggle-sun text-amber-500" aria-hidden="true"></iconify-icon>
                <iconify-icon icon="lucide:moon" class="text-xl theme-toggle-moon text-indigo-400" aria-hidden="true"></iconify-icon>
            </button>

            <!-- Notif -->
            <x-notification-bell
                variant="navbar"
                :assigned-count="$staffAssignedTicketsCount ?? 0"
                :assigned-items="$staffAssignedTickets ?? collect()"
                :unassigned-count="$staffUnassignedTicketsCount ?? 0"
                :unassigned-items="$staffUnassignedTickets ?? collect()"
                :ticket-total-count="$staffTotalNotifyCount ?? 0"
                :has-urgent-assigned="$staffHasUrgentAssigned ?? false"
            />

            <!-- Avatar (mobile) -->
            <a href="{{ route('profile') }}" class="lg:hidden">
                @php
                    $userName = auth()->user()->name ?? 'User';
                    $words = explode(' ', $userName);
                    $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                @endphp
                <div
                    class="w-9 h-9 rounded-full ring-2 ring-telkom-100 dark:ring-telkom-900 flex items-center justify-center bg-gray-100 dark:bg-gray-800 text-telkom-600 dark:text-telkom-400 font-bold text-sm">
                    {{ $initials }}
                </div>
            </a>
        </div>
    </div>
</header>

@push('scripts')
    <script>
        function toggleLangDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('langDropdownMenu');

            if (dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('hidden');
                void dropdown.offsetWidth;
                dropdown.classList.remove('opacity-0', 'scale-[0.97]');
            } else {
                hideLangDropdown();
            }
        }

        function hideLangDropdown() {
            const dropdown = document.getElementById('langDropdownMenu');
            dropdown.classList.add('opacity-0', 'scale-[0.97]');
            setTimeout(() => {
                dropdown.classList.add('hidden');
            }, 150);
        }

        function changeLang(lang, flagSrc, flagSrcset, label) {
            const flagImg = document.getElementById('currentLangFlag');
            flagImg.src = flagSrc;
            flagImg.srcset = flagSrcset;
            document.getElementById('currentLangLabel').innerText = label;
            hideLangDropdown();
        }

        // Close language dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const langContainer = document.getElementById('langDropdownContainer');
            const langDropdown = document.getElementById('langDropdownMenu');
            if (langContainer && langDropdown && !langContainer.contains(event.target) && !langDropdown.classList.contains('hidden')) {
                hideLangDropdown();
            }
        });
    </script>
@endpush
