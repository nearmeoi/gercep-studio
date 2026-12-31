@extends('layouts.app')

@section('title', 'Tagihan vendor')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Tagihan vendor" :crumbs="['Keuangan' => route('finance.index')]" description="Yang harus dibayar perusahaan: hosting, langganan, freelancer, sewa, dan lainnya.">
        <a href="{{ route('finance.bills.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Catat tagihan</a>
    </x-page-header>

    @include('finance.bills._tabs')

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-stat label="Belum dibayar" :value="\App\Support\Rupiah::format($stats['unpaid'])" :hint="$stats['unpaid_count'].' tagihan'" icon="receipt" />
        <x-stat label="Jatuh tempo 3 hari" :value="\App\Support\Rupiah::format($stats['soon'])" :hint="$stats['soon_count'] > 0 ? $stats['soon_count'].' tagihan, termasuk yang lewat' : 'Tidak ada yang mendesak'" icon="clock" :tone="$stats['soon_count'] > 0 ? 'amber' : null" />
        <x-stat label="Beban rutin per bulan" :value="\App\Support\Rupiah::format($stats['monthly'])" hint="Dari biaya rutin yang aktif" icon="repeat" class="col-span-2 lg:col-span-1" :href="route('finance.recurring.index')" />
    </div>

    <section class="card overflow-hidden">
        <div class="border-b border-line-soft px-5 py-4">
            <x-filter-tabs :options="['belum' => 'Belum dibayar', 'terlambat' => 'Lewat jatuh tempo', 'lunas' => 'Lunas']" :current="$status" route="finance.bills.index" />
        </div>
        @if ($bills->isEmpty())
            <x-empty-state icon="receipt" :title="$status === 'lunas' ? 'Belum ada yang lunas' : 'Semua sudah dibayar'" :description="$status === 'lunas' ? 'Tagihan yang selesai dibayar akan muncul di sini.' : 'Tidak ada tagihan vendor yang menunggu.'" />
        @else
            <x-finance.bill-rows :bills="$bills" />
            @if ($bills->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $bills->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
