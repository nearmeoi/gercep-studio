@props(['project', 'budget', 'canManage' => false])

@php $rupiah = fn (int $value) => \App\Support\Rupiah::format($value); @endphp

{{-- Rencana (RAB dari penawaran) dibanding uang yang sudah keluar. --}}
<section class="card p-5">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="card-title">RAB</h2>
        <p class="text-[13px] text-muted">Terpakai <b class="font-semibold tabular-nums {{ $budget['spent'] > $budget['planned'] ? 'text-[var(--danger-text)]' : 'text-ink' }}">{{ $rupiah($budget['spent']) }}</b> dari {{ $rupiah($budget['planned']) }}</p>
    </div>
    <div class="mt-3 divide-y divide-line-soft">
        @foreach ($budget['team'] as $row)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2.5 text-[14px]">
                <span class="min-w-0 flex-1 basis-32"><span class="block truncate font-medium text-ink">{{ $row['name'] }}</span>@if ($row['role'])<span class="block truncate text-[13px] text-muted">{{ $row['role'] }}</span>@endif</span>
                <span class="text-[13px] tabular-nums {{ $row['spent'] > $row['planned'] ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">{{ $rupiah($row['spent']) }} dari {{ $rupiah($row['planned']) }}</span>
                @if ($canManage && $row['left'] > 0)
                    <a href="{{ route('projects.finance', [$project, 'bayar' => $row['user_id']]) }}#tambah-transaksi" class="btn-secondary btn-sm">Bayar</a>
                @elseif ($row['planned'] > 0)
                    <span class="badge badge-green">Lunas</span>
                @endif
            </div>
        @endforeach
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2.5 text-[14px]">
            <span class="min-w-0 flex-1 basis-32"><span class="font-medium text-ink">Biaya lain</span>@if ($budget['costs']->isNotEmpty())<span class="block text-[13px] text-muted">{{ $budget['costs']->map(fn ($cost) => $cost['description'].' '.$rupiah($cost['amount']))->implode(', ') }}</span>@endif</span>
            <span class="text-[13px] tabular-nums {{ $budget['costs_spent'] > $budget['costs_planned'] ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">{{ $rupiah($budget['costs_spent']) }} dari {{ $rupiah($budget['costs_planned']) }}</span>
        </div>
    </div>
</section>
