<div data-inventory-stats class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
    <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center justify-between text-gray-500 text-xs font-semibold uppercase">
            <span>Total Aset</span>
            <iconify-icon icon="lucide:package" class="text-base" aria-hidden="true"></iconify-icon>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['total'] }}</p>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center justify-between text-blue-600 dark:text-blue-400 text-xs font-semibold uppercase">
            <span>Aset Fisik</span>
            <iconify-icon icon="lucide:cpu" class="text-base" aria-hidden="true"></iconify-icon>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['physical'] }}</p>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center justify-between text-purple-600 dark:text-purple-400 text-xs font-semibold uppercase">
            <span>Lisensi Digital</span>
            <iconify-icon icon="lucide:cloud" class="text-base" aria-hidden="true"></iconify-icon>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['digital'] }}</p>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center justify-between text-emerald-600 dark:text-emerald-400 text-xs font-semibold uppercase">
            <span>Baik / Normal</span>
            <iconify-icon icon="lucide:check-circle-2" class="text-base" aria-hidden="true"></iconify-icon>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['good'] }}</p>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center justify-between text-amber-600 dark:text-amber-400 text-xs font-semibold uppercase">
            <span>Dalam Perbaikan</span>
            <iconify-icon icon="lucide:wrench" class="text-base" aria-hidden="true"></iconify-icon>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['maintenance'] }}</p>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
        <div class="flex items-center justify-between text-rose-600 dark:text-rose-400 text-xs font-semibold uppercase">
            <span>Rusak / Kendala</span>
            <iconify-icon icon="lucide:alert-octagon" class="text-base" aria-hidden="true"></iconify-icon>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $stats['damaged'] }}</p>
    </div>
</div>
