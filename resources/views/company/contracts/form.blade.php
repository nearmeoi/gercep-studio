@extends('layouts.app')

@section('title', $contract->exists ? 'Ubah '.$contract->number : 'Tambah kontrak')
@section('section', 'Perusahaan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header :title="$contract->exists ? 'Ubah '.$contract->number : 'Tambah kontrak'" :crumbs="['Perusahaan' => route('attendances.index'), 'Kontrak' => route('contracts.index')]" description="Hanya tim keuangan dan admin yang bisa membuka kontrak." />

    <form method="POST" enctype="multipart/form-data" action="{{ $contract->exists ? route('contracts.update', $contract) : route('contracts.store') }}" class="card flex flex-col gap-5 p-5 sm:p-6">
        @csrf
        @if ($contract->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="title" class="label">Judul</label>
                <input id="title" name="title" type="text" maxlength="160" class="input" value="{{ old('title', $contract->title) }}" placeholder="Contoh: Perjanjian maintenance website" required>
                <x-field-error name="title" />
            </div>
            <div>
                <label for="party_type" class="label">Dengan siapa</label>
                <select id="party_type" name="party_type" class="select">
                    @foreach (\App\Models\Contract::PARTY_TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('party_type', $contract->party_type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-field-error name="party_type" />
            </div>
            <div>
                <label for="party_name" class="label">Nama pihak</label>
                <input id="party_name" name="party_name" type="text" maxlength="120" class="input" value="{{ old('party_name', $contract->party_name) }}" required>
                <x-field-error name="party_name" />
            </div>
            <div>
                <label for="start_date" class="label">Mulai berlaku</label>
                <input id="start_date" name="start_date" type="date" class="input tabular-nums" value="{{ old('start_date', $contract->start_date?->format('Y-m-d')) }}" required>
                <x-field-error name="start_date" />
            </div>
            <div>
                <label for="end_date" class="label">Berakhir (opsional)</label>
                <input id="end_date" name="end_date" type="date" class="input tabular-nums" value="{{ old('end_date', $contract->end_date?->format('Y-m-d')) }}">
                <x-field-error name="end_date" />
            </div>
            <div>
                <label for="value" class="label">Nilai (Rp, opsional)</label>
                <input id="value" name="value" type="number" min="0" step="1" class="input tabular-nums" value="{{ old('value', $contract->value) }}">
                <x-field-error name="value" />
            </div>
            <div>
                <label for="file" class="label">{{ $contract->file_path ? 'Ganti berkas (opsional)' : 'Berkas yang sudah ditandatangani (opsional)' }}</label>
                <input id="file" name="file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="input file-input">
                <x-field-error name="file" />
            </div>
            <div class="sm:col-span-2">
                <label for="project_id" class="label">Proyek (opsional)</label>
                <select id="project_id" name="project_id" class="select">
                    <option value="">Tidak terkait proyek</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected((int) old('project_id', $contract->project_id) === $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
                <p class="help-text">Kontraknya ikut tampil di Dokumen proyek itu.</p>
                <x-field-error name="project_id" />
            </div>
            @if ($contract->exists && $contract->isClient())
                <div class="sm:col-span-2">
                    <label for="terms" class="label">Pasal perjanjian</label>
                    <textarea id="terms" name="terms" rows="12" maxlength="10000" class="textarea">{{ old('terms', $contract->terms ?: \App\Models\Contract::defaultTerms()) }}</textarea>
                    <p class="help-text">Baris pertama judul pasal, baris berikutnya isinya, baris kosong memisahkan pasal. Lingkup, nilai, dan jangka waktu ditulis otomatis.</p>
                    <x-field-error name="terms" />
                </div>
            @endif
            <div class="sm:col-span-2">
                <label for="notes" class="label">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="2000" class="textarea min-h-[64px]">{{ old('notes', $contract->notes) }}</textarea>
                <x-field-error name="notes" />
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-line-soft pt-4">
            <a href="{{ $contract->exists ? route('contracts.show', $contract) : route('contracts.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
        </div>
    </form>
</div>
@endsection
