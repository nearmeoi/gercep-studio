@extends('layouts.app')

@section('title', 'Klien')
@section('section', 'Klien')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-faint">
                <a href="{{ route('dashboard') }}" class="hover:text-subtle">Dashboard</a>
                <span>/</span>
                <span>Client Tracker</span>
            </div>
            <h1 class="mt-1.5 text-[26px] font-semibold tracking-[-0.03em] text-ink">Klien</h1>
            <p class="mt-1 text-[13px] text-muted">Kelola pipeline, follow-up, dan hubungan klien dalam satu tempat.</p>
        </div>
        <a href="{{ route('clients.create') }}" class="btn-primary self-start sm:self-auto" data-tour="client-add">
            <x-icon name="plus" class="h-4 w-4" />
            Tambah klien
        </a>
    </div>

    <div class="card p-3">
        <form method="GET" action="{{ route('clients.index') }}" class="flex flex-col gap-2 lg:flex-row lg:items-center">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-faint">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama, perusahaan, WhatsApp, atau catatan..." class="input pl-9">
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex">
                <select name="status" class="select sm:w-40">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Client::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="source" class="select sm:w-36">
                    <option value="">Semua sumber</option>
                    @foreach (\App\Models\Client::SOURCES as $key => $label)
                        <option value="{{ $key }}" @selected($source === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if ($overdue)
                <input type="hidden" name="overdue" value="1">
            @endif
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-secondary">
                    <x-icon name="filter" class="h-3.5 w-3.5" />
                    Terapkan
                </button>
                @if ($q || $status || $source || $overdue)
                    <a href="{{ route('clients.index') }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </form>
        @if ($overdue)
            <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-line-soft pt-2">
                <span class="text-[10px] font-bold uppercase tracking-[0.08em] text-faint">Filter aktif</span>
                <span class="badge badge-red">Follow-up terlambat</span>
                <a href="{{ route('clients.index') }}" class="text-[10.5px] font-semibold text-brand-600 hover:text-brand-700">Hapus filter</a>
            </div>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft px-5 py-3.5">
            <div class="flex items-center gap-2">
                <h2 class="text-[13px] font-semibold text-ink">Daftar klien</h2>
                <span class="rounded-full bg-[#F1F2F4] px-1.5 text-[10px] font-semibold text-muted">{{ $clients->total() }}</span>
            </div>
            <p class="text-[10.5px] text-faint">Diurutkan dari aktivitas terbaru</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Klien</th>
                        <th class="hidden px-5 py-2.5 md:table-cell">Kontak</th>
                        <th class="px-5 py-2.5">Sumber</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Follow-up</th>
                        <th class="hidden px-5 py-2.5 sm:table-cell">Proyek</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr class="table-row">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('clients.show', $client) }}" class="group flex items-center gap-2.5">
                                    <x-avatar :user="null" :name="$client->name" size="h-8 w-8" text="text-[10px]" />
                                    <div class="min-w-0">
                                        <p class="max-w-[220px] truncate text-[12.5px] font-semibold text-ink group-hover:text-brand-600">{{ $client->name }}</p>
                                        <p class="max-w-[220px] truncate text-[10.5px] text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                                    </div>
                                </a>
                            </td>
                            <td class="hidden px-5 py-3.5 md:table-cell">
                                @if ($client->whatsapp)
                                    <p class="text-[11.5px] font-medium text-subtle">{{ $client->whatsapp }}</p>
                                @else
                                    <p class="text-[10.5px] text-faint">Belum ada nomor</p>
                                @endif
                                @if ($client->whatsappUrl())
                                    <a href="{{ $client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-[10px] font-semibold text-[#216E4E] hover:underline">
                                        <x-icon name="message" class="h-2.5 w-2.5" />
                                        Hubungi WA
                                    </a>
                                @endif
                                <p class="max-w-[180px] truncate text-[10.5px] text-muted">{{ $client->email ?: 'Tanpa email' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge type="source" :status="$client->source" />
                            </td>
                            <td class="px-5 py-3.5" data-tour="client-status">
                                <x-status-badge type="client" :status="$client->status" />
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($client->next_follow_up_date)
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-[11.5px] {{ $client->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'font-medium text-subtle' }}">
                                            {{ $client->next_follow_up_date->translatedFormat('d M Y') }}
                                        </span>
                                        @if ($client->isOverdue())
                                            <span class="flex items-center gap-1 text-[9.5px] font-semibold text-[#AE2E24]">
                                                <x-icon name="alert-circle" class="h-2.5 w-2.5" />
                                                Terlambat {{ (int) $client->next_follow_up_date->diffInDays(today()) }} hari
                                            </span>
                                        @else
                                            <span class="text-[9.5px] text-faint">{{ $client->next_follow_up_date->translatedFormat('l') }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-[10.5px] text-faint">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3.5 sm:table-cell">
                                <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-subtle">
                                    <x-icon name="folder" class="h-3.5 w-3.5 text-faint" />
                                    {{ $client->projects_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($client->whatsappUrl())
                                        <a href="{{ $client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="icon-btn text-[#216E4E]" title="Hubungi WA" aria-label="Hubungi WA">
                                            <x-icon name="message" class="h-4 w-4" />
                                        </a>
                                    @endif
                                    <a href="{{ route('clients.show', $client) }}" class="icon-btn" title="Buka klien" aria-label="Buka klien">
                                        <x-icon name="chevron-right" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="users" title="Belum ada klien yang cocok" description="Ubah filter pencarian atau tambahkan klien baru untuk mulai membangun pipeline.">
                                    <a href="{{ route('clients.create') }}" class="btn-secondary btn-sm">Tambah klien</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clients->hasPages())
            <div class="border-t border-line-soft px-5 py-3">
                {{ $clients->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
