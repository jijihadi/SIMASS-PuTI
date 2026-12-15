<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Portal Penawaran Vendor — {{ $publicPayload['procurement_code'] ?? 'RFQ PuTI' }}</title>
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
                    <p class="text-[11px] font-bold uppercase tracking-wider text-telkom-600">Permintaan Penawaran Harga (RFQ) PuTI</p>
                    <h1 class="text-lg sm:text-xl font-extrabold text-gray-900">{{ $publicPayload['title'] ?? 'Pengadaan PuTI' }}</h1>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Kode: <strong class="font-mono text-gray-800">{{ $publicPayload['procurement_code'] ?? '-' }}</strong>
                        • Vendor: <strong class="text-gray-800">{{ $invite->vendor_name }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('rfq.csv', ['token' => $token]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700 transition active:scale-[0.98]">
                    <iconify-icon icon="lucide:download" class="text-base" aria-hidden="true"></iconify-icon>
                    <span>Unduh RAB Publik (CSV)</span>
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
                    Formulir penawaran ini terkunci ({{ $invite->isExpired() ? 'tautan kedaluwarsa' : $invite->status_label }}). Anda tetap dapat melihat penawaran terakhir di bawah.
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
                    <h2 class="text-base font-bold text-gray-900">Daftar Kebutuhan &amp; Harga Penawaran</h2>
                    <p class="text-gray-500 mt-0.5">Masukkan harga satuan (Rp) pada setiap baris. Subtotal dan grand total dihitung otomatis oleh sistem.</p>
                </div>
                @if ($invite->expires_at)
                    <span class="text-gray-500">Batas Waktu: <strong>{{ $invite->expires_at->format('d M Y H:i') }}</strong></span>
                @endif
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-2xl">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600 uppercase font-semibold border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">Uraian Barang / Jasa</th>
                            <th class="px-4 py-3">Spesifikasi</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3">Satuan</th>
                            <th class="px-4 py-3 w-44">Harga Satuan (Rp)</th>
                            <th class="px-4 py-3 text-right">Subtotal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($rows as $idx => $row)
                            @php $rowIndex = (int) ($row['row_index'] ?? $idx); @endphp
                            <tr>
                                <td class="px-4 py-3 font-bold text-gray-900">{{ $row['uraian'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row['spesifikasi'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-semibold">{{ $row['qty'] ?? 1 }}</td>
                                <td class="px-4 py-3">{{ $row['satuan'] ?? 'Unit' }}</td>
                                <td class="px-4 py-3">
                                    <input type="number" min="0" step="1" required
                                        name="unit_prices[{{ $rowIndex }}]"
                                        x-model.number="prices[{{ $rowIndex }}]"
                                        {{ $isEditable ? '' : 'disabled' }}
                                        placeholder="0"
                                        class="w-full h-9 px-3 rounded-xl border border-gray-300 bg-white font-mono">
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
                    <label for="vendor_notes" class="block font-semibold text-gray-700 mb-1">Catatan Vendor (Garansi / Estimasi Pengiriman)</label>
                    <textarea id="vendor_notes" name="vendor_notes" rows="3" {{ $isEditable ? '' : 'disabled' }}
                        placeholder="Garansi resmi 3 tahun, estimasi tiba 14 hari kerja..."
                        class="w-full px-3 py-2 rounded-xl border border-gray-300 bg-white">{{ old('vendor_notes', $invite->vendor_notes) }}</textarea>
                </div>
                <div class="space-y-2">
                    <label for="quote_pdf" class="block font-semibold text-gray-700">Lampiran Surat Penawaran Resmi (PDF, maks. 10 MB)</label>
                    @if ($isEditable)
                        <input id="quote_pdf" type="file" name="quote_pdf" accept="application/pdf,.pdf"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-gray-100 file:font-semibold hover:file:bg-gray-200">
                    @elseif ($invite->attachment_path)
                        <p class="text-emerald-700 font-semibold">Surat penawaran PDF sudah diterima oleh tim PuTI.</p>
                    @endif
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] text-gray-500">Total Penawaran Anda (Dihitung Server)</p>
                    <p class="text-xl font-extrabold text-telkom-600" x-text="formatRp(grandTotal())"></p>
                </div>

                @if ($isEditable)
                    <button type="submit"
                        class="px-6 py-3 rounded-xl bg-telkom-600 hover:bg-telkom-700 text-white font-bold text-xs inline-flex items-center justify-center gap-2 active:scale-[0.98] transition duration-150 shadow-sm">
                        <iconify-icon icon="lucide:send" class="text-base" aria-hidden="true"></iconify-icon>
                        <span>Kirim Penawaran Resmi</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    <script>
        function publicRfqForm(rows, initialPrices) {
            return {
                rows: Array.isArray(rows) ? rows : [],
                prices: initialPrices || {},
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
                }
            };
        }
    </script>
</body>
</html>
