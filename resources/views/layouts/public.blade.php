@php
    $initialMode = request()->cookie('gs_mode') === 'dark' ? 'dark' : 'light';
    $initialTheme = $initialMode === 'dark' || request()->cookie('gs_theme') === 'purple' ? 'purple' : 'blue';
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth" data-theme="{{ $initialTheme }}" data-mode="{{ $initialMode }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Progres Proyek') — {{ config('app.name') }}</title>
    <script>
        (function () {
            try {
                var readCookie = function (name) {
                    var match = document.cookie.split('; ').find(function (part) {
                        return part.indexOf(name + '=') === 0;
                    });

                    return match ? match.split('=')[1] : null;
                };

                var storedMode = localStorage.getItem('gs-mode');
                var storedTheme = localStorage.getItem('gs-theme');
                var cookieMode = readCookie('gs_mode');
                var cookieTheme = readCookie('gs_theme');

                var mode = storedMode === 'dark' || (storedMode !== 'light' && cookieMode === 'dark') ? 'dark' : 'light';
                var theme = mode === 'dark' || storedTheme === 'purple' || (storedTheme !== 'blue' && cookieTheme === 'purple') ? 'purple' : 'blue';

                document.documentElement.setAttribute('data-theme', theme);
                document.documentElement.setAttribute('data-mode', mode);
            } catch (error) {
                // Keep the server-rendered appearance when storage is unavailable.
            }
        })();
    </script>
    <link rel="preload" href="{{ asset('fonts/PlusJakartaSans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @stack('head')
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body class="min-h-screen bg-canvas">
    <header class="sticky top-0 z-30 border-b border-line bg-surface/95 backdrop-blur">
        <div class="mx-auto flex h-16 w-full max-w-6xl items-center gap-2.5 px-4 sm:px-6">
            <x-brand-mark class="h-8 w-8" />
            <p class="text-[14px] font-bold tracking-[-0.01em] text-ink">Gercep Studio</p>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
        @yield('content')
    </main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
            <p class="text-[14px] leading-6 text-subtle">Halaman ini hanya menampilkan informasi proyek yang dibagikan oleh Gercep Studio dan tidak dapat diubah pengunjung.</p>
        </div>
    </footer>
</body>
</html>
