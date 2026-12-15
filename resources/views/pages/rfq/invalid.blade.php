<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Tautan RFQ Tidak Tersedia</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo-puti.webp') }}">
    <script src="https://code.iconify.design/iconify-icon/2.3.0/iconify-icon.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl border border-gray-200 p-8 text-center shadow-xs space-y-4">
        <div class="mx-auto w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center">
            <iconify-icon icon="lucide:shield-alert" class="text-3xl" aria-hidden="true"></iconify-icon>
        </div>
        <h1 class="text-lg font-extrabold text-gray-900">Tautan RFQ Tidak Berlaku</h1>
        <p class="text-xs text-gray-600 leading-relaxed">
            {{ $reason ?? 'Tautan penawaran RFQ tidak valid atau sudah berakhir. Hubungi Direktorat PuTI Telkom University Surabaya untuk meminta tautan baru.' }}
        </p>
    </div>
</body>
</html>
