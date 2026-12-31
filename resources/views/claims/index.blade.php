@extends('layouts.app')

@section('title', 'Pengajuan biaya')
@section('section', 'Beranda')

@section('content')
<div class="space-y-5">
    <x-page-header title="Pengajuan biaya" description="Terlanjur membayar kebutuhan kantor atau proyek? Ajukan di sini supaya uang Anda diganti." />

    <div class="grid items-start gap-4 lg:grid-cols-12">
        <section class="card p-5 lg:order-last lg:col-span-5">
            <h2 class="card-title">Ajukan penggantian</h2>
            <form method="POST" action="{{ route('claims.store') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3.5">
                @csrf
                <div>
                    <label for="title" class="label">Beli apa</label>
                    <input id="title" name="title" type="text" maxlength="160" class="input" value="{{ old('title') }}" placeholder="Contoh: Kabel HDMI untuk presentasi" required>
                    <x-field-error name="title" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="nominal" class="label">Nominal (Rp)</label>
                        <input id="nominal" name="nominal" type="number" min="1" step="1" class="input tabular-nums" value="{{ old('nominal') }}" required>
                        <x-field-error name="nominal" />
                    </div>
                    <div>
                        <label for="expense_date" class="label">Tanggal belanja</label>
                        <input id="expense_date" name="expense_date" type="date" max="{{ today()->format('Y-m-d') }}" class="input tabular-nums" value="{{ old('expense_date', today()->format('Y-m-d')) }}" required>
                        <x-field-error name="expense_date" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="project_id" class="label">Untuk proyek</label>
                        <select id="project_id" name="project_id" class="select">
                            <option value="">Bukan proyek</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((int) old('project_id') === $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="project_id" />
                    </div>
                    <div>
                        <label for="finance_category_id" class="label">Jenis biaya</label>
                        <select id="finance_category_id" name="finance_category_id" class="select">
                            <option value="">Belum tahu</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('finance_category_id') === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="finance_category_id" />
                    </div>
                </div>
                <div>
                    <label for="proof" class="label">Foto struk atau nota</label>
                    <input id="proof" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="input file-input" required>
                    <x-field-error name="proof" />
                </div>
                <div>
                    <label for="notes" class="label">Catatan (opsional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="2000" class="textarea min-h-[64px]" placeholder="Contoh: transfer ke BCA 123456 a.n. saya">{{ old('notes') }}</textarea>
                    <x-field-error name="notes" />
                </div>
                <button type="submit" class="btn-primary w-full"><x-icon name="send" class="h-4 w-4" />Kirim pengajuan</button>
            </form>
        </section>

        <section class="card overflow-hidden lg:col-span-7">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <h2 class="card-title">Pengajuan saya</h2>
                @if ($waiting > 0)
                    <span class="text-xs text-muted">Belum diganti <span class="font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($waiting) }}</span></span>
                @endif
            </div>
            @if ($claims->isEmpty())
                <x-empty-state icon="receipt" title="Belum ada pengajuan" description="Simpan struknya, isi formulir, dan tim keuangan akan menindaklanjuti." />
            @else
                <div class="divide-y divide-line-soft">
                    @foreach ($claims as $claim)
                        <div class="px-5 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[13.5px] font-semibold text-ink">{{ $claim->title }}</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $claim->expense_date->translatedFormat('d M Y') }}{{ $claim->project ? ' · '.$claim->project->name : '' }}</p>
                                </div>
                                <p class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($claim->nominal) }}</p>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                <x-status-badge type="claim" :status="$claim->status" />
                                @if ($claim->proof_path)
                                    <a href="{{ route('claims.proof', $claim) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Lihat bukti</a>
                                @endif
                                @if ($claim->isPending())
                                    <x-confirm-form :action="route('claims.destroy', $claim)" title="Tarik pengajuan ini?" description="Pengajuan dan bukti yang diunggah akan dihapus." confirm-label="Tarik" label="Tarik kembali" icon="x" class="inline-flex items-center gap-1 text-xs font-semibold text-muted hover:text-[var(--danger-text)]" />
                                @endif
                            </div>
                            @if ($claim->decision_note)
                                <p class="mt-2 rounded-lg bg-surface-muted px-3 py-2 text-xs leading-5 text-subtle">{{ $claim->decision_note }}</p>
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
</div>
@endsection
