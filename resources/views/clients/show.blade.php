@extends('layouts.app')

@section('title', $client->name)
@section('section', 'Klien')

@php
    $prospects = $client->quotes->filter(fn ($quote) => $quote->isOpen() || ($quote->status === \App\Models\Quote::STATUS_DITERIMA && ! $quote->project_id));
    $rejected = $client->quotes->where('status', \App\Models\Quote::STATUS_DITOLAK);
    $running = $client->projects->filter(fn ($project) => ! $project->isArchived() && $project->status !== \App\Models\Project::STATUS_SELESAI);
    $past = $client->projects->diff($running);
    $last = $client->latestFollowUp;
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <x-back :href="route('clients.index')" label="Klien" />
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
            <x-avatar :user="null" :name="$client->name" size="h-14 w-14" text="text-[17px]" />
            <div class="min-w-0 flex-1 basis-56">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="page-title">{{ $client->name }}</h1>
                    @if ($client->interest)<x-status-badge type="interest" :status="$client->interest" />@endif
                </div>
                <p class="mt-0.5 text-[14px] text-muted">{{ \App\Models\Client::GROUPS[$client->group()] }}{{ $client->company ? ' · '.$client->company : '' }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                @if ($client->whatsappUrl())
                    <a href="{{ $client->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-secondary"><x-icon name="message" class="h-4 w-4 text-[var(--success-text)]" />Hubungi WA</a>
                @endif
                <x-more-menu>
                    <a href="{{ route('clients.edit', $client) }}" class="menu-item"><x-icon name="pencil" class="h-4 w-4 text-faint" />Ubah data klien</a>
                    @if (auth()->user()->isAdmin())
                        <x-confirm-form :action="route('clients.destroy', $client)" title="Hapus klien ini?" :description="'Data '.$client->name.' beserta riwayat follow-up akan dihapus permanen. Klien yang punya proyek tidak dapat dihapus.'" label="Hapus klien" class="menu-item text-[var(--danger-text)]" style="display: flex" />
                    @endif
                </x-more-menu>
            </div>
        </div>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-7">
            <section class="card p-5" id="follow-up">
                <h2 class="card-title">Catat hasil obrolan</h2>
                <form method="POST" action="{{ route('clients.follow-ups.store', $client) }}" class="mt-3 space-y-4" x-data="{ other: {{ $errors->has('follow_up_date') ? 'true' : 'false' }} }">
                    @csrf
                    <div>
                        <textarea id="note" name="note" rows="2" required maxlength="5000" class="textarea min-h-[72px]" aria-label="Hasil obrolan" placeholder="Apa kata klien?">{{ old('note') }}</textarea>
                        <x-field-error name="note" />
                    </div>
                    <x-interest-picker :value="$client->interest" />
                    <x-next-date name="next_follow_up_date" :value="$client->next_follow_up_date?->gt(today()) ? $client->next_follow_up_date->format('Y-m-d') : ($client->interest === 'tidak' ? null : today()->addDays(3)->format('Y-m-d'))" />
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="text-[13px] text-muted">
                            <button type="button" x-show="!other" @click="other = true" class="font-medium underline decoration-line-strong underline-offset-4 hover:text-ink">Bukan hari ini?</button>
                            <label x-show="other" x-cloak class="flex items-center gap-2">Dihubungi <input name="follow_up_date" type="date" max="{{ today()->format('Y-m-d') }}" value="{{ old('follow_up_date', today()->format('Y-m-d')) }}" class="input w-[150px] py-1.5 text-[13px] tabular-nums"></label>
                            <x-field-error name="follow_up_date" />
                        </div>
                        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Simpan</button>
                    </div>
                </form>
            </section>

            <section class="card p-5">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h2 class="card-title">Riwayat</h2>
                    @if ($last)
                        <p class="text-[13px] text-muted">Terakhir dihubungi {{ $last->user?->name ?? 'Sistem' }}, {{ $last->follow_up_date->isToday() ? 'hari ini' : $last->follow_up_date->translatedFormat('d M Y') }}</p>
                    @endif
                </div>
                @if ($client->followUps->isEmpty())
                    <p class="mt-3 text-[13.5px] text-muted">Belum pernah dihubungi. Catatan pertama akan muncul di sini.</p>
                @else
                    <ol class="mt-4" x-data="{ all: false }">
                        @foreach ($client->followUps as $followUp)
                            <li class="history-item" @if ($loop->index >= 6) x-show="all" x-cloak @endif>
                                <x-avatar :user="$followUp->user" :name="$followUp->user?->name ?? 'Sistem'" size="h-8 w-8" text="text-[10px]" />
                                <div class="min-w-0 flex-1 pb-5">
                                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-muted"><span class="font-semibold text-ink">{{ $followUp->user?->name ?? 'Sistem' }}</span>{{ $followUp->follow_up_date->translatedFormat('d M Y') }}@if ($followUp->interest)<x-status-badge type="interest" :status="$followUp->interest" />@endif</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-[14px] leading-6 text-subtle">{{ $followUp->note }}</p>
                                </div>
                            </li>
                        @endforeach
                        @if ($client->followUps->count() > 6)
                            <li><button type="button" class="menu-item justify-center text-brand-600" x-show="!all" @click="all = true">Lihat {{ $client->followUps->count() - 6 }} catatan lama</button></li>
                        @endif
                    </ol>
                @endif
            </section>
        </div>

        <div class="space-y-5 lg:col-span-5">
            <section class="card p-2 pb-3">
                <h2 class="card-title px-3 pb-1 pt-3">Calon proyek</h2>
                @foreach ($prospects as $quote)
                    <a href="{{ route('quotes.show', $quote) }}" class="row-link">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $quote->title }}</span>
                            <span class="block text-[13px] text-muted">{{ $quote->nextStep() }}</span>
                        </span>
                        @if ($quote->total > 0)<span class="shrink-0 text-[13.5px] font-semibold tabular-nums text-ink">{{ \App\Support\Rupiah::format($quote->total) }}</span>@endif
                        <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-faint" />
                    </a>
                @endforeach
                <form method="POST" action="{{ route('clients.prospects.store', $client) }}" class="flex gap-2 px-3 pt-2">
                    @csrf
                    <input name="prospect_title" type="text" required maxlength="160" value="{{ old('prospect_title') }}" class="input" aria-label="Calon proyek baru" placeholder="{{ $prospects->isEmpty() ? 'Butuh dibuatkan apa?' : 'Tambah calon proyek lain' }}">
                    <button type="submit" class="btn-secondary shrink-0" aria-label="Tambah calon proyek"><x-icon name="plus" class="h-4 w-4" /></button>
                </form>
                <div class="px-3"><x-field-error name="prospect_title" /></div>
                @if ($rejected->isNotEmpty())
                    <p class="px-3 pt-3 text-[13px] text-muted">Tidak jadi: @foreach ($rejected as $quote)<a href="{{ route('quotes.show', $quote) }}" class="font-medium underline decoration-line-strong underline-offset-4 hover:text-ink">{{ $quote->title }}</a>{{ $loop->last ? '' : ', ' }}@endforeach</p>
                @endif
            </section>

            @if ($client->projects->isNotEmpty() || $client->hidden_projects_count > 0)
                <section class="card p-2 pb-3">
                    <h2 class="card-title px-3 pb-1 pt-3">Proyek</h2>
                    @foreach ($running->concat($past) as $project)
                        <a href="{{ route('projects.show', $project) }}" class="row-link">
                            <span class="min-w-0 flex-1 truncate text-[14px] font-semibold text-ink">{{ $project->name }}</span>
                            @if ($project->status === \App\Models\Project::STATUS_BERJALAN && ! $project->isArchived())
                                <x-progress-bar :value="$project->progress_percent" show-label class="w-28" />
                            @else
                                <x-status-badge type="project" :status="$project->status" />
                            @endif
                        </a>
                    @endforeach
                    @if ($client->hidden_projects_count > 0)
                        <p class="px-3 pt-1 text-[13px] text-muted">{{ $client->hidden_projects_count }} proyek {{ $client->projects->isEmpty() ? '' : 'lain ' }}dikerjakan anggota tim lain.</p>
                    @endif
                </section>
            @endif

            <section class="card p-5">
                <h2 class="card-title mb-3">Tentang klien</h2>
                <x-detail-list :items="[
                    'WhatsApp' => $client->whatsapp,
                    'Email' => $client->email ? [$client->email, 'mailto:'.$client->email] : null,
                    'Alamat' => $client->address,
                    'Dikenalkan oleh' => $client->isReferral() ? ($client->relation ? [$client->relation->full_name, route('relations.show', $client->relation)] : $client->referred_by) : null,
                    'Dicatat oleh' => $client->creator?->name,
                    'Sejak' => $client->created_at->translatedFormat('d M Y'),
                ]" />
                @if ($client->needs_notes)
                    <p class="mt-4 whitespace-pre-line break-words border-t border-line-soft pt-4 text-[14px] leading-6 text-subtle">{{ $client->needs_notes }}</p>
                @endif
            </section>

            {{-- Nominal komisi hanya untuk tim keuangan. --}}
            @if ($client->isReferral() && auth()->user()->isFinanceTeam())
                <x-fold title="Komisi referral" :hint="\App\Support\Rupiah::format((int) $client->commissionAmount())">
                    <x-detail-list :items="[
                        'Penerima' => $client->commission_eligible_to,
                        'Kode' => $client->referral_code,
                        'Dasar hitungan' => \App\Support\Rupiah::format((int) $client->commissionBase()).($client->contractTotal() > 0 ? '' : ' (perkiraan)'),
                        'Persentase' => rtrim(rtrim(number_format((float) $client->commission_rate, 2, ',', '.'), '0'), ',').'%',
                        'Status' => $client->commission_status_label,
                        'Dibayar pada' => $client->commission_paid_date?->translatedFormat('d M Y'),
                        'Kurang bayar' => $client->commission_paid_amount !== null && $client->commissionOutstanding() > 0 ? \App\Support\Rupiah::format($client->commissionOutstanding()) : null,
                        'Bukti' => $client->commission_proof_path ? ['Unduh', route('referrals.proof', $client)] : null,
                    ]" />
                </x-fold>
            @endif
        </div>
    </div>
</div>
@endsection
