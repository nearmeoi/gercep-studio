@extends('layouts.app')

@section('title', $entry->exists ? 'Ubah transaksi' : 'Transaksi baru')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('portal') }}" class="hover:text-subtle">Gercep Studio</a>
            <span>/</span>
            <a href="{{ route('finance.transactions.index') }}" class="hover:text-subtle">Keuangan</a>
            <span>/</span>
            <span>{{ $entry->exists ? 'Ubah transaksi' : 'Transaksi baru' }}</span>
        </div>
        <div class="mt-2 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">{{ $entry->exists ? 'Ubah transaksi' : 'Transaksi baru' }}</h1>
                <p class="mt-1 max-w-2xl text-[13px] text-muted">Catat dana masuk, pengeluaran, atau alokasi cadangan. Nominal disimpan sebagai rupiah bulat.</p>
            </div>
            <a href="{{ route('finance.transactions.index') }}" class="btn-secondary self-start lg:self-auto">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Kembali ke transaksi
            </a>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <section class="card p-5 xl:col-span-8">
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

        <aside class="space-y-4 xl:col-span-4">
            <section class="card p-5">
                <h2 class="card-title">Panduan singkat</h2>
                <div class="mt-3 space-y-3 text-[11.5px] leading-5 text-muted">
                    <div class="flex gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[var(--success-soft)] text-[var(--success-text)]"><x-icon name="trending-up" class="h-3.5 w-3.5" /></span>
                        <p><span class="font-semibold text-ink">Dana masuk</span> untuk pembayaran klien, termin, atau pemasukan lain.</p>
                    </div>
                    <div class="flex gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[var(--danger-soft)] text-[var(--danger-text)]"><x-icon name="wallet" class="h-3.5 w-3.5" /></span>
                        <p><span class="font-semibold text-ink">Pengeluaran</span> untuk hosting, domain, operasional, dan gaji anggota. Pilih anggota agar nominal gajinya bisa disembunyikan dari staff lain.</p>
                    </div>
                    <div class="flex gap-2.5">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[var(--warning-soft)] text-[var(--warning-text)]"><x-icon name="shield" class="h-3.5 w-3.5" /></span>
                        <p><span class="font-semibold text-ink">Alokasi</span> untuk cadangan garansi atau pajak. Isi persentase agar nominal dihitung otomatis dari nilai kontrak proyek.</p>
                    </div>
                </div>
            </section>

            <section class="card p-5">
                <div class="flex items-start gap-2.5">
                    <x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0 text-faint" />
                    <p class="text-[11px] leading-5 text-muted">Transaksi tidak pernah muncul di halaman publik, laporan mingguan publik, atau response publik lainnya.</p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
