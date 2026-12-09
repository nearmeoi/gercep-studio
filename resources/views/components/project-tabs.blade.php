@props(['project'])

@php
    $route = request()->route()->getName();
    $canFinance = auth()->user()->can('viewFinance', $project);

    $tabs = [
        ['route' => 'projects.show', 'label' => 'Semua tugas', 'icon' => 'list-checks'],
        ['route' => 'projects.kanban', 'label' => 'Kanban', 'icon' => 'columns'],
        ['route' => 'projects.calendar', 'label' => 'Kalender', 'icon' => 'calendar'],
        ['route' => 'projects.weekly', 'label' => 'Minggu ini', 'icon' => 'calendar'],
        ['route' => 'projects.report', 'label' => 'Laporan', 'icon' => 'file-text'],
        ['route' => 'projects.team', 'label' => 'Tim', 'icon' => 'users'],
        ['route' => 'projects.archive', 'label' => 'Arsip', 'icon' => 'archive'],
    ];

    if ($canFinance) {
        $tabs[] = ['route' => 'projects.finance', 'label' => 'Keuangan', 'icon' => 'wallet'];
    }
@endphp

<div class="border-b border-line">
    <nav class="scrollbar-thin -mb-px flex items-center gap-1 overflow-x-auto" aria-label="Navigasi proyek">
        @foreach ($tabs as $tab)
            <a
                href="{{ route($tab['route'], $project) }}"
                class="tab-link shrink-0 {{ $route === $tab['route'] ? 'tab-link-active' : '' }}"
                @if ($route === $tab['route']) aria-current="page" @endif
            >
                <x-icon :name="$tab['icon']" class="h-4 w-4" />
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
</div>
