@extends('layouts.app')

@section('title', 'Rekening & kas')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5" x-data="{ adding: @js($errors->getBag('account')->isNotEmpty() || $accounts->isEmpty()), moving: @js($errors->getBag('transfer')->isNotEmpty()) }">
    <x-page-header title="Rekening & kas" :crumbs="['Keuangan' => route('finance.index')]" description="Uang perusahaan ada di mana saja, dan berapa saldonya sekarang.">
        @if ($activeAccounts->count() > 1)
            <button type="button" class="btn-secondary" @click="moving = !moving" :aria-expanded="moving">
                <x-icon name="repeat" class="h-4 w-4" />
                Pindah dana
            </button>
        @endif
        <button type="button" class="btn-primary" @click="adding = !adding" :aria-expanded="adding">
            <x-icon name="plus" class="h-4 w-4" />
            Tambah rekening
        </button>
    </x-page-header>

    <section class="card p-5" x-show="moving" x-cloak>
        <h2 class="card-title">Pindah dana antar rekening</h2>
        <p class="mt-0.5 text-xs text-muted">Hanya memindahkan saldo. Tidak dihitung sebagai pemasukan atau pengeluaran.</p>
        <form method="POST" action="{{ route('finance.transfers.store') }}" class="mt-4 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_1.2fr_auto]">
            @csrf
            @foreach (['from_account_id' => 'Dari', 'to_account_id' => 'Ke'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="label">{{ $label }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" class="select" required>
                        @foreach ($activeAccounts as $account)
                            <option value="{{ $account->id }}" @selected((int) old($field, $activeAccounts->get($field === 'to_account_id' ? 1 : 0)?->id) === $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div>
                <label for="transfer_nominal" class="label">Nominal (Rp)</label>
                <input id="transfer_nominal" name="nominal" type="number" min="1" step="1" class="input tabular-nums" value="{{ $errors->getBag('transfer')->isNotEmpty() ? old('nominal') : '' }}" required>
            </div>
            <div>
                <label for="transfer_date" class="label">Tanggal</label>
                <input id="transfer_date" name="transfer_date" type="date" class="input tabular-nums" max="{{ today()->format('Y-m-d') }}" value="{{ old('transfer_date', today()->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label for="transfer_notes" class="label">Catatan (opsional)</label>
                <input id="transfer_notes" name="notes" type="text" maxlength="255" class="input" placeholder="Contoh: isi kas kecil">
            </div>
            <button type="submit" class="btn-primary">Pindahkan</button>
        </form>
        @foreach ($errors->getBag('transfer')->all() as $message)
            <p class="error-text"><x-icon name="alert-circle" class="mt-px h-3.5 w-3.5 shrink-0" /><span>{{ $message }}</span></p>
        @endforeach
    </section>

    <section class="card p-5" x-show="adding" x-cloak>
        <h2 class="card-title">Rekening baru</h2>
        <form method="POST" action="{{ route('finance.accounts.store') }}" class="mt-4">
            @csrf
            @include('finance._account-fields', ['account' => new \App\Models\FinanceAccount(['kind' => 'bank']), 'bag' => 'account'])
            <button type="submit" class="btn-primary mt-4"><x-icon name="check" class="h-4 w-4" />Simpan rekening</button>
        </form>
    </section>

    @if ($unassignedCount > 0)
        <section class="card flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-3">
                <span class="badge badge-amber h-9 w-9 shrink-0 justify-center px-0"><x-icon name="alert-circle" class="h-4 w-4" /></span>
                <div>
                    <p class="text-[13.5px] font-semibold text-ink">{{ $unassignedCount }} transaksi belum dipasangkan ke rekening</p>
                    <p class="mt-0.5 max-w-xl text-xs leading-5 text-muted">
                        Selisihnya {{ \App\Support\Rupiah::format($unassignedNet) }} dan belum masuk ke saldo mana pun. Bila saldo awal rekening sudah memperhitungkan transaksi ini, biarkan saja agar tidak terhitung dua kali.
                        <a href="{{ route('finance.transactions.index', ['account_id' => 'none']) }}" class="font-semibold text-brand-600 hover:text-brand-700">Lihat transaksinya</a>
                    </p>
                </div>
            </div>
            @if ($activeAccounts->isNotEmpty())
                <form method="POST" action="{{ route('finance.accounts.assign') }}" class="flex shrink-0 items-center gap-2" onsubmit="return confirm('Pasangkan semua {{ $unassignedCount }} transaksi ke rekening ini? Saldonya akan ikut berubah.')">
                    @csrf
                    <select name="account_id" class="select w-44" aria-label="Rekening tujuan">
                        @foreach ($activeAccounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary">Pasangkan semua</button>
                </form>
            @endif
        </section>
    @endif

    @if ($accounts->isEmpty())
        <section class="card">
            <x-empty-state icon="landmark" title="Belum ada rekening" description="Mulai dari rekening bank utama dan kas kecil. Isi saldo awalnya, lalu setiap transaksi memperbarui saldo otomatis." />
        </section>
    @else
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <div class="card flex flex-col justify-center p-5">
                <p class="text-xs font-semibold text-muted">Total saldo</p>
                <p class="mt-2 text-[26px] font-bold leading-none tabular-nums {{ $total < 0 ? 'text-[var(--danger-text)]' : 'text-ink' }}">{{ \App\Support\Rupiah::format($total) }}</p>
                <p class="mt-2 text-xs text-muted">Di {{ $accounts->count() }} rekening dan kas</p>
            </div>
            @foreach ($accounts as $account)
                <article class="card p-5 {{ $account->is_active ? '' : 'opacity-70' }}" x-data="{ editing: @js($errors->getBag('account'.$account->id)->isNotEmpty()) }">
                    <div class="flex items-start gap-3">
                        <span class="icon-tile"><x-icon :name="$account->icon" class="h-5 w-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[13.5px] font-semibold text-ink">{{ $account->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $account->detail }}</p>
                        </div>
                        @unless ($account->is_active)
                            <span class="badge badge-gray">Nonaktif</span>
                        @endunless
                        <button type="button" class="icon-btn -mr-1.5 -mt-1.5" @click="editing = !editing" :aria-expanded="editing" aria-label="Ubah {{ $account->name }}"><x-icon name="pencil" class="h-4 w-4" /></button>
                    </div>
                    <p class="mt-4 text-[21px] font-bold leading-none tabular-nums {{ $account->balance < 0 ? 'text-[var(--danger-text)]' : 'text-ink' }}">{{ \App\Support\Rupiah::format($account->balance) }}</p>
                    <a href="{{ route('finance.transactions.index', ['account_id' => $account->id]) }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">Lihat mutasi<x-icon name="arrow-right" class="h-3 w-3" /></a>

                    <div x-show="editing" x-cloak class="mt-4 border-t border-line-soft pt-4">
                        <form method="POST" action="{{ route('finance.accounts.update', $account) }}">
                            @csrf
                            @method('PUT')
                            @include('finance._account-fields', ['account' => $account, 'bag' => 'account'.$account->id, 'stacked' => true])
                            <label class="mt-3 flex items-center gap-2 text-[13.5px] text-subtle">
                                <input type="checkbox" name="is_active" value="1" @checked($account->is_active) class="h-4 w-4 rounded border-line-strong text-brand-500 focus:ring-brand-300">
                                Aktif dan muncul di pilihan
                            </label>
                            <button type="submit" class="btn-primary btn-sm mt-4">Simpan perubahan</button>
                        </form>
                        <x-confirm-form :action="route('finance.accounts.destroy', $account)" title="Hapus rekening ini?" description="Rekening yang sudah punya transaksi tidak dapat dihapus, cukup dinonaktifkan." label="Hapus rekening" class="btn-ghost btn-sm mt-2 text-[var(--danger-text)]" />
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($transfers->total() > 0)
        <section class="card overflow-hidden">
            <h2 class="card-title border-b border-line-soft px-5 py-4">Riwayat pindah dana</h2>
            <div class="divide-y divide-line-soft">
                @foreach ($transfers as $transfer)
                    <div class="flex items-center gap-3 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-1.5 text-[13.5px] font-semibold text-ink">
                                {{ $transfer->fromAccount->name }}<x-icon name="arrow-right" class="h-3.5 w-3.5 text-faint" />{{ $transfer->toAccount->name }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted">{{ $transfer->transfer_date->translatedFormat('d M Y') }}{{ $transfer->notes ? ' · '.$transfer->notes : '' }}</p>
                        </div>
                        <p class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($transfer->nominal) }}</p>
                        <x-confirm-form :action="route('finance.transfers.destroy', $transfer)" title="Hapus catatan pindah dana?" description="Saldo kedua rekening akan kembali seperti sebelum pemindahan ini." label="Hapus" icon-only class="icon-btn text-[var(--danger-text)]" />
                    </div>
                @endforeach
            </div>
            @if ($transfers->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $transfers->links() }}</div>
            @endif
        </section>
    @endif
</div>
@endsection
