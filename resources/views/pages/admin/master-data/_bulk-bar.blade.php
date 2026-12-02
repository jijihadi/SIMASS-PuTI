@props([
    'resource',
    'label',
    'hasActive' => false,
])

<div x-show="selected['{{ $resource }}'].length > 0" x-cloak
    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-slate-900 text-white dark:bg-gray-800 text-xs">
    <span class="font-semibold">
        <span x-text="selected['{{ $resource }}'].length"></span> {{ $label }} dipilih
    </span>
    <div class="flex flex-wrap items-center gap-2">
        @if ($hasActive)
            <form action="{{ route('admin.master-data.bulk-action', $resource) }}" method="POST"
                data-confirm="Aktifkan semua {{ $label }} yang dipilih?">
                @csrf
                <input type="hidden" name="action" value="activate">
                <template x-for="id in selected['{{ $resource }}']" :key="'act-{{ $resource }}-' + id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button type="submit"
                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                    Aktifkan Terpilih
                </button>
            </form>
            <form action="{{ route('admin.master-data.bulk-action', $resource) }}" method="POST"
                data-confirm="Nonaktifkan semua {{ $label }} yang dipilih?">
                @csrf
                <input type="hidden" name="action" value="deactivate">
                <template x-for="id in selected['{{ $resource }}']" :key="'deact-{{ $resource }}-' + id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button type="submit"
                    class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                    Nonaktifkan Terpilih
                </button>
            </form>
        @endif
        <form action="{{ route('admin.master-data.bulk-action', $resource) }}" method="POST"
            data-confirm="Hapus permanen semua {{ $label }} yang dipilih? Tindakan ini tidak dapat dibatalkan.">
            @csrf
            <input type="hidden" name="action" value="delete">
            <template x-for="id in selected['{{ $resource }}']" :key="'del-{{ $resource }}-' + id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <button type="submit"
                class="px-3 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold transition-transform duration-150 active:scale-[0.98]">
                Hapus Terpilih
            </button>
        </form>
        <button type="button" @click="selected['{{ $resource }}'] = []"
            class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold">
            Batal
        </button>
    </div>
</div>
