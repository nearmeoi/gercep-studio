{{-- Ikon tab dan mode terang/gelap, dipasang sebelum halaman digambar supaya tidak berkedip. --}}
<link rel="icon" href="{{ asset('images/brand/logo.svg') }}" type="image/svg+xml">
<link rel="alternate icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
<meta name="theme-color" content="#7C35E0">
<script>
    (function () {
        try {
            var stored = localStorage.getItem('gs-mode');
            var dark = stored === 'dark' || (stored !== 'light' && document.cookie.split('; ').indexOf('gs_mode=dark') !== -1);
            document.documentElement.setAttribute('data-mode', dark ? 'dark' : 'light');
        } catch (error) {
            // Tetap pakai mode yang dikirim server bila penyimpanan browser tidak tersedia.
        }
    })();
</script>
