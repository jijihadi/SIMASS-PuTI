<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document->title }} — {{ $procurement->procurement_code }}</title>
    <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            body { background-color: white !important; }
            .print-hidden { display: none !important; }
            .document-container { box-shadow: none !important; margin: 0 !important; padding: 0 !important; width: 100% !important; max-width: none !important; }
        }
        .table-print th, .table-print td { border: 1px solid #1f2937; padding: 7px 10px; font-size: 12px; }
        .table-print th { background: #f3f4f6; text-align: left; font-weight: 700; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 font-sans antialiased min-h-screen py-10 relative">
    <div class="fixed top-4 right-4 z-50 print-hidden flex gap-2">
        <button type="button" onclick="window.print()" class="px-4 py-2 bg-telkom-600 text-white rounded-xl shadow font-semibold hover:bg-telkom-700 inline-flex items-center gap-2 text-xs">
            <iconify-icon icon="lucide:printer" class="text-base" aria-hidden="true"></iconify-icon>
            <span>Cetak / Simpan PDF</span>
        </button>
        <button type="button" onclick="window.close()" class="px-4 py-2 bg-gray-700 text-white rounded-xl shadow font-semibold hover:bg-gray-800 text-xs">
            Tutup
        </button>
    </div>

    <div class="document-container max-w-4xl mx-auto bg-white shadow-xl p-8 sm:p-14 space-y-6">
        <header class="border-b-2 border-gray-900 pb-4 flex items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-telkom-600">Direktorat Pusat Teknologi Informasi</p>
                <h1 class="text-xl font-extrabold text-gray-900">{{ $document->title }}</h1>
                <p class="text-xs text-gray-600 mt-0.5">Telkom University Surabaya • {{ $document->doc_type_label }} (v{{ $document->version }})</p>
            </div>
            <div class="text-right text-xs">
                <p class="font-mono font-bold">{{ $procurement->procurement_code }}</p>
                <p class="text-gray-500">{{ $document->created_at?->translatedFormat('j F Y') }}</p>
            </div>
        </header>

        <section class="grid grid-cols-2 gap-4 text-xs">
            <div>
                <p class="text-gray-500">Judul Proyek</p>
                <p class="font-bold">{{ $procurement->title }}</p>
            </div>
            <div>
                <p class="text-gray-500">PIC / Unit Lokasi</p>
                <p class="font-bold">{{ $procurement->pic?->name ?? '-' }} • {{ $procurement->campusLocation?->name ?? 'Lintas Lokasi' }}</p>
            </div>
            @if (! empty($document->meta_json['notes']))
                <div class="col-span-2">
                    <p class="text-gray-500">Catatan Penerimaan / Dokumen</p>
                    <p class="font-medium">{{ $document->meta_json['notes'] }}</p>
                </div>
            @endif
        </section>

        @php
            $columns = $document->schema_json['columns'] ?? [];
            $rows = $document->rows_json ?? [];
            $totals = $document->computed_totals_json ?? [];
        @endphp

        <table class="w-full table-print border-collapse">
            <thead>
                <tr>
                    <th class="w-10 text-center">No</th>
                    @foreach ($columns as $col)
                        <th>{{ $col['label'] ?? $col['key'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        @foreach ($columns as $col)
                            @php
                                $key = (string) ($col['key'] ?? '');
                                $val = $row[$key] ?? '-';
                                $isMoney = in_array($col['type'] ?? '', ['currency', 'formula', 'vendor_currency', 'vendor_formula'], true) && is_numeric($val);
                            @endphp
                            <td class="{{ $isMoney ? 'text-right font-mono' : '' }}">
                                {{ $isMoney ? 'Rp '.number_format((float) $val, 0, ',', '.') : $val }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="text-center text-gray-500">Tidak ada baris dokumen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($totals !== [])
            <div class="flex justify-end">
                <table class="table-print border-collapse min-w-[300px]">
                    @foreach ($totals as $k => $v)
                        <tr>
                            <th>{{ ucwords(str_replace('_', ' ', (string) $k)) }}</th>
                            <td class="text-right font-mono font-bold">
                                {{ is_numeric($v) && str_contains((string) $k, 'unit') === false ? 'Rp '.number_format((float) $v, 0, ',', '.') : $v }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        @php
            $referenceItems = $procurement->items->filter(fn ($it) => $it->safe_reference_url || $it->reference_image_url);
        @endphp

        @if ($referenceItems->isNotEmpty())
            <section class="space-y-3 pt-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-700 border-b border-gray-300 pb-1">
                    Lampiran Referensi Produk untuk Vendor
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @foreach ($referenceItems as $refItem)
                        <div class="p-3 rounded-xl border border-gray-300 flex items-start gap-3 break-inside-avoid">
                            @if ($refItem->reference_image_url)
                                <img src="{{ $refItem->reference_image_url }}" alt="Referensi {{ $refItem->item_name }}"
                                    class="w-16 h-16 object-cover rounded-lg border border-gray-200 shrink-0">
                            @endif
                            <div class="min-w-0 space-y-1">
                                <p class="font-bold text-gray-900">{{ $refItem->item_name }}</p>
                                @if ($refItem->brand_model)
                                    <p class="text-[11px] text-gray-600">{{ $refItem->brand_model }}</p>
                                @endif
                                @if ($refItem->safe_reference_url)
                                    <p class="text-[11px] text-blue-700 break-all">
                                        <a href="{{ $refItem->safe_reference_url }}" target="_blank" rel="noopener noreferrer" class="underline">
                                            {{ $refItem->safe_reference_url }}
                                        </a>
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <footer class="pt-10 grid grid-cols-2 gap-8 text-xs text-center">
            <div>
                <p class="text-gray-500 mb-14">Disusun / Diterima Oleh,</p>
                <p class="font-bold underline">{{ $document->meta_json['receiver_name'] ?? $procurement->pic?->name ?? 'Tim Inventaris PuTI' }}</p>
            </div>
            <div>
                <p class="text-gray-500 mb-14">Mengetahui Kepala Unit,</p>
                <p class="font-bold underline">{{ $procurement->approver?->name ?? 'Kepala Unit PuTI' }}</p>
            </div>
        </footer>
    </div>
</body>
</html>
