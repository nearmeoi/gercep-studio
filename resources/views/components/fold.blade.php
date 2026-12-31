@props(['title', 'hint' => null, 'open' => false])

{{-- Kartu yang isinya baru tampil saat dibutuhkan. --}}
<section {{ $attributes->merge(['class' => 'card scroll-mt-24']) }} x-data="{ open: {{ $open ? 'true' : 'false' }} || ($el.id !== '' && location.hash === '#' + $el.id) }">
    <button type="button" class="flex w-full items-center gap-3 rounded-2xl px-5 py-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300" @click="open = !open" :aria-expanded="open">
        <h2 class="card-title flex-1">{{ $title }}</h2>
        @if ($hint)
            <span class="text-[13px] tabular-nums text-muted">{{ $hint }}</span>
        @endif
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-faint transition duration-300 ease-spring" x-bind:class="open ? 'rotate-180' : ''" />
    </button>
    <div x-show="open" x-transition.opacity.duration.200ms @unless ($open) x-cloak @endunless class="px-5 pb-5">
        {{ $slot }}
    </div>
</section>
