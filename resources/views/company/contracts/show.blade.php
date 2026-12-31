@extends('layouts.app')

@section('title', $contract->title)
@section('section', 'Perusahaan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header :title="$contract->title" :crumbs="['Perusahaan' => route('attendances.index'), 'Kontrak' => route('contracts.index')]" :description="$contract->number">
        <x-slot:badge><x-status-badge type="contract" :status="$contract->display_status" /></x-slot:badge>
        @if ($contract->file_path)
            <a href="{{ route('contracts.file', $contract) }}" class="btn-primary"><x-icon name="download" class="h-4 w-4" />Unduh berkas</a>
        @endif
        <a href="{{ route('contracts.edit', $contract) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Ubah</a>
        <x-confirm-form :action="route('contracts.destroy', $contract)" title="Hapus kontrak ini?" description="Berkas yang diunggah ikut terhapus dan tidak dapat dikembalikan." label="Hapus" />
    </x-page-header>

    <section class="card p-5 sm:p-6">
        <x-detail-list :items="[
            'Dengan' => $contract->party_name.' ('.\App\Models\Contract::PARTY_TYPES[$contract->party_type].')',
            'Mulai berlaku' => $contract->start_date->translatedFormat('d F Y'),
            'Berakhir' => $contract->end_date?->translatedFormat('d F Y') ?? 'Tanpa batas waktu',
            'Nilai' => $contract->value ? \App\Support\Rupiah::format($contract->value) : null,
            'Proyek' => $contract->project?->name,
            'Berkas' => $contract->file_name ?? 'Belum diunggah',
        ]" />
        @if ($contract->notes)
            <p class="mt-4 whitespace-pre-line border-t border-line-soft pt-4 text-[13.5px] leading-5 text-muted">{{ $contract->notes }}</p>
        @endif
    </section>
</div>
@endsection
