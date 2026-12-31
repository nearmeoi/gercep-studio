@extends('layouts.app')

@section('title', 'Inventaris')
@section('section', 'Perusahaan')

@section('content')
<div class="space-y-5">
    <x-page-header title="Inventaris" :crumbs="['Perusahaan' => route('attendances.index')]" :description="'Barang milik perusahaan dan siapa yang memegangnya.'.($totalValue ? ' Total nilai beli '.\App\Support\Rupiah::format($totalValue).'.' : '')">
        @can('manage-assets')
            <a href="{{ route('assets.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah barang</a>
        @endcan
    </x-page-header>

    <section class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line-soft px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <x-filter-tabs :options="['' => 'Semua', 'baik' => 'Baik', 'perlu_servis' => 'Perlu servis', 'rusak' => 'Rusak', 'dilepas' => 'Tidak dipakai']" :current="$condition" route="assets.index" param="kondisi" :query="['q' => $term, 'milik' => $mine ? 1 : null]" />
            <div class="flex items-center gap-2">
                <a href="{{ route('assets.index', array_filter(['milik' => $mine ? null : 1, 'kondisi' => $condition, 'q' => $term])) }}" class="{{ $mine ? 'btn-primary' : 'btn-secondary' }} shrink-0" @if ($mine) aria-current="true" @endif><x-icon name="user" class="h-4 w-4" />Saya pegang</a>
                <x-search-box :action="route('assets.index')" :value="$term" placeholder="Cari barang..." :hidden="['kondisi' => $condition, 'milik' => $mine ? 1 : null]" />
            </div>
        </div>
        @if ($assets->isEmpty())
            <x-empty-state icon="package" title="Tidak ada barang di sini" :description="$mine ? 'Anda belum memegang barang perusahaan.' : 'Laptop, monitor, atau kamera yang dicatat akan muncul di sini.'" />
        @else
            <div class="divide-y divide-line-soft">
                @foreach ($assets as $asset)
                    <a href="{{ route('assets.show', $asset) }}" class="group flex items-center gap-3.5 px-5 py-3.5 transition hover:bg-surface-muted">
                        <span class="icon-tile"><x-icon name="package" class="h-4 w-4" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $asset->name }}</p>
                            <p class="mt-0.5 truncate text-xs text-muted">{{ $asset->code }} · {{ $asset->category }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-4">
                            <x-status-badge type="asset" :status="$asset->condition" />
                            <span class="max-w-[130px] truncate text-right text-xs text-subtle sm:w-36">{{ $asset->holder?->name ?? 'Di kantor' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
            @if ($assets->hasPages())
                <div class="border-t border-line-soft px-5 py-3">{{ $assets->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
