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
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('portal') }}" class="hover:text-subtle">Gercep Studio</a>
                <span>/</span>
                <span>Relasi</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Database relasi</h1>
            <p class="mt-1 max-w-2xl text-[13px] text-muted">Simpan jaringan kontak, catat interaksi, dan rawat hubungan yang bisa menjadi sumber referral.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('relations.export', $exportParams) }}" class="btn-secondary">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Ekspor CSV
            </a>
            <a href="{{ route('relations.index', ['import' => 1]) }}" class="btn-secondary">
                <x-icon name="upload" class="h-3.5 w-3.5" />
                Impor
            </a>
            <a href="{{ route('relations.create') }}" class="btn-primary">
                <x-icon name="user-plus" class="h-4 w-4" />
                Tambah relasi
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Total relasi</p>
            <p class="mt-1.5 text-[24px] font-semibold tracking-[-0.02em] text-ink">{{ number_format($stats['total'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Kontak tersimpan</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Connector</p>
            <p class="mt-1.5 text-[24px] font-semibold tracking-[-0.02em] text-ink">{{ number_format($stats['connectors'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Siap mereferensikan</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Perlu disapa</p>
            <p class="mt-1.5 text-[24px] font-semibold tracking-[-0.02em] text-[#AE2E24]">{{ number_format($stats['attention'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Follow-up mendesak</p>
        </div>
        <div class="card p-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Referral aktif</p>
            <p class="mt-1.5 text-[24px] font-semibold tracking-[-0.02em] text-ink">{{ number_format($stats['referrals'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Klien dari relasi</p>
        </div>
    </div>

    @if (request()->boolean('import'))
        <section class="card p-4 sm:p-5" id="import-relasi">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-surface-muted text-subtle">
                        <x-icon name="upload" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-[13px] font-semibold text-ink">Impor relasi dari CSV</h2>
                        <p class="mt-0.5 text-[11px] leading-5 text-muted">Gunakan template agar nama kolom dikenali. Baris tanpa nama lengkap akan dilewati.</p>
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
                    <input id="file" name="file" type="file" required accept=".csv,.txt" class="input py-2 text-[11px] @error('file') border-danger @enderror">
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

    <div class="card p-3">
        <form method="GET" action="{{ route('relations.index') }}" class="flex flex-col gap-2 xl:flex-row xl:items-center">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama, perusahaan, WhatsApp, atau keahlian..." class="input pl-9">
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 xl:w-auto">
                <select name="relation_category" class="select xl:w-48">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Models\Relation::CATEGORIES as $option)
                        <option value="{{ $option }}" @selected($filters['relation_category'] === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <select name="closeness_level" class="select xl:w-44">
                    <option value="">Semua kedekatan</option>
                    @foreach (\App\Models\Relation::CLOSENESS_LEVELS as $option)
                        <option value="{{ $option }}" @selected($filters['closeness_level'] === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <select name="followup_status" class="select xl:w-44">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Relation::FOLLOWUP_STATUSES as $option)
                        <option value="{{ $option }}" @selected($filters['followup_status'] === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-secondary">
                    <x-icon name="filter" class="h-3.5 w-3.5" />
                    Terapkan
                </button>
                @if ($filters['q'] !== '' || $filters['relation_category'] || $filters['closeness_level'] || $filters['followup_status'])
                    <a href="{{ route('relations.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-3.5">
            <div class="flex items-center gap-2">
                <h2 class="text-[13px] font-semibold text-ink">Daftar relasi</h2>
                <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[10px] font-semibold text-muted">{{ $relations->total() }}</span>
            </div>
            <p class="text-[10.5px] text-faint">Diurutkan dari follow-up terdekat</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Relasi</th>
                        <th class="hidden px-5 py-2.5 md:table-cell">Kontak</th>
                        <th class="px-5 py-2.5">Kategori</th>
                        <th class="hidden px-5 py-2.5 lg:table-cell">Kedekatan</th>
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
                                        <p class="max-w-[220px] truncate text-[12.5px] font-semibold text-ink group-hover:text-brand-600">{{ $relation->full_name }}</p>
                                        <p class="max-w-[220px] truncate text-[10.5px] text-muted">{{ $relation->company ?: $relation->relation_code }}</p>
                                    </div>
                                </a>
                            </td>
                            <td class="hidden px-5 py-3.5 md:table-cell">
                                <p class="text-[11.5px] font-medium text-subtle">{{ $relation->whatsapp_number ?: 'Belum ada nomor' }}</p>
                                <p class="max-w-[190px] truncate text-[10.5px] text-muted">{{ $relation->email_linkedin ?: 'Belum ada email' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="badge badge-gray">{{ $relation->relation_category }}</span>
                            </td>
                            <td class="hidden px-5 py-3.5 lg:table-cell">
                                <span class="text-[11.5px] font-medium text-subtle">{{ $relation->closeness_level }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="badge {{ $followupClasses[$relation->followup_status] ?? 'badge-gray' }}">{{ $relation->followup_status }}</span>
                                    <span class="text-[10px] text-faint">{{ $relation->next_followup_date?->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('referrals.index', ['relation_id' => $relation->id]) }}" class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold text-subtle hover:text-brand-600">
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
                                    <a href="{{ route('relations.show', $relation) }}" class="icon-btn" title="Buka relasi" aria-label="Buka relasi">
                                        <x-icon name="chevron-right" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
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
