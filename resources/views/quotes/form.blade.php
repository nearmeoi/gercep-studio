@extends('layouts.app')

@section('title', $quote->exists ? 'Harga '.$quote->title : 'Penawaran baru')
@section('section', 'Penjualan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header :title="$quote->exists ? 'Harga untuk klien' : 'Penawaran baru'" :crumbs="$quote->exists ? [$quote->title => route('quotes.show', $quote)] : ['Penawaran' => route('quotes.index')]" />

    <form method="POST" action="{{ $quote->exists ? route('quotes.update', $quote) : route('quotes.store') }}" class="card space-y-5 p-5 sm:p-6">
        @csrf
        @if ($quote->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="client_id" class="label">Klien</label>
                <select id="client_id" name="client_id" class="select" required>
                    <option value="">Pilih klien</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" @selected((int) old('client_id', $quote->client_id) === $client->id)>{{ $client->company ? $client->company.' — '.$client->name : $client->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="client_id" />
            </div>
            <div>
                <label for="title" class="label">Nama proyek</label>
                <input id="title" name="title" type="text" maxlength="160" class="input" value="{{ old('title', $quote->title) }}" placeholder="Contoh: Website toko" required>
                <x-field-error name="title" />
            </div>
        </div>

        <x-line-items :items="$quote->items ?: [['description' => '', 'quantity' => 1, 'price' => 0]]" />

        <div x-data="{ more: {{ $errors->hasAny(['issue_date', 'valid_until', 'notes']) || $quote->notes ? 'true' : 'false' }} }" class="border-t border-line-soft pt-4">
            <button type="button" class="flex items-center gap-1.5 text-[13.5px] font-semibold text-brand-600" @click="more = !more" :aria-expanded="more"><x-icon name="chevron-down" class="h-4 w-4 transition" x-bind:class="more ? 'rotate-180' : ''" />Tanggal dan ketentuan (opsional)</button>
            <div x-show="more" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="issue_date" class="label">Tanggal</label>
                    <input id="issue_date" name="issue_date" type="date" class="input tabular-nums" value="{{ old('issue_date', $quote->issue_date->format('Y-m-d')) }}" required>
                    <x-field-error name="issue_date" />
                </div>
                <div>
                    <label for="valid_until" class="label">Berlaku sampai</label>
                    <input id="valid_until" name="valid_until" type="date" class="input tabular-nums" value="{{ old('valid_until', $quote->valid_until?->format('Y-m-d')) }}">
                    <x-field-error name="valid_until" />
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="label">Ketentuan, tampil di PDF</label>
                    <textarea id="notes" name="notes" rows="4" maxlength="2000" class="textarea" placeholder="Contoh: Pembayaran 50% di awal, 50% setelah serah terima. Revisi maksimal 3 kali.">{{ old('notes', $quote->notes) }}</textarea>
                    <x-field-error name="notes" />
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
            <a href="{{ $quote->exists ? route('quotes.show', $quote) : route('quotes.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
        </div>
    </form>
</div>
@endsection
