@extends('layouts.app')

@section('title', 'Kategori keuangan')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Beranda</a>
                <span>/</span>
                <a href="{{ route('finance.index') }}" class="hover:text-subtle">Keuangan</a>
                <span>/</span>
                <span>Kategori</span>
            </div>
            <h1 class="mt-2 text-[26px] font-semibold tracking-[-0.03em] text-ink">Kategori keuangan</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Kelompokkan transaksi agar laporan arus kas dan pengeluaran per kategori tetap rapi.</p>
        </div>
        <a href="{{ route('finance.transactions.index') }}" class="btn-secondary self-start lg:self-auto">
            <x-icon name="list-checks" class="h-4 w-4" />
            Lihat transaksi
        </a>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <section class="card overflow-hidden xl:col-span-8">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Daftar kategori</h2>
                    <p class="mt-0.5 text-xs text-muted">{{ $categories->count() }} kategori tersedia.</p>
                </div>
                <span class="badge"><x-icon name="layers" class="h-3 w-3" />Kategori</span>
            </div>

            @if ($categories->isEmpty())
                <x-empty-state icon="layers" title="Belum ada kategori" description="Tambahkan kategori pertama dari formulir di samping." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($categories as $category)
                        <div class="px-5 py-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[13px] font-semibold text-ink">{{ $category->name }}</p>
                                        <span class="badge">{{ $category->kind_label }}</span>
                                        @if ($category->exclude_from_profit)
                                            <span class="badge badge-amber">Di luar laba rugi</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs text-muted">
                                        {{ number_format($category->entries_count, 0, ',', '.') }} transaksi
                                        <span class="text-faint">·</span>
                                        Total {{ \App\Support\Rupiah::format($category->entries_sum_nominal ?? 0) }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-1">
                                    <button type="button" class="btn-secondary btn-sm" @click="$refs['edit-{{ $category->id }}'].classList.toggle('hidden')">
                                        <x-icon name="pencil" class="h-3.5 w-3.5" />
                                        Ubah
                                    </button>
                                    <x-confirm-form
                                        :action="route('finance.categories.destroy', $category)"
                                        title="Hapus kategori ini?"
                                        :description="'Kategori '.$category->name.' hanya dapat dihapus jika tidak dipakai transaksi.'"
                                        label="Hapus"
                                        icon="trash"
                                        icon-only
                                        class="icon-btn text-[var(--danger-text)]"
                                    />
                                </div>
                            </div>

                            <form
                                x-ref="edit-{{ $category->id }}"
                                method="POST"
                                action="{{ route('finance.categories.update', $category) }}"
                                class="mt-3 hidden grid gap-2 rounded-lg border border-line-soft bg-surface-muted p-3 sm:grid-cols-[1fr_180px_auto]"
                            >
                                @csrf
                                @method('PUT')
                                <input name="name" type="text" value="{{ $category->name }}" class="input" maxlength="80" required aria-label="Nama kategori">
                                <select name="kind" class="select" aria-label="Jenis kategori">
                                    @foreach (\App\Models\FinanceCategory::KINDS as $value => $label)
                                        <option value="{{ $value }}" @selected($category->kind === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-primary btn-sm">Simpan</button>
                                <label class="flex items-center gap-2 text-xs text-subtle sm:col-span-3">
                                    <input type="checkbox" name="exclude_from_profit" value="1" @checked($category->exclude_from_profit) class="h-4 w-4 rounded border-line-strong text-brand-500 focus:ring-brand-300">
                                    Jangan hitung sebagai laba rugi (modal, pinjaman, cicilan pokok)
                                </label>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card p-5 xl:col-span-4">
            <h2 class="card-title">Tambah kategori</h2>
            <p class="mt-0.5 text-xs text-muted">Kategori baru langsung tersedia saat mencatat transaksi.</p>

            <form method="POST" action="{{ route('finance.categories.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="name" class="label">Nama kategori</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" class="input" maxlength="80" placeholder="Contoh: Peralatan studio" required>
                    <x-field-error name="name" />
                </div>

                <div>
                    <label for="kind" class="label">Jenis</label>
                    <select id="kind" name="kind" class="select" required>
                        @foreach (\App\Models\FinanceCategory::KINDS as $value => $label)
                            <option value="{{ $value }}" @selected(old('kind', \App\Models\FinanceCategory::KIND_MASUK) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="kind" />
                </div>

                <label class="flex items-start gap-2 text-xs leading-5 text-subtle">
                    <input type="checkbox" name="exclude_from_profit" value="1" @checked(old('exclude_from_profit')) class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-500 focus:ring-brand-300">
                    Jangan hitung sebagai laba rugi (modal, pinjaman, cicilan pokok)
                </label>

                <button type="submit" class="btn-primary w-full">
                    <x-icon name="plus" class="h-4 w-4" />
                    Simpan kategori
                </button>
            </form>

            <div class="mt-5 flex items-start gap-2 rounded-lg bg-surface-muted p-3">
                <x-icon name="lock" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                <p class="text-xs leading-4 text-muted">Kategori yang sudah dipakai transaksi dikunci dari penghapusan agar riwayat keuangan tidak kehilangan konteks.</p>
            </div>
        </section>
    </div>
</div>
@endsection
