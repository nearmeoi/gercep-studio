@props(['id', 'label'])

<label x-show="on" x-cloak {{ $attributes->merge(['class' => 'flex h-11 w-10 shrink-0 cursor-pointer items-center justify-center']) }}>
    <input type="checkbox" class="h-5 w-5 rounded-md accent-[rgb(var(--brand-500))]" :checked="has({{ $id }})" @change="toggle({{ $id }})" aria-label="Pilih {{ $label }}">
</label>
