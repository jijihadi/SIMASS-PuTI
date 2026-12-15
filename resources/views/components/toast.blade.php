{{--
  ╔══════════════════════════════════════════════════════════╗
  ║  Toast Component — Reusable                              ║
  ║  Usage  : showToast('Pesan', 'success')                  ║
  ║  Types  : success | error | info | warning               ║
  ╚══════════════════════════════════════════════════════════╝
--}}

<div id="toastContainer" class="fixed top-5 right-5 z-[10000] flex flex-col gap-3 pointer-events-none" aria-live="polite" aria-atomic="false"></div>

<style>
  @keyframes toastSlideIn {
    0% { opacity: 0; transform: translateX(100%) scale(0.9); }
    100% { opacity: 1; transform: translateX(0) scale(1); }
  }

  @keyframes toastSlideOut {
    0% { opacity: 1; transform: translateX(0) scale(1); }
    100% { opacity: 0; transform: translateX(110%) scale(0.9); }
  }

  @keyframes toastProgress {
    0% { width: 100%; }
    100% { width: 0%; }
  }

  .toast-item {
    animation: toastSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    pointer-events: all;
  }

  .toast-item.toast-hiding {
    animation: toastSlideOut 0.3s ease-in forwards;
  }

  .toast-progress {
    animation: toastProgress linear forwards;
  }
</style>

<script>
  window.showToast = function(msg, type = 'success', duration = 3500) {
    if (typeof Swal !== 'undefined') {
      const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: duration,
        timerProgressBar: true,
        customClass: {
          popup: 'rounded-2xl border border-gray-200 dark:border-gray-800 shadow-xl dark:bg-gray-900 dark:text-gray-100 text-xs font-semibold'
        },
        didOpen: (toast) => {
          toast.addEventListener('mouseenter', Swal.stopTimer);
          toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
      });
      return Toast.fire({
        icon: type,
        title: msg
      });
    }

    const container = document.getElementById('toastContainer');
    if (!container) return;

    const config = {
      success: {
        bg: 'bg-emerald-50/90 dark:bg-emerald-950/80',
        border: 'border-emerald-200 dark:border-emerald-800/50',
        text: 'text-emerald-800 dark:text-emerald-200',
        iconBg: 'bg-emerald-500',
        progressBg: 'bg-emerald-500',
        iconName: 'check-circle-2',
      },
      error: {
        bg: 'bg-red-50/90 dark:bg-red-950/80',
        border: 'border-red-200 dark:border-red-800/50',
        text: 'text-red-800 dark:text-red-200',
        iconBg: 'bg-red-500',
        progressBg: 'bg-red-500',
        iconName: 'x-circle',
      },
      info: {
        bg: 'bg-blue-50/90 dark:bg-blue-950/80',
        border: 'border-blue-200 dark:border-blue-800/50',
        text: 'text-blue-800 dark:text-blue-200',
        iconBg: 'bg-blue-500',
        progressBg: 'bg-blue-500',
        iconName: 'info',
      },
      warning: {
        bg: 'bg-amber-50/90 dark:bg-amber-950/80',
        border: 'border-amber-200 dark:border-amber-800/50',
        text: 'text-amber-800 dark:text-amber-200',
        iconBg: 'bg-amber-500',
        progressBg: 'bg-amber-500',
        iconName: 'alert-triangle',
      },
    };

    const c = config[type] || config.info;
    const toast = document.createElement('div');
    
    toast.className = [
      'toast-item relative overflow-hidden',
      c.bg, 'border', c.border, 'backdrop-blur-md',
      'rounded-2xl shadow-lg shadow-black/5 dark:shadow-black/20',
      'flex items-start gap-3 p-4',
      'min-w-[280px] max-w-sm'
    ].join(' ');
    toast.setAttribute('role', 'alert');

    toast.innerHTML = `
      <div class="${c.iconBg} shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-white shadow-sm mt-0.5">
        <iconify-icon icon="lucide:${c.iconName}" class="text-base" aria-hidden="true"></iconify-icon>
      </div>
      <div class="flex-1 min-w-0 pr-4">
        <p class="${c.text} text-sm font-bold tracking-tight mb-0.5 capitalize">${type}</p>
        <p class="${c.text} text-sm font-medium leading-snug opacity-90">${msg}</p>
      </div>
      <button class="absolute top-4 right-4 p-1 rounded-lg ${c.text} opacity-50 hover:opacity-100 hover:bg-black/5 dark:hover:bg-white/10 transition-colors" onclick="window._dismissToast(this.closest('.toast-item'))">
        <iconify-icon icon="lucide:x" class="text-base" aria-hidden="true"></iconify-icon>
      </button>
      <div class="absolute bottom-0 left-0 h-1 ${c.progressBg} opacity-20 w-full"></div>
      <div class="absolute bottom-0 left-0 h-1 ${c.progressBg} toast-progress" style="animation-duration: ${duration}ms;"></div>
    `;

    container.appendChild(toast);
    if (window.createIcons) window.createIcons();

    let timer = setTimeout(() => window._dismissToast(toast), duration);

    toast.addEventListener('mouseenter', () => {
      clearTimeout(timer);
      const progress = toast.querySelector('.toast-progress');
      if (progress) progress.style.animationPlayState = 'paused';
    });
    
    toast.addEventListener('mouseleave', () => {
      timer = setTimeout(() => window._dismissToast(toast), 1000);
      const progress = toast.querySelector('.toast-progress');
      if (progress) {
        progress.style.animationDuration = '1000ms';
        progress.style.animationPlayState = 'running';
      }
    });
  };

  window._dismissToast = function(el) {
    if (!el || el.classList.contains('toast-hiding')) return;
    el.classList.add('toast-hiding');
    el.addEventListener('animationend', () => el.remove(), { once: true });
  };

  window.swalCustomClasses = {
    popup: 'rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 shadow-2xl p-6',
    actions: 'flex flex-wrap items-center justify-center gap-2.5 mt-4',
    confirmButton: 'px-5 py-2.5 rounded-xl text-sm font-semibold bg-telkom-600 hover:bg-telkom-700 text-white active:scale-[0.98] transition duration-150 shadow-sm',
    cancelButton: 'px-5 py-2.5 rounded-xl text-sm font-semibold bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 active:scale-[0.98] transition duration-150'
  };

  function resolveSwalMeta(msg) {
    let icon = 'info';
    let title = 'Informasi Sistem';
    const lower = String(msg || '').toLowerCase();

    if (lower.includes('error') || lower.includes('gagal') || lower.includes('ditolak') || lower.includes('tidak aman')) {
      icon = 'error';
      title = 'Tindakan Tidak Dapat Diproses';
    } else if (lower.includes('peringatan') || lower.includes('perhatian') || lower.includes('kedaluwarsa') || lower.includes('pilih') || lower.includes('minimal')) {
      icon = 'warning';
      title = 'Lengkapi Langkah Berikut';
    } else if (lower.includes('berhasil') || lower.includes('sukses')) {
      icon = 'success';
      title = 'Tindakan Berhasil';
    }

    return { icon, title };
  }

  // Centralized SweetAlert2 dialog helper (headline -> consequence -> action)
  window.appSwal = function(msg, options = {}) {
    if (typeof Swal === 'undefined') {
      return Promise.resolve({ isConfirmed: false });
    }

    const meta = resolveSwalMeta(msg);
    const title = options.title || meta.title;
    const text = Object.prototype.hasOwnProperty.call(options, 'text') ? options.text : String(msg ?? '');

    return Swal.fire({
      ...options,
      icon: options.icon || meta.icon,
      title,
      text,
      confirmButtonText: options.confirmButtonText || 'Mengerti',
      customClass: window.swalCustomClasses,
      buttonsStyling: false
    });
  };

  // Centralized SweetAlert2 confirmation helper (headline -> consequence -> confirm/cancel)
  window.appConfirm = function(msg, options = {}) {
    if (typeof Swal === 'undefined') {
      return Promise.resolve(false);
    }

    const title = options.title || 'Tindakan ini memerlukan konfirmasi';
    const text = Object.prototype.hasOwnProperty.call(options, 'text') ? options.text : String(msg ?? '');

    return Swal.fire({
      ...options,
      title,
      text,
      icon: options.icon || 'warning',
      showCancelButton: true,
      confirmButtonText: options.confirmButtonText || 'Ya, Lanjutkan',
      cancelButtonText: options.cancelButtonText || 'Batal',
      reverseButtons: true,
      customClass: window.swalCustomClasses,
      buttonsStyling: false
    }).then((res) => Boolean(res && res.isConfirmed));
  };

  // Keep global window.alert routed through SweetAlert2 for third-party compatibility
  window.alert = function(msg) {
    return window.appSwal(msg);
  };

  // Intercept forms using data-confirm or legacy onsubmit confirm(...) + double-submit guard
  document.addEventListener('submit', function(e) {
    const form = e.target;
    if (!form) return;

    // 1. Confirmation dialog (supports safe data-confirm-* attributes & legacy onsubmit confirm)
    if (!form.dataset.swalBypassed) {
      const dataConfirm = form.getAttribute('data-confirm');
      const dataConfirmTitle = form.getAttribute('data-confirm-title');
      const dataConfirmButton = form.getAttribute('data-confirm-button');
      const dataConfirmIcon = form.getAttribute('data-confirm-icon');
      const onsubmitAttr = form.getAttribute('onsubmit');
      let confirmText = null;
      let confirmTitle = dataConfirmTitle || null;

      if (dataConfirm) {
        confirmText = dataConfirm;
      } else if (onsubmitAttr && onsubmitAttr.includes('confirm(')) {
        const match = onsubmitAttr.match(/confirm\(['"](.*?)['"]\)/);
        confirmText = match ? match[1] : 'Data yang berubah setelah tindakan ini tidak dapat dikembalikan.';
      }

      if (confirmText !== null) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (!confirmTitle) {
          confirmTitle = confirmText;
          confirmText = 'Pastikan tindakan ini sudah benar sebelum melanjutkan.';
        }

        window.appConfirm(confirmText, {
          title: confirmTitle,
          icon: dataConfirmIcon || 'warning',
          confirmButtonText: dataConfirmButton || 'Ya, Lanjutkan',
          cancelButtonText: 'Batal'
        }).then((confirmed) => {
          if (confirmed) {
            form.dataset.swalBypassed = 'true';
            lockFormSubmits(form);
            form.submit();
          }
        });
        return;
      }
    }

    // 2. Global double-submit protection for mutating forms (POST/PUT/PATCH/DELETE)
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method !== 'GET' && !form.hasAttribute('data-allow-resubmit')) {
      if (form.dataset.submitting === 'true') {
        e.preventDefault();
        return;
      }
      lockFormSubmits(form);
    }
  }, true);

  function lockFormSubmits(form) {
    if (!form || form.dataset.submitting === 'true') return;
    form.dataset.submitting = 'true';
    const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitBtns.forEach((btn) => {
      btn.dataset.prevDisabled = btn.disabled ? '1' : '0';
      btn.disabled = true;
      btn.classList.add('opacity-60', 'cursor-wait');
    });
    setTimeout(() => {
      form.dataset.submitting = 'false';
      submitBtns.forEach((btn) => {
        if (btn.dataset.prevDisabled === '0') btn.disabled = false;
        btn.classList.remove('opacity-60', 'cursor-wait');
      });
    }, 4500);
  }

  document.addEventListener('DOMContentLoaded', () => {
    @if(session('success')) showToast(@js(session('success')), 'success'); @endif
    @if(session('status')) showToast(@js(session('status')), 'success'); @endif
    @if(session('error')) showToast(@js(session('error')), 'error'); @endif
    @if($errors->any()) showToast(@js($errors->first()), 'error'); @endif
    @if(session('info')) showToast(@js(session('info')), 'info'); @endif
    @if(session('warning')) showToast(@js(session('warning')), 'warning'); @endif
  });
</script>
