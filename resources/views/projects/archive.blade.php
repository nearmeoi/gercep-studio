@extends('layouts.app')

@section('title', 'Arsip · '.$project->name)
@section('section', 'Proyek')

@section('content')
<div class="space-y-5">
    <div>
        <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
            <a href="{{ route('projects.index') }}" class="hover:text-subtle">Proyek</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}" class="max-w-[220px] truncate hover:text-subtle">{{ $project->name }}</a>
            <span>/</span>
            <span>Arsip</span>
        </div>
        <div class="mt-2">
            <h1 class="text-[26px] font-semibold tracking-[-0.03em] text-ink">Arsip dokumen</h1>
            <p class="mt-1 text-[13px] text-muted">Simpan perjanjian, spesifikasi, berita acara, invoice, dan kuitansi proyek.</p>
        </div>
    </div>

    <x-project-tabs :project="$project" />

    <div class="grid gap-4 xl:grid-cols-12">
        <div class="xl:col-span-8">
            <section class="card overflow-hidden" data-tour="project-archive">
                <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
                    <div>
                        <h2 class="card-title">Dokumen proyek</h2>
                        <p class="mt-0.5 text-[11px] text-muted">{{ $documents->count() }} berkas tersimpan.</p>
                    </div>
                    <span class="badge badge-gray"><x-icon name="lock" class="h-2.5 w-2.5" />Internal</span>
                </div>

                @if ($documents->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-surface-hover text-faint">
                            <x-icon name="archive" class="h-6 w-6" />
                        </span>
                        <p class="mt-3 text-[13px] font-semibold text-ink">Arsip masih kosong</p>
                        <p class="mt-1 text-[11.5px] text-muted">Unggah dokumen pertama melalui formulir di samping.</p>
                    </div>
                @else
                    <div class="divide-y divide-line-soft">
                        @foreach ($documents as $document)
                            <div class="flex items-center gap-3 px-5 py-3.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-hover text-subtle">
                                    <x-icon name="file-text" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[12.5px] font-semibold text-ink">{{ $document->title }}</p>
                                    <p class="mt-0.5 truncate text-[10.5px] text-muted">
                                        {{ $document->original_name }} · {{ $document->size_label }} · {{ $document->uploader?->name ?? 'Sistem' }}
                                    </p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="badge badge-gray">{{ $document->category_label }}</span>
                                        <span class="text-[9.5px] text-faint">{{ $document->created_at->translatedFormat('d M Y, H:i') }}</span>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <a href="{{ route('projects.archive.download', [$project, $document]) }}" class="icon-btn h-8 w-8" title="Unduh dokumen" aria-label="Unduh {{ $document->title }}">
                                        <x-icon name="download" class="h-3.5 w-3.5" />
                                    </a>
                                    @if (auth()->user()->isAdmin() || $document->uploaded_by === auth()->id())
                                        <form method="POST" action="{{ route('projects.archive.destroy', [$project, $document]) }}" onsubmit="return confirm('Hapus dokumen ini dari arsip?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn h-8 w-8 text-faint hover:text-[#AE2E24]" title="Hapus dokumen" aria-label="Hapus {{ $document->title }}">
                                                <x-icon name="trash" class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="xl:col-span-4">
            <section class="card overflow-hidden">
                <div class="border-b border-line-soft px-5 py-4">
                    <h2 class="card-title">Unggah dokumen</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Maksimal 10 MB per berkas.</p>
                </div>
                <form method="POST" action="{{ route('projects.archive.store', $project) }}" enctype="multipart/form-data" class="space-y-3 px-5 py-4">
                    @csrf
                    <div>
                        <label for="category" class="label">Kategori <span class="text-danger">*</span></label>
                        <select id="category" name="category" required class="select">
                            <option value="">Pilih kategori...</option>
                            @foreach (\App\Models\ProjectDocument::CATEGORIES as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="title" class="label">Judul dokumen <span class="text-danger">*</span></label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="160" class="input" placeholder="Contoh: Perjanjian kerja fase 1">
                        @error('title')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="file" class="label">Berkas <span class="text-danger">*</span></label>
                        <input id="file" name="file" type="file" required class="input py-2 text-[11px]" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp">
                        <p class="help-text">PDF, Word, Excel, atau gambar. Maksimal 10 MB.</p>
                        @error('file')<p class="mt-1 text-[10px] font-medium text-[#AE2E24]">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">
                        <x-icon name="plus" class="h-4 w-4" />
                        Unggah ke arsip
                    </button>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection
