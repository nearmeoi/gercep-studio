<nav class="view-switch" aria-label="Tampilan tagihan vendor">
    @foreach (['finance.bills.index' => ['Tagihan', 'receipt'], 'finance.recurring.index' => ['Biaya rutin', 'repeat']] as $route => [$label, $icon])
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" class="h-3.5 w-3.5" />{{ $label }}</a>
    @endforeach
</nav>
