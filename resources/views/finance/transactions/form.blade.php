@extends('layouts.app')

@section('title', $entry->exists ? 'Ubah transaksi' : 'Transaksi baru')
@section('section', 'Keuangan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <x-back :href="route('finance.transactions.index')" label="Transaksi" />
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="page-title">{{ $entry->exists ? 'Ubah transaksi' : 'Transaksi baru' }}</h1>
            </div>
            @if ($entry->exists)
                <x-more-menu>
                    <x-confirm-form :action="route('finance.transactions.destroy', $entry)" title="Hapus transaksi ini?" :description="'Transaksi '.$entry->label.' akan dihapus dari catatan keuangan.'" label="Hapus transaksi" class="menu-item text-[var(--danger-text)]" style="display: flex" />
                </x-more-menu>
            @endif
        </div>
    </div>

        <section class="card p-5 sm:p-6">
            @include('finance._entry-form', [
                'entry' => $entry,
                'projects' => $projects,
                'categories' => $categories,
                'users' => $users,
                'action' => $entry->exists ? route('finance.transactions.update', $entry) : route('finance.transactions.store'),
                'method' => $entry->exists ? 'PUT' : 'POST',
                'cancelUrl' => route('finance.transactions.index'),
                'submitLabel' => $entry->exists ? 'Simpan perubahan' : 'Simpan transaksi',
                'lockProject' => false,
                'lockedProject' => null,
            ])
        </section>
</div>
@endsection
