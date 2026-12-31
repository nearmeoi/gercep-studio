@extends('layouts.app')

@section('title', 'Pengaturan perusahaan')
@section('section', 'Perusahaan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header title="Pengaturan perusahaan" :crumbs="['Perusahaan' => route('attendances.index')]" description="Identitas ini tercetak di penawaran, kontrak, tagihan, dan slip gaji." />

    <form method="POST" action="{{ route('company.settings.update') }}" class="card flex flex-col gap-5 p-5 sm:p-6">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ([
                'company_name' => ['Nama perusahaan', 'text', 120],
                'company_phone' => ['Telepon', 'text', 40],
                'company_email' => ['Email', 'email', 160],
                'company_tax_id' => ['NPWP', 'text', 40],
            ] as $field => [$label, $type, $max])
                <div>
                    <label for="{{ $field }}" class="label">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $max }}" class="input" value="{{ old($field, $settings[$field]) }}" @required($field === 'company_name')>
                    <x-field-error :name="$field" />
                </div>
            @endforeach
            <div class="sm:col-span-2">
                <label for="company_address" class="label">Alamat</label>
                <textarea id="company_address" name="company_address" rows="2" maxlength="500" class="textarea min-h-[64px]">{{ old('company_address', $settings['company_address']) }}</textarea>
                <x-field-error name="company_address" />
            </div>
        </div>
        <div class="grid gap-4 border-t border-line-soft pt-5 sm:grid-cols-2">
            <div>
                <label for="invoice_due_days" class="label">Jatuh tempo tagihan (hari)</label>
                <input id="invoice_due_days" name="invoice_due_days" type="number" min="0" max="365" class="input tabular-nums" value="{{ old('invoice_due_days', $settings['invoice_due_days']) }}" required>
                <x-field-error name="invoice_due_days" />
            </div>
            <div>
                <label for="leave_quota" class="label">Jatah cuti per tahun (hari)</label>
                <input id="leave_quota" name="leave_quota" type="number" min="0" max="365" class="input tabular-nums" value="{{ old('leave_quota', $settings['leave_quota']) }}" required>
                <x-field-error name="leave_quota" />
            </div>
            <div class="sm:col-span-2">
                <label for="invoice_footer" class="label">Kalimat penutup tagihan</label>
                <textarea id="invoice_footer" name="invoice_footer" rows="2" maxlength="500" class="textarea min-h-[64px]">{{ old('invoice_footer', $settings['invoice_footer']) }}</textarea>
                <x-field-error name="invoice_footer" />
            </div>
        </div>
        <div class="border-t border-line-soft pt-5">
            <label for="contract_terms" class="label">Pasal kontrak klien</label>
            <textarea id="contract_terms" name="contract_terms" rows="9" maxlength="10000" class="textarea">{{ old('contract_terms', $settings['contract_terms'] ?: \App\Support\AgreementTerms::DEFAULT) }}</textarea>
            <p class="help-text">Baris pertama judul pasal, baris berikutnya isinya, baris kosong memisahkan pasal. Berlaku untuk kontrak baru.</p>
            <x-field-error name="contract_terms" />
        </div>
        <div class="flex justify-end border-t border-line-soft pt-4">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan pengaturan</button>
        </div>
    </form>
</div>
@endsection
