<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Penawaran Harga — {{ $publicPayload['procurement_code'] ?? 'PuTI' }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo-puti.webp') }}">
    <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $columns = $publicPayload['columns'] ?? [];
    $rows = $publicPayload['rows'] ?? [];
    $initialPrices = [];
    foreach ($rows as $idx => $row) {
        $rowIndex = (int) ($row['row_index'] ?? $idx);
        $initialPrices[$rowIndex] = old("unit_prices.{$rowIndex}", $quotedByRow[$rowIndex]['harga_vendor'] ?? '');
    }
@endphp
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased py-8 px-4 sm:px-6">
    <div class="max-w-4xl mx-auto space-y-6" x-data="publicRfqForm(@js($rows), @js($initialPrices))">
        <!-- Header -->
        <header class="bg-white rounded-3xl border border-gray-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('logo-puti.webp') }}" alt="PuTI" class="w-10 h-10 object-contain shrink-0">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-telkom-600">Permintaan Penawaran — PuTI Telkom University Surabaya</p>
                    <h1 class="text-lg sm:text-xl font-extrabold text-gray-900">{{ $publicPayload['title'] ?? 'Pengadaan PuTI' }}</h1>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Kode: <strong class="font-mono text-gray-800">{{ $publicPayload['procurement_code'] ?? '-' }}</strong>
                        • Vendor: <strong class="text-gray-800">{{ $invite->vendor_name }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('rfq.xlsx', ['token' => $token]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-xs font-semibold text-emerald-800 transition active:scale-[0.98]">
                    <iconify-icon icon="lucide:file-spreadsheet" class="text-base" aria-hidden="true"></iconify-icon>
                    <span>Unduh RAB Publik (Excel .xlsx)</span>
                </a>
                <span class="px-3 py-1.5 rounded-full text-xs font-semibold border {{ $invite->status_badge_class }}">
                    {{ $invite->status_label }}
                </span>
            </div>
        </header>

        @if (session('success'))
            <div role="status" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" class="text-lg shrink-0" aria-hidden="true"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (! $isEditable)
            <div role="alert" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold flex items-center gap-2">
                <iconify-icon icon="lucide:lock" class="text-lg shrink-0" aria-hidden="true"></iconify-icon>
                <span>
                    @if ($invite->isExpired())
                        Batas waktu penawaran sudah berakhir. Data di bawah hanya dapat dilihat.
                    @elseif ($invite->status === 'submitted')
                        Penawaran sudah dikirim dan menunggu evaluasi tim PuTI.
                    @else
                        Pengisian penawaran sudah ditutup ({{ $invite->status_label }}).
                    @endif
                </span>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold space-y-1">
                @foreach ($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('rfq.submit', ['token' => $token]) }}" enctype="multipart/form-data"
            class="bg-white rounded-3xl border border-gray-200 p-6 shadow-xs space-y-5 text-xs">
            @csrf
            <div class="hidden" aria-hidden="true">
                <label for="website_hp">Website</label>
                <input id="website_hp" type="text" name="website_hp" tabindex="-1" autocomplete="off">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Daftar Barang &amp; Harga</h2>
                </div>
                @if ($invite->expires_at)
                    <span class="text-gray-500">Batas Kirim: <strong>{{ $invite->expires_at->translatedFormat('j F Y, H:i') }}</strong></span>
                @endif
            </div>

            @if ($isEditable)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 p-3.5 rounded-2xl bg-gray-50 border border-gray-200 text-xs text-gray-600">
                    <div><strong class="text-gray-900">1. Cek daftar barang</strong> — Tinjau spesifikasi, jumlah, dan referensi.</div>
                    <div><strong class="text-gray-900">2. Isi harga satuan</strong> — Subtotal dan total terhitung otomatis.</div>
                    <div><strong class="text-gray-900">3. Kirim penawaran</strong> — Lampirkan PDF bila perlu, lalu kirim.</div>
                </div>
            @endif

            <div class="overflow-x-auto border border-gray-200 rounded-2xl">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 uppercase font-semibold border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">Nama Barang</th>
                            <th class="px-4 py-3">Spesifikasi</th>
                            <th class="px-4 py-3 text-center">Jumlah</th>
                            <th class="px-4 py-3">Satuan</th>
                            <th class="px-4 py-3 w-44">Harga Satuan</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($rows as $idx => $row)
                            @php
                                $rowIndex = (int) ($row['row_index'] ?? $idx);
                                $refUrl = isset($row['reference_url']) ? trim((string) $row['reference_url']) : '';
                                $refScheme = strtolower((string) parse_url($refUrl, PHP_URL_SCHEME));
                                $safeRefUrl = ($refUrl !== '' && in_array($refScheme, ['http', 'https'], true) && filter_var($refUrl, FILTER_VALIDATE_URL) !== false) ? $refUrl : null;
                                $refImagePath = isset($row['reference_image_path']) ? trim((string) $row['reference_image_path']) : '';
                                $refImageUrl = $refImagePath !== '' ? asset('storage/'.ltrim($refImagePath, '/')) : null;
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-bold text-gray-900">
                                    <div class="flex items-start gap-3">
                                        @if ($refImageUrl)
                                            <button type="button"
                                                @click="openPreview(@js($refImageUrl), @js($row['uraian'] ?? 'Referensi Produk'))"
                                                class="shrink-0 group relative rounded-xl overflow-hidden border border-gray-200 focus:outline-none focus:ring-2 focus:ring-telkom-500">
                                                <img src="{{ $refImageUrl }}" alt="Referensi {{ $row['uraian'] ?? 'Produk' }}"
                                                    class="w-12 h-12 object-cover group-hover:opacity-90 transition">
                                            </button>
                                        @endif
                                        <div class="min-w-0">
                                            <p>{{ $row['uraian'] ?? '-' }}</p>
                                            @if ($safeRefUrl || $refImageUrl)
                                                <div class="flex flex-wrap items-center gap-2 mt-1 font-normal">
                                                    @if ($safeRefUrl)
                                                        <a href="{{ $safeRefUrl }}" target="_blank" rel="noopener noreferrer"
                                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 text-[11px] font-semibold transition">
                                                            <iconify-icon icon="lucide:external-link" class="text-xs" aria-hidden="true"></iconify-icon>
                                                            <span>Lihat Referensi</span>
                                                        </a>
                                                    @endif
                                                    @if ($refImageUrl)
                                                        <button type="button"
                                                            @click="openPreview(@js($refImageUrl), @js($row['uraian'] ?? 'Referensi Produk'))"
                                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 hover:text-telkom-600">
                                                            <iconify-icon icon="lucide:zoom-in" class="text-xs" aria-hidden="true"></iconify-icon>
                                                            <span>Perbesar Foto</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $row['spesifikasi'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-semibold">{{ $row['qty'] ?? 1 }}</td>
                                <td class="px-4 py-3">{{ $row['satuan'] ?? 'Unit' }}</td>
                                <td class="px-4 py-3">
                                    <input type="hidden" name="unit_prices[{{ $rowIndex }}]" :value="prices[{{ $rowIndex }}] === '' || prices[{{ $rowIndex }}] === null || prices[{{ $rowIndex }}] === undefined ? '' : prices[{{ $rowIndex }}]">
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-gray-400 font-semibold">Rp</span>
                                        <input type="text" inputmode="numeric" autocomplete="off" required
                                            :value="formatDigits(prices[{{ $rowIndex }}])"
                                            @input="setPrice({{ $rowIndex }}, $event)"
                                            {{ $isEditable ? '' : 'disabled' }}
                                            placeholder="0"
                                            class="w-full h-9 pl-8 pr-3 rounded-xl border border-gray-300 bg-white font-mono">
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-gray-900"
                                    x-text="formatRp(rowSubtotal({{ $rowIndex }}, {{ is_numeric($row['qty'] ?? null) ? $row['qty'] : 1 }}))">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vendor_notes" class="block font-semibold text-gray-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea id="vendor_notes" name="vendor_notes" rows="3" {{ $isEditable ? '' : 'disabled' }}
                        placeholder="Contoh: Garansi resmi 3 tahun, estimasi kirim 14 hari kerja"
                        class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">{{ old('vendor_notes', $invite->vendor_notes) }}</textarea>
                </div>
                <div class="space-y-2">
                    <label for="quote_pdf" class="block font-semibold text-gray-700">Surat Penawaran (PDF, maks. 10 MB, opsional)</label>
                    @if ($isEditable)
                        <input id="quote_pdf" type="file" name="quote_pdf" accept="application/pdf,.pdf"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-gray-100 file:font-semibold hover:file:bg-gray-200">
                    @elseif ($invite->attachment_path)
                        <p class="text-emerald-700 font-semibold">Surat penawaran (PDF) sudah diterima.</p>
                    @endif
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] text-gray-500">Total Penawaran</p>
                    <p class="text-xl font-extrabold text-telkom-600" x-text="formatRp(grandTotal())"></p>
                </div>

                @if ($isEditable)
                    <button type="submit"
                        class="px-6 py-3 rounded-xl bg-telkom-600 hover:bg-telkom-700 text-white font-bold text-xs inline-flex items-center justify-center gap-2 active:scale-[0.98] transition duration-150 shadow-sm">
                        <iconify-icon icon="lucide:send" class="text-base" aria-hidden="true"></iconify-icon>
                        <span>Kirim Penawaran</span>
                    </button>
                @endif
            </div>
        </form>

        <!-- Reference Image Lightbox Modal -->
        <div x-show="previewImage" x-cloak
            @keydown.escape.window="closePreview()"
            @click.self="closePreview()"
            role="dialog" aria-modal="true"
            class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-2xl w-full p-4 sm:p-5 shadow-2xl space-y-3 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5">
                    <h3 class="text-sm font-bold text-gray-900 truncate" x-text="previewTitle"></h3>
                    <button type="button" @click="closePreview()"
                        class="p-1.5 rounded-xl text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition">
                        <iconify-icon icon="lucide:x" class="text-lg" aria-hidden="true"></iconify-icon>
                    </button>
                </div>
                <div class="flex justify-center bg-gray-50 rounded-2xl p-2 border border-gray-100">
                    <img :src="previewImage" :alt="previewTitle" class="max-h-[70vh] w-auto object-contain rounded-xl">
                </div>
            </div>
        </div>
    </div>

    <script>
        function publicRfqForm(rows, initialPrices) {
            return {
                rows: Array.isArray(rows) ? rows : [],
                prices: initialPrices || {},
                previewImage: null,
                previewTitle: '',
                openPreview(url, title) {
                    this.previewImage = url;
                    this.previewTitle = title || 'Foto Referensi';
                },
                closePreview() {
                    this.previewImage = null;
                    this.previewTitle = '';
                },
                rowSubtotal(rowIndex, qty) {
                    const price = Number(this.prices[rowIndex]) || 0;
                    return Math.round(price * Number(qty || 1));
                },
                grandTotal() {
                    return this.rows.reduce((sum, r, idx) => {
                        const rowIndex = Number(r.row_index ?? idx);
                        const qty = Number(r.qty ?? 1);
                        return sum + this.rowSubtotal(rowIndex, qty);
                    }, 0);
                },
                formatRp(n) {
                    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
                },
                formatDigits(val) {
                    if (val === '' || val === null || val === undefined) return '';
                    const n = Number(val);
                    if (Number.isNaN(n)) return '';
                    return Math.round(n).toLocaleString('id-ID');
                },
                setPrice(rowIndex, event) {
                    const cleaned = String(event.target.value ?? '').replace(/[^0-9]/g, '');
                    this.prices[rowIndex] = cleaned === '' ? '' : Number(cleaned);
                    event.target.value = this.formatDigits(this.prices[rowIndex]);
                }
            };
        }
    </script>
</body>
</html>
