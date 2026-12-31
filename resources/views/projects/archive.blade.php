@extends('layouts.app')

@section('title', 'Dokumen · '.$project->name)
@section('section', 'Proyek')

@php
    $kinds = array_intersect_key(\App\Services\ProjectPaperService::KINDS, $papers->countBy('kind')->all());
    $icons = ['spk' => 'file-text', 'penawaran' => 'file-text', 'kontrak' => 'file-text', 'invoice' => 'receipt', 'kwitansi' => 'check-circle', 'bukti' => 'receipt', 'lain' => 'file-text'];
@endphp

@section('content')
<div class="space-y-5">
    <x-project-header :project="$project" />

    <x-project-tabs :project="$project" />

    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-12">
        <section class="card min-w-0 p-2 xl:col-span-8" data-tour="project-archive" x-data="{ kind: '' }">
            <div class="px-3 pb-2 pt-3">
                <h2 class="card-title">Dokumen proyek</h2>
                <p class="mt-0.5 text-[13px] text-muted">{{ auth()->user()->isFinanceTeam() ? 'SPK, kontrak, penawaran, invoice, dan kwitansi masuk sendiri ke sini.' : 'Semua berkas proyek di satu tempat.' }}</p>
                @if (count($kinds) > 1)
                    <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Saring dokumen">
                        @foreach (['' => 'Semua'] + $kinds as $key => $label)
                            <button type="button" class="choice" :class="kind === '{{ $key }}' && 'is-on'" :aria-pressed="kind === '{{ $key }}'" @click="kind = '{{ $key }}'">{{ $label }}</button>
                        @endforeach
                    </div>
                @endif
            </div>

            @forelse ($papers as $paper)
                <div class="flex items-center gap-1" x-show="kind === '' || kind === '{{ $paper['kind'] }}'">
                    <a href="{{ $paper['url'] }}" @unless ($paper['file']) target="_blank" rel="noopener" @endunless class="row-link min-w-0 flex-1">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-hover text-[rgb(var(--module))]"><x-icon :name="$icons[$paper['kind']]" class="h-[18px] w-[18px]" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-semibold text-ink">@unless ($paper['upload'] || in_array($paper['kind'], ['bukti', 'spk'], true)){{ $kinds[$paper['kind']] }} @endunless{{ $paper['title'] }}</span>
                            <span class="block truncate text-[13px] text-muted">{{ $paper['meta'] }}</span>
                            <span class="block text-[13px] text-muted sm:hidden">{{ $paper['date']->translatedFormat('d M Y') }}</span>
                        </span>
                        <span class="hidden shrink-0 text-[13px] text-muted sm:block">{{ $paper['date']->translatedFormat('d M Y') }}</span>
                        <x-icon :name="$paper['file'] ? 'download' : 'chevron-right'" class="h-4 w-4 shrink-0 text-faint" />
                    </a>
                    @if ($paper['upload'] && (auth()->user()->isAdmin() || $paper['upload']->uploaded_by === auth()->id()))
                        <x-confirm-form :action="route('projects.archive.destroy', [$project, $paper['upload']])" title="Hapus dokumen ini?" :description="$paper['title'].' akan dihapus permanen dari proyek.'" label="Hapus dokumen" icon-only class="icon-btn h-9 w-9 text-faint" />
                    @endif
                </div>
            @empty
                <x-empty-state icon="archive" title="Belum ada dokumen" description="Berkas yang diunggah dan surat yang dibuat untuk proyek ini akan tampil di sini." />
            @endforelse
        </section>

        @can('update', $project)
        <section class="card min-w-0 p-5 xl:col-span-4">
            <h2 class="card-title">Unggah dokumen</h2>
            <form method="POST" action="{{ route('projects.archive.store', $project) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="category" class="label">Jenis</label>
                    <select id="category" name="category" required class="select">
                        <option value="">Pilih jenis</option>
                        @foreach (\App\Models\ProjectDocument::CATEGORIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="category" />
                </div>
                <div>
                    <label for="title" class="label">Judul</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="160" class="input" placeholder="Contoh: Perjanjian kerja fase 1">
                    <x-field-error name="title" />
                </div>
                <div>
                    <label for="file" class="label">Berkas</label>
                    <input id="file" name="file" type="file" required class="input file-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp">
                    <p class="help-text">PDF, Word, Excel, atau gambar. Maksimal 10 MB.</p>
                    <x-field-error name="file" />
                </div>
                <button type="submit" class="btn-primary w-full justify-center"><x-icon name="upload" class="h-4 w-4" />Unggah</button>
            </form>
        </section>
        @endcan
    </div>
</div>
@endsection
