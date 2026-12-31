@extends('layouts.app')

@section('title', 'Penggajian')
@section('section', 'Keuangan')

@section('content')
@php $hasSalary = $users->contains(fn ($user) => $user->salary && $user->salary->base_salary + $user->salary->allowance > 0); @endphp
<div class="space-y-5">
    <x-page-header title="Penggajian" :crumbs="['Keuangan' => route('finance.index')]" description="Atur gaji tetap sekali, lalu bayar semua anggota dalam satu langkah tiap bulan." />

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <section class="card overflow-hidden xl:col-span-5">
            <div class="border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Riwayat bulanan</h2>
                <form method="POST" action="{{ route('finance.payroll.store') }}" class="mt-3 flex items-start gap-2">
                    @csrf
                    <div class="flex-1">
                        <input type="month" name="period" value="{{ old('period', $suggestedPeriod) }}" class="input tabular-nums" aria-label="Bulan gaji" required>
                        <x-field-error name="period" />
                    </div>
                    <button type="submit" class="btn-primary shrink-0" @disabled(! $hasSalary)><x-icon name="plus" class="h-4 w-4" />Siapkan gaji</button>
                </form>
                @unless ($hasSalary)
                    <p class="help-text">Isi gaji tetap minimal satu anggota lebih dulu.</p>
                @endunless
            </div>
            @if ($runs->isEmpty())
                <x-empty-state icon="banknote" title="Belum ada penggajian" description="Setiap bulan tersimpan di sini lengkap dengan slip tiap anggota." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($runs as $run)
                        <a href="{{ route('finance.payroll.show', $run) }}" class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-surface-muted">
                            <div class="min-w-0 flex-1">
                                <p class="text-[13.5px] font-semibold text-ink">{{ $run->period_label }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $run->items_count }} anggota</p>
                            </div>
                            <x-status-badge type="payroll" :status="$run->status" />
                            <p class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($run->items_sum_net) }}</p>
                        </a>
                    @endforeach
                </div>
                @if ($runs->hasPages())
                    <div class="border-t border-line-soft px-5 py-3">{{ $runs->links() }}</div>
                @endif
            @endif
        </section>

        <section class="card overflow-hidden xl:col-span-7">
            <div class="border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Gaji tetap anggota</h2>
                <p class="mt-0.5 text-xs text-muted">Kosongkan bila anggota tidak digaji bulanan. Hanya tim keuangan yang melihat halaman ini.</p>
            </div>
            <form method="POST" action="{{ route('finance.payroll.salaries') }}">
                @csrf
                @method('PUT')
                <div class="divide-y divide-line-soft">
                    @foreach ($users as $user)
                        <div class="grid items-center gap-2.5 px-5 py-3 sm:grid-cols-[minmax(0,1fr)_130px_130px_minmax(0,1fr)]">
                            <p class="truncate text-[13.5px] font-semibold text-ink">{{ $user->name }}</p>
                            <div>
                                <label class="help-text mt-0" for="base-{{ $user->id }}">Gaji pokok</label>
                                <input id="base-{{ $user->id }}" type="number" min="0" step="1" name="salaries[{{ $user->id }}][base_salary]" value="{{ old('salaries.'.$user->id.'.base_salary', $user->salary?->base_salary ?: '') }}" class="input tabular-nums" placeholder="0">
                            </div>
                            <div>
                                <label class="help-text mt-0" for="allowance-{{ $user->id }}">Tunjangan</label>
                                <input id="allowance-{{ $user->id }}" type="number" min="0" step="1" name="salaries[{{ $user->id }}][allowance]" value="{{ old('salaries.'.$user->id.'.allowance', $user->salary?->allowance ?: '') }}" class="input tabular-nums" placeholder="0">
                            </div>
                            <div>
                                <label class="help-text mt-0" for="bank-{{ $user->id }}">Rekening penerima</label>
                                <input id="bank-{{ $user->id }}" type="text" maxlength="160" name="salaries[{{ $user->id }}][bank_detail]" value="{{ old('salaries.'.$user->id.'.bank_detail', $user->salary?->bank_detail) }}" class="input" placeholder="BCA 123456">
                            </div>
                        </div>
                    @endforeach
                </div>
                @foreach (array_unique($errors->getBag('salaries')->all()) as $message)
                    <p class="error-text px-5">{{ $message }}</p>
                @endforeach
                <div class="flex justify-end border-t border-line-soft px-5 py-4">
                    <button type="submit" class="btn-secondary"><x-icon name="check" class="h-4 w-4" />Simpan gaji tetap</button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
