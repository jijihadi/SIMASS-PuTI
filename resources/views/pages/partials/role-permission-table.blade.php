<div data-role-permission-table-card>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wider border-b border-gray-200 dark:border-gray-800">
                <tr>
                    <th class="px-6 py-4 w-16 text-center">ID</th>
                    <th class="px-6 py-4">Nama Pengguna</th>
                    <th class="px-6 py-4">Email</th>
                    <th class="px-6 py-4">Peran (Role)</th>
                    <th class="px-6 py-4 text-center">AKSI</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/50">
                @forelse ($users as $user)
                    @php
                        $roleName = $user->roles->first()?->name;
                        $roleColor = match ($roleName) {
                            'super-admin' => 'bg-telkom-50 dark:bg-telkom-950/50 text-telkom-700 dark:text-telkom-400 border-telkom-200/60 dark:border-telkom-800',
                            'unit-head' => 'bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-400 border-blue-200/60 dark:border-blue-800',
                            'staff' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 border-emerald-200/60 dark:border-emerald-800',
                            'student-staff' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-400 border-amber-200/60 dark:border-amber-800',
                            default => 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition">
                        <td class="px-6 py-4 text-center text-gray-500">{{ $user->id }}</td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $user->name }}</div>
                            @if ($user->username)
                                <div class="text-xs text-gray-400">{{ '@' . $user->username }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $user->email ?? '-' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {{ $roleColor }} capitalize">
                                {{ str_replace('-', ' ', $roleName ?? 'User') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center whitespace-nowrap">
                            <x-button variant="table" icon="shield-check" href="{{ route('role-permission.edit', $user) }}">
                                Edit Akses
                            </x-button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-400">Tidak ada pengguna ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div data-pagination class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
            {{ $users->links() }}
        </div>
    @endif
</div>
