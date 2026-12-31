@extends('layouts.app')

@section('title', 'Pengajuan biaya tim')
@section('section', 'Keuangan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Pengajuan biaya tim" :crumbs="['Keuangan' => route('finance.index')]" description="Periksa buktinya, setujui, lalu ganti uangnya dari rekening perusahaan." />

    @if ($errors->any())
        <div class="card border-l-4 border-l-danger p-4">
            @foreach ($errors->all() as $message)
                <p class="text-[13.5px] font-medium text-[var(--danger-text)]">{{ $message }}</p>
            @endforeach
        </div>
    @endif

    <section class="card overflow-hidden">
        <div class="border-b border-line-soft px-5 py-4">
            <x-filter-tabs :options="collect(\App\Models\ExpenseClaim::STATUSES)->map(fn ($label, $key) => $label.(($counts[$key] ?? 0) > 0 ? ' ('.$counts[$key].')' : ''))->all()" :current="$status" route="finance.claims.index" />
        </div>
        @if ($claims->isEmpty())
            <x-empty-state icon="clipboard" title="Tidak ada pengajuan di sini" description="Anggota tim mengajukan penggantian biaya dari Beranda." />
        @else
            <div class="divide-y divide-line-soft">
                @foreach ($claims as $claim)
                    @php $canDecide = $claim->canBeDecidedBy(auth()->user()); @endphp
                    <div class="px-5 py-4" x-data="{ panel: null }">
                        <div class="flex items-start gap-3">
                            <x-avatar :user="$claim->user" size="h-9 w-9" text="text-xs" />
                            <div class="min-w-0 flex-1">
                                <p class="text-[13.5px] font-semibold text-ink">{{ $claim->title }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $claim->user->name }} · {{ $claim->expense_date->translatedFormat('d M Y') }} · {{ $claim->project?->name ?? 'Biaya umum' }}</p>
                                @if ($claim->notes)
                                    <p class="mt-1.5 whitespace-pre-line text-xs leading-5 text-subtle">{{ $claim->notes }}</p>
                                @endif
                                @if ($claim->decider)
                                    <p class="mt-1.5 text-xs text-muted">Diputuskan {{ $claim->decider->name }}, {{ $claim->decided_at->translatedFormat('d M Y') }}{{ $claim->decision_note ? ': '.$claim->decision_note : '' }}</p>
                                @endif
                            </div>
                            <p class="shrink-0 text-[14px] font-bold tabular-nums text-ink">{{ \App\Support\Rupiah::format($claim->nominal) }}</p>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 pl-12">
                            @if ($claim->proof_path)
                                <a href="{{ route('claims.proof', $claim) }}" class="btn-secondary btn-sm"><x-icon name="download" class="h-3.5 w-3.5" />Bukti</a>
                            @endif
                            @if ($claim->isPending() && $canDecide)
                                <form method="POST" action="{{ route('finance.claims.decide', $claim) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="disetujui">
                                    <button type="submit" class="btn-primary btn-sm"><x-icon name="check" class="h-3.5 w-3.5" />Setujui</button>
                                </form>
                            @elseif ($claim->isPending())
                                <span class="text-xs text-muted">Pengajuan sendiri diputuskan oleh orang lain.</span>
                            @endif
                            @if ($claim->status === 'disetujui')
                                <button type="button" class="btn-primary btn-sm" @click="panel = panel === 'pay' ? null : 'pay'"><x-icon name="banknote" class="h-3.5 w-3.5" />Ganti uangnya</button>
                            @endif
                            @if ($canDecide)
                                <button type="button" class="btn-ghost btn-sm" @click="panel = panel === 'reject' ? null : 'reject'">Tolak</button>
                            @endif
                        </div>
                        @if ($claim->status === 'disetujui')
                            <div x-show="panel === 'pay'" x-cloak class="mt-3 max-w-md rounded-xl border border-line-soft bg-surface-muted p-4 sm:ml-12">
                                <x-finance.payment-form :action="route('finance.claims.pay', $claim)" :nominal="$claim->nominal" :accounts="$accounts" fixed label="Catat sudah diganti" />
                            </div>
                        @endif
                        @if ($canDecide)
                            <form x-show="panel === 'reject'" x-cloak method="POST" action="{{ route('finance.claims.decide', $claim) }}" class="mt-3 flex max-w-lg flex-col gap-2 sm:ml-12 sm:flex-row">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="ditolak">
                                <input type="text" name="decision_note" maxlength="255" required class="input flex-1" placeholder="Alasan, misalnya nota kurang jelas" aria-label="Alasan penolakan">
                                <button type="submit" class="btn-danger shrink-0">Tolak pengajuan</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($claims->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $claims->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
