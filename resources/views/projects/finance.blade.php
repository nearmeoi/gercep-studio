@extends('layouts.app')

@section('title', 'Keuangan · '.$project->name)
@section('section', 'Proyek')

@php
    $contract = (float) $finance->contract_value;
    $received = (float) $finance->amount_received;
    $cost = (float) $finance->cost_value;
    $outstanding = max(0, $contract - $received);
    $margin = $contract - $cost;
    $paidPercent = $contract > 0 ? min(100, round(($received / $contract) * 100)) : 0;
    $marginPercent = $contract > 0 ? round(($margin / $contract) * 100, 1) : 0;
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="max-w-[220px] truncate hover:text-subtle">{{ $project->name }}</a>
            <span>/</span>
            <span>Keuangan</span>
        </div>
        <div class="mt-2 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Keuangan proyek</h1>
                    <span class="badge badge-gray"><x-icon name="lock" class="h-2.5 w-2.5" />Hanya admin</span>
                </div>
                <p class="mt-1 text-[13px] text-muted">Nilai kontrak, pembayaran masuk, biaya, dan margin proyek.</p>
            </div>
            <a href="{{ route('projects.show', $project) }}" class="btn-secondary self-start lg:self-auto">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Kembali ke proyek
            </a>
        </div>
    </div>

    <x-project-tabs :project="$project" />

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" data-tour="project-finance">
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Nilai kontrak</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums text-ink">Rp {{ number_format($contract, 0, ',', '.') }}</p>
            <p class="mt-1.5 text-[10px] text-faint">Nilai kesepakatan proyek</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Sudah diterima</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums text-emerald-600">Rp {{ number_format($received, 0, ',', '.') }}</p>
            <p class="mt-1.5 text-[10px] text-faint">{{ $paidPercent }}% dari kontrak</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Sisa tagihan</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums {{ $outstanding > 0 ? 'text-amber-600' : 'text-ink' }}">Rp {{ number_format($outstanding, 0, ',', '.') }}</p>
            <p class="mt-1.5 text-[10px] text-faint">{{ $outstanding > 0 ? 'Menunggu pembayaran' : 'Lunas' }}</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Margin kotor</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums {{ $margin >= 0 ? 'text-ink' : 'text-[#AE2E24]' }}">Rp {{ number_format($margin, 0, ',', '.') }}</p>
            <p class="mt-1.5 text-[10px] text-faint">{{ $marginPercent }}% dari kontrak</p>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <section class="card overflow-hidden">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Rincian pembayaran</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Perbarui saat kontrak, pembayaran, atau biaya berubah.</p>
                </div>
                <form method="POST" action="{{ route('projects.finance.update', $project) }}" class="space-y-4 px-5 py-5">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="contract_value" class="label">Nilai kontrak (Rp)</label>
                            <input id="contract_value" name="contract_value" type="number" min="0" step="0.01" value="{{ old('contract_value', $contract) }}" class="input tabular-nums">
                            @error('contract_value')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="amount_received" class="label">Jumlah diterima (Rp)</label>
                            <input id="amount_received" name="amount_received" type="number" min="0" step="0.01" value="{{ old('amount_received', $received) }}" class="input tabular-nums">
                            @error('amount_received')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="cost_value" class="label">Biaya proyek (Rp)</label>
                            <input id="cost_value" name="cost_value" type="number" min="0" step="0.01" value="{{ old('cost_value', $cost) }}" class="input tabular-nums">
                            @error('cost_value')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="notes" class="label">Catatan internal</label>
                            <input id="notes" name="notes" type="text" value="{{ old('notes', $finance->notes) }}" maxlength="5000" class="input" placeholder="Termin, vendor, atau catatan lain">
                            @error('notes')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-line-soft pt-4">
                        <p class="text-[10px] leading-4 text-faint">Data keuangan tidak pernah ditampilkan di halaman publik.</p>
                        <button type="submit" class="btn-primary shrink-0">
                            <x-icon name="check" class="h-4 w-4" />
                            Simpan keuangan
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div class="space-y-4 xl:col-span-4">
            <section class="card p-5">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Status pembayaran</p>
                <p class="mt-2 text-[13px] font-semibold text-ink">{{ $paidPercent }}% diterima</p>
                <div class="mt-2.5">
                    <x-progress-bar :value="$paidPercent" height="h-1.5" />
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 border-t border-line-soft pt-3.5 text-[10.5px]">
                    <div>
                        <p class="text-faint">Diterima</p>
                        <p class="mt-0.5 font-semibold tabular-nums text-ink">{{ $paidPercent }}%</p>
                    </div>
                    <div>
                        <p class="text-faint">Sisa</p>
                        <p class="mt-0.5 font-semibold tabular-nums text-ink">Rp {{ number_format($outstanding, 0, ',', '.') }}</p>
                    </div>
                </div>
            </section>

            <section class="card p-5">
                <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Terakhir diperbarui</p>
                <p class="mt-2 text-[12px] font-semibold text-ink">{{ $finance->updater?->name ?? 'Belum pernah diubah' }}</p>
                <p class="mt-0.5 text-[10.5px] text-faint">{{ $finance->updated_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
                <div class="mt-4 flex items-start gap-2 rounded-lg bg-surface-muted p-3">
                    <x-icon name="shield" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-faint" />
                    <p class="text-[10px] leading-4 text-muted">Hanya Superadmin dan Direktur/Admin yang dapat melihat dan mengubah data ini.</p>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
