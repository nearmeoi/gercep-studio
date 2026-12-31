@extends('layouts.app')

@section('title', 'Relasi')
@section('section', 'Relasi')

@section('content')
@php
    $exportParams = array_filter($filters, fn ($value) => $value !== null && $value !== '');
@endphp
<x-bulk.scope :ids="$relations->pluck('id')">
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

    @if ($attention > 0 && ! $filters['sapa'])
        <a href="{{ route('relations.index', ['sapa' => 1]) }}" class="card-interactive flex items-center gap-3 px-5 py-4">
            <span class="badge badge-amber h-9 w-9 justify-center rounded-xl px-0"><x-icon name="message" class="h-4 w-4" /></span>
            <span class="flex-1 text-[14px] font-semibold text-ink">{{ $attention }} relasi waktunya disapa</span>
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

    <x-filter-tabs :options="['' => 'Semua'] + array_map(fn ($kind) => $kind[0], \App\Models\Relation::KINDS)" :current="$filters['jenis']" route="relations.index" param="jenis" :query="['q' => $filters['q'], 'closeness_level' => $filters['closeness_level'], 'sapa' => $filters['sapa']]" />

    <x-bulk.toolbar>
    <x-filter-bar :action="route('relations.index')" :value="$filters['q']" placeholder="Cari relasi" :fields="['closeness_level', 'sapa']" :hidden="['jenis' => $filters['jenis']]">
        <select name="closeness_level" class="select" aria-label="Kedekatan">
            <option value="">Semua kedekatan</option>
            @foreach (\App\Models\Relation::CLOSENESS_LEVELS as $option)
                <option value="{{ $option }}" @selected($filters['closeness_level'] === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <select name="sapa" class="select" aria-label="Jadwal menyapa">
            <option value="">Semua jadwal</option>
            <option value="1" @selected($filters['sapa'])>Waktunya disapa</option>
        </select>
    </x-filter-bar>
    </x-bulk.toolbar>

    <div class="card p-2">
        @forelse ($relations as $relation)
            <div class="flex items-center gap-1 rounded-xl" :class="has({{ $relation->id }}) && 'bg-brand-50'">
                <x-bulk.check :id="$relation->id" :label="$relation->full_name" />
                <a href="{{ route('relations.show', $relation) }}" class="row-link min-w-0 flex-1" @click="pick($event, {{ $relation->id }})">
                    <x-avatar :user="null" :name="$relation->full_name" size="h-10 w-10" text="text-xs" />
                    <span class="grid min-w-0 flex-1 gap-x-4 gap-y-0.5 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,.9fr)] md:items-center">
                        <span class="min-w-0">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $relation->full_name }}</span>
                            <span class="block truncate text-[13px] text-muted">{{ $relation->company ?: 'Tanpa perusahaan' }}</span>
                        </span>
                        <span class="truncate text-[13px] text-subtle">{{ $relation->category_label }}{{ $relation->referrals_count ? ' · '.$relation->referrals_count.' klien dikenalkan' : '' }}</span>
                        <span class="text-[13px] {{ $relation->needsGreeting() ? 'font-semibold text-[var(--warning-text)]' : 'text-muted' }}">{{ $relation->needsGreeting() ? 'Waktunya disapa' : ($relation->next_followup_date ? 'Sapa '.$relation->next_followup_date->translatedFormat('d M Y') : '') }}</span>
                    </span>
                </a>
                @if ($relation->whatsapp_url)
                    <a href="{{ $relation->whatsapp_url }}" target="_blank" rel="noopener noreferrer" x-show="!on" class="icon-btn h-10 w-10 shrink-0 text-[var(--success-text)]" title="Sapa via WhatsApp" aria-label="Sapa {{ $relation->full_name }} via WhatsApp"><x-icon name="message" class="h-5 w-5" /></a>
                @else
                    <span class="w-10 shrink-0" x-show="!on"></span>
                @endif
            </div>
        @empty
            <x-empty-state icon="link" title="Belum ada relasi di sini" description="Ubah pencarian, atau catat kenalan yang bisa menjadi klien maupun mengenalkan klien.">
                <a href="{{ route('relations.create') }}" class="btn-secondary btn-sm">Tambah relasi</a>
            </x-empty-state>
        @endforelse
        @if ($relations->hasPages())
            <div class="border-t border-line-soft px-3 py-3">{{ $relations->links() }}</div>
        @endif
    </div>

    <x-bulk.bar :action="route('relations.bulk')" noun="relasi">
        <button type="button" class="btn-primary" @click="ask = 'sapa'">Catat sapaan</button>
        @can('create', \App\Models\Client::class)
            <button type="button" class="btn-secondary" @click="ask = 'klien'">Jadikan klien</button>
        @endcan
        @if (auth()->user()->isAdmin())
            <button type="button" class="btn-secondary" @click="ask = 'hapus'" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4 text-[var(--danger-text)]" /></button>
        @endif
        <x-slot:dialogs>
            <x-bulk.dialog name="sapa" title="Catat sapaan ke" noun="relasi" submit="Simpan">
                <div>
                    <label for="bulk-note" class="label">Isi sapaan (opsional)</label>
                    <textarea id="bulk-note" name="note" rows="2" maxlength="2000" class="textarea min-h-[72px]" placeholder="Contoh: Dikirimi ucapan tahun baru"></textarea>
                    <p class="mt-1.5 text-[13px] text-muted">Bila dikosongkan, hanya jadwalnya yang berubah.</p>
                </div>
                <x-bulk.choices name="schedule" label="Sapa lagi" value="30" :options="\App\Http\Controllers\BulkActionController::RELATION_SCHEDULES" />
            </x-bulk.dialog>
            <x-bulk.dialog name="klien" title="Jadikan calon klien:" noun="relasi" submit="Jadikan klien" description="Nama, perusahaan, dan kontaknya ikut disalin. Yang sudah ada di daftar klien akan dilewati." />
            @if (auth()->user()->isAdmin())
                <x-bulk.dialog name="hapus" title="Hapus" noun="relasi" submit="Hapus" danger description="Terhapus permanen. Relasi yang terhubung ke klien akan dilewati." />
            @endif
        </x-slot:dialogs>
    </x-bulk.bar>
</x-bulk.scope>
@endsection
