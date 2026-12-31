@props(['project'])

@php
    $route = request()->route()->getName();

    $taskViews = [
        ['route' => 'projects.show', 'label' => 'Daftar', 'icon' => 'list-checks'],
        ['route' => 'projects.kanban', 'label' => 'Papan', 'icon' => 'columns'],
        ['route' => 'projects.calendar', 'label' => 'Kalender', 'icon' => 'calendar'],
    ];
    $onTasks = in_array($route, array_column($taskViews, 'route'), true);

    $tabs = [
        ['route' => 'projects.show', 'label' => 'Tugas', 'icon' => 'check-square', 'active' => $onTasks],
        ['route' => 'projects.report', 'label' => 'Laporan', 'icon' => 'file-text'],
        ['route' => 'projects.archive', 'label' => 'Dokumen', 'icon' => 'folder'],
        ['route' => 'projects.team', 'label' => 'Tim', 'icon' => 'users'],
    ];

    // Tim keuangan bisa membuka keuangan proyek tanpa menjadi anggotanya.
    if (auth()->user()->cannot('view', $project)) {
        $tabs = [];
    }

    if (auth()->user()->can('viewFinance', $project)) {
        $tabs[] = ['route' => 'projects.finance', 'label' => 'Keuangan', 'icon' => 'wallet'];
    }
@endphp

<div>
    <div class="border-b border-line">
        <nav class="scrollbar-thin -mb-px flex items-center gap-1 overflow-x-auto" aria-label="Navigasi proyek">
            @foreach ($tabs as $tab)
                @php $active = $tab['active'] ?? $route === $tab['route']; @endphp
                <a
                    href="{{ route($tab['route'], $project) }}"
                    class="tab-link shrink-0 {{ $active ? 'tab-link-active' : '' }}"
                    @if ($active) aria-current="{{ $route === $tab['route'] ? 'page' : 'true' }}" @endif
                >
                    <x-icon :name="$tab['icon']" class="hidden h-4 w-4 sm:block" />
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    @if ($onTasks)
        <nav class="view-switch mt-4" aria-label="Tampilan tugas">
            @foreach ($taskViews as $view)
                <a href="{{ route($view['route'], $project) }}" @if ($route === $view['route']) aria-current="page" @endif>
                    <x-icon :name="$view['icon']" class="h-3.5 w-3.5" />
                    {{ $view['label'] }}
                </a>
            @endforeach
        </nav>
    @endif
</div>
