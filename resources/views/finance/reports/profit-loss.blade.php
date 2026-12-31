@extends('layouts.app')

@section('title', 'Laba rugi '.$year)
@section('section', 'Keuangan')

@section('content')
@php
    $format = fn (int $amount) => $amount === 0 ? '–' : number_format($amount, 0, ',', '.');
    $income = array_sum($report['income_total']);
    $expense = array_sum($report['expense_total']);
    $profit = $income - $expense;
    $lastMonth = $year === today()->year ? today()->month : 12;
@endphp
<div class="space-y-5">
    <x-page-header :title="'Laba rugi '.$year" :crumbs="['Keuangan' => route('finance.index')]" description="Uang masuk dikurangi uang keluar tiap bulan. Dicatat saat uangnya benar-benar berpindah.">
        <div class="no-print flex items-center gap-2">
            <a href="{{ route('finance.reports.profit-loss', ['tahun' => $year - 1]) }}" class="icon-btn" aria-label="Tahun sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
            <a href="{{ route('finance.reports.profit-loss', ['tahun' => $year + 1]) }}" class="icon-btn" aria-label="Tahun berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
            <x-more-menu>
                <a href="{{ route('finance.reports.profit-loss', ['tahun' => $year, 'unduh' => 1]) }}" class="menu-item" data-no-prefetch><x-icon name="download" class="h-4 w-4 text-faint" />Ekspor CSV</a>
                <button type="button" class="menu-item" onclick="window.print()"><x-icon name="printer" class="h-4 w-4 text-faint" />Cetak</button>
            </x-more-menu>
        </div>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-stat label="Pemasukan" :value="\App\Support\Rupiah::format($income)" icon="trending-up" tone="green" />
        <x-stat label="Pengeluaran" :value="\App\Support\Rupiah::format($expense)" icon="wallet" />
        <x-stat :label="$profit >= 0 ? 'Laba bersih' : 'Rugi bersih'" :value="\App\Support\Rupiah::format($profit)" :hint="$income > 0 ? round($profit / $income * 100, 1).'% dari pemasukan' : null" icon="chart" :tone="$profit < 0 ? 'red' : null" />
    </div>

    {{-- Ponsel: satu baris per bulan --}}
    <section class="card overflow-hidden md:hidden">
        <h2 class="card-title border-b border-line-soft px-5 py-4">Per bulan</h2>
        <div class="divide-y divide-line-soft">
            @foreach ($report['months'] as $month => $label)
                @continue($month > $lastMonth)
                <div class="flex items-center justify-between gap-3 px-5 py-3">
                    <div>
                        <p class="text-[13.5px] font-semibold text-ink">{{ $label }}</p>
                        <p class="mt-0.5 text-xs tabular-nums text-muted {{ $report['income_total'][$month] + $report['expense_total'][$month] === 0 ? 'hidden' : '' }}">+{{ $format($report['income_total'][$month]) }} · −{{ $format($report['expense_total'][$month]) }}</p>
                    </div>
                    <p class="text-[13.5px] font-bold tabular-nums {{ $report['profit'][$month] < 0 ? 'text-[var(--danger-text)]' : 'text-ink' }}">{{ \App\Support\Rupiah::format($report['profit'][$month]) }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card hidden overflow-hidden md:block">
        <div class="overflow-x-auto">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Dalam rupiah</th>
                        @foreach ($report['months'] as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['income' => 'Pemasukan', 'expense' => 'Pengeluaran'] as $key => $heading)
                        <tr class="report-heading"><th colspan="14">{{ $heading }}</th></tr>
                        @forelse ($report[$key] as $category => $months)
                            <tr>
                                <th>{{ $category }}</th>
                                @foreach ($months as $amount)
                                    <td>{{ $format($amount) }}</td>
                                @endforeach
                                <td>{{ $format(array_sum($months)) }}</td>
                            </tr>
                        @empty
                            <tr><th colspan="14">Belum ada catatan</th></tr>
                        @endforelse
                        <tr class="report-total">
                            <th>Total {{ strtolower($heading) }}</th>
                            @foreach ($report[$key.'_total'] as $amount)
                                <td>{{ $format($amount) }}</td>
                            @endforeach
                            <td>{{ $format(array_sum($report[$key.'_total'])) }}</td>
                        </tr>
                    @endforeach
                    <tr class="report-total report-grand">
                        <th>Laba bersih</th>
                        @foreach ($report['profit'] as $amount)
                            <td class="{{ $amount < 0 ? 'text-[var(--danger-text)]' : '' }}">{{ $format($amount) }}</td>
                        @endforeach
                        <td class="{{ $profit < 0 ? 'text-[var(--danger-text)]' : '' }}">{{ $format($profit) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <p class="text-xs leading-5 text-muted">Tidak termasuk cadangan, pindah dana antar rekening, dan kategori yang ditandai di luar laba rugi seperti modal dan pinjaman. Angka ini berbeda dari laba proyek, yang dihitung dari nilai kontrak.</p>
</div>
@endsection
