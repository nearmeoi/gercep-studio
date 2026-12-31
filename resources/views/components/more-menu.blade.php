@props(['label' => 'Tindakan lain', 'small' => false])

{{-- Tindakan yang jarang dipakai. Isi dengan tautan atau tombol berkelas "menu-item". --}}
<div {{ $attributes->merge(['class' => 'relative shrink-0']) }} x-data="{ more: false }" @keydown.escape="more = false">
    <button type="button" class="{{ $small ? 'icon-btn' : 'icon-btn h-10 w-10' }}" @click="more = !more" :aria-expanded="more" aria-haspopup="menu" title="{{ $label }}" aria-label="{{ $label }}">
        <x-icon name="more-horizontal" class="h-[18px] w-[18px]" />
    </button>
    <div x-show="more" x-cloak x-transition @click.outside="more = false" class="menu right-0 mt-1.5 w-60">
        {{ $slot }}
    </div>
</div>
