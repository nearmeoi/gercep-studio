@extends('layouts.app')

@section('title', 'Arus kas')
@section('section', 'Keuangan')

@section('content')
@php $labels = ['opening' => 'Saldo awal', 'in' => 'Masuk', 'out' => 'Keluar', 'transfer' => 'Pindah dana', 'closing' => 'Saldo akhir']; @endphp
<div class="space-y-5">
    <x-page-header title="Arus kas" :crumbs="['Keuangan' => route('finance.index')]" :description="$from->translatedFormat('d F Y').' sampai '.$to->translatedFormat('d F Y')">
        <div class="no-print flex items-center gap-2">
            <x-more-menu>
                <a href="{{ route('finance.reports.cash-flow', ['dari' => $from->format('Y-m-d'), 'sampai' => $to->format('Y-m-d'), 'unduh' => 1]) }}" class="menu-item" data-no-prefetch><x-icon name="download" class="h-4 w-4 text-faint" />Ekspor CSV</a>
                <button type="button" class="menu-item" onclick="window.print()"><x-icon name="printer" class="h-4 w-4 text-faint" />Cetak</button>
            </x-more-menu>
        </div>
    </x-page-header>

    <form method="GET" class="no-print card flex flex-wrap items-end gap-3 p-4">
        <div>
            <label for="dari" class="label">Dari</label>
            <input id="dari" name="dari" type="date" value="{{ $from->format('Y-m-d') }}" class="input tabular-nums">
        </div>
        <div>
            <label for="sampai" class="label">Sampai</label>
            <input id="sampai" name="sampai" type="date" value="{{ $to->format('Y-m-d') }}" class="input tabular-nums">
        </div>
        <button type="submit" class="btn-secondary">Tampilkan</button>
        <x-field-error name="sampai" />
    </form>

    @if ($report['rows']->isEmpty())
        <section class="card">
            <x-empty-state icon="landmark" title="Belum ada rekening" description="Tambahkan rekening dan saldo awalnya supaya arus kas bisa dihitung.">
                <a href="{{ route('finance.accounts.index') }}" class="btn-secondary btn-sm">Tambah rekening</a>
            </x-empty-state>
        </section>
    @else
        <section class="card overflow-hidden md:hidden">
            <div class="divide-y divide-line-soft">
                @foreach ($report['rows']->concat([['name' => 'Semua rekening'] + $report['total']]) as $row)
                    <div class="px-5 py-4">
                        <p class="mb-2 text-[13.5px] font-semibold text-ink">{{ $row['name'] }}</p>
                        <dl class="space-y-1.5">
                            @foreach ($labels as $key => $label)
                                <div class="flex justify-between gap-3 text-[13.5px] tabular-nums {{ $key === 'closing' ? 'font-bold text-ink' : 'text-muted' }}"><dt>{{ $label }}</dt><dd>{{ \App\Support\Rupiah::format($row[$key]) }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>
        </section>
        <section class="card hidden overflow-hidden md:block">
            <table class="report-table">
                <thead><tr><th>Rekening</th>@foreach ($labels as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($report['rows'] as $row)
                        <tr><th>{{ $row['name'] }}</th>@foreach (array_keys($labels) as $key)<td>{{ \App\Support\Rupiah::format($row[$key]) }}</td>@endforeach</tr>
                    @endforeach
                    <tr class="report-total report-grand"><th>Total</th>@foreach (array_keys($labels) as $key)<td>{{ \App\Support\Rupiah::format($report['total'][$key]) }}</td>@endforeach</tr>
                </tbody>
            </table>
        </section>
    @endif

    @if ($report['unassigned']['in'] + $report['unassigned']['out'] > 0)
        <p class="text-[13.5px] leading-5 text-muted">
            Belum termasuk transaksi tanpa rekening pada periode ini: masuk {{ \App\Support\Rupiah::format($report['unassigned']['in']) }}, keluar {{ \App\Support\Rupiah::format($report['unassigned']['out']) }}.
            <a href="{{ route('finance.accounts.index') }}" class="font-semibold text-brand-600 hover:text-brand-700">Pasangkan ke rekening</a>
        </p>
    @endif
</div>
@endsection
