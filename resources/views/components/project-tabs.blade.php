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
        ['route' => 'projects.show', 'label' => 'Tugas', 'active' => $onTasks],
        ['route' => 'projects.report', 'label' => 'Laporan'],
        ['route' => 'projects.archive', 'label' => 'Dokumen'],
        ['route' => 'projects.team', 'label' => 'Tim'],
    ];

    // Tim keuangan bisa membuka keuangan proyek tanpa menjadi anggotanya.
    if (auth()->user()->cannot('view', $project)) {
        $tabs = auth()->user()->can('viewDocuments', $project) ? [['route' => 'projects.archive', 'label' => 'Dokumen']] : [];
    }

    if (auth()->user()->can('viewFinance', $project)) {
        $tabs[] = ['route' => 'projects.finance', 'label' => 'Keuangan'];
    }
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:gap-4 sm:border-b sm:border-line">
    <nav class="section-tabs mb-0 sm:flex-1 sm:border-b-0" aria-label="Navigasi proyek">
        @foreach ($tabs as $tab)
            @php $active = $tab['active'] ?? $route === $tab['route']; @endphp
            <a href="{{ route($tab['route'], $project) }}" @if ($active) aria-current="{{ $route === $tab['route'] ? 'page' : 'true' }}" @endif>
                @if ($active)
                    <span class="section-tab-line" aria-hidden="true"></span>
                @endif
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
    @if ($onTasks)
        <nav class="view-switch shrink-0 self-start sm:mb-1.5 sm:self-auto" aria-label="Tampilan tugas">
            @foreach ($taskViews as $view)
                <a href="{{ route($view['route'], $project) }}" title="{{ $view['label'] }}" aria-label="{{ $view['label'] }}" @if ($route === $view['route']) aria-current="page" @endif>
                    <x-icon :name="$view['icon']" class="h-4 w-4" />
                </a>
            @endforeach
        </nav>
    @endif
</div>
