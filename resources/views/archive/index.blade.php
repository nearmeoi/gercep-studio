@extends('layouts.app')

@section('title', 'Arsip dokumen')
@section('section', 'Arsip')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="page-title">Arsip dokumen</h1>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <a href="{{ route('archive.index', array_filter(['upload' => 1, 'project_id' => $filters['project_id'] ?? null, 'category' => $filters['category'] ?? null, 'q' => $filters['q'] ?? null])) }}" class="btn-primary">
                <x-icon name="upload" class="h-4 w-4" />
                Unggah dokumen
            </a>
        </div>
    </div>

    <x-filter-bar :action="route('archive.index')" :value="$filters['q'] ?? ''" placeholder="Cari dokumen" :fields="['project_id', 'category']">
        <select name="project_id" class="select" aria-label="Proyek">
            <option value="">Semua proyek</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected((int) ($filters['project_id'] ?? 0) === $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>
        <select name="category" class="select" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $value => $label)
                <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-filter-bar>
    <div class="grid gap-4 xl:grid-cols-12">
        <section class="{{ $uploadOpen ? 'xl:col-span-8' : 'xl:col-span-12' }}" data-tour="archive-list" aria-label="Daftar dokumen">
            <div class="card overflow-hidden">
                <div class="divide-y divide-line-soft">
                    @forelse ($documents as $document)
                        <article class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-hover text-subtle">
                                    <x-icon name="file-text" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-[13.5px] font-semibold text-ink">{{ $document->title }}</p>
                                    <p class="mt-0.5 truncate text-xs text-muted">{{ $document->original_name }}</p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('projects.show', $document->project_id) }}" class="badge badge-gray hover:text-ink">
                                            <x-icon name="folder" class="h-2.5 w-2.5" />
                                            {{ $document->project?->name ?? 'Proyek' }}
                                        </a>
                                        <span class="badge badge-gray">{{ $document->category_label }}</span>
                                        <span class="text-xs text-faint">{{ $document->size_label }} · {{ $document->created_at->translatedFormat('d M Y') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2 sm:pl-3">
                                @if ($document->uploader)
                                    <span class="hidden text-xs text-faint sm:inline">{{ $document->uploader->name }}</span>
                                @endif
                                <a href="{{ route('projects.archive.download', [$document->project_id, $document]) }}" class="btn-secondary btn-sm">
                                    <x-icon name="download" class="h-3.5 w-3.5" />
                                    Unduh
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="flex flex-col items-center justify-center gap-2 px-5 py-12 text-center">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-surface-hover text-faint">
                                <x-icon name="archive" class="h-5 w-5" />
                            </span>
                            <p class="text-[13.5px] font-semibold text-ink">Belum ada dokumen</p>
                            <p class="max-w-sm text-[13px] leading-5 text-muted">Unggah perjanjian, spesifikasi, berita acara, invoice, atau kuitansi dari proyek yang Anda kelola.</p>
                            <a href="{{ route('archive.index', ['upload' => 1]) }}" class="btn-secondary btn-sm mt-1">
                                <x-icon name="upload" class="h-3.5 w-3.5" />
                                Unggah dokumen pertama
                            </a>
                        </div>
                    @endforelse
                </div>

                @if ($documents->hasPages())
                    <div class="border-t border-line px-5 py-3">
                        {{ $documents->links() }}
                    </div>
                @endif
            </div>
        </section>

        <aside class="space-y-4 xl:col-span-4 {{ $uploadOpen ? 'order-first xl:order-none' : '' }}">
            @if ($uploadOpen)
                <section class="card p-5" data-tour="archive-upload" aria-label="Form unggah dokumen">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-ink">Unggah dokumen</h2>
                            <p class="mt-0.5 text-xs leading-4 text-muted">Berkas disimpan di disk privat dan hanya dapat diunduh lewat aplikasi.</p>
                        </div>
                        <a href="{{ route('archive.index') }}" class="icon-btn -mr-1 -mt-1" aria-label="Tutup form unggah">
                            <x-icon name="x" class="h-4 w-4" />
                        </a>
                    </div>

                    @if ($errors->any())
                        <div class="mt-4 rounded-lg border border-[#FFD5D2] bg-danger-soft px-3 py-2.5 text-xs font-medium text-[#AE2E24]">
                            Periksa kembali data dokumen yang diunggah.
                        </div>
                    @endif

                    @if ($projects->isEmpty())
                        <p class="mt-4 rounded-lg bg-surface-muted px-3 py-2.5 text-xs text-muted">Belum ada proyek yang dapat Anda akses. Buat proyek terlebih dahulu sebelum mengunggah dokumen.</p>
                    @else
                        <form method="POST" action="{{ route('archive.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                            @csrf

                            <div>
                                <label for="document-project" class="label">Proyek</label>
                                <select id="document-project" name="project_id" class="select" required>
                                    <option value="">Pilih proyek</option>
                                    @foreach ($projects as $project)
                                        <option value="{{ $project->id }}" @selected((int) old('project_id', $filters['project_id'] ?? 0) === $project->id)>{{ $project->name }}</option>
                                    @endforeach
                                </select>
                                @error('project_id') <p class="error-text">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="document-category" class="label">Kategori</label>
                                <select id="document-category" name="category" class="select" required>
                                    <option value="">Pilih kategori</option>
                                    @foreach ($categories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category') <p class="error-text">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="document-title" class="label">Judul dokumen</label>
                                <input id="document-title" type="text" name="title" value="{{ old('title') }}" class="input" maxlength="160" placeholder="Misalnya Perjanjian kerja tim desain" required>
                                @error('title') <p class="error-text">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="document-file" class="label">Berkas</label>
                                <input id="document-file" type="file" name="file" class="input py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-surface-hover file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-subtle" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp" required>
                                <p class="help-text">PDF, Word, Excel, atau gambar. Maksimal 10 MB.</p>
                                @error('file') <p class="error-text">{{ $message }}</p> @enderror
                            </div>

                            <button type="submit" class="btn-primary w-full">
                                <x-icon name="upload" class="h-4 w-4" />
                                Simpan ke arsip
                            </button>
                        </form>
                    @endif
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
