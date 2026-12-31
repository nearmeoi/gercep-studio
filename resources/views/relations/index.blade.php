@extends('layouts.app')

@section('title', 'Relasi')
@section('section', 'Relasi')

@section('content')
@php
    $followupClasses = [
        'Perlu Disapa Segera' => 'badge-red',
        'Terjadwal' => 'badge-blue',
        'Menunggu Respon' => 'badge-yellow',
        'Selesai / Aman' => 'badge-green',
    ];

    $exportParams = array_filter($filters, fn ($value) => $value !== null && $value !== '');
@endphp
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="page-title">Relasi</h1>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <a href="{{ route('relations.create') }}" class="btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" />
                Tambah relasi
            </a>
            <x-more-menu>
                <a href="{{ route('relations.index', ['import' => 1]) }}" class="menu-item"><x-icon name="upload" class="h-4 w-4 text-faint" />Impor dari CSV</a>
                <a href="{{ route('relations.export', $exportParams) }}" class="menu-item"><x-icon name="download" class="h-4 w-4 text-faint" />Ekspor CSV</a>
            </x-more-menu>
        </div>
    </div>

    @if ($stats['attention'] > 0 && ! $filters['followup_status'])
        <a href="{{ route('relations.index', ['followup_status' => 'Perlu Disapa Segera']) }}" class="card-interactive flex items-center gap-3 px-5 py-4">
            <span class="badge badge-amber h-9 w-9 justify-center rounded-xl px-0"><x-icon name="message" class="h-4 w-4" /></span>
            <span class="flex-1 text-[14px] font-semibold text-ink">{{ $stats['attention'] }} relasi perlu disapa</span>
            <x-icon name="chevron-right" class="h-4 w-4 text-faint" />
        </a>
    @endif

    @if (request()->boolean('import'))
        <section class="card p-4 sm:p-5" id="import-relasi">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface-muted text-subtle">
                        <x-icon name="upload" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-[13.5px] font-semibold text-ink">Impor relasi dari CSV</h2>
                        <p class="mt-0.5 text-xs leading-5 text-muted">Gunakan template agar nama kolom dikenali. Baris tanpa nama lengkap akan dilewati.</p>
                    </div>
                </div>
                <a href="{{ route('relations.index') }}" class="icon-btn" title="Tutup" aria-label="Tutup">
                    <x-icon name="x" class="h-4 w-4" />
                </a>
            </div>
            <form method="POST" action="{{ route('relations.import') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="file" class="label">Berkas CSV <span class="text-danger">*</span></label>
                    <input id="file" name="file" type="file" required accept=".csv,.txt" class="input py-2 text-xs @error('file') border-danger @enderror">
                    <x-field-error name="file" />
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('relations.template') }}" class="btn-secondary">
                        <x-icon name="download" class="h-3.5 w-3.5" />
                        Template
                    </a>
                    <button type="submit" class="btn-primary">
                        <x-icon name="upload" class="h-4 w-4" />
                        Impor sekarang
                    </button>
                </div>
            </form>
        </section>
    @endif

    <x-filter-bar :action="route('relations.index')" :value="$filters['q']" placeholder="Cari relasi" :fields="['relation_category', 'closeness_level', 'followup_status']">
        <select name="relation_category" class="select" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach (\App\Models\Relation::CATEGORIES as $option)
                <option value="{{ $option }}" @selected($filters['relation_category'] === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select name="closeness_level" class="select" aria-label="Kedekatan">
            <option value="">Semua kedekatan</option>
            @foreach (\App\Models\Relation::CLOSENESS_LEVELS as $option)
                <option value="{{ $option }}" @selected($filters['closeness_level'] === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select name="followup_status" class="select" aria-label="Status follow-up">
            <option value="">Semua status</option>
            @foreach (\App\Models\Relation::FOLLOWUP_STATUSES as $option)
                <option value="{{ $option }}" @selected($filters['followup_status'] === $option)>{{ $option }}</option>
            @endforeach
        </select>
    </x-filter-bar>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Relasi</th>
                        <th class="px-5 py-2.5">Kategori</th>
                        <th class="whitespace-nowrap px-5 py-2.5">Follow-up</th>
                        <th class="px-5 py-2.5">Referral</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($relations as $relation)
                        <tr class="table-row">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('relations.show', $relation) }}" class="group flex items-center gap-2.5">
                                    <x-avatar :user="null" :name="$relation->full_name" size="h-8 w-8" text="text-[10px]" />
                                    <div class="min-w-0">
                                        <p class="max-w-[220px] truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $relation->full_name }}</p>
                                        <p class="max-w-[220px] truncate text-xs text-muted">{{ $relation->company ?: $relation->relation_code }}</p>
                                    </div>
                                </a>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="badge badge-gray">{{ $relation->relation_category }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="badge {{ $followupClasses[$relation->followup_status] ?? 'badge-gray' }}">{{ $relation->followup_status }}</span>
                                    <span class="text-xs text-faint">{{ $relation->next_followup_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('referrals.index', ['relation_id' => $relation->id]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-subtle hover:text-brand-600">
                                    <x-icon name="trending-up" class="h-3.5 w-3.5 text-faint" />
                                    {{ $relation->referrals_count }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($relation->whatsapp_url)
                                        <a href="{{ $relation->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="icon-btn text-[#216E4E]" title="Sapa via WhatsApp" aria-label="Sapa via WhatsApp">
                                            <x-icon name="message" class="h-4 w-4" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="link" title="Belum ada relasi yang cocok" description="Ubah filter pencarian atau tambahkan kontak baru untuk mulai membangun jaringan referral.">
                                    <a href="{{ route('relations.create') }}" class="btn-secondary btn-sm">Tambah relasi</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($relations->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $relations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
