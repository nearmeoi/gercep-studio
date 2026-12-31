@props(['bills', 'compact' => false])

<div class="divide-y divide-line-soft">
    @foreach ($bills as $bill)
        <a href="{{ route('finance.bills.show', $bill) }}" class="group flex items-center gap-4 px-5 py-3.5 transition hover:bg-surface-muted">
            <div class="min-w-0 flex-1">
                <p class="truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $bill->title }}</p>
                <p class="mt-0.5 truncate text-xs text-muted">{{ $bill->vendor_name }}{{ $compact || ! $bill->project ? '' : ' · '.$bill->project->name }}</p>
                <p class="mt-1.5 {{ $compact ? '' : 'sm:hidden' }}"><x-status-badge type="bill" :status="$bill->display_status" /></p>
            </div>
            <span class="hidden {{ $compact ? '' : 'sm:block' }}"><x-status-badge type="bill" :status="$bill->display_status" /></span>
            <div class="shrink-0 text-right {{ $compact ? '' : 'sm:w-36' }}">
                <p class="text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($bill->outstanding() ?: $bill->nominal) }}</p>
                <p class="mt-0.5 text-xs {{ $bill->display_status === 'terlambat' ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">Tempo {{ $bill->due_date->translatedFormat('d M Y') }}</p>
            </div>
        </a>
    @endforeach
</div>
