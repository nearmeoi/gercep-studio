@extends('layouts.app')

@section('title', 'Kontrak')
@section('section', 'Perusahaan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Kontrak" :crumbs="['Perusahaan' => route('attendances.index')]" description="Perjanjian dengan klien, vendor, dan karyawan. Diingatkan 30 hari sebelum berakhir.">
        <a href="{{ route('contracts.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah kontrak</a>
    </x-page-header>

    <section class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line-soft px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <x-filter-tabs :options="['' => 'Semua'] + \App\Models\Contract::DISPLAY_STATUSES" :current="$status" route="contracts.index" :query="['q' => $term]" />
            <x-search-box :action="route('contracts.index')" :value="$term" placeholder="Cari kontrak..." :hidden="['status' => $status]" />
        </div>
        @if ($contracts->isEmpty())
            <x-empty-state icon="file-text" title="Tidak ada kontrak di sini" description="Simpan berkas perjanjian di satu tempat supaya tanggal berakhirnya tidak terlewat." />
        @else
            <div class="divide-y divide-line-soft">
                @foreach ($contracts as $contract)
                    <a href="{{ route('contracts.show', $contract) }}" class="group flex items-center gap-4 px-5 py-3.5 transition hover:bg-surface-muted">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $contract->title }}</p>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $contract->party_name }} · {{ \App\Models\Contract::PARTY_TYPES[$contract->party_type] }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-4">
                            <x-status-badge type="contract" :status="$contract->display_status" />
                            <span class="text-right text-xs text-muted sm:w-36">{{ $contract->end_date ? 'Sampai '.$contract->end_date->translatedFormat('d M Y') : 'Tanpa batas waktu' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
            @if ($contracts->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $contracts->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
