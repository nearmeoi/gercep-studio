@props(['action', 'value' => '', 'placeholder' => 'Cari...', 'hidden' => []])

<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'relative w-full sm:w-64']) }} role="search">
    @foreach (array_filter($hidden) as $name => $item)
        <input type="hidden" name="{{ $name }}" value="{{ $item }}">
    @endforeach
    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-faint" />
    <input name="q" type="search" value="{{ $value }}" class="input pl-9" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
</form>
