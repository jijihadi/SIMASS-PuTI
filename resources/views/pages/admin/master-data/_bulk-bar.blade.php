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
                data-confirm-title="{{ ucfirst($label) }} terpilih akan diaktifkan"
                data-confirm="Semua {{ $label }} yang dipilih akan langsung aktif dan dapat digunakan pada formulir."
                data-confirm-button="Ya, Aktifkan"
                data-confirm-icon="question">
                @csrf
                <input type="hidden" name="action" value="activate">
                <template x-for="id in selected['{{ $resource }}']" :key="'act-{{ $resource }}-' + id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <x-button type="submit" variant="success" size="sm">
                    Aktifkan Terpilih
                </x-button>
            </form>
            <form action="{{ route('admin.master-data.bulk-action', $resource) }}" method="POST"
                data-confirm-title="{{ ucfirst($label) }} terpilih akan dinonaktifkan"
                data-confirm="Semua {{ $label }} yang dipilih tidak akan ditampilkan lagi pada pilihan input baru."
                data-confirm-button="Ya, Nonaktifkan">
                @csrf
                <input type="hidden" name="action" value="deactivate">
                <template x-for="id in selected['{{ $resource }}']" :key="'deact-{{ $resource }}-' + id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <x-button type="submit" variant="warning" size="sm">
                    Nonaktifkan Terpilih
                </x-button>
            </form>
        @endif
        <form action="{{ route('admin.master-data.bulk-action', $resource) }}" method="POST"
            data-confirm-title="{{ ucfirst($label) }} terpilih akan dihapus permanen"
            data-confirm="Seluruh {{ $label }} yang dipilih akan dihapus dan tidak akan bisa dikembalikan."
            data-confirm-button="Ya, Hapus">
            @csrf
            <input type="hidden" name="action" value="delete">
            <template x-for="id in selected['{{ $resource }}']" :key="'del-{{ $resource }}-' + id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <x-button type="submit" variant="danger" size="sm">
                Hapus Terpilih
            </x-button>
        </form>
        <x-button type="button" variant="ghost" size="sm" @click="selected['{{ $resource }}'] = []"
            class="!bg-white/10 hover:!bg-white/20 !text-white">
            Batal
        </x-button>
    </div>
</div>
