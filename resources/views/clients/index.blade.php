@extends('layouts.app')

@section('title', 'Klien')
@section('section', 'Klien')

@section('content')
<x-bulk.scope :ids="$clients->pluck('id')">
    <x-page-header title="Klien">
        <a href="{{ route('clients.create') }}" class="btn-primary" data-tour="client-add"><x-icon name="plus" class="h-4 w-4" />Tambah klien</a>
    </x-page-header>

    @unless ($overdue)
        <x-filter-tabs
            :options="['' => 'Semua '.$counts->sum()] + collect(\App\Models\Client::GROUPS)->map(fn ($label, $key) => $label.' '.$counts[$key])->all()"
            :current="$group" route="clients.index" param="kelompok" :query="['q' => $q, 'interest' => $interest, 'source' => $source]" />
    @endunless

    <x-bulk.toolbar>
    <x-filter-bar :action="route('clients.index')" :value="$q" placeholder="Cari klien atau calon proyek" :fields="['interest', 'source']" :hidden="['overdue' => $overdue ? 1 : null, 'kelompok' => $group]">
        <select name="interest" class="select" aria-label="Ketertarikan">
            <option value="">Semua ketertarikan</option>
            @foreach (\App\Models\Client::INTERESTS as $key => $label)
                <option value="{{ $key }}" @selected($interest === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="source" class="select" aria-label="Asal">
            <option value="">Semua asal</option>
            <option value="direct" @selected($source === 'direct')>Datang sendiri</option>
            <option value="referral" @selected($source === 'referral')>Dikenalkan seseorang</option>
        </select>
    </x-filter-bar>
    </x-bulk.toolbar>

    <div class="card p-2">
        @forelse ($clients as $client)
            @php
                $work = collect([
                    $client->active_projects_count ? $client->active_projects_count.' proyek berjalan' : null,
                    $client->projects_count - $client->active_projects_count > 0 ? ($client->projects_count - $client->active_projects_count).' selesai' : null,
                    $client->open_quotes_count + $client->ready_quotes_count > 0 ? ($client->open_quotes_count + $client->ready_quotes_count).' calon proyek' : null,
                ])->filter()->implode(' · ');
                $last = $client->latestFollowUp;
            @endphp
            <div class="flex items-center gap-1 rounded-xl" :class="has({{ $client->id }}) && 'bg-brand-50'">
                <x-bulk.check :id="$client->id" :label="$client->name" />
                <a href="{{ route('clients.show', $client) }}" class="row-link min-w-0 flex-1 items-start md:items-center" @click="pick($event, {{ $client->id }})">
                    <x-avatar :user="null" :name="$client->name" size="h-10 w-10" text="text-xs" />
                    <span class="grid min-w-0 flex-1 gap-x-4 gap-y-1 md:grid-cols-[minmax(0,1.3fr)_132px_minmax(0,1fr)_minmax(0,.8fr)] md:items-center">
                        <span class="min-w-0">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $client->name }}@if ($client->company)<span class="font-normal text-muted"> · {{ $client->company }}</span>@endif</span>
                            <span class="block truncate text-[13px] text-muted">{{ \App\Models\Client::GROUPS[$client->group()] }}{{ $work ? ' · '.$work : '' }}</span>
                        </span>
                        <span>@if ($client->interest)<x-status-badge type="interest" :status="$client->interest" />@else<span class="hidden text-[13px] text-faint md:inline">Belum dinilai</span>@endif</span>
                        <span class="min-w-0 truncate text-[13px] text-muted">{{ $last ? 'Dihubungi '.($last->user ? explode(' ', $last->user->name)[0].' ' : '').($last->follow_up_date->isToday() ? 'hari ini' : $last->follow_up_date->diffForHumans(today(), ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]).' lalu') : 'Belum pernah dihubungi' }}</span>
                        <span class="text-[13px] {{ $client->isOverdue() ? 'font-semibold text-[var(--danger-text)]' : 'text-muted' }}">
                            @if ($client->isOverdue())
                                Terlambat {{ (int) $client->next_follow_up_date->diffInDays(today()) }} hari
                            @elseif ($client->next_follow_up_date)
                                Hubungi {{ $client->next_follow_up_date->isToday() ? 'hari ini' : $client->next_follow_up_date->translatedFormat('d M') }}
                            @endif
                        </span>
                    </span>
                </a>
                @if ($client->whatsappUrl())
                    <a href="{{ $client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" x-show="!on" class="icon-btn h-10 w-10 shrink-0 text-[var(--success-text)]" title="Hubungi WA" aria-label="Hubungi WA {{ $client->name }}"><x-icon name="message" class="h-5 w-5" /></a>
                @else
                    <span class="w-10 shrink-0" x-show="!on"></span>
                @endif
            </div>
        @empty
            <x-empty-state icon="users" title="Tidak ada klien di sini" description="Ubah pencarian atau saringan, atau tambahkan klien baru.">
                <a href="{{ route('clients.create') }}" class="btn-secondary btn-sm">Tambah klien</a>
            </x-empty-state>
        @endforelse
        @if ($clients->hasPages())
            <div class="border-t border-line-soft px-3 py-3">{{ $clients->links() }}</div>
        @endif
    </div>

    <x-bulk.bar :action="route('clients.bulk')" noun="klien">
        <button type="button" class="btn-primary" @click="ask = 'perbarui'">Perbarui</button>
        @if (auth()->user()->isAdmin())
            <button type="button" class="btn-secondary" @click="ask = 'hapus'" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4 text-[var(--danger-text)]" /><span class="hidden sm:inline">Hapus</span></button>
        @endif
        <x-slot:dialogs>
            <x-bulk.dialog name="perbarui" title="Perbarui" noun="klien" submit="Simpan">
                <div>
                    <label for="bulk-note" class="label">Catat obrolan (opsional)</label>
                    <textarea id="bulk-note" name="note" rows="2" maxlength="5000" class="textarea min-h-[72px]" placeholder="Contoh: Dikirimi ucapan tahun baru"></textarea>
                </div>
                <x-bulk.choices name="interest" label="Seberapa tertarik?" :options="['' => 'Tetap'] + \App\Models\Client::INTERESTS" />
                <x-bulk.choices name="schedule" label="Ingatkan lagi" :options="['' => 'Tetap'] + \App\Http\Controllers\BulkActionController::CLIENT_SCHEDULES" />
            </x-bulk.dialog>
            @if (auth()->user()->isAdmin())
                <x-bulk.dialog name="hapus" title="Hapus" noun="klien" submit="Hapus" danger description="Terhapus permanen. Klien yang punya proyek, penawaran, atau tagihan akan dilewati." />
            @endif
        </x-slot:dialogs>
    </x-bulk.bar>
</x-bulk.scope>
@endsection
