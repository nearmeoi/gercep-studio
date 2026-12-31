@extends('layouts.app')

@section('title', $bill->exists ? 'Ubah tagihan vendor' : 'Catat tagihan vendor')
@section('section', 'Keuangan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header :title="$bill->exists ? 'Ubah tagihan vendor' : 'Catat tagihan vendor'" :crumbs="['Keuangan' => route('finance.index'), 'Tagihan vendor' => route('finance.bills.index')]" description="Mencatat tagihan belum mengurangi saldo. Saldo berkurang saat pembayarannya dicatat." />

    <form method="POST" action="{{ $bill->exists ? route('finance.bills.update', $bill) : route('finance.bills.store') }}" class="card flex flex-col gap-5 p-5 sm:p-6">
        @csrf
        @if ($bill->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="vendor_name" class="label">Vendor</label>
                <input id="vendor_name" name="vendor_name" type="text" maxlength="120" list="vendors" class="input" value="{{ old('vendor_name', $bill->vendor_name) }}" placeholder="Contoh: Niagahoster" required>
                <datalist id="vendors">
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor }}"></option>
                    @endforeach
                </datalist>
                <x-field-error name="vendor_name" />
            </div>
            <div>
                <label for="title" class="label">Untuk apa</label>
                <input id="title" name="title" type="text" maxlength="160" class="input" value="{{ old('title', $bill->title) }}" placeholder="Contoh: Perpanjangan domain" required>
                <x-field-error name="title" />
            </div>
            <div>
                <label for="nominal" class="label">Nominal (Rp)</label>
                <input id="nominal" name="nominal" type="number" min="1" step="1" class="input tabular-nums" value="{{ old('nominal', $bill->nominal) }}" required>
                <x-field-error name="nominal" />
            </div>
            <div>
                <label for="due_date" class="label">Jatuh tempo</label>
                <input id="due_date" name="due_date" type="date" class="input tabular-nums" value="{{ old('due_date', $bill->due_date->format('Y-m-d')) }}" required>
                <x-field-error name="due_date" />
            </div>
            <div>
                <label for="finance_category_id" class="label">Kategori</label>
                <select id="finance_category_id" name="finance_category_id" class="select">
                    <option value="">Tanpa kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('finance_category_id', $bill->finance_category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="finance_category_id" />
            </div>
            <div>
                <label for="project_id" class="label">Proyek (opsional)</label>
                <select id="project_id" name="project_id" class="select">
                    <option value="">Biaya umum studio</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((int) old('project_id', $bill->project_id) === $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="project_id" />
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="label">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000" class="textarea min-h-[64px]" placeholder="Contoh: nomor rekening vendor">{{ old('notes', $bill->notes) }}</textarea>
                <x-field-error name="notes" />
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
            <a href="{{ $bill->exists ? route('finance.bills.show', $bill) : route('finance.bills.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
        </div>
    </form>
</div>
@endsection
