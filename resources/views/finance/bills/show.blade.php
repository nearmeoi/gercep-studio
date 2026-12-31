@extends('layouts.app')

@section('title', $bill->title)
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <x-page-header :title="$bill->title" :crumbs="['Keuangan' => route('finance.index'), 'Tagihan vendor' => route('finance.bills.index')]" :description="$bill->vendor_name">
        <x-slot:badge><x-status-badge type="bill" :status="$bill->display_status" /></x-slot:badge>
        @if ($bill->paid_amount === 0)
            <a href="{{ route('finance.bills.edit', $bill) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Ubah</a>
            <x-confirm-form :action="route('finance.bills.destroy', $bill)" title="Hapus tagihan ini?" :description="$bill->recurring_expense_id ? 'Tagihan ini dari biaya rutin. Setelah dihapus, tagihan untuk tanggal yang sama tidak dibuat lagi.' : 'Belum ada pembayaran, jadi saldo tidak berubah.'" label="Hapus" />
        @endif
    </x-page-header>

    <div class="grid items-start gap-4 lg:grid-cols-12">
        <div class="space-y-4 lg:col-span-7">
            <section class="card p-5">
                <x-detail-list :items="[
                    'Nominal' => \App\Support\Rupiah::format($bill->nominal),
                    'Jatuh tempo' => $bill->due_date->translatedFormat('d F Y'),
                    'Kategori' => $bill->category?->name,
                    'Proyek' => $bill->project ? [$bill->project->name, route('projects.finance', $bill->project)] : 'Biaya umum studio',
                    'Asal' => $bill->recurring_expense_id ? ['Biaya rutin', route('finance.recurring.index')] : null,
                ]" />
                @if ($bill->notes)
                    <p class="mt-4 whitespace-pre-line border-t border-line-soft pt-4 text-[13.5px] leading-5 text-muted">{{ $bill->notes }}</p>
                @endif
            </section>
            <section class="card overflow-hidden">
                <h2 class="card-title border-b border-line-soft px-5 py-4">Pembayaran</h2>
                @if ($bill->payments->isEmpty())
                    <p class="px-5 py-5 text-[13.5px] text-muted">Belum ada pembayaran.</p>
                @else
                    <x-finance.payment-rows :payments="$bill->payments" />
                @endif
            </section>
        </div>
        <aside class="lg:col-span-5">
            <section class="card p-5">
                @if ($bill->outstanding() > 0)
                    <p class="text-xs font-semibold text-muted">Sisa yang harus dibayar</p>
                    <p class="mb-4 mt-1 text-[24px] font-bold tabular-nums text-ink">{{ \App\Support\Rupiah::format($bill->outstanding()) }}</p>
                    <x-finance.payment-form :action="route('finance.bills.pay', $bill)" :nominal="$bill->outstanding()" :accounts="$accounts" label="Catat sudah dibayar" />
                @else
                    <div class="flex items-center gap-3">
                        <span class="badge badge-green h-10 w-10 shrink-0 justify-center px-0"><x-icon name="check-circle" class="h-5 w-5" /></span>
                        <p class="text-[14px] font-semibold text-ink">Sudah lunas</p>
                    </div>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
