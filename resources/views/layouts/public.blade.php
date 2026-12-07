<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Progres Proyek') — {{ config('app.name') }}</title>
    <link rel="preload" href="{{ asset('fonts/PlusJakartaSans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body class="min-h-screen bg-[#F7F8FA]">
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex h-16 w-full max-w-6xl items-center gap-3 px-4 sm:px-6">
            <x-brand-mark class="h-8 w-8" />
            <div>
                <p class="text-[13px] font-bold tracking-[-0.01em] text-ink">Gercep Studio</p>
                <p class="text-[10px] font-medium text-faint">Client &amp; Project Hub</p>
            </div>
            <div class="ml-auto flex items-center gap-2">
                <span class="badge badge-green"><x-icon name="check-circle" class="h-3 w-3" />Halaman publik</span>
                <span class="hidden text-[12px] font-medium text-[#475569] sm:inline">Read-only</span>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-line bg-white">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-4 py-6 text-[12px] leading-5 text-[#475569] sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p>Dibagikan oleh Gercep Studio. Halaman ini hanya menampilkan informasi proyek yang dipublikasikan.</p>
            <p>Diperbarui {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
        </div>
    </footer>
</body>
</html>
