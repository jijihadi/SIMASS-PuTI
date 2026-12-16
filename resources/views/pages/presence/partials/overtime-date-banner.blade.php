<div data-overtime-date-banner
    class="flex items-center gap-3 px-4 lg:px-5 py-3 bg-red-50/80 dark:bg-red-900/20 text-red-700 dark:text-red-400 text-sm border-b border-red-100 dark:border-red-900/30">
    <iconify-icon icon="lucide:info" class="text-xl shrink-0" aria-hidden="true"></iconify-icon>
    <p>Menampilkan data overtime dari tanggal <strong>{{ $startDate->translatedFormat('j F Y') }}</strong> sampai
        <strong>{{ $endDate->translatedFormat('j F Y') }}</strong>.
    </p>
</div>
