{{-- Logo menyala sekali saat klien menjadi Deal atau proyek selesai. --}}
@if (session('celebrate'))
    <div class="celebrate no-print" aria-hidden="true">
        <span class="celebrate-ring"></span>
        <span class="celebrate-mark"><x-brand-logo /></span>
    </div>
@endif
