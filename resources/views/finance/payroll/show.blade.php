@extends('layouts.app')

@section('title', 'Gaji '.$run->period_label)
@section('section', 'Keuangan')

@section('content')
@php $total = $run->items->sum('net'); @endphp
<div class="space-y-5">
    <x-page-header :title="'Gaji '.$run->period_label" :crumbs="['Keuangan' => route('finance.index'), 'Penggajian' => route('finance.payroll.index')]" :description="$run->isDraft() ? 'Periksa bonus dan potongan sebelum dibayar.' : 'Dibayar '.$run->paid_date->translatedFormat('d F Y').' dari '.$run->account?->name.'.'">
        <x-slot:badge><x-status-badge type="payroll" :status="$run->status" /></x-slot:badge>
        @if ($run->isDraft())
            <x-confirm-form :action="route('finance.payroll.destroy', $run)" title="Hapus draf penggajian?" description="Belum ada uang yang keluar. Anda bisa menyiapkannya lagi kapan saja." label="Hapus draf" />
        @else
            @can('reopen-payroll')
                <x-confirm-form method="POST" :action="route('finance.payroll.reopen', $run)" title="Batalkan pembayaran gaji?" description="Semua transaksi gaji bulan ini dihapus, saldo rekening kembali, dan slip ditarik dari anggota." confirm-label="Batalkan pembayaran" label="Batalkan pembayaran" icon="refresh" />
            @endcan
        @endif
    </x-page-header>

    @if ($run->isDraft() && $manualCount > 0)
        <div class="card flex items-start gap-3 p-4">
            <span class="badge badge-amber h-9 w-9 shrink-0 justify-center px-0"><x-icon name="alert-triangle" class="h-4 w-4" /></span>
            <p class="text-[13.5px] leading-5 text-subtle"><span class="font-semibold text-ink">Sudah ada {{ $manualCount }} transaksi gaji manual bulan ini</span>, senilai {{ \App\Support\Rupiah::format($manualTotal) }}. Pastikan anggota yang sama tidak dibayar dua kali.</p>
        </div>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <section class="card overflow-hidden xl:col-span-8">
            @if ($run->isDraft())
                <form id="payroll-form" method="POST" action="{{ route('finance.payroll.update', $run) }}">
                    @csrf
                    @method('PUT')
                    <div class="divide-y divide-line-soft">
                        @foreach ($run->items as $item)
                            <div class="px-5 py-4" x-data="{ base: {{ $item->base_salary }}, allowance: {{ $item->allowance }}, bonus: {{ $item->bonus }}, deduction: {{ $item->deduction }}, get net() { return Math.max(0, (+this.base || 0) + (+this.allowance || 0) + (+this.bonus || 0) - (+this.deduction || 0)); } }">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="min-w-0 truncate text-[13.5px] font-semibold text-ink">{{ $item->user->name }}</p>
                                    <p class="shrink-0 text-[14px] font-bold tabular-nums text-ink" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(net)">{{ \App\Support\Rupiah::format($item->net) }}</p>
                                </div>
                                <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                    @foreach (['base_salary' => ['Gaji pokok', 'base'], 'allowance' => ['Tunjangan', 'allowance'], 'bonus' => ['Bonus', 'bonus'], 'deduction' => ['Potongan', 'deduction']] as $field => [$label, $model])
                                        <div>
                                            <label class="help-text mt-0" for="{{ $field }}-{{ $item->id }}">{{ $label }}</label>
                                            <input id="{{ $field }}-{{ $item->id }}" type="number" min="0" step="1" name="items[{{ $item->id }}][{{ $field }}]" x-model="{{ $model }}" value="{{ $item->{$field} }}" class="input tabular-nums">
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-2.5 flex items-center gap-2">
                                    <input type="text" maxlength="255" name="items[{{ $item->id }}][notes]" value="{{ $item->notes }}" class="input flex-1" placeholder="Catatan di slip, misalnya bonus proyek" aria-label="Catatan slip {{ $item->user->name }}">
                                    <button type="submit" form="remove-{{ $item->id }}" class="icon-btn text-[var(--danger-text)]" title="Keluarkan dari bulan ini" aria-label="Keluarkan {{ $item->user->name }}"><x-icon name="x" class="h-4 w-4" /></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @foreach (array_unique($errors->get('items.*') ? collect($errors->get('items.*'))->flatten()->all() : []) as $message)
                        <p class="error-text px-5">{{ $message }}</p>
                    @endforeach
                    <div class="flex justify-end border-t border-line-soft px-5 py-4">
                        <button type="submit" class="btn-secondary"><x-icon name="check" class="h-4 w-4" />Simpan perubahan</button>
                    </div>
                </form>
                @foreach ($run->items as $item)
                    <form id="remove-{{ $item->id }}" method="POST" action="{{ route('finance.payroll.items.destroy', [$run, $item]) }}" class="hidden">@csrf @method('DELETE')</form>
                @endforeach
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($run->items as $item)
                        <a href="{{ route('payslips.show', $item) }}" class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-surface-muted">
                            <x-avatar :user="$item->user" size="h-8 w-8" text="text-[10px]" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13.5px] font-semibold text-ink">{{ $item->user->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $item->notes ?: 'Buka slip' }}</p>
                            </div>
                            <p class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($item->net) }}</p>
                            <x-icon name="chevron-right" class="h-3.5 w-3.5 text-faint" />
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="card p-5 xl:col-span-4">
            <p class="text-xs font-semibold text-muted">Total gaji tersimpan</p>
            <p class="mt-1 text-[24px] font-bold tabular-nums text-ink">{{ \App\Support\Rupiah::format($total) }}</p>
            <p class="mt-1 text-xs text-muted">{{ $run->items->count() }} anggota</p>
            @if ($run->isDraft() && $total > 0)
                <form method="POST" action="{{ route('finance.payroll.pay', $run) }}" class="mt-5 flex flex-col gap-3.5 border-t border-line-soft pt-5">
                    @csrf
                    <div>
                        <label for="account_id" class="label">Bayar dari</label>
                        <select id="account_id" name="account_id" class="select" required>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="account_id" />
                    </div>
                    <div>
                        <label for="entry_date" class="label">Tanggal bayar</label>
                        <input id="entry_date" name="entry_date" type="date" max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="input tabular-nums" required>
                        <x-field-error name="entry_date" />
                    </div>
                    <button type="submit" class="btn-primary w-full" @disabled($accounts->isEmpty())><x-icon name="banknote" class="h-4 w-4" />Tandai gaji sudah dibayar</button>
                    <p class="text-xs leading-5 text-muted">Simpan perubahan dulu. Aplikasi mencatat pengeluaran, transfernya tetap Anda lakukan di bank.</p>
                </form>
            @endif
        </aside>
    </div>
</div>
@endsection
