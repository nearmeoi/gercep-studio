@extends('layouts.app')

@section('title', 'Cadangan keuangan')
@section('section', 'Keuangan')

@section('content')
@php
    $contracts = $projects->mapWithKeys(fn ($project) => [(string) $project->id => (int) $project->nilai_kontrak]);
@endphp
<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('portal') }}" class="hover:text-subtle">Gercep Studio</a>
                <span>/</span>
                <a href="{{ route('finance.index') }}" class="hover:text-subtle">Keuangan</a>
                <span>/</span>
                <span>Cadangan</span>
            </div>
            <h1 class="mt-2 text-[26px] font-semibold tracking-[-0.03em] text-ink">Cadangan garansi &amp; pajak</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Sisihkan cadangan dari nilai kontrak. Masukkan persentase atau nominal langsung, nominal hasilnya dihitung otomatis.</p>
        </div>
        <a href="{{ route('finance.transactions.index', ['type' => 'alokasi']) }}" class="btn-secondary self-start lg:self-auto">
            <x-icon name="list-checks" class="h-4 w-4" />
            Lihat semua alokasi
        </a>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Total cadangan</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums text-ink">{{ \App\Support\Rupiah::format($totals['all']) }}</p>
            <p class="mt-1.5 text-[10px] text-faint">{{ $totals['count'] }} alokasi tercatat</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Cadangan garansi</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums text-[var(--warning-text)]">{{ \App\Support\Rupiah::format($totals['garansi']) }}</p>
            <p class="mt-1.5 text-[10px] text-faint">Untuk perbaikan pasca serah terima</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-muted">Cadangan pajak</p>
            <p class="mt-2 text-[20px] font-semibold leading-none tabular-nums text-[var(--danger-text)]">{{ \App\Support\Rupiah::format($totals['pajak']) }}</p>
            <p class="mt-1.5 text-[10px] text-faint">Kewajiban pajak yang perlu disisihkan</p>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-12">
        <section class="card overflow-hidden xl:col-span-7">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                <div>
                    <h2 class="card-title">Daftar cadangan</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Alokasi yang sudah tercatat per proyek.</p>
                </div>
                <span class="badge"><x-icon name="shield" class="h-3 w-3" />{{ $entries->count() }} alokasi</span>
            </div>

            @if ($entries->isEmpty())
                <x-empty-state icon="shield" title="Belum ada cadangan" description="Tambahkan cadangan garansi atau pajak dari formulir di samping." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left">
                        <thead>
                            <tr class="table-head">
                                <th class="px-4 py-2.5">Cadangan</th>
                                <th class="px-4 py-2.5">Proyek</th>
                                <th class="px-4 py-2.5 text-right">Persentase</th>
                                <th class="px-4 py-2.5 text-right">Nominal</th>
                                <th class="px-4 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($entries as $entry)
                                <tr class="table-row align-top">
                                    <td class="px-4 py-3">
                                        <p class="text-[12.5px] font-semibold text-ink">{{ $entry->label }}</p>
                                        <p class="mt-0.5 text-[10.5px] text-muted">{{ $entry->category?->name ?? 'Tanpa kategori' }} · {{ $entry->entry_date?->translatedFormat('d M Y') }}</p>
                                        @if ($entry->notes)
                                            <p class="mt-1 max-w-xs text-[10.5px] leading-4 text-faint">{{ $entry->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-[11.5px] text-muted">
                                        @if ($entry->project)
                                            <a href="{{ route('projects.finance', $entry->project) }}" class="font-medium text-subtle hover:text-brand-600">{{ $entry->project->name }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[11.5px] font-medium tabular-nums text-muted">
                                        {{ $entry->percentage !== null ? rtrim(rtrim(number_format((float) $entry->percentage, 2, ',', '.'), '0'), ',').'%' : '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-[12px] font-semibold tabular-nums text-[var(--warning-text)]">{{ \App\Support\Rupiah::format($entry->nominal) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <x-confirm-form
                                            :action="route('finance.reserves.destroy', $entry)"
                                            title="Hapus cadangan ini?"
                                            :description="'Cadangan '.$entry->label.' akan dihapus dari keuangan proyek.'"
                                            label="Hapus"
                                            icon="trash"
                                            icon-only
                                            class="icon-btn text-[var(--danger-text)]"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card p-5 xl:col-span-5">
            <h2 class="card-title">Tambah cadangan</h2>
            <p class="mt-0.5 text-[11px] text-muted">Nilai kontrak proyek menjadi dasar perhitungan persentase.</p>

            <form
                method="POST"
                action="{{ route('finance.reserves.store') }}"
                class="mt-4 space-y-4"
                x-data="{
                    projectId: @js((string) old('project_id', $selectedProject ?? '')),
                    mode: @js(old('mode', 'persen')),
                    percentage: @js((string) old('percentage', '5')),
                    contracts: @js($contracts),
                    get contract() { return Number(this.contracts[this.projectId] || 0); },
                    get computedNominal() {
                        const pct = parseFloat(String(this.percentage).replace(',', '.'));
                        if (!Number.isFinite(pct) || this.contract <= 0) return 0;
                        return Math.round(this.contract * pct / 100);
                    },
                    get formattedComputed() {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(this.computedNominal);
                    }
                }"
            >
                @csrf

                <div>
                    <label for="project_id" class="label">Proyek</label>
                    <select id="project_id" name="project_id" class="select" x-model="projectId" required>
                        <option value="">Pilih proyek</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('project_id', $selectedProject) === (string) $project->id)>
                                {{ $project->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="help-text" x-show="contract > 0" x-cloak>
                        Nilai kontrak: <span class="font-semibold text-ink" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(contract)"></span>
                    </p>
                    <x-field-error name="project_id" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="finance_category_id" class="label">Jenis cadangan</label>
                        <select id="finance_category_id" name="finance_category_id" class="select" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('finance_category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="finance_category_id" />
                    </div>
                    <div>
                        <label for="entry_date" class="label">Tanggal</label>
                        <input id="entry_date" name="entry_date" type="date" class="input tabular-nums" value="{{ old('entry_date', today()->format('Y-m-d')) }}" required>
                        <x-field-error name="entry_date" />
                    </div>
                </div>

                <div>
                    <label for="label" class="label">Label</label>
                    <input id="label" name="label" type="text" class="input" maxlength="160" value="{{ old('label', 'Cadangan garansi') }}" placeholder="Cadangan garansi / pajak" required>
                    <x-field-error name="label" />
                </div>

                <div>
                    <span class="label">Dasar perhitungan</span>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-[12px] font-medium text-subtle transition has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700">
                            <input type="radio" name="mode" value="persen" x-model="mode" class="text-brand-500 focus:ring-brand-300">
                            Persentase
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-[12px] font-medium text-subtle transition has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-700">
                            <input type="radio" name="mode" value="nominal" x-model="mode" class="text-brand-500 focus:ring-brand-300">
                            Nominal
                        </label>
                    </div>
                    <x-field-error name="mode" />
                </div>

                <div x-show="mode === 'persen'" x-cloak>
                    <label for="percentage" class="label">Persentase (%)</label>
                    <input id="percentage" name="percentage" type="number" min="0" max="100" step="0.01" class="input tabular-nums" x-model="percentage" placeholder="5">
                    <p class="mt-1.5 rounded-lg bg-surface-muted px-3 py-2 text-[11px] text-muted">
                        Nominal hasil: <span class="font-semibold text-ink" x-text="formattedComputed"></span>
                    </p>
                    <x-field-error name="percentage" />
                </div>

                <div x-show="mode === 'nominal'" x-cloak>
                    <label for="nominal" class="label">Nominal (Rp)</label>
                    <input id="nominal" name="nominal" type="number" min="0" step="1" class="input tabular-nums" value="{{ old('nominal') }}" placeholder="0">
                    <x-field-error name="nominal" />
                </div>

                <div>
                    <label for="notes" class="label">Catatan</label>
                    <textarea id="notes" name="notes" rows="2" class="textarea min-h-[70px]" maxlength="5000" placeholder="Keterangan cadangan">{{ old('notes') }}</textarea>
                    <x-field-error name="notes" />
                </div>

                <button type="submit" class="btn-primary w-full">
                    <x-icon name="plus" class="h-4 w-4" />
                    Simpan cadangan
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
