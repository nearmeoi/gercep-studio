@extends('layouts.app')

@section('title', 'Biaya rutin')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5" x-data="{ adding: @js($errors->getBag('recurring')->isNotEmpty() || $expenses->isEmpty()) }">
    <x-page-header title="Biaya rutin" :crumbs="['Keuangan' => route('finance.index'), 'Tagihan vendor' => route('finance.bills.index')]" description="Sekali diatur, tagihannya muncul sendiri seminggu sebelum jatuh tempo.">
        <button type="button" class="btn-primary" @click="adding = !adding" :aria-expanded="adding"><x-icon name="plus" class="h-4 w-4" />Tambah biaya rutin</button>
    </x-page-header>

    @include('finance.bills._tabs')

    <section class="card p-5" x-show="adding" x-cloak>
        <form method="POST" action="{{ route('finance.recurring.store') }}">
            @csrf
            @include('finance.bills._recurring-fields', ['expense' => new \App\Models\RecurringExpense(['frequency' => 'bulanan', 'next_due_date' => today()->addMonth()]), 'bag' => 'recurring'])
            <button type="submit" class="btn-primary mt-4"><x-icon name="check" class="h-4 w-4" />Simpan</button>
        </form>
    </section>

    <section class="card overflow-hidden">
        @if ($expenses->isEmpty())
            <x-empty-state icon="repeat" title="Belum ada biaya rutin" description="Cocok untuk internet, sewa, hosting, atau langganan aplikasi agar tidak ada yang terlupa." />
        @else
            <div class="divide-y divide-line-soft">
                @foreach ($expenses as $expense)
                    <div class="px-5 py-3.5" x-data="{ editing: @js($errors->getBag('recurring'.$expense->id)->isNotEmpty()) }">
                        <div class="flex items-center gap-3 {{ $expense->is_active ? '' : 'opacity-60' }}">
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-semibold text-ink">{{ $expense->title }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $expense->vendor_name }} · {{ \App\Models\RecurringExpense::FREQUENCIES[$expense->frequency] }}{{ $expense->is_active ? ' · berikutnya '.$expense->next_due_date->translatedFormat('d M Y') : ' · dihentikan' }}</p>
                            </div>
                            <p class="shrink-0 text-[13px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($expense->nominal) }}</p>
                            <button type="button" class="icon-btn" @click="editing = !editing" :aria-expanded="editing" aria-label="Ubah {{ $expense->title }}"><x-icon name="pencil" class="h-4 w-4" /></button>
                        </div>
                        <div x-show="editing" x-cloak class="mt-4 rounded-xl border border-line-soft bg-surface-muted p-4">
                            <form method="POST" action="{{ route('finance.recurring.update', $expense) }}">
                                @csrf
                                @method('PUT')
                                @include('finance.bills._recurring-fields', ['expense' => $expense, 'bag' => 'recurring'.$expense->id])
                                <label class="mt-3 flex items-center gap-2 text-[13px] text-subtle">
                                    <input type="checkbox" name="is_active" value="1" @checked($expense->is_active) class="h-4 w-4 rounded border-line-strong text-brand-500 focus:ring-brand-300">
                                    Aktif
                                </label>
                                <button type="submit" class="btn-primary btn-sm mt-4">Simpan perubahan</button>
                            </form>
                            <x-confirm-form :action="route('finance.recurring.destroy', $expense)" title="Hapus biaya rutin ini?" description="Tagihan yang sudah terbit tetap tersimpan. Hanya tagihan berikutnya yang tidak dibuat lagi." label="Hapus" class="btn-ghost btn-sm mt-2 text-[var(--danger-text)]" />
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
