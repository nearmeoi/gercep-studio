{{-- Muncul sekali saat klien menjadi Deal atau proyek selesai. Bisa dimatikan di Pengaturan. --}}
@if (session('celebrate'))
    <div
        class="celebrate no-print"
        aria-hidden="true"
        x-data="{ show: false }"
        x-init="
            let allowed = true;
            try { allowed = localStorage.getItem('gs-celebrate') !== 'off'; } catch (error) {}
            show = allowed && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            setTimeout(() => show = false, 3200);
        "
        x-show="show"
        x-cloak
    >
        @for ($i = 0; $i < 36; $i++)
            <span style="--x: {{ ($i * 37) % 100 }}vw; --delay: {{ ($i % 9) * 70 }}ms; --spin: {{ 180 + ($i % 5) * 120 }}deg; --drift: {{ (($i % 7) - 3) * 14 }}px"></span>
        @endfor
    </div>
@endif
