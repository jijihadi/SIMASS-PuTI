<div data-users-table-card
    data-user-ids="{{ Js::from($users->pluck('id')->all()) }}"
    class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-gray-600 dark:text-gray-400">
            <thead
                class="bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 font-bold uppercase tracking-wider border-b border-gray-200 dark:border-gray-800">
                <tr>
                    <th class="px-4 py-3.5 w-10">
                        <input type="checkbox" aria-label="Pilih semua pengguna"
                            :checked="allIds.length > 0 && selectedIds.length === allIds.length"
                            @change="selectedIds = $event.target.checked ? [...allIds] : []"
                            class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                    </th>
                    <th class="px-5 py-3.5">Pengguna</th>
                    <th class="px-5 py-3.5">Kontak</th>
                    <th class="px-5 py-3.5">Role</th>
                    <th class="px-5 py-3.5">Unit / Jabatan</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-center">AKSI</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($users as $user)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                        <td class="px-4 py-3.5">
                            <input type="checkbox" value="{{ $user->id }}" x-model.number="selectedIds"
                                aria-label="Pilih pengguna {{ $user->name }}"
                                class="rounded border-gray-300 text-telkom-600 focus:ring-telkom-500">
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold flex items-center justify-center shrink-0 text-xs">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900 dark:text-white text-sm">{{ $user->name }}</p>
                                    <p class="text-[11px] text-gray-400">@<span>{{ $user->username }}</span>
                                        {{ $user->nim ? '· NIM: ' . $user->nim : '' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-gray-700 dark:text-gray-300">{{ $user->email ?? '-' }}</p>
                            <p class="text-[11px] text-gray-400">{{ $user->phone ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @php
                                $roleName = $user->roles->first()?->name ?? 'user';
                            @endphp
                            <span
                                class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-md text-[11px] font-semibold
                            {{ $roleName === 'super-admin'
                                ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200 dark:border-purple-800'
                                : ($roleName === 'unit-head' || $roleName === 'unit_head'
                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800'
                                    : ($roleName === 'staff'
                                        ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800'
                                        : ($roleName === 'student-staff'
                                            ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800'
                                            : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700'))) }}">
                                {{ $roleName }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-gray-700 dark:text-gray-300 font-medium">
                                {{ $user->unit?->name ?? ($user->type ?? '-') }}</p>
                            <p class="text-[11px] text-gray-400">
                                {{ $user->position ?? '-' }}
                                @if (! ($user->can_be_pic ?? true))
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-semibold">Non-PIC</span>
                                @endif
                            </p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline-flex items-center">
                                @csrf
                                @method('PATCH')
                                <x-status-toggle mode="submit" name="status"
                                    :value="$user->is_active ? 'inactive' : 'active'"
                                    :checked="(bool) $user->is_active"
                                    title="Ubah status akun (Aktif / Nonaktif)" />
                            </form>
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @php
                                $isLockedOut = \App\Http\Controllers\Auth\LoginController::isUserLockedOut($user);
                                $hasFailedAttempts = $isLockedOut || \App\Http\Controllers\Auth\LoginController::hasFailedAttempts($user);
                            @endphp

                            <div class="inline-flex items-center justify-center gap-1.5">
                                @if ($isLockedOut)
                                    <form method="POST" action="{{ route('admin.users.reset-lockout', $user) }}" class="inline">
                                        @csrf
                                        <x-button type="submit" variant="table-amber" icon="unlock"
                                            class="!bg-amber-500 !text-white hover:!bg-amber-600 ring-2 ring-amber-300/60 dark:ring-amber-700/60 whitespace-nowrap"
                                            title="Akun sedang terkunci — klik untuk buka kunci login">
                                            Buka Kunci
                                        </x-button>
                                    </form>
                                @elseif ($hasFailedAttempts)
                                    <form id="reset-lock-user-{{ $user->id }}" method="POST" action="{{ route('admin.users.reset-lockout', $user) }}" class="hidden">
                                        @csrf
                                    </form>
                                @endif

                                <x-button variant="table" icon="edit-3"
                                    @click="openEdit({{ Js::from([
                                        'id' => $user->id,
                                        'name' => $user->name,
                                        'username' => $user->username,
                                        'email' => $user->email ?? '',
                                        'nim' => $user->nim ?? '',
                                        'phone' => $user->phone ?? '',
                                        'type' => $user->type ?? 'Staff',
                                        'position' => $user->position ?? '',
                                        'unit_id' => $user->unit_id ?? '',
                                        'role' => $user->roles->first()?->name ?? 'staff',
                                        'can_be_pic' => (bool) ($user->can_be_pic ?? true),
                                        'preferred_service_ids' => $user->preferredServices->pluck('id')->all(),
                                    ]) }})" title="Edit Pengguna">
                                    Edit
                                </x-button>

                                <form id="delete-user-{{ $user->id }}" method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                    data-confirm-title="Pengguna {{ $user->name }} akan dihapus"
                                    data-confirm="Akun ini akan kehilangan akses login dan data tidak lagi tampil di daftar aktif."
                                    data-confirm-button="Ya, Hapus"
                                    class="hidden">
                                    @csrf
                                    @method('DELETE')
                                </form>

                                <x-action-menu label="Aksi pengguna {{ $user->name }}" width="w-48">
                                    @if ($hasFailedAttempts && ! $isLockedOut)
                                        <button type="button" role="menuitem"
                                            onclick="document.getElementById('reset-lock-user-{{ $user->id }}')?.requestSubmit()"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-amber-700 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/30 transition">
                                            <iconify-icon icon="lucide:rotate-ccw" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Reset Lockout</span>
                                        </button>
                                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                                    @endif
                                    <button type="button" role="menuitem"
                                        onclick="document.getElementById('delete-user-{{ $user->id }}')?.requestSubmit()"
                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition font-semibold">
                                        <iconify-icon icon="lucide:trash-2" class="text-sm shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>Hapus Pengguna</span>
                                    </button>
                                </x-action-menu>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-gray-400">
                            <iconify-icon icon="lucide:users" class="text-[32px] mx-auto mb-2 opacity-50" aria-hidden="true"></iconify-icon>
                            <p>Tidak ada pengguna yang sesuai kriteria.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div data-pagination class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
            {{ $users->links() }}
        </div>
    @endif
</div>
