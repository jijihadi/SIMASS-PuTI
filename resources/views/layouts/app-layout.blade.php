<!DOCTYPE html>
<html lang="id" class="">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @if(config('broadcasting.default') === 'reverb' && config('broadcasting.connections.reverb.key'))
    <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
    <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
    <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
  @endif
  <title>{!! html_entity_decode(strip_tags(trim($__env->yieldContent('title', 'Presensi')))) !!} — Portal PuTI</title>
  <link rel="icon" type="image/webp" href="{{ asset('logo-puti.webp') }}">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>
    [x-cloak] { display: none !important; }
    /* Prevent Select2 from ever rendering inside SweetAlert2 modals or toast notifications */
    .swal2-container .select2,
    .swal2-popup .select2,
    .swal2-container select,
    .swal2-popup select,
    .swal2-select {
      display: none !important;
    }
  </style>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
    rel="stylesheet">

  {{-- jQuery & Select2 --}}
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-50 text-gray-900 transition-colors duration-300 dark:bg-gray-950 dark:text-gray-100">

  @include('partials.sidebar')

  <div class="lg:pl-64">
    @include('partials.navbar')
    <main class="p-4 lg:p-8 pb-24 lg:pb-8 mx-auto">
      @yield('content')
    </main>
  </div>

  @include('partials.mobile-navbar')

  @include('helpers.darkmode')
  @include('partials.seasonal-effect')

  <x-confirm-delete />
  <x-toast />

  @stack('scripts')

  {{-- Global Select2 Initializer (> 5 options = search, <= 5 = without search) --}}
  <script>
    window.initSelect2Auto = function(root) {
      if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
        return;
      }

      // Never initialize inside SweetAlert2
      if (root && ($(root).hasClass('swal2-container') || $(root).hasClass('swal2-popup') || $(root).closest('.swal2-container, .swal2-popup').length > 0)) {
        return;
      }

      const $context = root ? $(root) : $(document);
      $context.find('select:not([data-no-select2]):not(.no-select2):not(.swal2-select)').each(function() {
        const $el = $(this);
        if ($el.attr('id') === 'cameraSelect' || $el.hasClass('select2-offscreen') || $el.closest('.swal2-container, .swal2-popup, .swal2-modal, [class*="swal2"]').length > 0) {
          return;
        }

        const optionCount = $el.find('option').length;
        const enableSearch = optionCount > 5;

        const $modal = $el.closest('.fixed, [role="dialog"], .modal');
        const parent = $modal.length ? $modal : $(document.body);

        if ($el.hasClass('select2-hidden-accessible')) {
          $el.select2('destroy');
        }

        $el.select2({
          minimumResultsForSearch: enableSearch ? 0 : Infinity,
          width: '100%',
          dropdownParent: parent,
          closeOnSelect: !$el.prop('multiple'),
          placeholder: $el.attr('placeholder') || undefined,
          templateSelection: function(data) {
            if (!data.id || !data.element) {
              return data.text;
            }
            const shortLabel = data.element.getAttribute('data-selection-label');
            return shortLabel || data.text;
          }
        });

        // Trigger native events so Alpine x-model updates
        $el.off('select2:select.simass select2:clear.simass').on('select2:select.simass select2:clear.simass', function() {
          this.dispatchEvent(new Event('input', { bubbles: true }));
          this.dispatchEvent(new Event('change', { bubbles: true }));
        });
      });
    };

    document.addEventListener('DOMContentLoaded', function() {
      window.initSelect2Auto();
    });

    if (window.MutationObserver) {
      const selectObserver = new MutationObserver(function(mutations) {
        for (const mutation of mutations) {
          if (mutation.type === 'attributes' && (mutation.attributeName === 'style' || mutation.attributeName === 'class')) {
            const target = mutation.target;
            if (target && target.closest && target.closest('.swal2-container, .swal2-popup, .swal2-modal, [class*="swal2"]')) {
              continue;
            }
            if (target && target.style && target.style.display !== 'none' && target.querySelectorAll) {
              if (target.querySelectorAll('select:not([data-no-select2]):not(.swal2-select)').length > 0) {
                setTimeout(() => window.initSelect2Auto(target), 30);
              }
            }
          } else if (mutation.type === 'childList') {
            for (const node of mutation.addedNodes) {
              if (node.nodeType === 1) {
                if (node.closest && node.closest('.swal2-container, .swal2-popup, .swal2-modal, [class*="swal2"]')) {
                  continue;
                }
                if (node.classList && (node.classList.contains('swal2-container') || node.classList.contains('swal2-popup') || node.classList.contains('swal2-modal'))) {
                  continue;
                }
                if (node.querySelectorAll && node.querySelectorAll('select:not([data-no-select2]):not(.swal2-select)').length > 0) {
                  setTimeout(() => window.initSelect2Auto(node), 30);
                }
              }
            }
          }
        }
      });
      selectObserver.observe(document.body, { attributes: true, childList: true, subtree: true, attributeFilter: ['style', 'class'] });
    }
  </script>

  @production
  {{-- Production Only: Limit Inspect & DevTools (Copy & Right Click Allowed) --}}
  <script>
    (function() {
      // 1. Limit Inspect & DevTools Shortcuts Only (Do NOT block Ctrl+C / Copy)
      document.addEventListener('keydown', function(e) {
        if (e.key === 'F12') {
          e.preventDefault();
          return false;
        }

        const isModifier = e.ctrlKey || e.metaKey;
        if (!isModifier) {
          return;
        }

        const key = e.key.toUpperCase();

        // Limit only DevTools shortcuts: Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C (Inspect Element)
        if (e.shiftKey && (key === 'I' || key === 'J' || key === 'C')) {
          e.preventDefault();
          return false;
        }

        // Limit View Source: Ctrl+U
        if (!e.shiftKey && key === 'U') {
          e.preventDefault();
          return false;
        }
      });

      // 2. DevTools Detection via Performance / Debugger Trap
      const checkDevTools = () => {
        const start = performance.now();
        // eslint-disable-next-line no-debugger
        debugger;
        if (performance.now() - start > 100) {
          return true;
        }
        return false;
      };

      // 3. DevTools Detection via Dimension Difference (if docked)
      const checkDimensions = () => {
        const threshold = 160;
        const widthDiff = window.outerWidth - window.innerWidth > threshold;
        const heightDiff = window.outerHeight - window.innerHeight > threshold;
        return widthDiff || heightDiff;
      };

      // 4. Aggressive Loop & Penalty
      let isDevToolsOpen = false;
      const enforceSecurity = () => {
        if (checkDevTools() || checkDimensions()) {
          if (!isDevToolsOpen) {
            isDevToolsOpen = true;
            // Clear console constantly
            console.clear();
            // Nuke the DOM
            document.body.innerHTML = `
              <div style="display:flex;align-items:center;justify-content:center;min-height:100vh;flex-direction:column;font-family:system-ui,sans-serif;background:#000;color:#ef4444;">
                <iconify-icon icon="lucide:alert-triangle" style="width:80px;height:80px;margin-bottom:1rem;" aria-hidden="true"></iconify-icon>
                <h1 style="font-size:2rem;font-weight:900;margin:0">SECURITY VIOLATION</h1>
                <p style="color:#9ca3af;margin-top:0.5rem">Developer Tools usage is strictly prohibited.</p>
                <button onclick="window.location.reload()" style="margin-top:2rem;padding:12px 24px;background:#ef4444;color:#fff;border:none;border-radius:8px;font-weight:bold;cursor:pointer">RELOAD SYSTEM</button>
              </div>`;
            if (window.createIcons) { window.createIcons(); }
          }
        } else {
          if (isDevToolsOpen) {
            window.location.reload();
          }
        }
      };

      // Run aggressively
      setInterval(enforceSecurity, 200);
      setInterval(() => {
        console.clear();
      }, 500);

      // Detect console opening via element toString (Chrome/Edge trick)
      const element = new Image();
      Object.defineProperty(element, 'id', {
        get: function() {
          enforceSecurity();
          throw new Error("DevTools detected");
        }
      });
      requestAnimationFrame(function check() {
        console.dir(element);
        console.clear();
        requestAnimationFrame(check);
      });
    })();
  </script>
  @endproduction
</body>

</html>
