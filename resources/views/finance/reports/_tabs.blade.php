<nav class="view-switch no-print" aria-label="Jenis laporan">
    @foreach (['finance.reports.profit-loss' => ['Laba rugi', 'chart'], 'finance.reports.cash-flow' => ['Arus kas', 'landmark']] as $route => [$label, $icon])
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" class="h-3.5 w-3.5" />{{ $label }}</a>
    @endforeach
</nav>
