@extends('layouts.app')

@section('title', 'Klien')
@section('section', 'Klien')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="page-title">Klien</h1>
        </div>
        <a href="{{ route('clients.create') }}" class="btn-primary self-start sm:self-auto" data-tour="client-add">
            <x-icon name="plus" class="h-4 w-4" />
            Tambah klien
        </a>
    </div>

    <x-filter-bar :action="route('clients.index')" :value="$q" placeholder="Cari klien" :fields="['status', 'source']" :hidden="['overdue' => $overdue ? 1 : null]">
        <select name="status" class="select" aria-label="Status">
            <option value="">Semua status</option>
            @foreach (\App\Models\Client::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="source" class="select" aria-label="Sumber">
            <option value="">Semua sumber</option>
            @foreach (\App\Models\Client::SOURCES as $key => $label)
                <option value="{{ $key }}" @selected($source === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </x-filter-bar>
    <div class="card overflow-hidden">
        <div class="divide-y divide-line-soft md:hidden">
            @forelse ($clients as $client)
                <div class="flex items-start gap-3 px-4 py-3.5">
                    <a href="{{ route('clients.show', $client) }}" class="flex min-w-0 flex-1 items-start gap-3">
                        <x-avatar :user="null" :name="$client->name" size="h-9 w-9" text="text-xs" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $client->name }}</span>
                            <span class="block truncate text-xs text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</span>
                            <span class="mt-2 flex flex-wrap items-center gap-1.5">
                                <x-status-badge type="client" :status="$client->status" />
                                @if ($client->isReferral())
                                    <x-status-badge type="source" :status="$client->source" />
                                @endif
                                @if ($client->next_follow_up_date)
                                    <span class="flex items-center gap-1 text-xs {{ $client->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'text-muted' }}">
                                        <x-icon :name="$client->isOverdue() ? 'alert-circle' : 'calendar'" class="h-3 w-3" />
                                        {{ $client->next_follow_up_date->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                            </span>
                        </span>
                    </a>
                    @if ($client->whatsappUrl())
                        <a href="{{ $client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="icon-btn h-10 w-10 shrink-0 text-[#216E4E]" title="Hubungi WA" aria-label="Hubungi {{ $client->name }} lewat WhatsApp">
                            <x-icon name="message" class="h-5 w-5" />
                        </a>
                    @endif
                </div>
            @empty
                <x-empty-state icon="users" title="Belum ada klien yang cocok" description="Ubah filter pencarian atau tambahkan klien baru.">
                    <a href="{{ route('clients.create') }}" class="btn-secondary btn-sm">Tambah klien</a>
                </x-empty-state>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full  text-left">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-2.5">Klien</th>
                        <th class="px-5 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Follow-up</th>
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
                                        <p class="max-w-[220px] truncate text-[13.5px] font-semibold text-ink group-hover:text-brand-600">{{ $client->name }}</p>
                                        <p class="max-w-[220px] truncate text-xs text-muted">{{ $client->company ?: 'Tanpa perusahaan' }}</p>
                                    </div>
                                </a>
                            </td>
                            <td class="px-5 py-3.5" data-tour="client-status">
                                <x-status-badge type="client" :status="$client->status" />
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($client->next_follow_up_date)
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-xs {{ $client->isOverdue() ? 'font-semibold text-[#AE2E24]' : 'font-medium text-subtle' }}">
                                            {{ $client->next_follow_up_date->translatedFormat('d M Y') }}
                                        </span>
                                        @if ($client->isOverdue())
                                            <span class="flex items-center gap-1 text-xs font-semibold text-[#AE2E24]">
                                                <x-icon name="alert-circle" class="h-2.5 w-2.5" />
                                                Terlambat {{ (int) $client->next_follow_up_date->diffInDays(today()) }} hari
                                            </span>
                                        @else
                                            <span class="text-xs text-faint">{{ $client->next_follow_up_date->translatedFormat('l') }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-faint">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($client->whatsappUrl())
                                        <a href="{{ $client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="icon-btn text-[#216E4E]" title="Hubungi WA" aria-label="Hubungi WA">
                                            <x-icon name="message" class="h-4 w-4" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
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
