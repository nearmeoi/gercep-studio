@extends('layouts.app')

@section('title', $asset->name)
@section('section', 'Perusahaan')

@section('content')
<div class="space-y-5">
    <x-page-header :title="$asset->name" :crumbs="['Perusahaan' => route('attendances.index'), 'Inventaris' => route('assets.index')]" :description="$asset->code.' · '.$asset->category">
        <x-slot:badge><x-status-badge type="asset" :status="$asset->condition" /></x-slot:badge>
        @can('manage-assets')
            <a href="{{ route('assets.edit', $asset) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Ubah</a>
            <x-confirm-form :action="route('assets.destroy', $asset)" title="Hapus barang ini?" description="Riwayatnya ikut terhapus. Bila barang hanya sudah tidak dipakai, cukup ubah kondisinya." label="Hapus" />
        @endcan
    </x-page-header>

    <div class="grid items-start gap-4 lg:grid-cols-12">
        <div class="space-y-4 lg:col-span-7">
            <section class="card p-5">
                <x-detail-list :items="[
                    'Dipegang oleh' => $asset->holder?->name ?? 'Di kantor',
                    'Nomor seri' => $asset->serial_number,
                    'Tanggal beli' => $asset->purchase_date?->translatedFormat('d F Y'),
                    'Harga beli' => auth()->user()->can('manage-assets') && $asset->purchase_price ? \App\Support\Rupiah::format($asset->purchase_price) : null,
                ]" />
                @if ($asset->notes)
                    <p class="mt-4 whitespace-pre-line border-t border-line-soft pt-4 text-[13.5px] leading-5 text-muted">{{ $asset->notes }}</p>
                @endif
            </section>
            <section class="card overflow-hidden">
                <h2 class="card-title border-b border-line-soft px-5 py-4">Riwayat</h2>
                <div class="divide-y divide-line-soft">
                    @foreach ($logs as $log)
                        <div class="flex items-start justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="text-[13.5px] font-semibold text-ink">{{ $log->holder?->name ?? 'Di kantor' }} · {{ \App\Models\Asset::CONDITIONS[$log->condition] }}</p>
                                @if ($log->note)
                                    <p class="mt-0.5 text-xs leading-5 text-subtle">{{ $log->note }}</p>
                                @endif
                            </div>
                            <p class="shrink-0 text-right text-xs text-muted">{{ $log->created_at->translatedFormat('d M Y') }}<br>{{ $log->creator?->name }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
        @can('manage-assets')
            <aside class="card p-5 lg:col-span-5">
                <h2 class="card-title">Serah terima atau perubahan kondisi</h2>
                <form method="POST" action="{{ route('assets.transfer', $asset) }}" class="mt-4 flex flex-col gap-3.5">
                    @csrf
                    @include('company.assets._handover')
                    <div>
                        <label for="note" class="label">Catatan (opsional)</label>
                        <input id="note" name="note" type="text" maxlength="255" class="input" value="{{ old('note') }}" placeholder="Contoh: dipinjam untuk syuting">
                        <x-field-error name="note" />
                    </div>
                    <button type="submit" class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" />Catat perubahan</button>
                </form>
            </aside>
        @endcan
    </div>
</div>
@endsection
