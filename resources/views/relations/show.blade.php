@extends('layouts.app')

@section('title', $relation->full_name)
@section('section', 'Relasi')

@php
    $asClient = $relation->clients->firstWhere('source', \App\Models\Client::SOURCE_DIRECT);
    $referralUrl = route('clients.create', ['source' => 'referral', 'relation_id' => $relation->id]);
    $showCommission = auth()->user()->can('module.referrals');
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <x-back :href="route('relations.index')" label="Relasi" />
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
            <x-avatar :user="null" :name="$relation->full_name" size="h-14 w-14" text="text-[17px]" />
            <div class="min-w-0 flex-1 basis-56">
                <h1 class="page-title">{{ $relation->full_name }}</h1>
                <p class="mt-0.5 text-[14px] text-muted">{{ $relation->category_label }}{{ $relation->company ? ' · '.($relation->position ? $relation->position.' di ' : '').$relation->company : '' }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                @if ($relation->whatsapp_url)
                    <a href="{{ $relation->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary"><x-icon name="message" class="h-4 w-4 text-[var(--success-text)]" />Sapa WA</a>
                @endif
                @can('module.clients')
                    @if ($asClient)
                        <a href="{{ route('clients.show', $asClient) }}" class="btn-primary">Buka data klien</a>
                    @elseif ($relation->canBecomeClient())
                        <form method="POST" action="{{ route('relations.client', $relation) }}">@csrf<button type="submit" class="btn-primary">Jadikan calon klien</button></form>
                    @else
                        <a href="{{ $referralUrl }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Klien kenalannya</a>
                    @endif
                @endcan
                <x-more-menu>
                    <a href="{{ route('relations.edit', $relation) }}" class="menu-item"><x-icon name="pencil" class="h-4 w-4 text-faint" />Ubah data relasi</a>
                    @can('module.clients')
                        @if ($asClient || $relation->canBecomeClient())
                            <a href="{{ $referralUrl }}" class="menu-item"><x-icon name="user-plus" class="h-4 w-4 text-faint" />Tambah klien kenalannya</a>
                        @else
                            <form method="POST" action="{{ route('relations.client', $relation) }}">@csrf<button type="submit" class="menu-item"><x-icon name="users" class="h-4 w-4 text-faint" />Jadikan calon klien</button></form>
                        @endif
                    @endcan
                    @can('delete', $relation)
                        @if ($relation->clients->isEmpty())
                            <x-confirm-form :action="route('relations.destroy', $relation)" title="Hapus relasi ini?" :description="$relation->full_name.' akan dihapus permanen dari daftar relasi.'" confirm-label="Hapus relasi" label="Hapus relasi" class="menu-item text-[var(--danger-text)]" style="display: flex" />
                        @endif
                    @endcan
                </x-more-menu>
            </div>
        </div>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-7">
            <section class="card p-5">
                <h2 class="card-title">Catat interaksi</h2>
                <form method="POST" action="{{ route('relations.interactions.store', $relation) }}" class="mt-3 space-y-4">
                    @csrf
                    <div>
                        <textarea name="summary" rows="2" required maxlength="2000" class="textarea min-h-[72px]" aria-label="Isi obrolan" placeholder="Apa yang dibahas?">{{ old('summary') }}</textarea>
                        <x-field-error name="summary" />
                    </div>
                    <fieldset>
                        <legend class="label">Lewat apa?</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\InteractionLog::TYPES as $type)
                                <label class="choice"><input type="radio" name="interaction_type" value="{{ $type }}" class="sr-only" @checked(old('interaction_type', \App\Models\InteractionLog::TYPES[0]) === $type)>{{ $type }}</label>
                            @endforeach
                        </div>
                        <x-field-error name="interaction_type" />
                    </fieldset>
                    <x-next-date name="next_followup_date" label="Sapa lagi" :days="[7 => '1 minggu', 30 => '1 bulan', 90 => '3 bulan']" :value="today()->addDays(30)->format('Y-m-d')" />
                    <div class="flex justify-end"><button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button></div>
                </form>
            </section>

            <section class="card p-5">
                <h2 class="card-title">Riwayat</h2>
                @if ($relation->interactionLogs->isEmpty())
                    <p class="mt-3 text-[13.5px] text-muted">Belum ada interaksi yang dicatat.</p>
                @else
                    <ol class="mt-4">
                        @foreach ($relation->interactionLogs as $log)
                            <li class="history-item">
                                <x-avatar :user="$log->user" :name="$log->user?->name ?? 'Sistem'" size="h-8 w-8" text="text-[10px]" />
                                <div class="min-w-0 flex-1 pb-5">
                                    <p class="text-[13px] text-muted"><span class="font-semibold text-ink">{{ $log->user?->name ?? 'Sistem' }}</span> · {{ $log->interaction_date->translatedFormat('d M Y') }} · {{ $log->interaction_type }}</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-[14px] leading-6 text-subtle">{{ $log->summary }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <div class="space-y-5 lg:col-span-5">
            <section class="card p-2 pb-3">
                <h2 class="card-title px-3 pb-1 pt-3">Klien yang dikenalkan</h2>
                @forelse ($referrals as $referral)
                    <a href="{{ route('clients.show', $referral) }}" class="row-link">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $referral->name }}</span>
                            <span class="block truncate text-[13px] text-muted">{{ \App\Models\Client::GROUPS[$referral->group()] }}{{ $referral->company ? ' · '.$referral->company : '' }}</span>
                        </span>
                        @if ($showCommission)<span class="text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format((int) $referral->commissionAmount()) }}</span>@endif
                    </a>
                @empty
                    <p class="px-3 pt-1 text-[13.5px] text-muted">Belum ada.</p>
                @endforelse
                @if ($showCommission && $referrals->isNotEmpty())
                    <p class="flex justify-between gap-3 px-3 pt-2 text-[13.5px] font-semibold text-ink"><a href="{{ route('referrals.index', ['relation_id' => $relation->id]) }}" class="text-brand-600">Total komisi</a><span class="tabular-nums">{{ \App\Support\Rupiah::format((int) $commissionTotal) }}</span></p>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="card-title mb-3">Tentang relasi</h2>
                <x-detail-list :items="[
                    'Panggilan' => $relation->nickname,
                    'WhatsApp' => $relation->whatsapp_number,
                    'Email / LinkedIn' => $relation->email_linkedin,
                    'Industri / keahlian' => $relation->industry_expertise,
                    'Kenal dari' => $relation->introduction_source,
                    'Kedekatan' => $relation->closeness_level,
                    'Sapa lagi' => $relation->next_followup_date?->translatedFormat('d M Y'),
                    'Kode' => $relation->relation_code,
                ]" />
                @foreach (array_filter([$relation->identified_needs, $relation->personal_notes]) as $text)
                    <p class="mt-4 whitespace-pre-line break-words border-t border-line-soft pt-4 text-[14px] leading-6 text-subtle">{{ $text }}</p>
                @endforeach
            </section>
        </div>
    </div>
</div>
@endsection
