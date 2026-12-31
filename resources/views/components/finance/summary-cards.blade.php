@props([
    'summary',
    'tour' => null,
])

<div @if ($tour) data-tour="{{ $tour }}" @endif class="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-5">
    <div class="card p-4">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Nilai kontrak</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-hover text-faint">
                <x-icon name="file-text" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-2 whitespace-nowrap text-[15px] font-semibold leading-none sm:text-[19px] tabular-nums text-ink">{{ \App\Support\Rupiah::format($summary['contract']) }}</p>
        <p class="mt-1.5 text-[11px] text-faint">Nilai kesepakatan proyek</p>
    </div>

    <div class="card p-4">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Dana masuk</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-success-soft text-[var(--success-text)]">
                <x-icon name="trending-up" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-2 whitespace-nowrap text-[15px] font-semibold leading-none sm:text-[19px] tabular-nums text-[var(--success-text)]">{{ \App\Support\Rupiah::format($summary['inflow']) }}</p>
        <p class="mt-1.5 text-[11px] text-faint">{{ $summary['paid_percent'] }}% dari kontrak</p>
    </div>

    <div class="card p-4">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Pengeluaran &amp; alokasi</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-danger-soft text-[var(--danger-text)]">
                <x-icon name="wallet" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-2 whitespace-nowrap text-[15px] font-semibold leading-none sm:text-[19px] tabular-nums text-ink">{{ \App\Support\Rupiah::format($summary['expense']) }}</p>
        <p class="mt-1.5 text-[11px] leading-4 text-faint">
            <span class="whitespace-nowrap">Keluar {{ \App\Support\Rupiah::short($summary['outflow']) }}</span>
            <span class="text-faint">·</span>
            <span class="whitespace-nowrap">Alokasi {{ \App\Support\Rupiah::short($summary['allocation']) }}</span>
        </p>
    </div>

    <div class="card p-4">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Laba</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-surface-hover text-faint">
                <x-icon name="chart" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-2 whitespace-nowrap text-[15px] font-semibold leading-none sm:text-[19px] tabular-nums {{ $summary['profit'] >= 0 ? 'text-ink' : 'text-[var(--danger-text)]' }}">{{ \App\Support\Rupiah::format($summary['profit']) }}</p>
        <p class="mt-1.5 text-[11px] leading-4 text-faint">
            {{ $summary['profit_percent'] }}% dari kontrak
            @if (! empty($summary['referral']))
                · setelah komisi referral
            @endif
        </p>
    </div>

    <div class="card col-span-2 p-4 lg:col-span-1">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-muted">Sisa kontrak</p>
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-warning-soft text-[var(--warning-text)]">
                <x-icon name="clock" class="h-3.5 w-3.5" />
            </span>
        </div>
        <p class="mt-2 whitespace-nowrap text-[15px] font-semibold leading-none sm:text-[19px] tabular-nums {{ $summary['outstanding'] > 0 ? 'text-[var(--warning-text)]' : 'text-ink' }}">{{ \App\Support\Rupiah::format($summary['outstanding']) }}</p>
        <p class="mt-1.5 text-[11px] text-faint">{{ $summary['outstanding'] > 0 ? 'Belum diterima dari nilai kontrak' : 'Kontrak sudah diterima penuh' }}</p>
    </div>
</div>
