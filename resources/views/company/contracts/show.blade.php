@extends('layouts.app')

@section('title', $contract->title)
@section('section', 'Perusahaan')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-page-header :title="$contract->title" :crumbs="['Perusahaan' => route('attendances.index'), 'Kontrak' => route('contracts.index')]" :description="$contract->number">
        <x-slot:badge><x-status-badge type="contract" :status="$contract->badge_status" /></x-slot:badge>
        @if ($contract->file_path)
            <a href="{{ route('contracts.file', $contract) }}" class="{{ $contract->needsSignature() ? 'btn-secondary' : 'btn-primary' }}"><x-icon name="download" class="h-4 w-4" />Unduh berkas</a>
        @endif
        @if ($contract->needsSignature())
            <a href="{{ route('contracts.print', $contract) }}" class="btn-secondary"><x-icon name="printer" class="h-4 w-4" />Cetak perjanjian</a>
        @endif
        <x-more-menu>
            @if ($contract->isClient() && $contract->isSigned())<a href="{{ route('contracts.print', $contract) }}" class="menu-item"><x-icon name="printer" class="h-4 w-4 text-faint" />Cetak perjanjian</a>@endif
            <a href="{{ route('contracts.edit', $contract) }}" class="menu-item"><x-icon name="pencil" class="h-4 w-4 text-faint" />Ubah</a>
        <x-confirm-form :action="route('contracts.destroy', $contract)" title="Hapus kontrak ini?" description="Berkas yang diunggah ikut terhapus dan tidak dapat dikembalikan." label="Hapus" class="menu-item text-[var(--danger-text)]" style="display: flex" />
        </x-more-menu>
    </x-page-header>

    <section class="card flex flex-wrap items-center gap-x-4 gap-y-3 p-5" id="tanda-tangan">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $contract->isSigned() ? 'bg-success-soft text-[var(--success-text)]' : 'bg-warning-soft text-[var(--warning-text)]' }}"><x-icon :name="$contract->isSigned() ? 'check-circle' : 'pencil'" class="h-5 w-5" /></span>
        <div class="min-w-0 flex-1 basis-56">
            <h2 class="card-title">{{ $contract->isSigned() ? 'Sudah ditandatangani' : 'Belum ditandatangani' }}</h2>
            <p class="mt-0.5 break-words text-[13.5px] text-muted">
                @if ($contract->isSigned())
                    Diunggah {{ $contract->signed_at->translatedFormat('d F Y') }}
                @elseif ($contract->isClient())
                    Cetak, tanda tangani di atas meterai, lalu unggah fotonya di sini.
                @else
                    Setelah ditandatangani, unggah foto atau PDF-nya di sini.
                @endif
            </p>
            <x-field-error name="signed_file" />
        </div>
        <form method="POST" enctype="multipart/form-data" action="{{ route('contracts.sign', $contract) }}" x-data="{ sending: false, label: @js($contract->isSigned() ? 'Ganti berkas' : 'Unggah foto / PDF') }" @submit="sending = true" @pageshow.window="sending = false">
            @csrf
            <label class="{{ $contract->isSigned() ? 'btn-ghost' : 'btn-primary' }} cursor-pointer focus-within:ring-2 focus-within:ring-brand-300" :class="sending && 'pointer-events-none opacity-60'">
                <x-icon name="upload" class="h-4 w-4" />
                <span x-text="sending ? 'Mengunggah...' : label">{{ $contract->isSigned() ? 'Ganti berkas' : 'Unggah foto / PDF' }}</span>
                <input type="file" name="signed_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only" @change="if ($el.files.length) $el.form.requestSubmit()">
            </label>
        </form>
    </section>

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
