@php $tabs = app(\App\Support\ModuleRegistry::class)->tabs(auth()->user(), request()); @endphp

@if ($tabs)
    <nav class="section-tabs no-print" aria-label="Halaman terkait">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif @if (! empty($tab['tour'])) data-tour="{{ $tab['tour'] }}" @endif>
                @if ($tab['active'])
                    <span class="section-tab-line" aria-hidden="true"></span>
                @endif
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
@endif
