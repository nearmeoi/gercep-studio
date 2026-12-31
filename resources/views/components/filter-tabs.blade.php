@props(['options', 'current' => '', 'route', 'param' => 'status', 'query' => []])

{{-- Saringan cepat satu ketuk. $options: ['' => 'Semua', 'nilai' => 'Label']. --}}
<nav class="-mx-1 flex [scrollbar-width:none] items-center gap-1.5 overflow-x-auto px-1 py-0.5" aria-label="Saring daftar">
    @foreach ($options as $value => $label)
        @php $active = (string) $current === (string) $value; @endphp
        <a
            href="{{ route($route, array_filter($query + [$param => $value], fn ($item) => $item !== '' && $item !== null)) }}"
            class="shrink-0 rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $active ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-line bg-surface text-muted hover:border-line-strong hover:text-ink' }}"
            @if ($active) aria-current="true" @endif
        >{{ $label }}</a>
    @endforeach
</nav>
