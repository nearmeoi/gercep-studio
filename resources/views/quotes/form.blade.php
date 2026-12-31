@extends('layouts.app')

@section('title', $quote->exists ? 'Ubah '.$quote->number : 'Penawaran baru')
@section('section', 'Penjualan')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <x-page-header :title="$quote->exists ? 'Ubah '.$quote->number : 'Penawaran baru'" :crumbs="['Penawaran' => route('quotes.index')]" description="Masih bisa diubah selama klien belum memutuskan." />

    <form method="POST" action="{{ $quote->exists ? route('quotes.update', $quote) : route('quotes.store') }}" class="card flex flex-col gap-5 p-5 sm:p-6">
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
                <label for="title" class="label">Nama pekerjaan</label>
                <input id="title" name="title" type="text" maxlength="160" class="input" value="{{ old('title', $quote->title) }}" placeholder="Contoh: Website company profile" required>
                <p class="help-text">Menjadi nama proyek bila diterima.</p>
                <x-field-error name="title" />
            </div>
            <div>
                <label for="issue_date" class="label">Tanggal</label>
                <input id="issue_date" name="issue_date" type="date" class="input tabular-nums" value="{{ old('issue_date', $quote->issue_date->format('Y-m-d')) }}" required>
                <x-field-error name="issue_date" />
            </div>
            <div>
                <label for="valid_until" class="label">Berlaku sampai (opsional)</label>
                <input id="valid_until" name="valid_until" type="date" class="input tabular-nums" value="{{ old('valid_until', $quote->valid_until?->format('Y-m-d')) }}">
                <x-field-error name="valid_until" />
            </div>
        </div>

        <div class="border-t border-line-soft pt-5">
            <h2 class="card-title mb-3">Rincian harga</h2>
            <x-line-items :items="$quote->items" />
        </div>

        <div class="border-t border-line-soft pt-5">
            <label for="notes" class="label">Ketentuan (opsional)</label>
            <textarea id="notes" name="notes" rows="4" maxlength="2000" class="textarea" placeholder="Contoh: Pembayaran 50% di awal, 50% setelah serah terima. Revisi maksimal 3 kali.">{{ old('notes', $quote->notes) }}</textarea>
            <x-field-error name="notes" />
        </div>

        <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
            <a href="{{ $quote->exists ? route('quotes.show', $quote) : route('quotes.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan penawaran</button>
        </div>
    </form>
</div>
@endsection
