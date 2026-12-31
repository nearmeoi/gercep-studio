@props(['items'])

{{-- $items: ['Label' => 'nilai' atau ['nilai', 'url']]; nilai kosong dilewati. --}}
<dl {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach (array_filter($items) as $label => $item)
        <div class="flex items-start justify-between gap-4">
            <dt class="shrink-0 text-xs text-muted">{{ $label }}</dt>
            <dd class="min-w-0 text-right text-[13.5px] font-semibold text-ink">
                @if (is_array($item))
                    <a href="{{ $item[1] }}" class="text-brand-600 hover:text-brand-700">{{ $item[0] }}</a>
                @else
                    {{ $item }}
                @endif
            </dd>
        </div>
    @endforeach
</dl>
