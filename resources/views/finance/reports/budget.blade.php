@extends('layouts.app')

@section('title', 'Anggaran '.$month->translatedFormat('F Y'))
@section('section', 'Keuangan')

@section('content')
@php
    $period = $month->format('Y-m');
    $left = $totalBudget - $totalActual;
@endphp
<div class="space-y-5">
    <x-page-header :title="'Anggaran '.$month->translatedFormat('F Y')" :crumbs="['Keuangan' => route('finance.index')]" description="Tentukan batas belanja per kategori, lalu bandingkan dengan yang benar-benar keluar.">
        <a href="{{ route('finance.budget', ['bulan' => $month->copy()->subMonth()->format('Y-m')]) }}" class="icon-btn" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
        <a href="{{ route('finance.budget', ['bulan' => $month->copy()->addMonth()->format('Y-m')]) }}" class="icon-btn" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
        @if ($previousExists)
            <form method="POST" action="{{ route('finance.budget.copy') }}">
                @csrf
                <input type="hidden" name="bulan" value="{{ $period }}">
                <button type="submit" class="btn-secondary"><x-icon name="copy" class="h-4 w-4" />Salin bulan lalu</button>
            </form>
        @endif
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-stat label="Anggaran" :value="\App\Support\Rupiah::format($totalBudget)" icon="target" />
        <x-stat label="Sudah dibelanjakan" :value="\App\Support\Rupiah::format($totalActual)" icon="wallet" />
        <x-stat :label="$left >= 0 ? 'Sisa anggaran' : 'Lebih dari anggaran'" :value="$totalBudget > 0 ? \App\Support\Rupiah::format(abs($left)) : '—'" icon="chart" :tone="$totalBudget > 0 ? ($left < 0 ? 'red' : 'green') : null" />
    </div>

    <form method="POST" action="{{ route('finance.budget.update') }}" class="card overflow-hidden">
        @csrf
        @method('PUT')
        <input type="hidden" name="bulan" value="{{ $period }}">
        <div class="divide-y divide-line-soft">
            @foreach ($rows as $row)
                @php
                    $percent = $row['percent'];
                    $over = $percent !== null && $percent > 100;
                    $near = $percent !== null && $percent >= 80 && ! $over;
                @endphp
                <div class="grid items-center gap-x-4 gap-y-2 px-5 py-3.5 sm:grid-cols-[minmax(0,1fr)_170px]">
                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="truncate text-[13.5px] font-semibold text-ink">{{ $row['category']->name }}</p>
                            <p class="shrink-0 text-xs tabular-nums {{ $over ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">
                                {{ \App\Support\Rupiah::format($row['actual']) }}{{ $percent !== null ? ' · '.$percent.'%' : '' }}
                            </p>
                        </div>
                        <div class="progress-track mt-2 h-1.5" role="img" aria-label="{{ $percent ?? 0 }} persen terpakai">
                            <div class="h-full rounded-full {{ $over ? 'bg-danger' : ($near ? 'bg-warning' : 'bg-success') }}" style="width: {{ min(100, $percent ?? 0) }}%"></div>
                        </div>
                    </div>
                    <input type="number" min="0" step="1" name="budgets[{{ $row['category']->id }}]" value="{{ old('budgets.'.$row['category']->id, $row['budget'] ?: '') }}" class="input tabular-nums" placeholder="Tanpa batas" aria-label="Anggaran {{ $row['category']->name }}">
                </div>
            @endforeach
        </div>
        @foreach (array_unique($errors->all()) as $message)
            <p class="error-text px-5">{{ $message }}</p>
        @endforeach
        <div class="flex justify-end border-t border-line-soft px-5 py-4">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan anggaran</button>
        </div>
    </form>
</div>
@endsection
