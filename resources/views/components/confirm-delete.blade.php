<x-modal id="globalConfirmDeleteModal" size="sm" title="Data akan dihapus">
  <div class="space-y-4 text-center pb-2">
    <div class="mx-auto w-16 h-16 bg-red-100 dark:bg-red-900/30 text-red-500 rounded-full flex items-center justify-center mb-4">
      <iconify-icon icon="lucide:trash-2" class="text-[32px]" aria-hidden="true"></iconify-icon>
    </div>
    <p class="text-gray-600 dark:text-gray-400 text-sm">
      Data <strong id="confirmDeleteName" class="text-gray-900 dark:text-white"></strong> akan dihapus dan tidak dapat dikembalikan.
    </p>
  </div>
  
  <x-slot name="footer">
    <div class="flex items-center gap-3 w-full">
      <button type="button" onclick="closeModal('globalConfirmDeleteModal')" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl font-semibold hover:bg-gray-200 dark:hover:bg-gray-700 transition">Batal</button>
      <form id="globalConfirmDeleteForm" method="POST" class="flex-1">
        @csrf
        @method('DELETE')
        <button type="submit" class="w-full px-4 py-2 bg-telkom-600 hover:bg-telkom-700 text-white rounded-xl font-semibold transition shadow-sm">Ya, Hapus</button>
      </form>
    </div>
  </x-slot>
</x-modal>

@pushonce('scripts')
<script>
  window.confirmDelete = function(urlOrId, itemName = 'data ini') {
    const label = String(itemName || 'data ini').trim();
    const formattedLabel = label.charAt(0).toUpperCase() + label.slice(1);

    if (typeof window.appConfirm === 'function') {
      window.appConfirm('Data yang telah dihapus akan hilang dari sistem dan tidak akan bisa dikembalikan.', {
        title: `${formattedLabel} akan dihapus`,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
      }).then((confirmed) => {
        if (confirmed) {
          const form = document.getElementById('globalConfirmDeleteForm');
          if (typeof urlOrId === 'string' && (urlOrId.startsWith('http') || urlOrId.includes('/'))) {
            if (form) {
              form.action = urlOrId;
              form.submit();
            }
          } else if (document.getElementById('delete-form-' + urlOrId)) {
            document.getElementById('delete-form-' + urlOrId).submit();
          } else if (document.getElementById('deleteForm')) {
            const df = document.getElementById('deleteForm');
            df.action = `/presence/${urlOrId}`;
            df.submit();
          } else if (form) {
            form.action = urlOrId;
            form.submit();
          }
        }
      });
      return;
    }

    const form = document.getElementById('globalConfirmDeleteForm');
    const nameEl = document.getElementById('confirmDeleteName');
    
    if (form && nameEl) {
      form.action = urlOrId;
      nameEl.innerText = itemName;
      openModal('globalConfirmDeleteModal');
    }
  };
</script>
@endpushonce
