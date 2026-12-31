@props([
    'summary',
    'tour' => null,
])

<div @if ($tour) data-tour="{{ $tour }}" @endif class="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-5">
    <x-stat label="Nilai kontrak" :value="\App\Support\Rupiah::format($summary['contract'])" hint="Nilai kesepakatan proyek" />
    <x-stat label="Dana masuk" :value="\App\Support\Rupiah::format($summary['inflow'])" :hint="$summary['paid_percent'].'% dari kontrak'" tone="green" />
    <x-stat label="Pengeluaran & alokasi" :value="\App\Support\Rupiah::format($summary['expense'])" :hint="'Keluar '.\App\Support\Rupiah::short($summary['outflow']).' · Alokasi '.\App\Support\Rupiah::short($summary['allocation'])" />
    <x-stat label="Laba" :value="\App\Support\Rupiah::format($summary['profit'])" :hint="$summary['profit_percent'].'% dari kontrak'.(! empty($summary['referral']) ? ' · setelah komisi referral' : '')" :tone="$summary['profit'] < 0 ? 'red' : null" />
    <x-stat label="Sisa kontrak" :value="\App\Support\Rupiah::format($summary['outstanding'])" :hint="$summary['outstanding'] > 0 ? 'Belum diterima dari nilai kontrak' : 'Kontrak sudah diterima penuh'" :tone="$summary['outstanding'] > 0 ? 'amber' : null" class="col-span-2 lg:col-span-1" />
</div>
