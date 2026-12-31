@extends('layouts.app')

@section('title', $asset->exists ? 'Ubah '.$asset->code : 'Tambah barang')
@section('section', 'Perusahaan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header :title="$asset->exists ? 'Ubah '.$asset->code : 'Tambah barang'" :crumbs="['Perusahaan' => route('attendances.index'), 'Inventaris' => route('assets.index')]" :description="$asset->exists ? 'Pemegang dan kondisi diubah dari halaman barang agar riwayatnya tercatat.' : 'Kode barang dibuat otomatis.'" />

    <form method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" class="card flex flex-col gap-5 p-5 sm:p-6">
        @csrf
        @if ($asset->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Nama barang</label>
                <input id="name" name="name" type="text" maxlength="120" class="input" value="{{ old('name', $asset->name) }}" placeholder="Contoh: MacBook Air M3" required>
                <x-field-error name="name" />
            </div>
            <div>
                <label for="category" class="label">Kategori</label>
                <input id="category" name="category" type="text" maxlength="60" list="categories" class="input" value="{{ old('category', $asset->category) }}" required>
                <datalist id="categories">@foreach ($categories as $category)<option value="{{ $category }}"></option>@endforeach</datalist>
                <x-field-error name="category" />
            </div>
            @unless ($asset->exists)
                @include('company.assets._handover')
            @endunless
            <div>
                <label for="serial_number" class="label">Nomor seri (opsional)</label>
                <input id="serial_number" name="serial_number" type="text" maxlength="120" class="input" value="{{ old('serial_number', $asset->serial_number) }}">
                <x-field-error name="serial_number" />
            </div>
            <div>
                <label for="purchase_date" class="label">Tanggal beli (opsional)</label>
                <input id="purchase_date" name="purchase_date" type="date" max="{{ today()->format('Y-m-d') }}" class="input tabular-nums" value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}">
                <x-field-error name="purchase_date" />
            </div>
            <div>
                <label for="purchase_price" class="label">Harga beli (Rp, opsional)</label>
                <input id="purchase_price" name="purchase_price" type="number" min="0" step="1" class="input tabular-nums" value="{{ old('purchase_price', $asset->purchase_price) }}">
                <p class="help-text">Hanya terlihat oleh tim keuangan. Tidak mengubah saldo.</p>
                <x-field-error name="purchase_price" />
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="label">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000" class="textarea min-h-[64px]" placeholder="Contoh: garansi sampai 2027, lengkap dengan charger">{{ old('notes', $asset->notes) }}</textarea>
                <x-field-error name="notes" />
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
            <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
        </div>
    </form>
</div>
@endsection
